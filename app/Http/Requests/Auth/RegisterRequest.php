<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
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
            'name.required' => 'لازم تكتب اسمك بالكامل.',
            'phone.required' => 'رقم الموبايل مطلوب للتسجيل.',
            'phone.unique' => 'رقم الموبايل ده مسجل قبل كده.',
            'email.email' => 'صيغة الإيميل مش صح.',
            'email.unique' => 'الإيميل ده مسجل قبل كده.',
            'password.required' => 'لازم تكتب كلمة السر.',
            'password.confirmed' => 'تأكيد كلمة السر مش متطابق.',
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
