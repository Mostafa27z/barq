<?php

namespace App\Http\Requests\Auth;

use Illuminate\Validation\Rule;

class UpdateProfileRequest extends BaseApiRequest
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
        $userId = $this->user()?->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => [
                'required',
                'string',
                'min:10',
                'max:20',
                Rule::unique('users', 'phone')->ignore($userId),
            ],
            'email' => [
                'nullable',
                'string',
                'email:filter',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => __('api.validation.profile_name_required'),
            'phone.required' => __('api.validation.profile_phone_required'),
            'phone.unique' => __('api.validation.profile_phone_unique'),
            'email.email' => __('api.validation.email_invalid'),
            'email.unique' => __('api.validation.profile_email_unique'),
        ];
    }
}
