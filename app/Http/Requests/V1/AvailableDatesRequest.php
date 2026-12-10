<?php

namespace App\Http\Requests\V1;

use App\Http\Requests\Auth\BaseApiRequest;

class AvailableDatesRequest extends BaseApiRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'from_city_id' => ['nullable', 'required_with:to_city_id', 'integer', 'exists:cities,id'],
            'to_city_id' => ['nullable', 'required_with:from_city_id', 'integer', 'exists:cities,id', 'different:from_city_id'],
        ];
    }

    public function messages(): array
    {
        return [
            'from_city_id.required_with' => __('api.validation.from_city_required'),
            'to_city_id.required_with' => __('api.validation.to_city_required'),
            'to_city_id.different' => __('api.validation.to_city_different'),
        ];
    }
}
