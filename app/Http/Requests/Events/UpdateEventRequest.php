<?php

declare(strict_types=1);

/**
 * Purpose: Validates updating an existing Event in Tab 4 ("Kelola Acara") of the Event Hub.
 * Domain Context: Restricted strictly to `Brain` and `Hands & Feet`.
 *                 Permits preserving historical (soft-disabled) event types on existing events.
 * Key Dependencies: `App\Enums\EventStatus`, `App\Models\EventType`.
 */

namespace App\Http\Requests\Events;

use App\Enums\EventStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEventRequest extends FormRequest
{
    /**
     * Authorize only Brain and Hands & Feet.
     */
    public function authorize(): bool
    {
        return $this->user()?->canManageEventsAndAttendance() ?? false;
    }

    /**
     * Normalize empty optional URLs to null.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('gdrive_archive_url')) && trim($this->input('gdrive_archive_url')) === '') {
            $this->merge(['gdrive_archive_url' => null]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $cellId = $this->user()?->cell_id;

        return [
            'title' => ['required', 'string', 'min:3', 'max:160'],
            'event_type_id' => [
                'required',
                'integer',
                Rule::exists('event_types', 'id')->where(static function ($query) use ($cellId): void {
                    if ($cellId !== null) {
                        $query->where('cell_id', $cellId);
                    }
                }),
            ],
            'status' => ['required', 'string', Rule::enum(EventStatus::class)],
            'scheduled_at' => ['required', 'date'],
            'duration_minutes' => ['nullable', 'integer', 'min:15', 'max:720'],
            'location' => ['nullable', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:5000'],
            'poster' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:10240'],
            'remove_poster' => ['nullable', 'boolean'],
            'gdrive_archive_url' => ['nullable', 'url', 'max:500'],
        ];
    }

    /**
     * Friendly Indonesian validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul acara wajib diisi.',
            'title.min' => 'Judul acara minimal terdiri dari 3 karakter.',
            'event_type_id.required' => 'Jenis acara wajib dipilih.',
            'event_type_id.exists' => 'Jenis acara tidak valid.',
            'status.required' => 'Status acara wajib dipilih.',
            'scheduled_at.required' => 'Tanggal dan waktu acara wajib diisi.',
            'poster.image' => 'Poster acara harus berupa file gambar yang valid.',
            'poster.mimes' => 'Format poster harus berupa JPG, PNG, atau WebP.',
            'poster.max' => 'Ukuran file poster maksimal 10MB sebelum dikompresi.',
            'gdrive_archive_url.url' => 'Tautan dokumentasi Google Drive harus berupa URL yang valid.',
        ];
    }
}
