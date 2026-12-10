<?php

namespace App\Http\Requests\V1;

use App\Http\Requests\Auth\BaseApiRequest;

class StoreBookingRequest extends BaseApiRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->filled('outbound_seats') && $this->filled('outbound_seat')) {
            $this->merge([
                'outbound_seats' => [$this->input('outbound_seat')],
            ]);
        }

        if (! $this->filled('return_seats') && $this->filled('return_seat')) {
            $this->merge([
                'return_seats' => [$this->input('return_seat')],
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'trip_type' => ['required', 'in:one_way,round_trip'],
            'outbound_trip_id' => ['required', 'integer', 'exists:trips,id'],
            'outbound_seats' => ['required', 'array', 'min:1'],
            'outbound_seats.*' => ['required', 'string', 'max:10'],
            'outbound_stop_id' => ['nullable', 'integer', 'exists:trip_stops,id'],
            'return_trip_id' => ['required_if:trip_type,round_trip', 'nullable', 'integer', 'exists:trips,id', 'different:outbound_trip_id'],
            'return_seats' => ['required_if:trip_type,round_trip', 'nullable', 'array', 'min:1'],
            'return_seats.*' => ['required', 'string', 'max:10'],
            'return_stop_id' => ['nullable', 'integer', 'exists:trip_stops,id'],
            'passenger_name' => ['nullable', 'string', 'max:255'],
            'passenger_phone' => ['nullable', 'string', 'min:10', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'trip_type.required' => __('api.validation.trip_type_required'),
            'trip_type.in' => __('api.validation.trip_type_invalid'),
            'outbound_trip_id.required' => __('api.validation.outbound_trip_required'),
            'outbound_trip_id.exists' => __('api.validation.outbound_trip_exists'),
            'outbound_seats.required' => __('api.validation.outbound_seats_required'),
            'return_trip_id.required_if' => __('api.validation.return_trip_required_if'),
            'return_trip_id.exists' => __('api.validation.return_trip_exists'),
            'return_trip_id.different' => __('api.validation.return_trip_different'),
            'return_seats.required_if' => __('api.validation.return_seats_required_if'),
        ];
    }
}
