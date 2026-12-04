<?php

namespace App\Http\Requests\Auth;

use Illuminate\Validation\Rules\Password;

class RegisterRequest extends BaseApiRequest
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
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'min:10', 'max:20', 'unique:users,phone'],
            'email' => ['nullable', 'string', 'email:filter', 'max:255', 'unique:users,email'],
            'national_id' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'device_name' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => __('api.validation.name_required'),
            'phone.required' => __('api.validation.phone_required'),
            'phone.unique' => __('api.validation.phone_unique'),
            'email.email' => __('api.validation.email_invalid'),
            'email.unique' => __('api.validation.email_unique'),
            'password.required' => __('api.validation.password_required'),
            'password.confirmed' => __('api.validation.password_confirmed'),
        ];
    }
}
