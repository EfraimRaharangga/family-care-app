<?php

declare(strict_types=1);

/**
 * Purpose: Validates updating or soft-disabling (`is_active`) a dynamic Event Type.
 * Domain Context: Restricted strictly to `Brain` and `Hands & Feet`.
 */

namespace App\Http\Requests\Events;

use App\Models\EventType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEventTypeRequest extends FormRequest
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
        $cellId = $this->user()?->cell_id;
        /** @var EventType|null $eventType */
        $eventType = $this->route('eventType');

        return [
            'name' => [
                'sometimes',
                'required',
                'string',
                'min:2',
                'max:80',
                Rule::unique('event_types', 'name')
                    ->ignore($eventType?->id)
                    ->where(static function ($query) use ($cellId): void {
                        if ($cellId !== null) {
                            $query->where('cell_id', $cellId);
                        }
                    }),
            ],
            'is_active' => ['sometimes', 'required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama jenis acara wajib diisi.',
            'name.unique' => 'Jenis acara dengan nama tersebut sudah ada.',
        ];
    }
}
