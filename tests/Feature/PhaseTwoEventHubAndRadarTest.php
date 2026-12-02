<?php

declare(strict_types=1);

/**
 * Purpose: Comprehensive Pest PHP Feature Tests for the Unified Event Hub, 3-Tier Member Directory,
 *          Image Compression (< 300KB), Attendance Check-in, and Shepherd Radar Analytics.
 * Domain Context: Verifies:
 *                 1. Strict RBAC (`Part` vs `Vital` read-only vs `Brain`/`Hands & Feet` CRUD + `/members`).
 *                 2. Dynamic `event_types` creation and soft-disable (`is_active = false`) without
 *                    breaking historical events.
 *                 3. Server-side PHP GD compression (< 300KB) for posters & highlight photos, plus
 *                    strict max 4 highlight photos per event cap.
 *                 4. 3-tier Member Directory (`/members`) supporting `Participant` without email/password.
 *                 5. Event Attendance recording, walk-in `Participant` quick-add, and `/attendance`
 *                    Shepherd Radar 14-day grace period + `Vital` exclusion rules.
 * Key Dependencies: `DatabaseSeeder`, `CompressEventImageAction`, `ShepherdRadarService`.
 */

use App\Enums\EventStatus;
use App\Enums\UserTier;
use App\Models\Event;
use App\Models\EventAttendance;
use App\Models\EventPhoto;
use App\Models\EventType;
use App\Models\Scopes\CellScope;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    CellScope::setCurrentCellId(null);
    Storage::fake('public');
});

it('enforces RBAC boundaries across Part, Vital read-only organs, and Brain / Hands & Feet', function (): void {
    $this->seed(DatabaseSeeder::class);

    $partUser = User::query()->where('email', 'daniel.part@fcrnd.local')->firstOrFail();
    $lungsUser = User::query()->where('email', 'lungs@fcrnd.local')->firstOrFail();
    $vascularUser = User::query()->where('email', 'treasurer@fcrnd.local')->firstOrFail();
    $itUser = User::query()->where('email', 'it@fcrnd.local')->firstOrFail();
    $brainUser = User::query()->where('email', 'brain@fcrnd.local')->firstOrFail();
    $hospitalityUser = User::query()->where('email', 'hospitality@fcrnd.local')->firstOrFail();

    $draftEvent = Event::withoutGlobalScope(CellScope::class)
        ->where('status', EventStatus::Draft->value)
        ->firstOrFail();
    $publishedEvent = Event::withoutGlobalScope(CellScope::class)
        ->where('status', EventStatus::Published->value)
        ->firstOrFail();
    $regularType = EventType::withoutGlobalScope(CellScope::class)
        ->where('name', 'Regular')
        ->firstOrFail();

    // 1. Part tier restrictions:
    // - Can view published events & /events index (only published/completed)
    $this->actingAs($partUser)->get('/events')->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('permissions.is_vital', false)
            ->where('permissions.can_manage_events', false)
        );
    $this->actingAs($partUser)->get("/events/{$publishedEvent->id}")->assertOk()
        ->assertInertia(fn ($page) => $page->where('feedbackData', null));

    // - Cannot view draft events, /dashboard, /feedback-data, /attendance, /members, or mutate anything
    $this->actingAs($partUser)->get("/events/{$draftEvent->id}")->assertForbidden();
    $this->actingAs($partUser)->get('/dashboard')->assertForbidden();
    $this->actingAs($partUser)->get('/feedback-data')->assertForbidden();
    $this->actingAs($partUser)->get('/attendance')->assertForbidden();
    $this->actingAs($partUser)->get('/members')->assertForbidden();
    $this->actingAs($partUser)->post('/events', [
        'title' => 'Unauthorized Event',
        'event_type_id' => $regularType->id,
        'status' => 'published',
        'scheduled_at' => now()->toDateTimeString(),
    ])->assertForbidden();
    $this->actingAs($partUser)->post("/dashboard/events/{$publishedEvent->id}/regenerate-pin")->assertForbidden();

    // 2. Vital read-only organs (`lungs`, `vascular_system`, `nervous_system`):
    // - Can view draft events, /dashboard, /attendance, and Tab 3 feedback
    foreach ([$lungsUser, $vascularUser, $itUser] as $readOnlyVital) {
        $this->actingAs($readOnlyVital)->get("/events/{$draftEvent->id}")->assertOk();
        $this->actingAs($readOnlyVital)->get('/attendance')->assertOk();
        $this->actingAs($readOnlyVital)->post('/events', [
            'title' => 'Blocked Event Creation',
            'event_type_id' => $regularType->id,
            'status' => 'draft',
            'scheduled_at' => now()->toDateTimeString(),
        ])->assertForbidden();
        $this->actingAs($readOnlyVital)->post("/events/{$publishedEvent->id}/attendance", [
            'records' => [['user_id' => $partUser->id, 'status' => 'present']],
        ])->assertForbidden();
    }

    // - /members is restricted to Brain, Hands & Feet, and Nervous System (403 for Lungs & Vascular)
    $this->actingAs($lungsUser)->get('/members')->assertForbidden();
    $this->actingAs($vascularUser)->get('/members')->assertForbidden();
    $this->actingAs($itUser)->get('/members')->assertOk();
    $this->actingAs($brainUser)->get('/members')->assertOk();
    $this->actingAs($hospitalityUser)->get('/members')->assertOk();
});

it('supports dynamic Event Types creation and soft-disabling without breaking historical events', function (): void {
    $this->seed(DatabaseSeeder::class);

    $hospitalityUser = User::query()->where('email', 'hospitality@fcrnd.local')->firstOrFail();

    // Create a new dynamic Event Type
    $this->actingAs($hospitalityUser)
        ->from('/events')
        ->post('/event-types', ['name' => 'Youth Revival Night'])
        ->assertRedirect('/events');

    $customType = EventType::withoutGlobalScope(CellScope::class)
        ->where('name', 'Youth Revival Night')
        ->firstOrFail();

    // Create an event using that custom type
    $this->actingAs($hospitalityUser)->post('/events', [
        'title' => 'Youth Revival Session 1',
        'event_type_id' => $customType->id,
        'status' => EventStatus::Published->value,
        'scheduled_at' => now()->addDays(3)->format('Y-m-d\TH:i'),
        'duration_minutes' => 90,
        'location' => 'Main Hall',
    ])->assertRedirect();

    $event = Event::withoutGlobalScope(CellScope::class)
        ->where('title', 'Youth Revival Session 1')
        ->firstOrFail();

    // Soft-disable the Event Type
    $this->actingAs($hospitalityUser)
        ->from('/events')
        ->patch("/event-types/{$customType->id}", ['is_active' => false])
        ->assertRedirect('/events');

    expect($customType->fresh()->is_active)->toBeFalse();

    // Historical event still resolves its EventType cleanly
    $this->actingAs($hospitalityUser)
        ->get("/events/{$event->id}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('event.event_type_name', 'Youth Revival Night'));

    // New events cannot be created using a soft-disabled Event Type
    $this->actingAs($hospitalityUser)
        ->post('/events', [
            'title' => 'Blocked Disabled Type Event',
            'event_type_id' => $customType->id,
            'status' => EventStatus::Draft->value,
            'scheduled_at' => now()->addDays(5)->format('Y-m-d\TH:i'),
        ])
        ->assertSessionHasErrors('event_type_id');
});

it('compresses uploaded posters and highlight photos below 300KB and enforces the maximum 4 photos limit', function (): void {
    $this->seed(DatabaseSeeder::class);

    $brainUser = User::query()->where('email', 'brain@fcrnd.local')->firstOrFail();
    $regularType = EventType::withoutGlobalScope(CellScope::class)
        ->where('name', 'Regular')
        ->firstOrFail();

    // Upload a large high-resolution poster image (2400x2400)
    $posterFile = UploadedFile::fake()->image('poster-large.png', 2400, 2400);

    $this->actingAs($brainUser)->post('/events', [
        'title' => 'Event With Compressed Poster',
        'event_type_id' => $regularType->id,
        'status' => EventStatus::Completed->value,
        'scheduled_at' => now()->subDay()->format('Y-m-d\TH:i'),
        'duration_minutes' => 90,
        'location' => 'Basecamp',
        'gdrive_archive_url' => 'https://drive.google.com/drive/folders/demo-test',
        'poster' => $posterFile,
    ])->assertRedirect();

    $event = Event::withoutGlobalScope(CellScope::class)
        ->where('title', 'Event With Compressed Poster')
        ->firstOrFail();

    expect($event->poster_path)->not->toBeNull()
        ->and($event->poster_path)->toStartWith("events/{$brainUser->cell_id}/");
    Storage::disk('public')->assertExists($event->poster_path);
    expect(Storage::disk('public')->size($event->poster_path))->toBeLessThan(300 * 1024);

    // Upload 4 highlight photos
    $fourPhotos = [
        UploadedFile::fake()->image('h1.jpg', 1800, 1200),
        UploadedFile::fake()->image('h2.jpg', 1800, 1200),
        UploadedFile::fake()->image('h3.png', 1600, 1200),
        UploadedFile::fake()->image('h4.jpg', 1600, 1000),
    ];

    $this->actingAs($brainUser)
        ->from("/events/{$event->id}?tab=manage")
        ->post("/events/{$event->id}/photos", ['photos' => $fourPhotos])
        ->assertRedirect("/events/{$event->id}?tab=manage");

    $savedPhotos = EventPhoto::withoutGlobalScope(CellScope::class)
        ->where('event_id', $event->id)
        ->get();

    expect($savedPhotos)->toHaveCount(4);
    foreach ($savedPhotos as $photo) {
        Storage::disk('public')->assertExists($photo->photo_path);
        expect(Storage::disk('public')->size($photo->photo_path))->toBeLessThan(300 * 1024);
    }

    // Attempting to upload a 5th photo must fail validation
    $fifthPhoto = [UploadedFile::fake()->image('h5.jpg', 1200, 900)];
    $this->actingAs($brainUser)
        ->from("/events/{$event->id}?tab=manage")
        ->post("/events/{$event->id}/photos", ['photos' => $fifthPhoto])
        ->assertSessionHasErrors('photos');

    expect(EventPhoto::withoutGlobalScope(CellScope::class)->where('event_id', $event->id)->count())->toBe(4);
});

it('registers 3-tier members including non-whitelisted Participants without email/password on /members', function (): void {
    $this->seed(DatabaseSeeder::class);

    $hospitalityUser = User::query()->where('email', 'hospitality@fcrnd.local')->firstOrFail();

    // Create a Participant without email or password
    $this->actingAs($hospitalityUser)->post('/members', [
        'name' => 'Tamu Baru Komsel',
        'email' => '',
        'password' => '',
        'phone' => '081233334444',
        'joined_at' => now()->toDateString(),
        'tier' => UserTier::Participant->value,
        'vital_organ' => '',
        'is_whitelisted' => false,
        'is_active' => true,
    ])->assertRedirect(route('members.index'));

    $participant = User::query()->where('name', 'Tamu Baru Komsel')->firstOrFail();
    expect($participant->tier)->toBe(UserTier::Participant)
        ->and($participant->email)->toBeNull()
        ->and($participant->is_whitelisted)->toBeFalse()
        ->and($participant->canAuthenticateViaWhitelist())->toBeFalse()
        ->and($participant->hasRole('participant'))->toBeTrue();

    // Promote Participant -> Part with required login credentials
    $this->actingAs($hospitalityUser)->patch("/members/{$participant->id}", [
        'name' => 'Tamu Baru Komsel',
        'email' => 'tamubaru@fcrnd.local',
        'password' => 'Password123!',
        'phone' => '081233334444',
        'joined_at' => $participant->joined_at->toDateString(),
        'tier' => UserTier::Part->value,
        'vital_organ' => '',
        'is_whitelisted' => true,
        'is_active' => true,
    ])->assertRedirect(route('members.index'));

    $participant->refresh();
    expect($participant->tier)->toBe(UserTier::Part)
        ->and($participant->email)->toBe('tamubaru@fcrnd.local')
        ->and($participant->canAuthenticateViaWhitelist())->toBeTrue()
        ->and($participant->hasRole('part'))->toBeTrue();
});

it('records attendance, quick-adds walk-in guests, and enforces Vital exclusion + 14-day grace period in Shepherd Radar', function (): void {
    $this->seed(DatabaseSeeder::class);

    $hospitalityUser = User::query()->where('email', 'hospitality@fcrnd.local')->firstOrFail();
    $activeEvent = Event::withoutGlobalScope(CellScope::class)
        ->where('feedback_pin', '2408')
        ->firstOrFail();
    $partMember = User::query()->where('email', 'daniel.part@fcrnd.local')->firstOrFail();

    // 1. Record explicit attendance via Tab 2
    $this->actingAs($hospitalityUser)->post("/events/{$activeEvent->id}/attendance", [
        'records' => [
            ['user_id' => $partMember->id, 'status' => 'present'],
        ],
    ])->assertRedirect("/events/{$activeEvent->id}?tab=attendance");

    $attendance = EventAttendance::withoutGlobalScope(CellScope::class)
        ->where('event_id', $activeEvent->id)
        ->where('user_id', $partMember->id)
        ->firstOrFail();
    expect($attendance->status)->toBe('present')
        ->and($attendance->checked_in_by)->toBe($hospitalityUser->id);

    // 2. Quick-add a brand-new walk-in Participant directly inside Attendance Tab 2
    $this->actingAs($hospitalityUser)->post("/events/{$activeEvent->id}/participants/quick", [
        'name' => 'Walk-In Guest Today',
        'phone' => '081999888777',
    ])->assertRedirect("/events/{$activeEvent->id}?tab=attendance");

    $walkIn = User::query()->where('name', 'Walk-In Guest Today')->firstOrFail();
    expect($walkIn->tier)->toBe(UserTier::Participant)
        ->and($walkIn->is_whitelisted)->toBeFalse()
        ->and($walkIn->joined_at->toDateString())->toBe(now()->toDateString());

    $walkInAttendance = EventAttendance::withoutGlobalScope(CellScope::class)
        ->where('event_id', $activeEvent->id)
        ->where('user_id', $walkIn->id)
        ->firstOrFail();
    expect($walkInAttendance->status)->toBe('present');

    // 3. Verify Shepherd Radar rules on /attendance:
    // - Strictly excludes `Vital` from all 4 cards
    // - Excludes Participants joined < 14 days ago (`Bella Anastasia`, `Yosua Pranata`, `Walk-In Guest Today`)
    //   from `participant_bottom_5`
    // - Includes Participants joined >= 14 days ago (`Andrew Halim`, etc.) in `participant_bottom_5`
    $this->actingAs($hospitalityUser)
        ->get('/attendance?period=90d')
        ->assertOk()
        ->assertInertia(function ($page): void {
            $page->component('Attendance/Index', false);

            $radar = $page->toArray()['props']['shepherdRadar'];

            foreach (['part_top_5', 'part_bottom_5', 'participant_top_5', 'participant_bottom_5'] as $cardKey) {
                $tiers = collect($radar[$cardKey])->pluck('tier')->all();
                expect($tiers)->not->toContain('vital');
            }

            $bottomParticipants = collect($radar['participant_bottom_5']);
            $bottomParticipantNames = $bottomParticipants->pluck('name')->all();

            // Brand-new < 14 day guests must NEVER appear in Participant Bottom 5
            expect($bottomParticipantNames)->not->toContain('Bella Anastasia')
                ->and($bottomParticipantNames)->not->toContain('Yosua Pranata')
                ->and($bottomParticipantNames)->not->toContain('Walk-In Guest Today');

            // Older Participant (>= 14 days) IS eligible for Bottom 5
            expect($bottomParticipantNames)->toContain('Andrew Halim');
            expect($bottomParticipants->every(fn (array $item): bool => $item['is_within_grace_period'] === false))->toBeTrue();
        });
});
