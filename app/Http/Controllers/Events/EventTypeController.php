<?php

declare(strict_types=1);

/**
 * Purpose: Manages dynamic, cell-scoped Event Types (`event_types` table).
 * Domain Context: Restricted strictly to `Brain` and `Hands & Feet`. Supports creating new
 *                 event types and soft-disabling (`is_active = false`) unused types without
 *                 breaking historical events.
 * Key Dependencies: `StoreEventTypeRequest`, `UpdateEventTypeRequest`, `EventType`.
 */

namespace App\Http\Controllers\Events;

use App\Http\Controllers\Controller;
use App\Http\Requests\Events\StoreEventTypeRequest;
use App\Http\Requests\Events\UpdateEventTypeRequest;
use App\Models\EventType;
use Illuminate\Http\RedirectResponse;

class EventTypeController extends Controller
{
    /**
     * Store a new dynamic event type for the active cell.
     */
    public function store(StoreEventTypeRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $eventType = EventType::query()->create([
            'cell_id' => $user?->cell_id,
            'name' => trim((string) $validated['name']),
            'is_active' => true,
        ]);

        return redirect()
            ->back()
            ->with('status', "Jenis acara \"{$eventType->name}\" berhasil ditambahkan.");
    }

    /**
     * Update an event type's name or soft-disable/reactivate `is_active`.
     */
    public function update(UpdateEventTypeRequest $request, EventType $eventType): RedirectResponse
    {
        $validated = $request->validated();
        $payload = [];

        if (array_key_exists('name', $validated)) {
            $payload['name'] = trim((string) $validated['name']);
        }

        if (array_key_exists('is_active', $validated)) {
            $payload['is_active'] = (bool) $validated['is_active'];
        }

        $eventType->update($payload);

        $statusMsg = array_key_exists('is_active', $payload)
            ? ($eventType->is_active
                ? "Jenis acara \"{$eventType->name}\" diaktifkan kembali."
                : "Jenis acara \"{$eventType->name}\" dinonaktifkan (arsip acara lama tetap terjaga).")
            : "Jenis acara \"{$eventType->name}\" berhasil diperbarui.";

        return redirect()
            ->back()
            ->with('status', $statusMsg);
    }
}
