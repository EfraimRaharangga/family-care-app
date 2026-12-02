<?php

declare(strict_types=1);

/**
 * Purpose: Validates quick-adding a walk-in `Participant` guest directly inside Event Attendance Tab 2.
 * Domain Context: Restricted strictly to `Brain` and `Hands & Feet`. Automatically sets
 *                 `tier = participant`, `joined_at = today`, `is_whitelisted = false`, and marks present.
 */

namespace App\Http\Requests\Events;

use Illuminate\Foundation\Http\FormRequest;

class QuickAddParticipantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canManageEventsAndAttendance() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['nullable', 'string', 'max:32'],
            'mark_present' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama tamu baru wajib diisi.',
            'name.min' => 'Nama tamu minimal terdiri dari 2 karakter.',
        ];
    }
}
