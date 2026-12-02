<?php

declare(strict_types=1);

/**
 * Purpose: Validates bulk or individual attendance check-in records on Event Hub Tab 2.
 * Domain Context: Restricted strictly to `Brain` and `Hands & Feet`.
 */

namespace App\Http\Requests\Events;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAttendanceRequest extends FormRequest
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
            'records' => ['required', 'array', 'min:1'],
            'records.*.user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(static function ($query) use ($cellId): void {
                    if ($cellId !== null) {
                        $query->where('cell_id', $cellId);
                    }
                }),
            ],
            'records.*.status' => ['required', 'string', Rule::in(['present', 'absent', 'excused'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'records.required' => 'Minimal satu data absensi harus dikirimkan.',
            'records.*.status.in' => 'Status kehadiran tidak valid (gunakan Hadir, Tidak Hadir, atau Izin).',
        ];
    }
}
