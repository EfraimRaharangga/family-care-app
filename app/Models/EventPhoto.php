<?php

declare(strict_types=1);

/**
 * Purpose: Stores up to 4 compressed (<300KB) highlight gallery photos per Event.
 * Domain Context: Rendered on Event Detail Tab 1 when `status === 'completed'` and managed
 *                 in Tab 4 by `Brain` and `Hands & Feet`.
 * Key Dependencies: `BelongsToCell`, `Event`.
 */

namespace App\Models;

use App\Models\Concerns\BelongsToCell;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class EventPhoto extends Model
{
    use BelongsToCell;
    use HasFactory;

    public const int MAX_PHOTOS_PER_EVENT = 4;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'cell_id',
        'event_id',
        'photo_path',
        'caption',
        'sort_order',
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
            'event_id' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Public URL for the compressed highlight photo.
     */
    public function photoUrl(): string
    {
        return Storage::disk('public')->url($this->photo_path);
    }

    /**
     * Owning event.
     *
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
