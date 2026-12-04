<?php

namespace App\Http\Requests\Auth;

class LoginRequest extends BaseApiRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->filled('login')) {
            $this->merge([
                'login' => $this->input('phone') ?? $this->input('email'),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'login.required' => __('api.validation.login_required'),
            'password.required' => __('api.validation.password_required'),
        ];
    }
}
