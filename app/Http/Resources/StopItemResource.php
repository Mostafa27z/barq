<?php

namespace App\Http\Resources;

use App\Services\BookingWindowService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StopItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $ridersCount = isset($this->active_tickets_count)
            ? (int) $this->active_tickets_count
            : $this->activeTickets()->count();

        return [
            'id' => (string) $this->id,
            'order_number' => (int) $this->order_number,
            'time_label' => $this->scheduled_at
                ? BookingWindowService::formatLocalizedTime($this->scheduled_at)
                : null,
            'scheduled_at' => $this->scheduled_at?->toISOString(),
            'title' => $this->title,
            'riders_count' => $ridersCount,
            'image_url' => $this->image_url,
            'asset_image_path' => $this->asset_image_path,
            'is_next_stop' => (bool) $this->is_next_stop,
            'is_expanded_by_default' => (bool) $this->is_expanded_by_default,
            'theme_variant' => $this->theme_variant,
            'arrived_at' => $this->arrived_at?->toISOString(),
            'skipped_at' => $this->skipped_at?->toISOString(),
            'skipped' => ! is_null($this->skipped_at),
            'has_no_riders' => $ridersCount <= 0,
            'has_image' => ! empty($this->image_url) || ! empty($this->asset_image_path),
        ];
    }
}
