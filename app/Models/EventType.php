<?php

declare(strict_types=1);

/**
 * Purpose: Dynamic, cell-scoped Event Type catalog (`event_types` table).
 * Domain Context: Replaces the static `EventType` PHP Enum so `Brain` and `Hands & Feet`
 *                 can create custom event types and soft-disable (`is_active = false`) unused
 *                 ones without breaking historical events.
 * Key Dependencies: `BelongsToCell`, `Event`.
 */

namespace App\Models;

use App\Models\Concerns\BelongsToCell;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventType extends Model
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
        'name',
        'is_active',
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
            'is_active' => 'boolean',
        ];
    }

    /**
     * Scope query to active event types only.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Events categorized under this event type.
     *
     * @return HasMany<Event, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(Event::class, 'event_type_id');
    }
}
