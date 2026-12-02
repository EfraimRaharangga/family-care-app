<?php

declare(strict_types=1);

/**
 * Purpose: Validates creation of a new dynamic Event Type for the active cell.
 * Domain Context: Restricted strictly to `Brain` and `Hands & Feet`.
 */

namespace App\Http\Requests\Events;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEventTypeRequest extends FormRequest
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

        return [
            'name' => [
                'required',
                'string',
                'min:2',
                'max:80',
                Rule::unique('event_types', 'name')->where(static function ($query) use ($cellId): void {
                    if ($cellId !== null) {
                        $query->where('cell_id', $cellId);
                    }
                }),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama jenis acara wajib diisi.',
            'name.min' => 'Nama jenis acara minimal 2 karakter.',
            'name.unique' => 'Jenis acara dengan nama tersebut sudah ada.',
        ];
    }
}
