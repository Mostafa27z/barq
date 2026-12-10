<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdResource;
use App\Models\Ad;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;

class AdApiController extends Controller
{
    use ApiResponseTrait;

    public function index(): JsonResponse
    {
        $ads = Ad::active()
            ->orderBy('sort_order')
            ->latest('id')
            ->get();

        return $this->successResponse([
            'ads' => AdResource::collection($ads),
        ], __('api.ads.fetched'));
    }
}
