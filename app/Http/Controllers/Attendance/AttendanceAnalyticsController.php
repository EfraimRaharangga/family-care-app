<?php

declare(strict_types=1);

/**
 * Purpose: Powers the Attendance Analytics & Shepherd Radar page (`/attendance`) for Vital members.
 * Domain Context: Defaults to the rolling last 90 days across completed/recorded events, filterable
 *                 by timeframe (`30d`, `90d`, `180d`, `all`) and dynamic `event_type_id`.
 *                 Strictly returns `403` for `Part` members.
 * Key Dependencies: `ShepherdRadarService`, `EventType`, `Cell`.
 */

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Models\Cell;
use App\Models\EventType;
use App\Services\ShepherdRadarService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceAnalyticsController extends Controller
{
    public function __invoke(Request $request, ShepherdRadarService $radarService): Response
    {
        $user = $request->user();
        abort_unless($user !== null && $user->isVital(), 403);

        $cell = $user->cell_id
            ? Cell::query()->find($user->cell_id)
            : Cell::query()->where('slug', 'fc-rnd')->first();

        $cellId = (int) ($cell?->id ?? $user->cell_id ?? 1);

        $period = (string) $request->query('period', '90d');
        if (! in_array($period, ['30d', '90d', '180d', 'all'], true)) {
            $period = '90d';
        }

        $eventTypeParam = (string) $request->query('event_type_id', 'all');
        $eventTypeId = $eventTypeParam !== 'all' && is_numeric($eventTypeParam)
            ? (int) $eventTypeParam
            : null;

        $analytics = $radarService->getAttendanceAnalytics($cellId, $period, $eventTypeId);

        $eventTypes = EventType::query()
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get()
            ->map(static fn (EventType $type): array => [
                'id' => $type->id,
                'name' => $type->name,
                'is_active' => $type->is_active,
            ])
            ->all();

        return Inertia::render('Attendance/Index', [
            'cellName' => $cell?->name ?? 'FC',
            'kpis' => $analytics['kpis'],
            'chartSeries' => $analytics['chartSeries'],
            'shepherdRadar' => $analytics['shepherdRadar'],
            'matrixEvents' => $analytics['matrixEvents'],
            'matrixRows' => $analytics['matrixRows'],
            'eventTypes' => $eventTypes,
            'filters' => [
                'period' => $period,
                'event_type_id' => $eventTypeId !== null ? (string) $eventTypeId : 'all',
            ],
        ]);
    }
}
