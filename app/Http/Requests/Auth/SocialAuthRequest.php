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
            'provider' => ['required', 'string', Rule::in(SocialAccount::PROVIDERS)],
            'provider_id' => ['required', 'string', 'max:191'],
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'email:filter', 'max:255'],
            'phone' => ['nullable', 'string', 'min:10', 'max:20', 'unique:users,phone'],
            'avatar' => ['nullable', 'url', 'max:500'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'provider.required' => __('api.validation.provider_required'),
            'provider.in' => __('api.validation.provider_in'),
            'provider_id.required' => __('api.validation.provider_id_required'),
            'email.email' => __('api.validation.email_invalid'),
            'phone.unique' => __('api.validation.phone_unique'),
            'avatar.url' => __('api.validation.avatar_url'),
        ];
    }
}
