<?php

declare(strict_types=1);

/**
 * Purpose: Dedicated Account Management Controller (`/accounts`) for Brain & Nervous System.
 * Domain Context: Enables Cell Leaders (`Brain`) and IT Team (`Nervous System`) to create,
 *                 filter, update tier/vital_organ/whitelist/active status, and delete accounts
 *                 within their active `cell_id` tenant, automatically syncing Spatie RBAC roles.
 * Key Dependencies: `StoreAccountRequest`, `UpdateAccountRequest`, `User`, `UserTier`, `VitalOrgan`.
 */

namespace App\Http\Controllers\Accounts;

use App\Enums\UserTier;
use App\Enums\VitalOrgan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Accounts\StoreAccountRequest;
use App\Http\Requests\Accounts\UpdateAccountRequest;
use App\Models\Cell;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class AccountManagementController extends Controller
{
    /**
     * Enforce Brain or Nervous System authorization and cell ownership.
     */
    private function authorizeManager(Request $request, ?User $target = null): User
    {
        $actor = $request->user();

        abort_unless(
            $actor !== null && in_array($actor->vital_organ, [VitalOrgan::Brain, VitalOrgan::NervousSystem], true),
            403,
            'Hanya Brain (Cell Leader) dan Nervous System (IT Team) yang dapat mengelola akun.'
        );

        if ($target !== null && $actor->cell_id !== null && $target->cell_id !== $actor->cell_id) {
            abort(404);
        }

        return $actor;
    }

    /**
     * Display the Account Management page with filters and summary counts.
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

        $accounts = $filteredQuery
            ->orderByDesc('tier')
            ->orderBy('name')
            ->get()
            ->map(static fn (User $account): array => [
                'id' => $account->id,
                'name' => $account->name,
                'email' => $account->email,
                'phone' => $account->phone,
                'tier' => $account->tier->value,
                'tier_label' => $account->tier->label(),
                'vital_organ' => $account->vital_organ?->value,
                'vital_organ_label' => $account->vital_organ?->label(),
                'is_whitelisted' => $account->is_whitelisted,
                'is_active' => $account->is_active,
                'created_at_formatted' => $account->created_at?->format('d M Y') ?? '-',
            ])
            ->all();

        $tierOptions = array_map(
            static fn (UserTier $tier): array => [
                'value' => $tier->value,
                'label' => $tier->label(),
            ],
            UserTier::cases()
        );

        $organOptions = array_map(
            static fn (VitalOrgan $organ): array => [
                'value' => $organ->value,
                'label' => $organ->label(),
                'emoji' => $organ->emoji(),
                'team_name' => $organ->teamName(),
            ],
            VitalOrgan::cases()
        );

        return Inertia::render('Accounts/Index', [
            'cellName' => $cell?->name ?? 'FC R&D',
            'accounts' => $accounts,
            'summary' => [
                'total' => $totalCount,
                'vital' => $vitalCount,
                'part' => $partCount,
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
     * Create a new cell account and sync Spatie Permission roles.
     */
    public function store(StoreAccountRequest $request): RedirectResponse
    {
        $actor = $this->authorizeManager($request);
        $validated = $request->validated();

        $tier = UserTier::from((string) $validated['tier']);
        $vitalOrgan = $tier === UserTier::Vital && ! empty($validated['vital_organ'])
            ? VitalOrgan::from((string) $validated['vital_organ'])
            : null;

        $account = User::query()->create([
            'cell_id' => $actor->cell_id,
            'name' => trim((string) $validated['name']),
            'email' => strtolower(trim((string) $validated['email'])),
            'password' => Hash::make((string) $validated['password']),
            'phone' => ! empty($validated['phone']) ? trim((string) $validated['phone']) : null,
            'tier' => $tier,
            'vital_organ' => $vitalOrgan,
            'is_whitelisted' => (bool) $validated['is_whitelisted'],
            'is_active' => (bool) $validated['is_active'],
            'email_verified_at' => now(),
        ]);

        $account->syncTierAndOrganRoles();

        return redirect()
            ->route('accounts.index')
            ->with('status', "Akun \"{$account->name}\" berhasil dibuat dan role telah disinkronkan.");
    }

    /**
     * Update an existing cell account and sync Spatie Permission roles.
     */
    public function update(UpdateAccountRequest $request, User $account): RedirectResponse
    {
        $actor = $this->authorizeManager($request, $account);
        $validated = $request->validated();

        if ($account->id === $actor->id && ! (bool) $validated['is_active']) {
            return redirect()
                ->back()
                ->withErrors(['is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        $tier = UserTier::from((string) $validated['tier']);
        $vitalOrgan = $tier === UserTier::Vital && ! empty($validated['vital_organ'])
            ? VitalOrgan::from((string) $validated['vital_organ'])
            : null;

        $payload = [
            'name' => trim((string) $validated['name']),
            'email' => strtolower(trim((string) $validated['email'])),
            'phone' => ! empty($validated['phone']) ? trim((string) $validated['phone']) : null,
            'tier' => $tier,
            'vital_organ' => $vitalOrgan,
            'is_whitelisted' => (bool) $validated['is_whitelisted'],
            'is_active' => (bool) $validated['is_active'],
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make((string) $validated['password']);
        }

        $account->update($payload);
        $account->syncTierAndOrganRoles();

        return redirect()
            ->route('accounts.index')
            ->with('status', "Data akun \"{$account->name}\" berhasil diperbarui.");
    }

    /**
     * Delete an account (self-deletion is blocked).
     */
    public function destroy(Request $request, User $account): RedirectResponse
    {
        $actor = $this->authorizeManager($request, $account);

        if ($account->id === $actor->id) {
            return redirect()
                ->back()
                ->withErrors(['account' => 'Anda tidak dapat menghapus akun Anda sendiri.']);
        }

        $name = $account->name;
        $account->delete();

        return redirect()
            ->route('accounts.index')
            ->with('status', "Akun \"{$name}\" telah dihapus dari sistem.");
    }
}
