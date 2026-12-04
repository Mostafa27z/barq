<?php

namespace App\Http\Requests\Auth;

class ForgotPasswordRequest extends BaseApiRequest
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
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => __('api.validation.forgot_email_required'),
            'email.email' => __('api.validation.email_invalid'),
        ];
    }
}
