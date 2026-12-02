<?php

declare(strict_types=1);

/**
 * Purpose: Represents an FC Member across all 3 Journey of Belonging tiers (`Participant`, `Part`, `Vital`).
 * Domain Context: Models `Participant` (guests/newcomers tracked in attendance without required login),
 *                 `Part` (active cell members), and `Vital` (core servants assigned to one of the
 *                 5 Vital Organs) alongside Whitelist access (`is_whitelisted`) and `joined_at`.
 * Key Dependencies: `Spatie\Permission\Traits\HasRoles`, `App\Enums\UserTier`, `App\Enums\VitalOrgan`.
 */

namespace App\Models;

use App\Enums\UserTier;
use App\Enums\VitalOrgan;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory;
    use HasRoles;
    use Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'cell_id',
        'name',
        'email',
        'google_id',
        'avatar',
        'phone',
        'birth_date',
        'joined_at',
        'tier',
        'vital_organ',
        'is_whitelisted',
        'is_active',
        'email_verified_at',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cell_id' => 'integer',
            'birth_date' => 'date',
            'joined_at' => 'date',
            'tier' => UserTier::class,
            'vital_organ' => VitalOrgan::class,
            'is_whitelisted' => 'boolean',
            'is_active' => 'boolean',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // =========================================================================
    // RELATIONSHIPS & SCOPES
    // =========================================================================

    /**
     * Owning Cell Group (`FC`).
     *
     * @return BelongsTo<Cell, $this>
     */
    public function cell(): BelongsTo
    {
        return $this->belongsTo(Cell::class);
    }

    /**
     * Scope query to a specific cell_id.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForCell(Builder $query, int $cellId): Builder
    {
        return $query->where('cell_id', $cellId);
    }

    /**
     * Event run-sheet segments assigned to this member.
     *
     * @return HasMany<EventRoster, $this>
     */
    public function eventRosters(): HasMany
    {
        return $this->hasMany(EventRoster::class);
    }

    /**
     * Event attendance records for this member.
     *
     * @return HasMany<EventAttendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(EventAttendance::class);
    }

    /**
     * Prayer care follow-ups where this user is the cared-for member.
     *
     * @return HasMany<PrayerCareFollowUp, $this>
     */
    public function prayerCareFollowUps(): HasMany
    {
        return $this->hasMany(PrayerCareFollowUp::class, 'member_id');
    }

    // =========================================================================
    // DOMAIN RBAC & JOURNEY OF BELONGING HELPERS
    // =========================================================================

    /**
     * Synchronizes Spatie Permission roles with the user's `tier` and `vital_organ` attributes.
     */
    public function syncTierAndOrganRoles(): void
    {
        $roles = [$this->tier->spatieRoleName()];

        if ($this->tier === UserTier::Vital && $this->vital_organ !== null) {
            $roles[] = $this->vital_organ->spatieRoleName();
        }

        $this->syncRoles($roles);
    }

    /**
     * Determines whether this user is eligible to sign in via the FC Whitelist.
     */
    public function canAuthenticateViaWhitelist(): bool
    {
        return $this->is_whitelisted
            && $this->is_active
            && ! empty($this->email);
    }

    /**
     * Effective join date (`joined_at` falling back to `created_at`) for attendance eligibility & 14-day grace period.
     */
    public function effectiveJoinedAt(): CarbonInterface
    {
        return $this->joined_at ?? $this->created_at ?? now();
    }

    /**
     * Whether this user belongs to the Vital tier.
     */
    public function isVital(): bool
    {
        return $this->tier === UserTier::Vital;
    }

    /**
     * Whether this user can manage Events, Event Types, and Attendance Check-in (`Brain` & `Hands & Feet`).
     */
    public function canManageEventsAndAttendance(): bool
    {
        return $this->isVital() && in_array($this->vital_organ, [
            VitalOrgan::Brain,
            VitalOrgan::HandsAndFeet,
        ], true);
    }

    /**
     * Whether this user can manage Member Directory (`/members`: `Brain`, `Hands & Feet`, `Nervous System`).
     */
    public function canManageMembers(): bool
    {
        return $this->isVital() && in_array($this->vital_organ, [
            VitalOrgan::Brain,
            VitalOrgan::HandsAndFeet,
            VitalOrgan::NervousSystem,
        ], true);
    }
}
