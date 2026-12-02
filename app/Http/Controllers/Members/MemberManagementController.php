<?php

declare(strict_types=1);

/**
 * Purpose: Member Directory Controller (`/members`) for Brain, Hands & Feet, and Nervous System.
 * Domain Context: Replaces legacy `/accounts` to support all 3 Journey of Belonging tiers
 *                 (`Participant`, `Part`, `Vital`), WhatsApp phone numbers, `joined_at` dates,
 *                 and optional login credentials for non-whitelisted `Participant` newcomers.
 * Key Dependencies: `StoreMemberRequest`, `UpdateMemberRequest`, `User`, `Transaction`, `UserTier`, `VitalOrgan`.
 */

namespace App\Http\Controllers\Members;

use App\Enums\UserTier;
use App\Enums\VitalOrgan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Members\StoreMemberRequest;
use App\Http\Requests\Members\UpdateMemberRequest;
use App\Models\Cell;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class MemberManagementController extends Controller
{
    /**
     * Enforce Brain, Hands & Feet, or Nervous System authorization and cell ownership.
     */
    private function authorizeManager(Request $request, ?User $target = null): User
    {
        $actor = $request->user();

        abort_unless(
            $actor !== null && $actor->canManageMembers(),
            403,
            'Hanya Brain, Hands & Feet, dan Nervous System yang dapat mengelola direktori anggota.'
        );

        if ($target !== null && $actor->cell_id !== null && $target->cell_id !== $actor->cell_id) {
            abort(404);
        }

        return $actor;
    }

    /**
     * Display the 3-tier Member Directory with filters and summary counts.
     */
    public function index(Request $request): Response
    {
        $actor = $this->authorizeManager($request);

        $cell = $actor->cell_id
            ? Cell::query()->find($actor->cell_id)
            : Cell::query()->where('slug', 'fc-rnd')->first();

        $tierFilter = (string) $request->query('tier', 'all');
        $organFilter = (string) $request->query('vital_organ', 'all');
        $statusFilter = (string) $request->query('status', 'all');
        $searchFilter = trim((string) $request->query('search', ''));

        $baseQuery = User::query()->when(
            $actor->cell_id !== null,
            static fn ($q) => $q->forCell($actor->cell_id)
        );

        $totalCount = (clone $baseQuery)->count();
        $vitalCount = (clone $baseQuery)->where('tier', UserTier::Vital->value)->count();
        $partCount = (clone $baseQuery)->where('tier', UserTier::Part->value)->count();
        $participantCount = (clone $baseQuery)->where('tier', UserTier::Participant->value)->count();
        $activeCount = (clone $baseQuery)->where('is_active', true)->count();

        $filteredQuery = clone $baseQuery;

        if ($tierFilter !== 'all' && UserTier::tryFrom($tierFilter) !== null) {
            $filteredQuery->where('tier', $tierFilter);
        }

        if ($organFilter !== 'all' && VitalOrgan::tryFrom($organFilter) !== null) {
            $filteredQuery->where('vital_organ', $organFilter);
        }

        if ($statusFilter === 'active') {
            $filteredQuery->where('is_active', true);
        } elseif ($statusFilter === 'inactive') {
            $filteredQuery->where('is_active', false);
        } elseif ($statusFilter === 'whitelisted') {
            $filteredQuery->where('is_whitelisted', true);
        }

        if ($searchFilter !== '') {
            $filteredQuery->where(static function ($q) use ($searchFilter): void {
                $q->where('name', 'like', "%{$searchFilter}%")
                    ->orWhere('email', 'like', "%{$searchFilter}%")
                    ->orWhere('phone', 'like', "%{$searchFilter}%");
            });
        }

        $members = $filteredQuery
            ->orderByRaw("CASE tier WHEN 'vital' THEN 1 WHEN 'part' THEN 2 ELSE 3 END")
            ->orderBy('name')
            ->get()
            ->map(static fn (User $member): array => [
                'id' => $member->id,
                'name' => $member->name,
                'email' => $member->email,
                'phone' => $member->phone,
                'joined_at' => $member->joined_at?->toDateString(),
                'joined_at_formatted' => $member->effectiveJoinedAt()->format('d M Y'),
                'tier' => $member->tier->value,
                'tier_label' => $member->tier->label(),
                'vital_organ' => $member->vital_organ?->value,
                'vital_organ_label' => $member->vital_organ?->label(),
                'is_whitelisted' => $member->is_whitelisted,
                'is_active' => $member->is_active,
                'has_password' => ! empty($member->password),
                'created_at_formatted' => $member->created_at?->format('d M Y') ?? '-',
            ])
            ->all();

        $tierOptions = array_map(
            static fn (UserTier $tier): array => [
                'value' => $tier->value,
                'label' => $tier->label(),
                'description' => $tier->description(),
            ],
            UserTier::cases()
        );

        $organOptions = array_map(
            static fn (VitalOrgan $organ): array => [
                'value' => $organ->value,
                'label' => $organ->label(),
                'icon_name' => $organ->iconName(),
                'team_name' => $organ->teamName(),
            ],
            VitalOrgan::cases()
        );

        return Inertia::render('Members/Index', [
            'cellName' => $cell?->name ?? 'FC',
            'members' => $members,
            'summary' => [
                'total' => $totalCount,
                'vital' => $vitalCount,
                'part' => $partCount,
                'participant' => $participantCount,
                'active' => $activeCount,
            ],
            'tierOptions' => $tierOptions,
            'organOptions' => $organOptions,
            'filters' => [
                'tier' => $tierFilter,
                'vital_organ' => $organFilter,
                'status' => $statusFilter,
                'search' => $searchFilter,
            ],
            'flashStatus' => $request->session()->get('status'),
        ]);
    }

    /**
     * Create a new cell member across Participant, Part, or Vital and sync Spatie roles.
     */
    public function store(StoreMemberRequest $request): RedirectResponse
    {
        $actor = $this->authorizeManager($request);
        $validated = $request->validated();

        $tier = UserTier::from((string) $validated['tier']);
        $vitalOrgan = $tier === UserTier::Vital && ! empty($validated['vital_organ'])
            ? VitalOrgan::from((string) $validated['vital_organ'])
            : null;

        $email = ! empty($validated['email']) ? strtolower(trim((string) $validated['email'])) : null;
        $isWhitelisted = $tier === UserTier::Participant
            ? (bool) $validated['is_whitelisted'] && $email !== null
            : (bool) $validated['is_whitelisted'];

        $member = User::query()->create([
            'cell_id' => $actor->cell_id,
            'name' => trim((string) $validated['name']),
            'email' => $email,
            'password' => ! empty($validated['password']) ? Hash::make((string) $validated['password']) : null,
            'phone' => ! empty($validated['phone']) ? trim((string) $validated['phone']) : null,
            'joined_at' => ! empty($validated['joined_at']) ? $validated['joined_at'] : now()->toDateString(),
            'tier' => $tier,
            'vital_organ' => $vitalOrgan,
            'is_whitelisted' => $isWhitelisted,
            'is_active' => (bool) $validated['is_active'],
            'email_verified_at' => $email !== null ? now() : null,
        ]);

        $member->syncTierAndOrganRoles();

        return redirect()
            ->route('members.index')
            ->with('status', "Anggota \"{$member->name}\" ({$tier->label()}) berhasil ditambahkan ke direktori.");
    }

    /**
     * Update an existing member (including tier promotion) and sync Spatie roles.
     */
    public function update(UpdateMemberRequest $request, User $member): RedirectResponse
    {
        $actor = $this->authorizeManager($request, $member);
        $validated = $request->validated();

        if ($member->id === $actor->id && ! (bool) $validated['is_active']) {
            return redirect()
                ->back()
                ->withErrors(['is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        $tier = UserTier::from((string) $validated['tier']);
        $vitalOrgan = $tier === UserTier::Vital && ! empty($validated['vital_organ'])
            ? VitalOrgan::from((string) $validated['vital_organ'])
            : null;

        $email = ! empty($validated['email']) ? strtolower(trim((string) $validated['email'])) : null;
        $isWhitelisted = $tier === UserTier::Participant
            ? (bool) $validated['is_whitelisted'] && $email !== null
            : (bool) $validated['is_whitelisted'];

        $payload = [
            'name' => trim((string) $validated['name']),
            'email' => $email,
            'phone' => ! empty($validated['phone']) ? trim((string) $validated['phone']) : null,
            'joined_at' => ! empty($validated['joined_at']) ? $validated['joined_at'] : $member->joined_at,
            'tier' => $tier,
            'vital_organ' => $vitalOrgan,
            'is_whitelisted' => $isWhitelisted,
            'is_active' => (bool) $validated['is_active'],
            'email_verified_at' => $email !== null ? ($member->email_verified_at ?? now()) : null,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make((string) $validated['password']);
        }

        $member->update($payload);
        $member->syncTierAndOrganRoles();

        return redirect()
            ->route('members.index')
            ->with('status', "Data anggota \"{$member->name}\" berhasil diperbarui.");
    }

    /**
     * Delete a member or revoke login access if referenced by financial audit trail.
     */
    public function destroy(Request $request, User $member): RedirectResponse
    {
        $actor = $this->authorizeManager($request, $member);

        if ($member->id === $actor->id) {
            return redirect()
                ->back()
                ->withErrors(['member' => 'Anda tidak dapat menghapus akun Anda sendiri.']);
        }

        $name = $member->name;

        if (Transaction::withTrashed()->where('recorded_by', $member->id)->exists()) {
            $member->update([
                'is_active' => false,
                'is_whitelisted' => false,
            ]);

            return redirect()
                ->route('members.index')
                ->with('status', "Akses akun \"{$name}\" dinonaktifkan untuk menjaga integritas riwayat transaksi.");
        }

        $member->delete();

        return redirect()
            ->route('members.index')
            ->with('status', "Anggota \"{$name}\" telah dihapus dari direktori.");
    }
}
