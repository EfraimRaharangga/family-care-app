<?php

declare(strict_types=1);

/**
 * Purpose: Computes rolling attendance analytics, Recharts tier breakdowns, full attendance matrix,
 *          and Shepherd Radar Top 5 / Bottom 5 leaderboards for FC members.
 * Domain Context: Powers `/attendance` (Vital Only) and cell health summaries.
 *                 - Defaults to the rolling 90-day window (`period = 90d`) with optional event type filtering.
 *                 - Counts held events (`completed` or events with >= 1 recorded attendance).
 *                 - Evaluates each active member's eligibility from `joined_at` (fallback `created_at`).
 *                 - Strictly excludes `Vital` members from all 4 Shepherd Radar cards.
 *                 - Enforces a 14-day grace period on `Participant` Bottom 5 so brand-new walk-in
 *                   guests do not flood the "least consistent" list.
 * Key Dependencies: `App\Models\Event`, `App\Models\EventAttendance`, `App\Models\User`.
 */

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\UserTier;
use App\Models\Event;
use App\Models\EventAttendance;
use App\Models\PrayerCareFollowUp;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ShepherdRadarService
{
    public const int PARTICIPANT_GRACE_PERIOD_DAYS = 14;

    /**
     * Summarizes cell health metrics for the given `cell_id`.
     *
     * @return array{
     *     total_members: int,
     *     vital_count: int,
     *     part_count: int,
     *     participant_count: int,
     *     attendance_rate_percent: float,
     *     open_follow_ups_count: int
     * }
     */
    public function getCellHealthSummary(int $cellId): array
    {
        $members = User::query()->forCell($cellId)->where('is_active', true)->get();
        $vitalCount = $members->where('tier', UserTier::Vital)->count();
        $partCount = $members->where('tier', UserTier::Part)->count();
        $participantCount = $members->where('tier', UserTier::Participant)->count();

        $totalAttendanceRecords = EventAttendance::query()->forCell($cellId)->count();
        $presentRecords = EventAttendance::query()
            ->forCell($cellId)
            ->where('status', 'present')
            ->count();

        $attendanceRate = $totalAttendanceRecords > 0
            ? round(($presentRecords / $totalAttendanceRecords) * 100, 1)
            : 100.0;

        $openFollowUps = PrayerCareFollowUp::query()
            ->forCell($cellId)
            ->whereIn('status', ['pending', 'in_progress'])
            ->count();

        return [
            'total_members' => $members->count(),
            'vital_count' => $vitalCount,
            'part_count' => $partCount,
            'participant_count' => $participantCount,
            'attendance_rate_percent' => $attendanceRate,
            'open_follow_ups_count' => $openFollowUps,
        ];
    }

    /**
     * Build the full `/attendance` Analytics & Shepherd Radar payload for a given `cell_id`.
     *
     * @return array<string, mixed>
     */
    public function getAttendanceAnalytics(
        int $cellId,
        string $period = '90d',
        ?int $eventTypeId = null
    ): array {
        $now = now();
        $cutoffDate = match ($period) {
            '30d' => $now->copy()->subDays(30)->startOfDay(),
            '90d' => $now->copy()->subDays(90)->startOfDay(),
            '180d' => $now->copy()->subDays(180)->startOfDay(),
            default => null,
        };

        $eventsQuery = Event::query()
            ->forCell($cellId)
            ->with(['eventType', 'attendances'])
            ->whereIn('status', [EventStatus::Published->value, EventStatus::Completed->value])
            ->where(static function ($q): void {
                $q->where('status', EventStatus::Completed->value)
                    ->orWhereHas('attendances');
            });

        if ($cutoffDate !== null) {
            $eventsQuery->where('scheduled_at', '>=', $cutoffDate);
        }

        if ($eventTypeId !== null) {
            $eventsQuery->where('event_type_id', $eventTypeId);
        }

        /** @var Collection<int, Event> $heldEvents */
        $heldEvents = $eventsQuery
            ->orderBy('scheduled_at')
            ->orderBy('id')
            ->get();

        /** @var Collection<int, User> $activeMembers */
        $activeMembers = User::query()
            ->forCell($cellId)
            ->where('is_active', true)
            ->orderByRaw("CASE tier WHEN 'vital' THEN 1 WHEN 'part' THEN 2 ELSE 3 END")
            ->orderBy('name')
            ->get();

        // Build per-event tier breakdown for Recharts & KPI calculations
        $chartSeries = [];
        $totalEligibleSlots = 0;
        $totalPresentSlots = 0;
        $totalParticipantPresent = 0;

        /** @var array<int, array<int, string>> $attendanceLookup [event_id][user_id] => status */
        $attendanceLookup = [];

        foreach ($heldEvents as $event) {
            $eventAttendances = $event->attendances->keyBy('user_id');
            $attendanceLookup[$event->id] = [];

            $vitalPresent = 0;
            $partPresent = 0;
            $participantPresent = 0;
            $eventEligible = 0;

            foreach ($activeMembers as $member) {
                $record = $eventAttendances->get($member->id);
                $joinedAt = $member->effectiveJoinedAt();
                $isEligible = $joinedAt->copy()->startOfDay()->lte($event->scheduled_at->copy()->endOfDay())
                    || $record !== null;

                if (! $isEligible) {
                    continue;
                }

                $status = $record?->status ?? 'absent';
                $attendanceLookup[$event->id][$member->id] = $status;
                $eventEligible++;

                if ($status === 'present') {
                    if ($member->tier === UserTier::Vital) {
                        $vitalPresent++;
                    } elseif ($member->tier === UserTier::Part) {
                        $partPresent++;
                    } else {
                        $participantPresent++;
                    }
                }
            }

            $eventPresentTotal = $vitalPresent + $partPresent + $participantPresent;
            $totalEligibleSlots += $eventEligible;
            $totalPresentSlots += $eventPresentTotal;
            $totalParticipantPresent += $participantPresent;

            $chartSeries[] = [
                'event_id' => $event->id,
                'short_label' => Str::limit($event->title, 18),
                'title' => $event->title,
                'event_date' => $event->scheduled_at->format('d M'),
                'type_label' => $event->eventTypeName(),
                'vital' => $vitalPresent,
                'part' => $partPresent,
                'participant' => $participantPresent,
                'total_present' => $eventPresentTotal,
            ];
        }

        $totalEventsHeld = $heldEvents->count();
        $averageAttendanceRate = $totalEligibleSlots > 0
            ? round(($totalPresentSlots / $totalEligibleSlots) * 100, 1)
            : 0.0;
        $averageNewcomersPerSession = $totalEventsHeld > 0
            ? round($totalParticipantPresent / $totalEventsHeld, 1)
            : 0.0;

        // Compute per-member stats & full matrix rows
        $graceThreshold = $now->copy()->subDays(self::PARTICIPANT_GRACE_PERIOD_DAYS)->endOfDay();
        $memberStats = [];
        $matrixRows = [];

        foreach ($activeMembers as $member) {
            $eligibleCount = 0;
            $presentCount = 0;
            $absentCount = 0;
            $excusedCount = 0;
            $statusesByEvent = [];

            foreach ($heldEvents as $event) {
                $status = $attendanceLookup[$event->id][$member->id] ?? null;
                $statusesByEvent[(string) $event->id] = $status;

                if ($status === null) {
                    continue;
                }

                $eligibleCount++;
                if ($status === 'present') {
                    $presentCount++;
                } elseif ($status === 'excused') {
                    $excusedCount++;
                } else {
                    $absentCount++;
                }
            }

            $ratePercent = $eligibleCount > 0
                ? round(($presentCount / $eligibleCount) * 100, 1)
                : 0.0;

            $joinedAt = $member->effectiveJoinedAt();
            $isWithinGracePeriod = $member->tier === UserTier::Participant
                && $joinedAt->gt($graceThreshold);

            $statItem = [
                'user_id' => $member->id,
                'name' => $member->name,
                'phone' => $member->phone,
                'whatsapp_url' => $this->formatWhatsAppUrl($member->phone, $member->name),
                'tier' => $member->tier->value,
                'tier_label' => $member->tier->label(),
                'vital_organ' => $member->vital_organ?->value,
                'vital_organ_label' => $member->vital_organ?->label(),
                'joined_at_formatted' => $joinedAt->format('d M Y'),
                'is_within_grace_period' => $isWithinGracePeriod,
                'eligible_count' => $eligibleCount,
                'present_count' => $presentCount,
                'absent_count' => $absentCount,
                'excused_count' => $excusedCount,
                'attendance_rate' => $ratePercent,
            ];

            $memberStats[] = $statItem;
            $matrixRows[] = array_merge($statItem, [
                'statuses' => $statusesByEvent,
            ]);
        }

        $statsCollection = collect($memberStats);

        // Shepherd Radar — Strictly exclude `Vital` from all 4 cards
        $partStats = $statsCollection
            ->where('tier', UserTier::Part->value)
            ->filter(static fn (array $item): bool => $item['eligible_count'] > 0);

        $partTop5 = $partStats
            ->sort(static fn (array $a, array $b): int => [$b['present_count'], $b['attendance_rate'], $a['name']]
                <=> [$a['present_count'], $a['attendance_rate'], $b['name']])
            ->take(5)
            ->values()
            ->all();

        $partBottom5 = $partStats
            ->sort(static fn (array $a, array $b): int => [$a['present_count'], $a['attendance_rate'], $a['name']]
                <=> [$b['present_count'], $b['attendance_rate'], $b['name']])
            ->take(5)
            ->values()
            ->all();

        $participantStats = $statsCollection
            ->where('tier', UserTier::Participant->value)
            ->filter(static fn (array $item): bool => $item['eligible_count'] > 0);

        $participantTop5 = $participantStats
            ->sort(static fn (array $a, array $b): int => [$b['present_count'], $b['attendance_rate'], $a['name']]
                <=> [$a['present_count'], $a['attendance_rate'], $b['name']])
            ->take(5)
            ->values()
            ->all();

        // Exclude Participants joined < 14 days ago from Bottom 5
        $participantBottom5 = $participantStats
            ->filter(static fn (array $item): bool => ! $item['is_within_grace_period'])
            ->sort(static fn (array $a, array $b): int => [$a['present_count'], $a['attendance_rate'], $a['name']]
                <=> [$b['present_count'], $b['attendance_rate'], $b['name']])
            ->take(5)
            ->values()
            ->all();

        $matrixEvents = $heldEvents
            ->map(static fn (Event $event): array => [
                'id' => $event->id,
                'title' => $event->title,
                'short_title' => Str::limit($event->title, 18),
                'date_short' => $event->scheduled_at->format('d M'),
                'type_label' => $event->eventTypeName(),
                'status' => $event->status->value,
            ])
            ->values()
            ->all();

        return [
            'kpis' => [
                'total_events_held' => $totalEventsHeld,
                'average_attendance_rate' => $averageAttendanceRate,
                'average_newcomers_per_session' => $averageNewcomersPerSession,
                'total_active_members' => $activeMembers->count(),
            ],
            'chartSeries' => $chartSeries,
            'shepherdRadar' => [
                'part_top_5' => $partTop5,
                'part_bottom_5' => $partBottom5,
                'participant_top_5' => $participantTop5,
                'participant_bottom_5' => $participantBottom5,
            ],
            'matrixEvents' => $matrixEvents,
            'matrixRows' => $matrixRows,
        ];
    }

    /**
     * Format an Indonesian phone number into a pre-filled WhatsApp `wa.me` chat URL.
     */
    private function formatWhatsAppUrl(?string $phone, string $name): ?string
    {
        if (empty($phone)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        $text = urlencode("Shalom {$name}, apa kabar? Kami dari tim Family Care kangen banget ketemu kamu di pertemuan berikutnya!");

        return "https://wa.me/{$digits}?text={$text}";
    }
}
