<?php

declare(strict_types=1);

/**
 * Purpose: Pest PHP Feature Tests for Phase 1 Anonymous Feedback, 4-Digit PIN Gate & Leader Analytics.
 * Domain Context: Verifies guest PIN verification, 100% anonymous feedback submission,
 *                 Vital dashboard/feedback-data access, PIN regeneration/expiration, triage toggle,
 *                 and soft multi-tenancy isolation.
 * Key Dependencies: `DatabaseSeeder`, `GuestFeedbackController`, `FeedbackDashboardController`.
 */

use App\Enums\EventStatus;
use App\Enums\FeedbackCategory;
use App\Enums\UserTier;
use App\Enums\VitalOrgan;
use App\Models\Cell;
use App\Models\Event;
use App\Models\EventType;
use App\Models\Feedback;
use App\Models\PrayerCareFollowUp;
use App\Models\Scopes\CellScope;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    CellScope::setCurrentCellId(null);
    Storage::fake('public');
});

it('redirects guests at / to /login, Part users to /events, and Vital leaders to /dashboard', function (): void {
    $this->seed(DatabaseSeeder::class);

    $this->get('/')->assertRedirect(route('login'));

    $partMember = User::query()->where('email', 'daniel.part@fcrnd.local')->firstOrFail();
    $this->actingAs($partMember)->get('/')->assertRedirect(route('events.index'));

    $leader = User::query()->where('email', 'brain@fcrnd.local')->firstOrFail();
    $this->actingAs($leader)->get('/')->assertRedirect(route('dashboard'));
});

it('verifies a valid 4-digit PIN and rejects wrong or expired PINs on /feedback', function (): void {
    $this->seed(DatabaseSeeder::class);

    // 1. Valid active PIN (2408 from seeder, valid for 24h)
    $validVerify = $this->post('/feedback/verify-pin', [
        'pin' => '2408',
    ]);
    $validVerify->assertRedirect(route('feedback.index', ['pin' => '2408']));

    $this->get('/feedback?pin=2408')->assertOk();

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

    expect(PrayerCareFollowUp::withoutGlobalScope(CellScope::class)->count())->toBe($initialFollowUpsCount);

    // Case B: Feedback WITH needs_prayer_care = false (strips contact fields)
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

it('allows Vital leaders to regenerate/expire 4-digit PINs and toggle is_reviewed triage', function (): void {
    $this->seed(DatabaseSeeder::class);

    $itLeader = User::query()->where('email', 'it@fcrnd.local')->firstOrFail();
    $activeEvent = Event::withoutGlobalScope(CellScope::class)
        ->where('feedback_pin', '2408')
        ->firstOrFail();

    $this->actingAs($itLeader)->get('/dashboard')->assertOk();
    $this->actingAs($itLeader)->get('/feedback-data?review_status=unreviewed')->assertOk();

    // Regenerate 4-digit PIN on the event
    $this->actingAs($itLeader)
        ->from("/events/{$activeEvent->id}?tab=feedback")
        ->post("/dashboard/events/{$activeEvent->id}/regenerate-pin")
        ->assertRedirect("/events/{$activeEvent->id}?tab=feedback");

    $activeEvent->refresh();
    expect($activeEvent->feedback_pin)->toMatch('/^\d{4}$/')
        ->and($activeEvent->isPinActive())->toBeTrue();

    // Toggle `is_reviewed` triage status on a feedback item
    $feedback = Feedback::withoutGlobalScope(CellScope::class)
        ->where('cell_id', $itLeader->cell_id)
        ->where('is_reviewed', false)
        ->firstOrFail();

    $this->actingAs($itLeader)
        ->from('/feedback-data')
        ->patch("/dashboard/feedbacks/{$feedback->id}/toggle-review")
        ->assertRedirect('/feedback-data');

    expect($feedback->fresh()->is_reviewed)->toBeTrue();

    // Expire PIN manually
    $this->actingAs($itLeader)
        ->from("/events/{$activeEvent->id}?tab=feedback")
        ->post("/dashboard/events/{$activeEvent->id}/expire-pin")
        ->assertRedirect("/events/{$activeEvent->id}?tab=feedback");

    expect($activeEvent->fresh()->isPinActive())->toBeFalse();
});

it('enforces Soft Multi-Tenancy (cell_id) isolation on dashboard event PIN regeneration and feedback triage', function (): void {
    $this->seed(DatabaseSeeder::class);

    $cellB = Cell::query()->create([
        'name' => 'FC Harvest',
        'slug' => 'fc-harvest',
        'is_active' => true,
    ]);

    $otherType = EventType::withoutGlobalScope(CellScope::class)->create([
        'cell_id' => $cellB->id,
        'name' => 'Regular',
        'is_active' => true,
    ]);

    $otherCellEvent = Event::withoutGlobalScope(CellScope::class)->create([
        'cell_id' => $cellB->id,
        'title' => 'FC Harvest Session',
        'event_type_id' => $otherType->id,
        'status' => EventStatus::Published,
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

    $fcRndLeader = User::query()->where('email', 'brain@fcrnd.local')->firstOrFail();

    $this->actingAs($fcRndLeader)
        ->patch("/dashboard/feedbacks/{$otherCellFeedback->id}/toggle-review")
        ->assertNotFound();

    $this->actingAs($fcRndLeader)
        ->post("/dashboard/events/{$otherCellEvent->id}/regenerate-pin")
        ->assertNotFound();
});

it('renders the /profile page with Vital job descriptions only for Vital members', function (): void {
    $this->seed(DatabaseSeeder::class);

    $this->get('/profile')->assertRedirect(route('login'));

    $cell = Cell::query()->firstOrFail();

    $vitalUser = User::factory()->create([
        'cell_id' => $cell->id,
        'tier' => UserTier::Vital,
        'vital_organ' => VitalOrgan::Brain,
        'is_whitelisted' => true,
        'is_active' => true,
    ]);
    $partUser = User::factory()->create([
        'cell_id' => $cell->id,
        'tier' => UserTier::Part,
        'vital_organ' => null,
        'is_whitelisted' => true,
        'is_active' => true,
    ]);

    $this->actingAs($vitalUser)
        ->get('/profile')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Profile/Index', false)
            ->where('profile.tier', 'vital')
            ->where('vitalJobDescription.title', 'Brain & Heart — Cell Leader')
        );

    $this->actingAs($partUser)
        ->get('/profile')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Profile/Index', false)
            ->where('profile.tier', 'part')
            ->where('vitalJobDescription', null)
        );
});
