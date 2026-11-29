<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rules\Password;

class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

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
            'current_password.required' => 'لازم تكتب كلمة السر الحالية.',
            'current_password.current_password' => 'كلمة السر الحالية مش صح.',
            'password.required' => 'لازم تكتب كلمة السر الجديدة.',
            'password.confirmed' => 'تأكيد كلمة السر الجديدة مش متطابق.',
            'password.different' => 'كلمة السر الجديدة لازم تكون مختلفة عن الحالية.',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'في بيانات محتاجة مراجعة.',
            'errors' => $validator->errors(),
        ], 422));
    }
}
