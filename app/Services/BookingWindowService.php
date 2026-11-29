<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class BookingWindowService
{
    private const DAY_NAMES = [
        0 => 'الأحد',
        1 => 'الاثنين',
        2 => 'التلات',
        3 => 'الأربع',
        4 => 'الخميس',
        5 => 'الجمعة',
        6 => 'السبت',
    ];

    private const MONTH_NAMES = [
        1 => 'يناير',
        2 => 'فبراير',
        3 => 'مارس',
        4 => 'أبريل',
        5 => 'مايو',
        6 => 'يونيو',
        7 => 'يوليو',
        8 => 'أغسطس',
        9 => 'سبتمبر',
        10 => 'أكتوبر',
        11 => 'نوفمبر',
        12 => 'ديسمبر',
    ];

    private const RELATIVE_LABELS = [
        0 => 'النهارده',
        1 => 'بكره',
        2 => 'بعد بكره',
    ];

    /**
     * Return the strictly allowed 3 booking days: Today, Tomorrow, and Day+2.
     *
     * @return list<array{date: string, label: string, day_name: string, day_number: string, month_name: string}>
     */
    public function getAllowedDates(): array
    {
        $today = Carbon::today();
        $dates = [];

        for ($offset = 0; $offset <= 2; $offset++) {
            $d = $today->copy()->addDays($offset);
            $dates[] = [
                'date' => $d->toDateString(),
                'label' => self::RELATIVE_LABELS[$offset],
                'day_name' => self::DAY_NAMES[$d->dayOfWeek],
                'day_number' => $d->format('d'),
                'month_name' => self::MONTH_NAMES[$d->month],
            ];
        }

        return $dates;
    }

    public function isWithinWindow(string|Carbon $date): bool
    {
        $target = $date instanceof Carbon
            ? $date->copy()->startOfDay()
            : Carbon::parse($date)->startOfDay();

        $min = Carbon::today();
        $max = Carbon::today()->addDays(2);

        return $target->betweenIncluded($min, $max);
    }

    public function assertDateWithinWindow(string|Carbon $date, string $field = 'date'): void
    {
        if (! $this->isWithinWindow($date)) {
            throw ValidationException::withMessages([
                $field => ['الحجز متاح للنهارده وبكره وبعد بكره بس (خلال 3 أيام).'],
            ]);
        }
    }

    public static function formatArabicDate(Carbon $date): string
    {
        $dayName = self::DAY_NAMES[$date->dayOfWeek] ?? '';
        $monthName = self::MONTH_NAMES[$date->month] ?? '';

        return "{$dayName} {$date->day} {$monthName} {$date->year}";
    }

    public static function formatArabicTime(Carbon $date): string
    {
        $hour = (int) $date->format('g');
        $minute = $date->format('i');
        $period = $date->format('A') === 'AM' ? 'ص' : 'م';

        return "{$hour}:{$minute} {$period}";
    }
}
