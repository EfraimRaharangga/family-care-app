<?php

declare(strict_types=1);

/**
 * Purpose: Powers the Authenticated Vital Overview Dashboard (`/dashboard`),
 *          Feedback Data Page (`/feedback-data`), and Event Feedback PIN/Triage endpoints.
 * Domain Context: Accessible strictly to `Vital` members (`EnsureVitalTier`).
 *                 Uses dynamic `EventType` records and 3-tier member counts (`Participant`, `Part`, `Vital`).
 * Key Dependencies: `GenerateEventPinAction`, `Event`, `EventType`, `Feedback`, `User`, `FinanceFund`.
 */

namespace App\Http\Controllers\Dashboard;

use App\Actions\GenerateEventPinAction;
use App\Enums\FeedbackCategory;
use App\Enums\UserTier;
use App\Http\Controllers\Controller;
use App\Models\Cell;
use App\Models\Event;
use App\Models\EventType;
use App\Models\Feedback;
use App\Models\FinanceFund;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class FeedbackDashboardController extends Controller
{
    /**
     * Resolve the active cell tenant for the authenticated user.
     */
    private function resolveCell(Request $request): ?Cell
    {
        $user = $request->user();

        return $user?->cell_id
            ? Cell::query()->find($user->cell_id)
            : Cell::query()->where('slug', 'fc-rnd')->first();
    }

    /**
     * Build the Active PIN Session payload for the dashboard shortcut & banner.
     *
     * @return array<string, mixed>|null
     */
    private function formatActivePinSession(?Event $event): ?array
    {
        if ($event === null) {
            return null;
        }

        return [
            'id' => $event->id,
            'title' => $event->title,
            'type' => (string) ($event->event_type_id ?? ''),
            'type_label' => $event->eventTypeName(),
            'event_date_formatted' => $event->scheduled_at->format('d M Y · H:i') . ' WIB',
            'feedback_pin' => $event->feedback_pin,
            'pin_expires_at' => $event->pin_expires_at?->toIso8601String(),
            'pin_expires_formatted' => $event->pin_expires_at?->format('d M Y, H:i') . ' WIB',
            'pin_expires_human' => $event->pin_expires_at?->diffForHumans(),
            'is_pin_active' => $event->isPinActive(),
            'feedback_url' => url('/feedback?pin=' . $event->feedback_pin),
        ];
    }

    // =========================================================================
    // 1. GENERAL OVERVIEW DASHBOARD (`GET /dashboard`)
    // =========================================================================

    /**
     * Render the general cell overview dashboard with filterable charts and KPIs.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user !== null && $user->isVital(), 403);

        $cell = $this->resolveCell($request);

        $eventTypeFilter = (string) $request->query('event_type', 'all');
        $periodFilter = (string) $request->query('period', 'all');

        // Unfiltered events for active PIN banner/shortcut
        $allEvents = Event::query()
            ->with('eventType')
            ->orderByDesc('scheduled_at')
            ->orderByDesc('id')
            ->get();

        /** @var Event|null $activePinEvent */
        $activePinEvent = $allEvents->first(static fn (Event $event): bool => $event->isPinActive())
            ?? $allEvents->first();

        // Filtered events query for overview metrics & charts
        $eventsQuery = Event::query()
            ->with('eventType')
            ->withCount('feedbacks')
            ->withAvg('feedbacks', 'rating');

        if ($eventTypeFilter !== 'all' && is_numeric($eventTypeFilter)) {
            $eventsQuery->where('event_type_id', (int) $eventTypeFilter);
        }

        if ($periodFilter === '7d') {
            $eventsQuery->where('scheduled_at', '>=', now()->subDays(7));
        } elseif ($periodFilter === '30d') {
            $eventsQuery->where('scheduled_at', '>=', now()->subDays(30));
        } elseif ($periodFilter === '90d') {
            $eventsQuery->where('scheduled_at', '>=', now()->subDays(90));
        }

        $filteredEvents = $eventsQuery
            ->orderByDesc('scheduled_at')
            ->orderByDesc('id')
            ->get();

        $filteredEventIds = $filteredEvents->pluck('id');

        // Filtered feedback metrics
        $feedbacksQuery = Feedback::query()->whereIn('event_id', $filteredEventIds);
        $totalFeedbacks = (clone $feedbacksQuery)->count();
        $averageRating = $totalFeedbacks > 0
            ? round((float) (clone $feedbacksQuery)->avg('rating'), 2)
            : 0.0;
        $unreviewedCount = (clone $feedbacksQuery)->where('is_reviewed', false)->count();
        $prayerCareCount = (clone $feedbacksQuery)->where('needs_prayer_care', true)->count();

        // General cell metrics (3-tier active members & virtual funds)
        $activeUsersQuery = User::query()
            ->when($user->cell_id !== null, static fn ($q) => $q->forCell($user->cell_id))
            ->where('is_active', true);

        $totalMembers = (clone $activeUsersQuery)->count();
        $vitalMembers = (clone $activeUsersQuery)->where('tier', UserTier::Vital->value)->count();
        $partMembers = (clone $activeUsersQuery)->where('tier', UserTier::Part->value)->count();
        $participantMembers = (clone $activeUsersQuery)->where('tier', UserTier::Participant->value)->count();
        $totalFundsBalance = (float) FinanceFund::query()->sum('cached_balance');

        // Recharts Trend Visualization across filtered events (chronological)
        $trendSeries = $filteredEvents
            ->take(8)
            ->reverse()
            ->values()
            ->map(static fn (Event $event): array => [
                'event_id' => $event->id,
                'short_label' => Str::limit($event->title, 22),
                'title' => $event->title,
                'type_label' => $event->eventTypeName(),
                'event_date' => $event->scheduled_at->format('d M'),
                'average_rating' => $event->feedbacks_avg_rating !== null
                    ? round((float) $event->feedbacks_avg_rating, 2)
                    : 0.0,
                'feedbacks_count' => (int) $event->feedbacks_count,
            ])
            ->all();

        // Feedback Category Breakdown for second Recharts visualization
        $filteredFeedbacks = (clone $feedbacksQuery)->get();
        $categoryBreakdown = collect(FeedbackCategory::cases())
            ->map(static function (FeedbackCategory $cat) use ($filteredFeedbacks): array {
                $matching = $filteredFeedbacks->where('category', $cat);

                return [
                    'category' => $cat->value,
                    'label' => $cat->label(),
                    'count' => $matching->count(),
                    'avg_rating' => $matching->count() > 0
                        ? round((float) $matching->avg('rating'), 2)
                        : 0.0,
                ];
            })
            ->values()
            ->all();

        $eventTypeOptions = EventType::query()
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get()
            ->map(static fn (EventType $type): array => [
                'value' => (string) $type->id,
                'label' => $type->name,
            ])
            ->all();

        return Inertia::render('dashboard', [
            'cellName' => $cell?->name ?? 'FC',
            'activePinSession' => $this->formatActivePinSession($activePinEvent),
            'overviewKpis' => [
                'total_events' => $filteredEvents->count(),
                'active_pin_events' => $filteredEvents->filter(static fn (Event $e): bool => $e->isPinActive())->count(),
                'total_members' => $totalMembers,
                'vital_members' => $vitalMembers,
                'part_members' => $partMembers,
                'participant_members' => $participantMembers,
                'total_feedbacks' => $totalFeedbacks,
                'average_rating' => $averageRating,
                'unreviewed_count' => $unreviewedCount,
                'prayer_care_count' => $prayerCareCount,
                'total_funds_balance' => $totalFundsBalance,
            ],
            'trendSeries' => $trendSeries,
            'categoryBreakdown' => $categoryBreakdown,
            'eventTypes' => $eventTypeOptions,
            'filters' => [
                'event_type' => $eventTypeFilter,
                'period' => $periodFilter,
            ],
            'flashStatus' => $request->session()->get('status'),
        ]);
    }

    // =========================================================================
    // 2. FEEDBACK DATA PAGE (`GET /feedback-data`)
    // =========================================================================

    /**
     * Render the dedicated Feedback Data page with filters and card/table view toggle.
     */
    public function feedbackData(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user !== null && $user->isVital(), 403);

        $cell = $this->resolveCell($request);

        $eventIdFilter = (string) $request->query('event_id', 'all');
        $categoryFilter = (string) $request->query('category', 'all');
        $reviewStatusFilter = (string) $request->query('review_status', 'all');
        $prayerCareOnlyFilter = $request->boolean('prayer_care_only');
        $searchFilter = trim((string) $request->query('search', ''));

        $events = Event::query()
            ->with('eventType')
            ->withCount('feedbacks')
            ->withAvg('feedbacks', 'rating')
            ->orderByDesc('scheduled_at')
            ->orderByDesc('id')
            ->get();

        $allFeedbacksQuery = Feedback::query();
        $totalFeedbacksCount = (clone $allFeedbacksQuery)->count();
        $averageSatisfaction = $totalFeedbacksCount > 0
            ? round((float) (clone $allFeedbacksQuery)->avg('rating'), 2)
            : 0.0;
        $unreviewedCount = (clone $allFeedbacksQuery)->where('is_reviewed', false)->count();
        $prayerCareRequestsCount = (clone $allFeedbacksQuery)->where('needs_prayer_care', true)->count();
        $unreviewedPrayerCareCount = (clone $allFeedbacksQuery)
            ->where('needs_prayer_care', true)
            ->where('is_reviewed', false)
            ->count();

        $filteredQuery = Feedback::query()->with(['event.eventType']);

        if ($eventIdFilter !== 'all' && is_numeric($eventIdFilter)) {
            $filteredQuery->where('event_id', (int) $eventIdFilter);
        }

        if ($categoryFilter !== 'all' && FeedbackCategory::tryFrom($categoryFilter) !== null) {
            $filteredQuery->where('category', $categoryFilter);
        }

        if ($reviewStatusFilter === 'unreviewed') {
            $filteredQuery->where('is_reviewed', false);
        } elseif ($reviewStatusFilter === 'reviewed') {
            $filteredQuery->where('is_reviewed', true);
        }

        if ($prayerCareOnlyFilter) {
            $filteredQuery->where('needs_prayer_care', true);
        }

        if ($searchFilter !== '') {
            $filteredQuery->where(static function ($q) use ($searchFilter): void {
                $q->where('message', 'like', "%{$searchFilter}%")
                    ->orWhere('contact_name', 'like', "%{$searchFilter}%")
                    ->orWhere('contact_info', 'like', "%{$searchFilter}%");
            });
        }

        $feedbacks = $filteredQuery
            ->orderBy('is_reviewed')
            ->orderByDesc('needs_prayer_care')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(static fn (Feedback $feedback): array => [
                'id' => $feedback->id,
                'event_id' => $feedback->event_id,
                'event_title' => $feedback->event?->title ?? 'Sesi Family Care',
                'event_type_label' => $feedback->event?->eventTypeName() ?? 'Regular',
                'event_date' => $feedback->event?->scheduled_at?->format('d M Y') ?? '-',
                'rating' => $feedback->rating,
                'category' => $feedback->category->value,
                'category_label' => $feedback->category->label(),
                'message' => $feedback->message,
                'needs_prayer_care' => $feedback->needs_prayer_care,
                'contact_name' => $feedback->contact_name,
                'contact_info' => $feedback->contact_info,
                'is_reviewed' => $feedback->is_reviewed,
                'created_at_human' => $feedback->created_at?->diffForHumans() ?? 'Baru saja',
                'created_at_formatted' => $feedback->created_at?->format('d M Y · H:i') ?? '-',
            ])
            ->all();

        $eventOptions = $events
            ->map(static fn (Event $event): array => [
                'id' => $event->id,
                'title' => $event->title,
                'type' => (string) ($event->event_type_id ?? ''),
                'type_label' => $event->eventTypeName(),
                'scheduled_at' => $event->scheduled_at->toIso8601String(),
                'event_date_formatted' => $event->scheduled_at->format('d M Y'),
                'feedback_pin' => $event->feedback_pin,
                'pin_expires_at' => $event->pin_expires_at?->toIso8601String(),
                'is_pin_active' => $event->isPinActive(),
                'feedbacks_count' => (int) $event->feedbacks_count,
                'average_rating' => $event->feedbacks_avg_rating !== null
                    ? round((float) $event->feedbacks_avg_rating, 2)
                    : null,
            ])
            ->all();

        return Inertia::render('FeedbackData/Index', [
            'cellName' => $cell?->name ?? 'FC',
            'kpis' => [
                'total_feedbacks' => $totalFeedbacksCount,
                'average_rating' => $averageSatisfaction,
                'unreviewed_count' => $unreviewedCount,
                'prayer_care_count' => $prayerCareRequestsCount,
                'unreviewed_prayer_care_count' => $unreviewedPrayerCareCount,
            ],
            'events' => $eventOptions,
            'categories' => FeedbackCategory::options(),
            'feedbacks' => $feedbacks,
            'filters' => [
                'event_id' => $eventIdFilter,
                'category' => $categoryFilter,
                'review_status' => $reviewStatusFilter,
                'prayer_care_only' => $prayerCareOnlyFilter,
                'search' => $searchFilter,
            ],
            'flashStatus' => $request->session()->get('status'),
        ]);
    }

    // =========================================================================
    // 3. REGENERATE & EXPIRE 4-DIGIT PIN (`Vital` Only)
    // =========================================================================

    /**
     * Regenerate a fresh 4-digit numeric PIN valid for the next 24 hours on an existing Event.
     */
    public function regeneratePin(
        Request $request,
        Event $event,
        GenerateEventPinAction $pinAction
    ): RedirectResponse {
        abort_unless($request->user()?->isVital() ?? false, 403);

        $newPin = $pinAction->execute(4);

        $event->update([
            'feedback_pin' => $newPin,
            'pin_expires_at' => now()->addHours(24),
        ]);

        return redirect()
            ->back()
            ->with('status', "PIN baru {$newPin} berhasil dibuat untuk \"{$event->title}\" (berlaku 24 jam).");
    }

    /**
     * Manually expire an Event's 4-digit PIN immediately.
     */
    public function expirePin(Request $request, Event $event): RedirectResponse
    {
        abort_unless($request->user()?->isVital() ?? false, 403);

        $event->update([
            'pin_expires_at' => now()->subMinute(),
        ]);

        return redirect()
            ->back()
            ->with('status', "PIN untuk \"{$event->title}\" telah dinonaktifkan.");
    }

    // =========================================================================
    // 4. 1-CLICK FEEDBACK TRIAGE TOGGLE (`Vital` Only)
    // =========================================================================

    /**
     * Toggle `is_reviewed` between `Belum Dibahas` (`false`) and `Sudah Dievaluasi` (`true`).
     */
    public function toggleReview(Request $request, Feedback $feedback): RedirectResponse
    {
        abort_unless($request->user()?->isVital() ?? false, 403);

        $newState = ! $feedback->is_reviewed;

        $feedback->update([
            'is_reviewed' => $newState,
        ]);

        $statusLabel = $newState ? 'Sudah Dievaluasi' : 'Belum Dibahas';

        return redirect()
            ->back()
            ->with('status', "Status evaluasi feedback berhasil diubah menjadi: {$statusLabel}.");
    }
}
