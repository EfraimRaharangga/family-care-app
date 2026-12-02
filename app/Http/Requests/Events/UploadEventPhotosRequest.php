<?php

declare(strict_types=1);

/**
 * Purpose: Validates highlight photo uploads (max 4 photos total per event) in Event Hub Tab 4.
 * Domain Context: Restricted strictly to `Brain` and `Hands & Feet`.
 */

namespace App\Http\Requests\Events;

use App\Models\EventPhoto;
use Illuminate\Foundation\Http\FormRequest;

class UploadEventPhotosRequest extends FormRequest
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
            'photos' => ['required', 'array', 'min:1', 'max:' . EventPhoto::MAX_PHOTOS_PER_EVENT],
            'photos.*' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:10240'],
            'captions' => ['nullable', 'array'],
            'captions.*' => ['nullable', 'string', 'max:160'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photos.required' => 'Pilih minimal 1 foto highlight untuk diunggah.',
            'photos.max' => 'Maksimal ' . EventPhoto::MAX_PHOTOS_PER_EVENT . ' foto highlight yang dapat diunggah sekaligus.',
            'photos.*.image' => 'Semua file harus berupa gambar yang valid.',
            'photos.*.mimes' => 'Format foto highlight harus JPG, PNG, atau WebP.',
            'photos.*.max' => 'Ukuran setiap foto maksimal 10MB sebelum dikompresi.',
        ];
    }
}
