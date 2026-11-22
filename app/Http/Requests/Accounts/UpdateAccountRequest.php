<?php

declare(strict_types=1);

/**
 * Purpose: Validates updates to an existing Cell Account on `/accounts`.
 * Domain Context: Restricted strictly to `Brain` (Cell Leader) and `Nervous System` (IT Team).
 *                 Allows optional password reset and enforces `UserTier` / `VitalOrgan` rules.
 * Key Dependencies: `App\Enums\UserTier`, `App\Enums\VitalOrgan`.
 */

namespace App\Http\Requests\Accounts;

use App\Enums\UserTier;
use App\Enums\VitalOrgan;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAccountRequest extends FormRequest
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
        /** @var User|null $targetAccount */
        $targetAccount = $this->route('account');

        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => [
                'required',
                'string',
                'email',
                'max:180',
                Rule::unique('users', 'email')->ignore($targetAccount?->id),
            ],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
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
            'email.unique' => 'Email tersebut sudah digunakan oleh akun lain.',
            'password.min' => 'Password baru minimal terdiri dari 8 karakter.',
            'tier.required' => 'Tier keanggotaan (Part / Vital) wajib dipilih.',
            'vital_organ.required' => 'Organ pelayanan wajib dipilih untuk anggota bertier Vital.',
        ];
    }
}
