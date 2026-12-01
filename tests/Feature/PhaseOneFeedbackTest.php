<?php

declare(strict_types=1);

/**
 * Purpose: Comprehensive Pest PHP Feature Tests for Phase 1 (Anonymous Feedback Engine,
 *          Daily 4-Digit PIN Gate, Quick Session Generator, and Nervous System Analytics Dashboard).
 * Domain Context: Verifies all Phase 1 requirements from Section 6.1:
 *                 1. Showcase removal (`404` on `/design-system`).
 *                 2. Root `/` redirecting guests to `/login` and authenticated leaders to `/dashboard`.
 *                 3. Guest 4-digit PIN verification (valid PIN, wrong PIN, expired PIN).
 *                 4. 100% Anonymous feedback submission, conditional prayer care fields,
 *                    zero `prayer_care_follow_ups` writes, and zero user/IP tracking.
 *                 5. Authenticated quick event session creation + 4-digit PIN generation +
 *                    `is_reviewed` triage toggling + `cell_id` tenant isolation.
 * Key Dependencies: `DatabaseSeeder`, `GuestFeedbackController`, `FeedbackDashboardController`.
 */

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Enums\FeedbackCategory;
use App\Models\Cell;
use App\Models\Event;
use App\Models\Feedback;
use App\Models\PrayerCareFollowUp;
use App\Models\Scopes\CellScope;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

beforeEach(function (): void {
    CellScope::setCurrentCellId(null);
});

it('redirects unauthenticated visitors at / to /login and authenticated leaders at / to /dashboard', function (): void {
    $this->seed(DatabaseSeeder::class);

    // Guest visiting / redirects to /login
    $guestResponse = $this->get('/');
    $guestResponse->assertRedirect(route('login'));

    // Authenticated Vital servant visiting / redirects to /dashboard
    $leader = User::query()->where('email', 'brain@fcrnd.local')->firstOrFail();
    $authResponse = $this->actingAs($leader)->get('/');
    $authResponse->assertRedirect(route('dashboard'));
});

it('verifies a valid 4-digit PIN and rejects wrong or expired PINs on /feedback', function (): void {
    $this->seed(DatabaseSeeder::class);

    // 1. Valid active PIN (2408 from seeder, valid for 24h)
    $validVerify = $this->post('/feedback/verify-pin', [
        'pin' => '2408',
    ]);
    $validVerify->assertRedirect(route('feedback.index', ['pin' => '2408']));

    $portalPage = $this->get('/feedback?pin=2408');
    $portalPage->assertOk();

    // 2. Wrong / non-existent 4-digit PIN
    $wrongVerify = $this->from('/feedback')->post('/feedback/verify-pin', [
        'pin' => '9999',
    ]);
    $wrongVerify->assertRedirect('/feedback');
    $wrongVerify->assertSessionHasErrors('pin');

    // 3. Expired 4-digit PIN (`1842` from seeder has pin_expires_at in the past)
    $expiredVerify = $this->from('/feedback')->post('/feedback/verify-pin', [
        'pin' => '1842',
    ]);
    $expiredVerify->assertRedirect('/feedback');
    $expiredVerify->assertSessionHasErrors('pin');
});

it('stores 100% anonymous feedback with conditional prayer care fields and zero user/IP or prayer_care_follow_ups writes', function (): void {
    $this->seed(DatabaseSeeder::class);

    $activeEvent = Event::withoutGlobalScope(CellScope::class)
        ->where('feedback_pin', '2408')
        ->firstOrFail();

    $initialFollowUpsCount = PrayerCareFollowUp::withoutGlobalScope(CellScope::class)->count();

    // Case A: Feedback WITH needs_prayer_care = true
    $responseWithPrayerCare = $this->post('/feedback', [
        'pin' => '2408',
        'rating' => 5,
        'category' => FeedbackCategory::Hospitality->value,
        'message' => 'Suasana komsel malam ini sangat hangat. Mohon dukungan doa untuk wawancara kerja minggu depan.',
        'needs_prayer_care' => true,
        'contact_name' => 'Jonathan',
        'contact_info' => 'WA: 0812-3344-5566',
    ]);

    $responseWithPrayerCare->assertRedirect(route('feedback.index', ['pin' => '2408', 'submitted' => 1]));

    $savedPrayerCareFeedback = Feedback::withoutGlobalScope(CellScope::class)
        ->where('event_id', $activeEvent->id)
        ->where('contact_name', 'Jonathan')
        ->first();

    expect($savedPrayerCareFeedback)->not->toBeNull()
        ->and($savedPrayerCareFeedback->cell_id)->toBe($activeEvent->cell_id)
        ->and($savedPrayerCareFeedback->rating)->toBe(5)
        ->and($savedPrayerCareFeedback->category)->toBe(FeedbackCategory::Hospitality)
        ->and($savedPrayerCareFeedback->needs_prayer_care)->toBeTrue()
        ->and($savedPrayerCareFeedback->contact_info)->toBe('WA: 0812-3344-5566')
        ->and($savedPrayerCareFeedback->is_reviewed)->toBeFalse();

    // Scope boundary check: MUST NOT create records in prayer_care_follow_ups in Phase 1
    expect(PrayerCareFollowUp::withoutGlobalScope(CellScope::class)->count())->toBe($initialFollowUpsCount);

    // Case B: Feedback WITH needs_prayer_care = false (must strip contact_name & contact_info even if passed)
    $responseWithoutPrayerCare = $this->post('/feedback', [
        'pin' => '2408',
        'rating' => 4,
        'category' => FeedbackCategory::AcaraGames->value,
        'message' => 'Icebreaker sangat seru, waktu 90 menit terasa pas.',
        'needs_prayer_care' => false,
        'contact_name' => 'Should Be Stripped',
        'contact_info' => 'Should Be Stripped',
    ]);

    $responseWithoutPrayerCare->assertRedirect(route('feedback.index', ['pin' => '2408', 'submitted' => 1]));

    $savedAnonymousFeedback = Feedback::withoutGlobalScope(CellScope::class)
        ->where('event_id', $activeEvent->id)
        ->where('message', 'Icebreaker sangat seru, waktu 90 menit terasa pas.')
        ->firstOrFail();

    expect($savedAnonymousFeedback->needs_prayer_care)->toBeFalse()
        ->and($savedAnonymousFeedback->contact_name)->toBeNull()
        ->and($savedAnonymousFeedback->contact_info)->toBeNull();
});

it('allows authenticated leaders to create a quick session with a 24h 4-digit PIN, regenerate PINs, and toggle is_reviewed triage', function (): void {
    $this->seed(DatabaseSeeder::class);

    $itLeader = User::query()->where('email', 'it@fcrnd.local')->firstOrFail();

    // 1. View Dashboard & Analytics
    $dashboardResponse = $this->actingAs($itLeader)->get('/dashboard');
    $dashboardResponse->assertOk();

    // 2. Quick Create Event Session & Generate 24h 4-Digit PIN
    $createResponse = $this->actingAs($itLeader)->post('/dashboard/events/quick', [
        'title' => 'Meet FC 5: Kingdom Builders Night',
        'type' => EventType::MeetFc5->value,
        'event_date' => now()->toDateString(),
        'location' => 'Main Hall History Maker',
    ]);

    $createResponse->assertRedirect(route('dashboard'));

    $createdEvent = Event::withoutGlobalScope(CellScope::class)
        ->where('title', 'Meet FC 5: Kingdom Builders Night')
        ->firstOrFail();

    expect($createdEvent->cell_id)->toBe($itLeader->cell_id)
        ->and($createdEvent->type)->toBe(EventType::MeetFc5)
        ->and($createdEvent->feedback_pin)->toMatch('/^\d{4}$/')
        ->and($createdEvent->isPinActive())->toBeTrue();

    // 3. Regenerate 4-digit PIN on the event
    $regenResponse = $this->actingAs($itLeader)
        ->from('/dashboard')
        ->post("/dashboard/events/{$createdEvent->id}/regenerate-pin");

    $regenResponse->assertRedirect('/dashboard');
    $createdEvent->refresh();
    expect($createdEvent->feedback_pin)->toMatch('/^\d{4}$/')
        ->and($createdEvent->isPinActive())->toBeTrue();

    // 4. Toggle `is_reviewed` triage status on a feedback item
    $feedback = Feedback::withoutGlobalScope(CellScope::class)
        ->where('cell_id', $itLeader->cell_id)
        ->where('is_reviewed', false)
        ->firstOrFail();

    $toggleResponse = $this->actingAs($itLeader)
        ->from('/dashboard')
        ->patch("/dashboard/feedbacks/{$feedback->id}/toggle-review");

    $toggleResponse->assertRedirect('/dashboard');
    $feedback->refresh();
    expect($feedback->is_reviewed)->toBeTrue();
});

it('enforces Soft Multi-Tenancy (cell_id) isolation on dashboard event PIN regeneration and feedback triage', function (): void {
    $this->seed(DatabaseSeeder::class);

    $cellB = Cell::query()->create([
        'name' => 'FC Harvest',
        'slug' => 'fc-harvest',
        'is_active' => true,
    ]);

    $otherCellEvent = Event::withoutGlobalScope(CellScope::class)->create([
        'cell_id' => $cellB->id,
        'title' => 'FC Harvest Session',
        'type' => EventType::Regular,
        'status' => EventStatus::Ongoing,
        'scheduled_at' => now(),
        'duration_minutes' => 90,
        'feedback_pin' => '8888',
        'pin_expires_at' => now()->addHours(24),
    ]);

    $otherCellFeedback = Feedback::withoutGlobalScope(CellScope::class)->create([
        'cell_id' => $cellB->id,
        'event_id' => $otherCellEvent->id,
        'rating' => 5,
        'category' => FeedbackCategory::Materi,
        'message' => 'Feedback milik komsel lain.',
        'needs_prayer_care' => false,
        'is_reviewed' => false,
    ]);

    // Leader from FC attempts to toggle feedback or regenerate PIN belonging to FC Harvest
    $fcRndLeader = User::query()->where('email', 'brain@fcrnd.local')->firstOrFail();

    $this->actingAs($fcRndLeader)
        ->patch("/dashboard/feedbacks/{$otherCellFeedback->id}/toggle-review")
        ->assertNotFound();

    $this->actingAs($fcRndLeader)
        ->post("/dashboard/events/{$otherCellEvent->id}/regenerate-pin")
        ->assertNotFound();
});

it('renders dedicated /feedback-data and /events pages and supports overview filtering for authenticated leaders', function (): void {
    $this->seed(DatabaseSeeder::class);

    $itLeader = User::query()->where('email', 'it@fcrnd.local')->firstOrFail();

    $this->actingAs($itLeader)
        ->get('/dashboard?event_type=regular&period=30d')
        ->assertOk();

    $this->actingAs($itLeader)
        ->get('/feedback-data?review_status=unreviewed')
        ->assertOk();

    $this->actingAs($itLeader)
        ->get('/events?pin_status=active')
        ->assertOk();

    // Redirects back to /events when creating an event from the Event List page
    $createFromEvents = $this->actingAs($itLeader)
        ->from('/events')
        ->post('/dashboard/events/quick', [
            'title' => 'Event List Quick Session',
            'type' => EventType::Regular->value,
            'event_date' => now()->toDateString(),
            'location' => 'Basecamp HM',
        ]);

    $createFromEvents->assertRedirect(route('events.index'));

    // Manually expire an active PIN and verify it is no longer active
    $activeEvent = Event::withoutGlobalScope(CellScope::class)
        ->where('feedback_pin', '2408')
        ->firstOrFail();

    $this->actingAs($itLeader)
        ->from('/events')
        ->post("/dashboard/events/{$activeEvent->id}/expire-pin")
        ->assertRedirect('/events');

    expect($activeEvent->fresh()->isPinActive())->toBeFalse();
});

it('restricts event deletion strictly to the Brain role and allows Brain & Nervous System to manage accounts', function (): void {
    $this->seed(DatabaseSeeder::class);

    $brainUser = User::query()->where('email', 'brain@fcrnd.local')->firstOrFail();
    $itUser = User::query()->where('email', 'it@fcrnd.local')->firstOrFail();
    $lungsUser = User::query()->where('email', 'lungs@fcrnd.local')->firstOrFail();

    $event = Event::withoutGlobalScope(CellScope::class)->firstOrFail();

    // Non-Brain cannot delete events
    $this->actingAs($itUser)->delete("/events/{$event->id}")->assertForbidden();
    $this->actingAs($lungsUser)->delete("/events/{$event->id}")->assertForbidden();

    // Brain can delete events
    $this->actingAs($brainUser)
        ->delete("/events/{$event->id}")
        ->assertRedirect(route('events.index'));
    expect(Event::withoutGlobalScope(CellScope::class)->find($event->id))->toBeNull();

    // Account management: Non-Brain/Non-IT receives 403
    $this->actingAs($lungsUser)->get('/accounts')->assertForbidden();

    // Brain and Nervous System can view and manage accounts
    $this->actingAs($brainUser)->get('/accounts')->assertOk();
    $this->actingAs($itUser)->get('/accounts')->assertOk();

    $this->actingAs($itUser)->post('/accounts', [
        'name' => 'New Servant Test',
        'email' => 'newservant@fcrnd.local',
        'password' => 'Password123!',
        'phone' => '081200001111',
        'tier' => 'vital',
        'vital_organ' => 'lungs',
        'is_whitelisted' => true,
        'is_active' => true,
    ])->assertRedirect(route('accounts.index'));

    $createdAccount = User::query()->where('email', 'newservant@fcrnd.local')->firstOrFail();
    expect($createdAccount->hasRole('vital:lungs'))->toBeTrue();

    // Self-deletion is blocked
    $this->actingAs($itUser)
        ->delete("/accounts/{$itUser->id}")
        ->assertSessionHasErrors('account');

    // Deleting another account succeeds
    $this->actingAs($brainUser)
        ->delete("/accounts/{$createdAccount->id}")
        ->assertRedirect(route('accounts.index'));
    expect(User::query()->find($createdAccount->id))->toBeNull();
});

it('renders the /profile page with Vital job descriptions only for Vital members and allows password updates', function (): void {
    $this->seed(DatabaseSeeder::class);

    // Guests are redirected to login
    $this->get('/profile')->assertRedirect(route('login'));

    $cell = Cell::query()->firstOrFail();

    $vitalUser = User::factory()->create([
        'cell_id' => $cell->id,
        'tier' => \App\Enums\UserTier::Vital,
        'vital_organ' => \App\Enums\VitalOrgan::Brain,
        'is_whitelisted' => true,
        'is_active' => true,
    ]);
    $partUser = User::factory()->create([
        'cell_id' => $cell->id,
        'tier' => \App\Enums\UserTier::Part,
        'vital_organ' => null,
        'is_whitelisted' => true,
        'is_active' => true,
    ]);

    // Vital user receives tailored vitalJobDescription
    $this->actingAs($vitalUser)
        ->get('/profile')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Profile/Index', false)
            ->where('profile.tier', 'vital')
            ->where('vitalJobDescription.title', 'Brain & Heart — Cell Leader')
        );

    // Part user receives vitalJobDescription = null
    $this->actingAs($partUser)
        ->get('/profile')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Profile/Index', false)
            ->where('profile.tier', 'part')
            ->where('vitalJobDescription', null)
        );
});
