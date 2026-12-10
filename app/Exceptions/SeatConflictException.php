<?php

namespace App\Exceptions;

use App\Models\Trip;
use RuntimeException;

class SeatConflictException extends RuntimeException
{
    public const ERROR_CODE = 'SEAT_TAKEN';

    /**
     * @param  list<string>  $unavailableSeats
     */
    public function __construct(
        public readonly Trip $trip,
        public readonly array $unavailableSeats,
        public readonly string $leg,
        string $message,
    ) {
        parent::__construct($message);
    }
}
