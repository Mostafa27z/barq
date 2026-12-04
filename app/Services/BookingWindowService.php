<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class BookingWindowService
{
    /**
     * Return the strictly allowed 3 booking days: Today, Tomorrow, and Day+2.
     *
     * @return list<array{date: string, label: string, day_name: string, day_number: string, month_name: string}>
     */
    public function getAllowedDates(): array
    {
        $today = Carbon::today();
        $dates = [];

        $relativeLabels = trans('api.dates.relative');
        $dayNames = trans('api.dates.days');
        $monthNames = trans('api.dates.months');

        for ($offset = 0; $offset <= 2; $offset++) {
            $d = $today->copy()->addDays($offset);
            $dates[] = [
                'date' => $d->toDateString(),
                'label' => $relativeLabels[$offset] ?? '',
                'day_name' => $dayNames[$d->dayOfWeek] ?? '',
                'day_number' => $d->format('d'),
                'month_name' => $monthNames[$d->month] ?? '',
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
                $field => [__('api.bookings.window_only_3_days')],
            ]);
        }
    }

    public static function formatLocalizedDate(Carbon $date, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $dayNames = trans('api.dates.days', [], $locale);
        $monthNames = trans('api.dates.months', [], $locale);

        $dayName = $dayNames[$date->dayOfWeek] ?? '';
        $monthName = $monthNames[$date->month] ?? '';

        return "{$dayName} {$date->day} {$monthName} {$date->year}";
    }

    public static function formatLocalizedTime(Carbon $date, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $hour = (int) $date->format('g');
        $minute = $date->format('i');
        $period = $date->format('A') === 'AM'
            ? trans('api.dates.am', [], $locale)
            : trans('api.dates.pm', [], $locale);

        return "{$hour}:{$minute} {$period}";
    }

    public static function formatArabicDate(Carbon $date): string
    {
        return self::formatLocalizedDate($date, 'ar');
    }

    public static function formatArabicTime(Carbon $date): string
    {
        return self::formatLocalizedTime($date, 'ar');
    }
}
