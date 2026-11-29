<?php

namespace App\Services;

use App\Models\Bus;

class SeatLayoutService
{
    /**
     * Generate seat labels like A1..A4, B1..B4 based on total seats and layout.
     *
     * @return list<string>
     */
    public function generateSeats(int $totalSeats, string $columnsLayout = '2x2'): array
    {
        $perRow = $columnsLayout === '2x1' ? 3 : 4;
        $letters = range('A', 'Z');
        $seats = [];

        for ($i = 0; $i < $totalSeats; $i++) {
            $rowIndex = intdiv($i, $perRow);
            $colNumber = ($i % $perRow) + 1;
            $rowLabel = $letters[$rowIndex] ?? ('R' . ($rowIndex + 1));
            $seats[] = "{$rowLabel}{$colNumber}";
        }

        return $seats;
    }

    /**
     * Build structured rows with left/right sides around the bus aisle.
     *
     * @param  list<string>  $bookedSeatNumbers
     * @return list<array{row_label: string, left: list<array{seat_no: string, status: string}>, right: list<array{seat_no: string, status: string}>}>
     */
    public function buildSeatGrid(Bus $bus, array $bookedSeatNumbers): array
    {
        $perRow = $bus->columns_layout === '2x1' ? 3 : 4;
        $leftSize = 2;
        $seatsList = is_array($bus->seats_list) && ! empty($bus->seats_list)
            ? $bus->seats_list
            : $this->generateSeats($bus->total_seats, $bus->columns_layout);

        $bookedLookup = array_flip($bookedSeatNumbers);
        $chunks = array_chunk($seatsList, $perRow);
        $grid = [];

        foreach ($chunks as $idx => $rowSeats) {
            $mapped = array_map(fn (string $seatNo) => [
                'seat_no' => $seatNo,
                'status' => isset($bookedLookup[$seatNo]) ? 'booked' : 'available',
            ], $rowSeats);

            $rowLabel = preg_replace('/\d+/', '', $rowSeats[0] ?? '') ?: ('R' . ($idx + 1));

            $grid[] = [
                'row_label' => $rowLabel,
                'left' => array_slice($mapped, 0, $leftSize),
                'right' => array_slice($mapped, $leftSize),
            ];
        }

        return $grid;
    }
}
