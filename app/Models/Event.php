<?php

declare(strict_types=1);

/**
 * Purpose: Represents an FC Cell Event or Gathering in the Unified Event Hub.
 * Domain Context: Stewarded by Brain (Leader) & Hands & Feet (Hospitality Team) with read/feedback
 *                 access for other Vital organs and read-only published/completed view for Part.
 *                 Connects dynamic `EventType`, `EventPhoto` gallery (max 4), `EventAttendance`,
 *                 90-minute run sheet (`EventRoster`), and 4-digit PIN anonymous `Feedback`.
 * Key Dependencies: `BelongsToCell`, `EventType`, `EventPhoto`, `EventStatus`, `EventAttendance`.
 */

namespace App\Models;

use App\Enums\EventStatus;
use App\Models\Concerns\BelongsToCell;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Event extends Model
{
    use BelongsToCell;
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'cell_id',
        'title',
        'event_type_id',
        'status',
        'scheduled_at',
        'duration_minutes',
        'location',
        'description',
        'poster_path',
        'gdrive_archive_url',
        'feedback_pin',
        'pin_expires_at',
        'notes',
        'created_by',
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
            'event_type_id' => 'integer',
            'status' => EventStatus::class,
            'scheduled_at' => 'datetime',
            'duration_minutes' => 'integer',
            'pin_expires_at' => 'datetime',
            'created_by' => 'integer',
        ];
    }

    /**
     * Determine whether this event's 4-digit feedback PIN is currently active and unexpired.
     */
    public function isPinActive(): bool
    {
        return ! empty($this->feedback_pin)
            && $this->pin_expires_at !== null
            && $this->pin_expires_at->isFuture()
            && $this->status->acceptsFeedback();
    }

    /**
     * Resolve public URL for the uploaded poster, if any.
     */
    public function posterUrl(): ?string
    {
        if (empty($this->poster_path)) {
            return null;
        }

        return Storage::disk('public')->url($this->poster_path);
    }

    /**
     * Dynamic event type label with safe fallback.
     */
    public function eventTypeName(): string
    {
        return $this->eventType?->name ?? 'Regular';
    }

    // =========================================================================
    // DOMAIN RELATIONSHIPS
    // =========================================================================

    /**
     * Dynamic event type category.
     *
     * @return BelongsTo<EventType, $this>
     */
    public function eventType(): BelongsTo
    {
        return $this->belongsTo(EventType::class, 'event_type_id');
    }

    /**
     * Highlight gallery photos (maximum 4 per event).
     *
     * @return HasMany<EventPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(EventPhoto::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * The Vital member who created this event.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * 100% anonymous feedback entries submitted for this event.
     *
     * @return HasMany<Feedback, $this>
     */
    public function feedbacks(): HasMany
    {
        return $this->hasMany(Feedback::class);
    }

    /**
     * Ordered 90-minute run sheet segments and servant assignments.
     *
     * @return HasMany<EventRoster, $this>
     */
    public function rosters(): HasMany
    {
        return $this->hasMany(EventRoster::class)->orderBy('sort_order');
    }

    /**
     * Member attendance records for this event.
     *
     * @return HasMany<EventAttendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(EventAttendance::class);
    }

    /**
     * Financial transactions associated with this event (Phase 2).
     *
     * @return HasMany<Transaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
