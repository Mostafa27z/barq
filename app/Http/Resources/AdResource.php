<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $imageUrl = $this->resolvedImageUrl();

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'author' => __('api.email.brand_name'),
            'date' => $this->created_at?->format('d M, Y'),
            'image' => $imageUrl,
            'image_url' => $imageUrl,
            'duration' => (int) $this->duration_seconds,
            'duration_seconds' => (int) $this->duration_seconds,
            'sort_order' => (int) $this->sort_order,
            'is_active' => (bool) $this->is_active,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
