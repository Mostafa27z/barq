<?php

namespace App\Http\Requests\Auth;

use App\Models\SocialAccount;
use Illuminate\Validation\Rule;

class SocialAuthRequest extends BaseApiRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->filled('provider')) {
            $this->merge([
                'provider' => mb_strtolower(trim((string) $this->input('provider'))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'provider' => ['required', 'string', Rule::in(SocialAccount::ACTIVE_PROVIDERS)],
            'token' => ['required', 'string'],
            'phone' => ['nullable', 'string', 'min:10', 'max:20', 'unique:users,phone'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'provider.required' => __('api.validation.provider_required'),
            'provider.in' => __('api.validation.provider_in_active'),
            'token.required' => __('api.validation.social_token_required'),
            'phone.unique' => __('api.validation.phone_unique'),
        ];
    }
}
