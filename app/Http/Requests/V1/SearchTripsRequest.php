<?php

namespace App\Http\Requests\V1;

use App\Http\Requests\Auth\BaseApiRequest;
use App\Models\Booking;

class SearchTripsRequest extends BaseApiRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->filled('trip_type')) {
            $this->merge([
                'trip_type' => Booking::TYPE_ONE_WAY,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'from_city_id' => ['required', 'integer', 'exists:cities,id'],
            'to_city_id' => ['required', 'integer', 'exists:cities,id', 'different:from_city_id'],
            'date' => ['required', 'date_format:Y-m-d'],
            'trip_type' => ['required', 'in:one_way,round_trip'],
            'return_date' => ['required_if:trip_type,round_trip', 'nullable', 'date_format:Y-m-d', 'after_or_equal:date'],
        ];
    }

    public function messages(): array
    {
        return [
            'from_city_id.required' => __('api.validation.from_city_required'),
            'to_city_id.required' => __('api.validation.to_city_required'),
            'to_city_id.different' => __('api.validation.to_city_different'),
            'date.required' => __('api.validation.date_required'),
            'date.date_format' => __('api.validation.date_format'),
            'trip_type.required' => __('api.validation.trip_type_required'),
            'trip_type.in' => __('api.validation.trip_type_in'),
            'return_date.required_if' => __('api.validation.return_date_required_if'),
            'return_date.date_format' => __('api.validation.date_format'),
            'return_date.after_or_equal' => __('api.validation.return_date_after_or_equal'),
        ];
    }
}
