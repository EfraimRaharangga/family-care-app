<?php

declare(strict_types=1);

/**
 * Purpose: Validates creation of a new Cell Account on the Account Management page (`/accounts`).
 * Domain Context: Restricted strictly to `Brain` (Cell Leader) and `Nervous System` (IT Team).
 *                 Enforces `UserTier` and `VitalOrgan` Enums per `docs/AGENTS.md`.
 * Key Dependencies: `App\Enums\UserTier`, `App\Enums\VitalOrgan`.
 */

namespace App\Http\Requests\Accounts;

use App\Enums\UserTier;
use App\Enums\VitalOrgan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAccountRequest extends FormRequest
{
    /**
     * Authorize only Brain and Nervous System roles.
     */
    public function authorize(): bool
    {
        return in_array($this->user()?->vital_organ, [VitalOrgan::Brain, VitalOrgan::NervousSystem], true);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:180', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:100'],
            'phone' => ['nullable', 'string', 'max:32'],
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
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Email tersebut sudah terdaftar pada sistem.',
            'password.required' => 'Password awal wajib diisi.',
            'password.min' => 'Password minimal terdiri dari 8 karakter.',
            'tier.required' => 'Tier keanggotaan (Part / Vital) wajib dipilih.',
            'vital_organ.required' => 'Organ pelayanan wajib dipilih untuk anggota bertier Vital.',
        ];
    }
}
