<?php

declare(strict_types=1);

/**
 * Purpose: Pest PHP Feature Tests for Phase 0 & Production Hardening Architecture.
 * Domain Context: Verifies production-clean `DatabaseSeeder` bootstrap (zero fake events/feedbacks/tx),
 *                 `DemoSeeder` fixtures, Enum casting, `cell_id` tenant scoping, Spatie RBAC,
 *                 100% technical anonymity on `feedbacks`, `SoftDeletes` + `LogsActivity` on
 *                 `transactions`, disabled public `/register` (`404`), and `/design-system` removal (`404`).
 * Key Dependencies: `DatabaseSeeder`, `DemoSeeder`, `LedgerBalanceService`, `GenerateEventPinAction`.
 */

use App\Actions\GenerateEventPinAction;
use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Enums\FundType;
use App\Enums\UserTier;
use App\Enums\VitalOrgan;
use App\Models\Cell;
use App\Models\Event;
use App\Models\Feedback;
use App\Models\FinanceFund;
use App\Models\Scopes\CellScope;
use App\Models\Transaction;
use App\Models\User;
use App\Services\LedgerBalanceService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Schema;
use Spatie\Activitylog\Models\Activity;

beforeEach(function (): void {
    CellScope::setCurrentCellId(null);
});

it('bootstraps a production-clean database via DatabaseSeeder with zero demo events, feedbacks, or transactions', function (): void {
    $this->seed(DatabaseSeeder::class);

    $cell = Cell::query()->where('slug', 'fc-rnd')->first();
    expect($cell)->not->toBeNull()
        ->and($cell->name)->toBe('FC');

    // Only the initial whitelisted Brain/Admin account is seeded in production
    $users = User::query()->forCell($cell->id)->get();
    expect($users)->toHaveCount(1);

    $admin = $users->firstOrFail();
    expect($admin->tier)->toBe(UserTier::Vital)
        ->and($admin->vital_organ)->toBe(VitalOrgan::Brain)
        ->and($admin->is_whitelisted)->toBeTrue()
        ->and($admin->hasRole('vital'))->toBeTrue()
        ->and($admin->hasRole('vital:brain'))->toBeTrue();

    // All 3 virtual funds exist at Rp 0.00 starting balance with zero dummy transactions
    $funds = FinanceFund::query()->forCell($cell->id)->get();
    expect($funds)->toHaveCount(3)
        ->and($funds->pluck('type')->all())->toContain(
            FundType::Routine,
            FundType::Diaconia,
            FundType::SpecialEvent
        );

    foreach ($funds as $fund) {
        expect((float) $fund->cached_balance)->toBe(0.0);
    }

    expect(Transaction::withoutGlobalScope(CellScope::class)->count())->toBe(0)
        ->and(Event::withoutGlobalScope(CellScope::class)->count())->toBe(0)
        ->and(Feedback::withoutGlobalScope(CellScope::class)->count())->toBe(0);
});

it('disables public self-registration (/register returns 404) to enforce strict member whitelist', function (): void {
    $this->get('/register')->assertNotFound();
    $this->post('/register', [
        'name' => 'Unauthorized Visitor',
        'email' => 'visitor@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertNotFound();
});

it('enforces Soft Multi-Tenancy (cell_id) isolation via CellScope', function (): void {
    $cellA = Cell::query()->create([
        'name' => 'FC',
        'slug' => 'fc-rnd',
        'is_active' => true,
    ]);

    $cellB = Cell::query()->create([
        'name' => 'FC Harvest',
        'slug' => 'fc-harvest',
        'is_active' => true,
    ]);

    CellScope::setCurrentCellId($cellA->id);
    FinanceFund::query()->create([
        'name' => 'Kas Rutin A',
        'slug' => 'kas-rutin',
        'type' => FundType::Routine,
        'cached_balance' => 500000,
    ]);

    CellScope::setCurrentCellId($cellB->id);
    FinanceFund::query()->create([
        'name' => 'Kas Rutin B',
        'slug' => 'kas-rutin',
        'type' => FundType::Routine,
        'cached_balance' => 900000,
    ]);

    // When scoped to Cell A, only Cell A records are visible
    CellScope::setCurrentCellId($cellA->id);
    expect(FinanceFund::query()->count())->toBe(1)
        ->and(FinanceFund::query()->firstOrFail()->name)->toBe('Kas Rutin A');
});

it('guarantees 100% technical anonymity on the feedbacks table with zero user_id or IP columns', function (): void {
    expect(Schema::hasTable('feedbacks'))->toBeTrue()
        ->and(Schema::hasColumn('feedbacks', 'user_id'))->toBeFalse()
        ->and(Schema::hasColumn('feedbacks', 'ip_address'))->toBeFalse()
        ->and(Schema::hasColumn('feedbacks', 'user_agent'))->toBeFalse()
        ->and(Schema::hasColumn('feedbacks', 'fingerprint'))->toBeFalse();
});

it('enforces SoftDeletes and Spatie Activitylog audit trails on financial transactions', function (): void {
    $this->seed(DemoSeeder::class);

    $cell = Cell::query()->where('slug', 'fc-rnd')->firstOrFail();
    $treasurer = User::query()->where('email', 'treasurer@fcrnd.local')->firstOrFail();
    $fund = FinanceFund::query()->forCell($cell->id)->where('slug', 'kas-rutin')->firstOrFail();

    $ledgerService = app(LedgerBalanceService::class);
    $initialBalance = (float) $fund->cached_balance;

    $tx = $ledgerService->recordTransaction([
        'cell_id' => $cell->id,
        'finance_fund_id' => $fund->id,
        'recorded_by' => $treasurer->id,
        'direction' => 'in',
        'amount' => 250000.00,
        'category' => 'Special Offering',
        'description' => 'Persembahan Syukur Anggota',
        'transaction_date' => now()->toDateString(),
        'reference_note' => 'TEST-AUDIT-01',
    ]);

    $fund->refresh();
    expect((float) $fund->cached_balance)->toBe($initialBalance + 250000.00);

    // Voiding soft-deletes the transaction (never hard-deleted) and recalculates cached_balance
    $ledgerService->voidTransaction($tx);

    $fund->refresh();
    expect((float) $fund->cached_balance)->toBe($initialBalance)
        ->and(Transaction::withTrashed()->find($tx->id))->not->toBeNull()
        ->and(Transaction::withTrashed()->find($tx->id)?->trashed())->toBeTrue()
        ->and(Activity::query()->where('subject_type', Transaction::class)->where('subject_id', $tx->id)->count())
        ->toBeGreaterThanOrEqual(2);
});

it('blocks non-whitelisted users from logging in', function (): void {
    $cell = Cell::query()->create([
        'name' => 'FC',
        'slug' => 'fc-rnd',
        'is_active' => true,
    ]);

    $blockedUser = User::factory()->inCell($cell)->create([
        'email' => 'unwhitelisted@fcrnd.local',
        'is_whitelisted' => false,
    ]);

    $response = $this->post('/login', [
        'email' => $blockedUser->email,
        'password' => 'password',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('removes the Phase 0 showcase route (/design-system returns 404) and generates 4-digit numeric PINs', function (): void {
    $this->seed(DemoSeeder::class);

    $pinAction = app(GenerateEventPinAction::class);
    $pin = $pinAction->execute();
    expect($pin)->toHaveLength(4)
        ->and($pin)->toMatch('/^\d{4}$/');

    $showcaseResponse = $this->get('/design-system');
    $showcaseResponse->assertNotFound();

    $event = Event::query()->firstOrFail();
    expect($event->type)->toBeInstanceOf(EventType::class)
        ->and($event->status)->toBeIn([EventStatus::Completed, EventStatus::Ongoing, EventStatus::Upcoming]);
});
