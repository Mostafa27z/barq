<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\Ticket;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireBookingHolds extends Command
{
    protected $signature = 'bookings:expire-holds';

    protected $description = 'Expire stale pending_confirmation booking holds and release their locked seats.';

    public function handle(): int
    {
        $now = now();
        $expiredCount = 0;

        Booking::query()
            ->where('status', Booking::STATUS_PENDING_CONFIRMATION)
            ->where(function ($query) use ($now) {
                $query->where(function ($q) use ($now) {
                    $q->whereNotNull('expires_at')->where('expires_at', '<=', $now);
                })
                ->orWhereHas('outboundTrip', fn ($q) => $q->where('departure_at', '<=', $now))
                ->orWhereHas('returnTrip', fn ($q) => $q->where('departure_at', '<=', $now));
            })
            ->chunkById(100, function ($bookings) use (&$expiredCount) {
                foreach ($bookings as $booking) {
                    DB::transaction(function () use ($booking, &$expiredCount) {
                        $checkTime = now();

                        /** @var Booking|null $locked */
                        $locked = Booking::with(['outboundTrip', 'returnTrip'])
                            ->lockForUpdate()
                            ->find($booking->id);

                        if (! $locked || $locked->status !== Booking::STATUS_PENDING_CONFIRMATION) {
                            return;
                        }

                        $isHoldExpired = $locked->expires_at !== null && $locked->expires_at->lte($checkTime);
                        $isOutboundDeparted = $locked->outboundTrip !== null && $locked->outboundTrip->departure_at->lte($checkTime);
                        $isReturnDeparted = $locked->returnTrip !== null && $locked->returnTrip->departure_at->lte($checkTime);

                        if (! $isHoldExpired && ! $isOutboundDeparted && ! $isReturnDeparted) {
                            return;
                        }

                        $locked->update([
                            'status' => Booking::STATUS_EXPIRED,
                            'expires_at' => null,
                        ]);

                        Ticket::query()
                            ->where('booking_id', $locked->id)
                            ->whereNotNull('is_active_seat')
                            ->update([
                                'boarding_status' => Ticket::BOARDING_CANCELLED,
                                'is_active_seat' => null,
                            ]);

                        $expiredCount++;
                    });
                }
            });

        $this->info("Expired {$expiredCount} booking hold(s).");

        return self::SUCCESS;
    }
}
