<?php

declare(strict_types=1);

/**
 * Purpose: Validates updates to an existing Member on `/members`.
 * Domain Context: Restricted to `Brain`, `Hands & Feet`, and `Nervous System`.
 *                 Supports promoting `Participant` -> `Part` -> `Vital` with optional password updates.
 * Key Dependencies: `App\Enums\UserTier`, `App\Enums\VitalOrgan`, `App\Models\User`.
 */

namespace App\Http\Requests\Members;

use App\Enums\UserTier;
use App\Enums\VitalOrgan;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMemberRequest extends FormRequest
{
    /**
     * Authorize only Brain, Hands & Feet, and Nervous System.
     */
    public function authorize(): bool
    {
        return $this->user()?->canManageMembers() ?? false;
    }

    /**
     * Normalize blank email/password strings to null before validation.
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
        /** @var User|null $targetMember */
        $targetMember = $this->route('member');
        $requiresEmail = $this->input('tier') !== UserTier::Participant->value
            || $this->boolean('is_whitelisted');
        $requiresPassword = $requiresEmail && empty($targetMember?->password);

        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => [
                'nullable',
                Rule::requiredIf($requiresEmail),
                'string',
                'email',
                'max:180',
                Rule::unique('users', 'email')->ignore($targetMember?->id),
            ],
            'password' => [
                'nullable',
                Rule::requiredIf($requiresPassword),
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
            'email.unique' => 'Email tersebut sudah digunakan oleh anggota lain.',
            'password.required' => 'Password baru wajib diisi saat mengaktifkan akses login anggota.',
            'password.min' => 'Password baru minimal terdiri dari 8 karakter.',
            'joined_at.date' => 'Format tanggal bergabung tidak valid.',
            'tier.required' => 'Tier keanggotaan (Participant / Part / Vital) wajib dipilih.',
            'vital_organ.required' => 'Organ pelayanan wajib dipilih untuk anggota bertier Vital.',
        ];
    }
}
