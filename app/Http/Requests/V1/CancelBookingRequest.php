<?php

namespace App\Http\Requests\V1;

use App\Http\Requests\Auth\BaseApiRequest;

class CancelBookingRequest extends BaseApiRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:255'],
            'leg' => ['nullable', 'in:all,outbound,return'],
        ];
    }
}
