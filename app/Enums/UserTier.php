<?php

declare(strict_types=1);

/**
 * Purpose: Defines the 3-tier "Journey of Belonging" membership model for FC members.
 * Domain Context: Every cell member is categorized as `Participant` (Tier 1: guest/newcomer),
 *                 `Part` (Tier 2: active cell member), or `Vital` (Tier 3: core servant assigned
 *                 to one of the 5 Vital Organs).
 * Key Dependencies: Synced with Spatie Permission base roles (`participant`, `part`, `vital`).
 */

namespace App\Enums;

enum UserTier: string
{
    case Participant = 'participant';
    case Part = 'part';
    case Vital = 'vital';

    /**
     * Human-readable display label for UI badges and tables.
     */
    public function label(): string
    {
        return match ($this) {
            self::Participant => 'Participant',
            self::Part => 'Part',
            self::Vital => 'Vital',
        };
    }

    /**
     * Short badge title for compact editorial pills.
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Participant => 'PARTICIPANT',
            self::Part => 'PART',
            self::Vital => 'VITAL',
        };
    }

    /**
     * Explains the spiritual and community expectation of the tier.
     */
    public function description(): string
    {
        return match ($this) {
            self::Participant => 'Tamu atau anggota baru yang hadir dalam acara komsel dan mulai mengenal komunitas.',
            self::Part => 'Anggota komsel yang aktif bertumbuh dan terlibat dalam persekutuan mingguan.',
            self::Vital => 'Pelayan inti yang merawat salah satu dari 5 Vital Organs untuk membangun komunitas.',
        };
    }

    /**
     * Returns the corresponding Spatie role name for RBAC enforcement.
     */
    public function spatieRoleName(): string
    {
        return $this->value;
    }

    /**
     * Calm Editorial Neutral surface hex code.
     */
    public function surfaceHex(): string
    {
        return match ($this) {
            self::Participant => '#F8FAFC',
            self::Part => '#F1F5F9',
            self::Vital => '#EEF2FF',
        };
    }
}
