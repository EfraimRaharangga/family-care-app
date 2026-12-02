<?php

declare(strict_types=1);

/**
 * Purpose: Tracks the 3-stage lifecycle state of an FC event (`draft` -> `published` -> `completed`).
 * Domain Context: Controls visibility for `Part` members (only `published` and `completed`),
 *                 archive highlight gallery display (`completed`), and anonymous feedback PIN acceptance.
 * Key Dependencies: `Event` model, `GenerateEventPinAction`.
 */

namespace App\Enums;

enum EventStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Completed = 'completed';

    /**
     * Human-readable status badge label in Indonesian.
     */
    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Published => 'Dipublikasikan',
            self::Completed => 'Selesai',
        };
    }

    /**
     * Determines whether anonymous feedback submissions via PIN are currently accepted.
     */
    public function acceptsFeedback(): bool
    {
        return in_array($this, [self::Published, self::Completed], true);
    }

    /**
     * Determines whether `Part` tier members are allowed to view this event.
     */
    public function isVisibleToPart(): bool
    {
        return in_array($this, [self::Published, self::Completed], true);
    }
}
