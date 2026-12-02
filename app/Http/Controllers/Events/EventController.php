<?php

declare(strict_types=1);

/**
 * Purpose: Unified Event Hub Controller (`/events` & `/events/{event}`).
 * Domain Context: Handles:
 *                 1. Event Index (`/events`) split into "Acara Akan Datang" (`published` + `draft` for Vital)
 *                    and "Arsip Acara Selesai" (`completed`), filterable by dynamic Event Type.
 *                 2. Event Detail (`/events/{event}`) with 4 integrated tabs:
 *                    - Tab 1: Detail, Poster (<300KB), WhatsApp Smart Share & Highlight Gallery
 *                    - Tab 2: Absensi Kehadiran + Quick-add Walk-in Guest (`Brain` & `Hands & Feet`)
 *                    - Tab 3: PIN 4-Digit & Hasil Feedback (`Vital` only)
 *                    - Tab 4: Kelola Acara, Poster, Highlight Photos (max 4) & GDrive Archive (`Brain` & `Hands & Feet`)
 * Key Dependencies: `CompressEventImageAction`, `GenerateEventPinAction`, `Event`, `EventPhoto`, `EventType`, `EventAttendance`.
 */

namespace App\Http\Controllers\Events;

use App\Actions\GenerateEventPinAction;
use App\Actions\Media\CompressEventImageAction;
use App\Enums\EventStatus;
use App\Enums\FeedbackCategory;
use App\Enums\UserTier;
use App\Http\Controllers\Controller;
use App\Http\Requests\Events\QuickAddParticipantRequest;
use App\Http\Requests\Events\StoreAttendanceRequest;
use App\Http\Requests\Events\StoreEventRequest;
use App\Http\Requests\Events\UpdateEventRequest;
use App\Http\Requests\Events\UploadEventPhotosRequest;
use App\Models\Cell;
use App\Models\Event;
use App\Models\EventAttendance;
use App\Models\EventPhoto;
use App\Models\EventType;
use App\Models\Feedback;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    /**
     * Resolve active cell for the authenticated user.
     */
    private function resolveCell(Request $request): ?Cell
    {
        $user = $request->user();

        return $user?->cell_id
            ? Cell::query()->find($user->cell_id)
            : Cell::query()->where('slug', 'fc-rnd')->first();
    }

    /**
     * Display the Unified Event Hub index (`/events`).
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user !== null, 403);

        $cell = $this->resolveCell($request);
        $isVital = $user->isVital();
        $canManageEvents = $user->canManageEventsAndAttendance();

        $eventTypeFilter = (string) $request->query('event_type_id', 'all');
        $searchFilter = trim((string) $request->query('search', ''));

        $eventsQuery = Event::query()
            ->with(['eventType'])
            ->withCount([
                'attendances as present_count' => static fn ($q) => $q->where('status', 'present'),
                'photos',
                'feedbacks',
            ])
            ->withAvg('feedbacks', 'rating');

        // Part tier sees only Published and Completed events (never Draft)
        if (! $isVital) {
            $eventsQuery->whereIn('status', [
                EventStatus::Published->value,
                EventStatus::Completed->value,
            ]);
        }

        if ($eventTypeFilter !== 'all' && is_numeric($eventTypeFilter)) {
            $eventsQuery->where('event_type_id', (int) $eventTypeFilter);
        }

        if ($searchFilter !== '') {
            $eventsQuery->where(static function ($q) use ($searchFilter): void {
                $q->where('title', 'like', "%{$searchFilter}%")
                    ->orWhere('location', 'like', "%{$searchFilter}%")
                    ->orWhere('description', 'like', "%{$searchFilter}%");
            });
        }

        $allEvents = $eventsQuery->get();

        $mapEvent = static fn (Event $event): array => [
            'id' => $event->id,
            'title' => $event->title,
            'event_type_id' => $event->event_type_id,
            'event_type_name' => $event->eventTypeName(),
            'status' => $event->status->value,
            'status_label' => $event->status->label(),
            'scheduled_at' => $event->scheduled_at->toIso8601String(),
            'event_date_input' => $event->scheduled_at->format('Y-m-d\TH:i'),
            'event_date_formatted' => $event->scheduled_at->translatedFormat('d M Y · H:i') . ' WIB',
            'duration_minutes' => $event->duration_minutes,
            'location' => $event->location,
            'description' => $event->description,
            'poster_url' => $event->posterUrl(),
            'gdrive_archive_url' => $event->gdrive_archive_url,
            'present_count' => (int) $event->present_count,
            'photos_count' => (int) $event->photos_count,
            'feedbacks_count' => $isVital ? (int) $event->feedbacks_count : 0,
            'average_rating' => $isVital && $event->feedbacks_avg_rating !== null
                ? round((float) $event->feedbacks_avg_rating, 2)
                : null,
            'is_pin_active' => $isVital ? $event->isPinActive() : false,
            'feedback_pin' => $isVital ? $event->feedback_pin : null,
        ];

        $upcomingEvents = $allEvents
            ->filter(static fn (Event $e): bool => $e->status !== EventStatus::Completed)
            ->sortBy('scheduled_at')
            ->values()
            ->map($mapEvent)
            ->all();

        $completedEvents = $allEvents
            ->filter(static fn (Event $e): bool => $e->status === EventStatus::Completed)
            ->sortByDesc('scheduled_at')
            ->values()
            ->map($mapEvent)
            ->all();

        $allEventTypes = EventType::query()
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get()
            ->map(static fn (EventType $type): array => [
                'id' => $type->id,
                'name' => $type->name,
                'is_active' => $type->is_active,
            ])
            ->all();

        $activeEventTypes = array_values(array_filter(
            $allEventTypes,
            static fn (array $type): bool => $type['is_active'] === true
        ));

        return Inertia::render('Events/Index', [
            'cellName' => $cell?->name ?? 'FC',
            'upcomingEvents' => $upcomingEvents,
            'completedEvents' => $completedEvents,
            'activeEventTypes' => $activeEventTypes,
            'allEventTypes' => $canManageEvents ? $allEventTypes : $activeEventTypes,
            'permissions' => [
                'is_vital' => $isVital,
                'can_manage_events' => $canManageEvents,
            ],
            'filters' => [
                'event_type_id' => $eventTypeFilter,
                'search' => $searchFilter,
            ],
            'flashStatus' => $request->session()->get('status'),
        ]);
    }

    /**
     * Create a new Event (`Brain` & `Hands & Feet` only).
     */
    public function store(
        StoreEventRequest $request,
        GenerateEventPinAction $pinAction,
        CompressEventImageAction $compressor
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user !== null && $user->canManageEventsAndAttendance(), 403);

        $validated = $request->validated();
        $status = EventStatus::from((string) $validated['status']);
        $scheduledAt = Carbon::parse((string) $validated['scheduled_at']);
        $pin = $pinAction->execute(4);

        $posterPath = null;
        if ($request->hasFile('poster')) {
            $posterPath = $compressor->execute(
                $request->file('poster'),
                (int) ($user->cell_id ?? 1),
                'poster'
            );
        }

        $event = Event::query()->create([
            'cell_id' => $user->cell_id,
            'title' => trim((string) $validated['title']),
            'event_type_id' => (int) $validated['event_type_id'],
            'status' => $status,
            'scheduled_at' => $scheduledAt,
            'duration_minutes' => (int) ($validated['duration_minutes'] ?? 90),
            'location' => ! empty($validated['location']) ? trim((string) $validated['location']) : 'Basecamp History Maker',
            'description' => ! empty($validated['description']) ? trim((string) $validated['description']) : null,
            'poster_path' => $posterPath,
            'gdrive_archive_url' => ! empty($validated['gdrive_archive_url']) ? trim((string) $validated['gdrive_archive_url']) : null,
            'feedback_pin' => $pin,
            'pin_expires_at' => $status->acceptsFeedback() ? now()->addHours(24) : null,
            'created_by' => $user->id,
        ]);

        return redirect()
            ->route('events.show', ['event' => $event->id])
            ->with('status', "Acara \"{$event->title}\" berhasil dibuat.");
    }

    /**
     * Display the 4-tab Event Detail Hub (`/events/{event}`).
     */
    public function show(Request $request, Event $event): Response
    {
        $user = $request->user();
        abort_unless($user !== null, 403);

        $isVital = $user->isVital();
        $canManageEvents = $user->canManageEventsAndAttendance();

        if (! $isVital && ! $event->status->isVisibleToPart()) {
            abort(403, 'Acara berstatus Draf hanya dapat dilihat oleh pengurus inti (Vital).');
        }

        $event->load(['eventType', 'photos']);
        $cell = $this->resolveCell($request);

        $requestedTab = (string) $request->query('tab', 'detail');
        $allowedTabs = ['detail'];
        if ($canManageEvents) {
            $allowedTabs[] = 'attendance';
            $allowedTabs[] = 'manage';
        }
        if ($isVital) {
            $allowedTabs[] = 'feedback';
        }
        $activeTab = in_array($requestedTab, $allowedTabs, true) ? $requestedTab : 'detail';

        // Dynamic server-side OG meta tags for link previews
        $ogDescription = $event->description
            ? mb_strimwidth(strip_tags($event->description), 0, 150, '...')
            : sprintf(
                '%s · %s · %s',
                $event->eventTypeName(),
                $event->scheduled_at->translatedFormat('d M Y H:i') . ' WIB',
                $event->location ?? 'Basecamp History Maker'
            );
        View::share('ogMeta', [
            'title' => $event->title . ' — ' . ($cell?->name ?? 'FC'),
            'description' => $ogDescription,
            'image' => $event->posterUrl() ?? url('/img/logoHM.png'),
            'url' => route('events.show', ['event' => $event->id]),
        ]);

        // Tab 2: Attendance payload (`Brain` & `Hands & Feet` only)
        $attendanceMembers = [];
        $attendanceSummary = ['present' => 0, 'absent' => 0, 'excused' => 0, 'unmarked' => 0];
        if ($canManageEvents) {
            $existingAttendances = $event->attendances()->get()->keyBy('user_id');

            $cellMembers = User::query()
                ->when($user->cell_id !== null, static fn ($q) => $q->forCell($user->cell_id))
                ->where('is_active', true)
                ->orderByRaw("CASE tier WHEN 'vital' THEN 1 WHEN 'part' THEN 2 ELSE 3 END")
                ->orderBy('name')
                ->get();

            foreach ($cellMembers as $member) {
                $record = $existingAttendances->get($member->id);
                $status = $record?->status;

                if ($status === 'present') {
                    $attendanceSummary['present']++;
                } elseif ($status === 'absent') {
                    $attendanceSummary['absent']++;
                } elseif ($status === 'excused') {
                    $attendanceSummary['excused']++;
                } else {
                    $attendanceSummary['unmarked']++;
                }

                $attendanceMembers[] = [
                    'user_id' => $member->id,
                    'name' => $member->name,
                    'phone' => $member->phone,
                    'tier' => $member->tier->value,
                    'tier_label' => $member->tier->label(),
                    'vital_organ' => $member->vital_organ?->value,
                    'vital_organ_label' => $member->vital_organ?->teamName(),
                    'status' => $status,
                    'checked_in_at_formatted' => $record?->checked_in_at?->format('H:i') . ($record?->checked_in_at ? ' WIB' : ''),
                ];
            }
        }

        // Tab 3: Feedback & PIN payload (`Vital` only)
        $feedbackPayload = null;
        if ($isVital) {
            $feedbacks = $event->feedbacks()
                ->orderBy('is_reviewed')
                ->orderByDesc('needs_prayer_care')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get();

            $totalFeedbacks = $feedbacks->count();
            $averageRating = $totalFeedbacks > 0 ? round((float) $feedbacks->avg('rating'), 2) : 0.0;

            $feedbackPayload = [
                'feedback_pin' => $event->feedback_pin,
                'pin_expires_at' => $event->pin_expires_at?->toIso8601String(),
                'pin_expires_formatted' => $event->pin_expires_at?->format('d M Y, H:i') . ' WIB',
                'pin_expires_human' => $event->pin_expires_at?->diffForHumans(),
                'is_pin_active' => $event->isPinActive(),
                'feedback_url' => url('/feedback?pin=' . $event->feedback_pin),
                'summary' => [
                    'total' => $totalFeedbacks,
                    'average_rating' => $averageRating,
                    'unreviewed_count' => $feedbacks->where('is_reviewed', false)->count(),
                    'prayer_care_count' => $feedbacks->where('needs_prayer_care', true)->count(),
                ],
                'items' => $feedbacks->map(static fn (Feedback $fb): array => [
                    'id' => $fb->id,
                    'rating' => $fb->rating,
                    'category' => $fb->category->value,
                    'category_label' => $fb->category->label(),
                    'message' => $fb->message,
                    'needs_prayer_care' => $fb->needs_prayer_care,
                    'contact_name' => $fb->contact_name,
                    'contact_info' => $fb->contact_info,
                    'is_reviewed' => $fb->is_reviewed,
                    'created_at_human' => $fb->created_at?->diffForHumans() ?? 'Baru saja',
                    'created_at_formatted' => $fb->created_at?->format('d M Y · H:i') . ' WIB',
                ])->values()->all(),
                'categories' => FeedbackCategory::options(),
            ];
        }

        // Tab 4: Manage Event payload (`Brain` & `Hands & Feet` only)
        $manageEventTypes = $canManageEvents
            ? EventType::query()
                ->where(static function ($q) use ($event): void {
                    $q->where('is_active', true)
                        ->orWhere('id', $event->event_type_id);
                })
                ->orderBy('name')
                ->get()
                ->map(static fn (EventType $type): array => [
                    'id' => $type->id,
                    'name' => $type->name,
                    'is_active' => $type->is_active,
                ])
                ->all()
            : [];

        $eventDetail = [
            'id' => $event->id,
            'title' => $event->title,
            'event_type_id' => $event->event_type_id,
            'event_type_name' => $event->eventTypeName(),
            'status' => $event->status->value,
            'status_label' => $event->status->label(),
            'scheduled_at' => $event->scheduled_at->toIso8601String(),
            'scheduled_at_input' => $event->scheduled_at->format('Y-m-d\TH:i'),
            'event_date_formatted' => $event->scheduled_at->translatedFormat('d M Y · H:i') . ' WIB',
            'duration_minutes' => $event->duration_minutes,
            'location' => $event->location,
            'description' => $event->description,
            'poster_url' => $event->posterUrl(),
            'gdrive_archive_url' => $event->gdrive_archive_url,
            'share_url' => route('events.show', ['event' => $event->id]),
            'photos' => $event->photos->map(static fn (EventPhoto $photo): array => [
                'id' => $photo->id,
                'url' => $photo->photoUrl(),
                'caption' => $photo->caption,
                'sort_order' => $photo->sort_order,
            ])->values()->all(),
        ];

        return Inertia::render('Events/Show', [
            'cellName' => $cell?->name ?? 'FC',
            'event' => $eventDetail,
            'activeTab' => $activeTab,
            'permissions' => [
                'is_vital' => $isVital,
                'can_manage_events' => $canManageEvents,
            ],
            'attendanceMembers' => $attendanceMembers,
            'attendanceSummary' => $attendanceSummary,
            'feedbackData' => $feedbackPayload,
            'eventTypes' => $manageEventTypes,
            'maxHighlightPhotos' => EventPhoto::MAX_PHOTOS_PER_EVENT,
            'flashStatus' => $request->session()->get('status'),
        ]);
    }

    /**
     * Update event metadata, status, Google Drive link, and poster (`Brain` & `Hands & Feet` only).
     */
    public function update(
        UpdateEventRequest $request,
        Event $event,
        CompressEventImageAction $compressor
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user !== null && $user->canManageEventsAndAttendance(), 403);

        $validated = $request->validated();
        $newStatus = EventStatus::from((string) $validated['status']);

        $posterPath = $event->poster_path;
        if ($request->boolean('remove_poster') && $posterPath !== null) {
            $compressor->deleteIfExists($posterPath);
            $posterPath = null;
        }

        if ($request->hasFile('poster')) {
            $compressor->deleteIfExists($posterPath);
            $posterPath = $compressor->execute(
                $request->file('poster'),
                (int) ($event->cell_id ?? $user->cell_id ?? 1),
                'poster'
            );
        }

        $event->update([
            'title' => trim((string) $validated['title']),
            'event_type_id' => (int) $validated['event_type_id'],
            'status' => $newStatus,
            'scheduled_at' => Carbon::parse((string) $validated['scheduled_at']),
            'duration_minutes' => (int) ($validated['duration_minutes'] ?? $event->duration_minutes ?? 90),
            'location' => ! empty($validated['location']) ? trim((string) $validated['location']) : null,
            'description' => ! empty($validated['description']) ? trim((string) $validated['description']) : null,
            'poster_path' => $posterPath,
            'gdrive_archive_url' => ! empty($validated['gdrive_archive_url'])
                ? trim((string) $validated['gdrive_archive_url'])
                : null,
        ]);

        return redirect()
            ->route('events.show', ['event' => $event->id, 'tab' => 'manage'])
            ->with('status', "Detail acara \"{$event->title}\" berhasil diperbarui.");
    }

    /**
     * Upload highlight photos (max 4 total per event, each compressed <300KB).
     */
    public function uploadPhotos(
        UploadEventPhotosRequest $request,
        Event $event,
        CompressEventImageAction $compressor
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user !== null && $user->canManageEventsAndAttendance(), 403);

        $existingCount = $event->photos()->count();
        $uploadedFiles = $request->file('photos', []);
        $captions = $request->input('captions', []);

        if (($existingCount + count($uploadedFiles)) > EventPhoto::MAX_PHOTOS_PER_EVENT) {
            return redirect()
                ->back()
                ->withErrors([
                    'photos' => 'Maksimal ' . EventPhoto::MAX_PHOTOS_PER_EVENT . ' foto highlight per acara. Hapus foto yang ada terlebih dahulu.',
                ]);
        }

        $nextOrder = ((int) $event->photos()->max('sort_order')) + 1;

        foreach ($uploadedFiles as $index => $file) {
            $path = $compressor->execute(
                $file,
                (int) ($event->cell_id ?? $user->cell_id ?? 1),
                'highlight'
            );

            $caption = isset($captions[$index]) && trim((string) $captions[$index]) !== ''
                ? trim((string) $captions[$index])
                : null;

            EventPhoto::query()->create([
                'cell_id' => $event->cell_id,
                'event_id' => $event->id,
                'photo_path' => $path,
                'caption' => $caption,
                'sort_order' => $nextOrder++,
            ]);
        }

        return redirect()
            ->route('events.show', ['event' => $event->id, 'tab' => 'manage'])
            ->with('status', count($uploadedFiles) . ' foto highlight berhasil diunggah dan dikompresi (< 300KB).');
    }

    /**
     * Delete a single highlight photo from an Event (`Brain` & `Hands & Feet` only).
     */
    public function destroyPhoto(
        Request $request,
        Event $event,
        EventPhoto $photo,
        CompressEventImageAction $compressor
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user !== null && $user->canManageEventsAndAttendance(), 403);

        if ($photo->event_id !== $event->id) {
            abort(404);
        }

        $compressor->deleteIfExists($photo->photo_path);
        $photo->delete();

        return redirect()
            ->route('events.show', ['event' => $event->id, 'tab' => 'manage'])
            ->with('status', 'Foto highlight berhasil dihapus.');
    }

    /**
     * Save bulk or individual attendance check-ins (`Brain` & `Hands & Feet` only).
     */
    public function saveAttendance(StoreAttendanceRequest $request, Event $event): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor !== null && $actor->canManageEventsAndAttendance(), 403);

        $records = $request->validated('records');

        foreach ($records as $record) {
            $status = (string) $record['status'];
            EventAttendance::query()->updateOrCreate(
                [
                    'event_id' => $event->id,
                    'user_id' => (int) $record['user_id'],
                ],
                [
                    'cell_id' => $event->cell_id,
                    'status' => $status,
                    'checked_in_by' => $actor->id,
                    'checked_in_at' => $status === 'present' ? now() : null,
                ]
            );
        }

        $count = count($records);

        return redirect()
            ->route('events.show', ['event' => $event->id, 'tab' => 'attendance'])
            ->with('status', "Kehadiran {$count} anggota berhasil disimpan.");
    }

    /**
     * Quick-add a walk-in `Participant` guest directly inside Attendance Tab 2 (`Brain` & `Hands & Feet`).
     */
    public function quickAddParticipant(QuickAddParticipantRequest $request, Event $event): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor !== null && $actor->canManageEventsAndAttendance(), 403);

        $validated = $request->validated();

        $participant = User::query()->create([
            'cell_id' => $event->cell_id ?? $actor->cell_id,
            'name' => trim((string) $validated['name']),
            'email' => null,
            'password' => null,
            'phone' => ! empty($validated['phone']) ? trim((string) $validated['phone']) : null,
            'joined_at' => now()->toDateString(),
            'tier' => UserTier::Participant,
            'vital_organ' => null,
            'is_whitelisted' => false,
            'is_active' => true,
        ]);

        $participant->syncTierAndOrganRoles();

        $markPresent = $validated['mark_present'] ?? true;
        if ($markPresent) {
            EventAttendance::query()->create([
                'cell_id' => $event->cell_id ?? $actor->cell_id,
                'event_id' => $event->id,
                'user_id' => $participant->id,
                'status' => 'present',
                'checked_in_by' => $actor->id,
                'checked_in_at' => now(),
            ]);
        }

        return redirect()
            ->route('events.show', ['event' => $event->id, 'tab' => 'attendance'])
            ->with('status', "Tamu baru \"{$participant->name}\" berhasil didaftarkan sebagai Participant dan dicatat hadir.");
    }

    /**
     * Delete an event and clean up stored poster/highlight images (`Brain` & `Hands & Feet` only).
     */
    public function destroy(
        Request $request,
        Event $event,
        CompressEventImageAction $compressor
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user !== null && $user->canManageEventsAndAttendance(), 403);

        $compressor->deleteIfExists($event->poster_path);
        foreach ($event->photos as $photo) {
            $compressor->deleteIfExists($photo->photo_path);
        }

        $title = $event->title;
        $event->delete();

        return redirect()
            ->route('events.index')
            ->with('status', "Acara \"{$title}\" beserta data absensi dan feedback terkait telah dihapus.");
    }
}
