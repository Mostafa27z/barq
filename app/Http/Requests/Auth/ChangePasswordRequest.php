<?php

namespace App\Http\Requests\Auth;

use Illuminate\Validation\Rules\Password;

class ChangePasswordRequest extends BaseApiRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'confirmed', Password::defaults(), 'different:current_password'],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => __('api.validation.current_password_required'),
            'current_password.current_password' => __('api.validation.current_password_invalid'),
            'password.required' => __('api.validation.new_password_required'),
            'password.confirmed' => __('api.validation.new_password_confirmed'),
            'password.different' => __('api.validation.new_password_different'),
        ];
    }
}
