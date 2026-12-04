<?php

namespace App\Http\Requests\Auth;

class VerifyResetOtpRequest extends BaseApiRequest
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
        ];
    }
}
