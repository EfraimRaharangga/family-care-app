<?php

declare(strict_types=1);

/**
 * Purpose: Pest PHP Unit Tests for FC Native PHP 8.3+ Domain Enums.
 * Domain Context: Verifies `UserTier` (3 tiers: Participant, Part, Vital), `VitalOrgan`
 *                 (zero emojis, Lucide icon identifiers), `FundType`, `FeedbackCategory`,
 *                 and `EventStatus` (`draft`, `published`, `completed`).
 * Key Dependencies: `App\Enums\*`.
 */

use App\Enums\EventStatus;
use App\Enums\FeedbackCategory;
use App\Enums\FundType;
use App\Enums\UserTier;
use App\Enums\VitalOrgan;

it('defines all 3 Journey of Belonging tiers (Participant, Part, and Vital)', function (): void {
    $cases = UserTier::cases();

    expect($cases)->toHaveCount(3)
        ->and(UserTier::Participant->value)->toBe('participant')
        ->and(UserTier::Part->value)->toBe('part')
        ->and(UserTier::Vital->value)->toBe('vital')
        ->and(UserTier::Participant->spatieRoleName())->toBe('participant')
        ->and(UserTier::Part->spatieRoleName())->toBe('part')
        ->and(UserTier::Vital->spatieRoleName())->toBe('vital')
        ->and(UserTier::Participant->surfaceHex())->toBe('#F8FAFC')
        ->and(UserTier::Part->surfaceHex())->toBe('#F1F5F9')
        ->and(UserTier::Vital->surfaceHex())->toBe('#EEF2FF');
});

it('defines all 5 Vital Organs with Lucide icon identifiers (zero emojis), team names, and Spatie role mappings', function (): void {
    $organs = VitalOrgan::cases();

    expect($organs)->toHaveCount(5)
        ->and(VitalOrgan::Brain->iconName())->toBe('brain')
        ->and(VitalOrgan::Brain->teamName())->toBe('Leader')
        ->and(VitalOrgan::Brain->spatieRoleName())->toBe('vital:brain')
        ->and(VitalOrgan::Lungs->iconName())->toBe('wind')
        ->and(VitalOrgan::Lungs->teamName())->toBe('Event Team')
        ->and(VitalOrgan::HandsAndFeet->iconName())->toBe('hand-heart')
        ->and(VitalOrgan::HandsAndFeet->teamName())->toBe('Hospitality Team')
        ->and(VitalOrgan::VascularSystem->iconName())->toBe('heart-pulse')
        ->and(VitalOrgan::VascularSystem->teamName())->toBe('Treasurer')
        ->and(VitalOrgan::NervousSystem->iconName())->toBe('zap')
        ->and(VitalOrgan::NervousSystem->teamName())->toBe('IT Team');

    expect(method_exists(VitalOrgan::class, 'emoji'))->toBeFalse();

    foreach ($organs as $organ) {
        expect($organ->permissions())->toBeArray()->not->toBeEmpty()
            ->and($organ->surfaceHex())->toStartWith('#')
            ->and($organ->accentHex())->toStartWith('#');
    }
});

it('defines the 3 virtual fund types for FC financial stewardship', function (): void {
    expect(FundType::cases())->toHaveCount(3)
        ->and(FundType::Routine->label())->toBe('Kas Rutin')
        ->and(FundType::Diaconia->label())->toBe('Dana Diakonia & Kado')
        ->and(FundType::SpecialEvent->label())->toBe('Dana Acara Khusus');
});

it('defines the 3 EventStatus lifecycle stages and 4 FeedbackCategory cases', function (): void {
    expect(EventStatus::cases())->toHaveCount(3)
        ->and(EventStatus::Draft->acceptsFeedback())->toBeFalse()
        ->and(EventStatus::Draft->isVisibleToPart())->toBeFalse()
        ->and(EventStatus::Published->acceptsFeedback())->toBeTrue()
        ->and(EventStatus::Published->isVisibleToPart())->toBeTrue()
        ->and(EventStatus::Completed->acceptsFeedback())->toBeTrue()
        ->and(EventStatus::Completed->isVisibleToPart())->toBeTrue();

    expect(FeedbackCategory::cases())->toHaveCount(4)
        ->and(FeedbackCategory::Materi->label())->toBe('Materi')
        ->and(FeedbackCategory::Hospitality->label())->toBe('Hospitality / Suasana')
        ->and(FeedbackCategory::AcaraGames->label())->toBe('Acara & Games')
        ->and(FeedbackCategory::Lainnya->label())->toBe('Lainnya');
});
