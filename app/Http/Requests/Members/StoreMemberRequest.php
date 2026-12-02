<?php

declare(strict_types=1);

/**
 * Purpose: Validates creation of a new Member across all 3 Journey of Belonging tiers on `/members`.
 * Domain Context: Restricted to `Brain`, `Hands & Feet`, and `Nervous System`.
 *                 Requires `email` & `password` for `Part` / `Vital` (or whitelisted users),
 *                 while allowing `Participant` newcomers (`is_whitelisted = false`) without login credentials.
 * Key Dependencies: `App\Enums\UserTier`, `App\Enums\VitalOrgan`.
 */

namespace App\Http\Requests\Members;

use App\Enums\UserTier;
use App\Enums\VitalOrgan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMemberRequest extends FormRequest
{
    /**
     * Authorize only Brain, Hands & Feet, and Nervous System.
     */
    public function authorize(): bool
    {
        return $this->user()?->canManageMembers() ?? false;
    }

    /**
     * Normalize blank email strings to null before validation.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email')) && trim($this->input('email')) === '') {
            $this->merge(['email' => null]);
        }

        if (is_string($this->input('password')) && trim($this->input('password')) === '') {
            $this->merge(['password' => null]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $requiresLogin = $this->input('tier') !== UserTier::Participant->value
            || $this->boolean('is_whitelisted');

        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => [
                'nullable',
                Rule::requiredIf($requiresLogin),
                'string',
                'email',
                'max:180',
                'unique:users,email',
            ],
            'password' => [
                'nullable',
                Rule::requiredIf($requiresLogin),
                'string',
                'min:8',
                'max:100',
            ],
            'phone' => ['nullable', 'string', 'max:32'],
            'joined_at' => ['nullable', 'date'],
            'tier' => ['required', 'string', Rule::enum(UserTier::class)],
            'vital_organ' => [
                'nullable',
                Rule::requiredIf(fn (): bool => $this->input('tier') === UserTier::Vital->value),
                Rule::enum(VitalOrgan::class),
            ],
            'is_whitelisted' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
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
            'name.required' => 'Nama lengkap anggota wajib diisi.',
            'email.required' => 'Alamat email wajib diisi untuk anggota Part, Vital, atau yang diberi akses login.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Email tersebut sudah terdaftar pada sistem.',
            'password.required' => 'Password awal wajib diisi untuk anggota yang dapat login.',
            'password.min' => 'Password minimal terdiri dari 8 karakter.',
            'joined_at.date' => 'Format tanggal bergabung tidak valid.',
            'tier.required' => 'Tier keanggotaan (Participant / Part / Vital) wajib dipilih.',
            'vital_organ.required' => 'Organ pelayanan wajib dipilih untuk anggota bertier Vital.',
        ];
    }
}
