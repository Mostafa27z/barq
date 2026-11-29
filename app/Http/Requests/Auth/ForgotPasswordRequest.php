<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class ForgotPasswordRequest extends FormRequest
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
            'email' => ['required', 'email:filter'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'لازم تكتب الإيميل المسجل.',
            'email.email' => 'صيغة الإيميل مش صح.',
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
