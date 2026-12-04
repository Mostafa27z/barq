<?php

namespace App\Http\Requests\Auth;

use Illuminate\Validation\Rules\Password;

class ResetPasswordRequest extends BaseApiRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->filled('email')) {
            $this->merge([
                'email' => mb_strtolower(trim((string) $this->input('email'))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email:filter'],
            'otp' => ['required', 'string', 'digits:6'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => __('api.validation.email_required'),
            'email.email' => __('api.validation.email_invalid'),
            'otp.required' => __('api.validation.otp_required'),
            'otp.string' => __('api.validation.otp_string'),
            'otp.digits' => __('api.validation.otp_digits'),
            'password.required' => __('api.validation.new_password_required'),
            'password.confirmed' => __('api.validation.password_confirmed'),
        ];
    }
}
