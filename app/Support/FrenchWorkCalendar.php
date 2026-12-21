<?php

namespace App\Support;

use Carbon\Carbon;

/** Calendrier des jours fériés nationaux de France métropolitaine. */
class FrenchWorkCalendar
{
    public static function holidays(int $year): array
    {
        $easterSunday = self::easterSunday($year);

        $dates = [
            sprintf('%04d-01-01', $year) => "Jour de l'An",
            $easterSunday->copy()->addDay()->toDateString() => 'Lundi de Pâques',
            sprintf('%04d-05-01', $year) => 'Fête du Travail',
            sprintf('%04d-05-08', $year) => 'Victoire 1945',
            $easterSunday->copy()->addDays(39)->toDateString() => 'Ascension',
            $easterSunday->copy()->addDays(50)->toDateString() => 'Lundi de Pentecôte',
            sprintf('%04d-07-14', $year) => 'Fête nationale',
            sprintf('%04d-08-15', $year) => 'Assomption',
            sprintf('%04d-11-01', $year) => 'Toussaint',
            sprintf('%04d-11-11', $year) => 'Armistice',
            sprintf('%04d-12-25', $year) => 'Noël',
        ];

        return $dates;
    }

    private static function easterSunday(int $year): Carbon
    {
        // Algorithme grégorien de Meeus/Jones/Butcher, sans extension PHP optionnelle.
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $value = $h + $l - 7 * $m + 114;
        $month = intdiv($value, 31);
        $day = ($value % 31) + 1;

        return Carbon::create($year, $month, $day, 12, 0, 0, 'Europe/Paris');
    }

    public static function holidayName(Carbon|string $date): ?string
    {
        $carbon = $date instanceof Carbon ? $date : Carbon::parse($date, 'Europe/Paris');
        return self::holidays((int) $carbon->format('Y'))[$carbon->toDateString()] ?? null;
    }

    public static function isWorkingDay(Carbon $date): bool
    {
        return $date->isWeekday() && self::holidayName($date) === null;
    }

    public static function workingDaysBetween(Carbon $start, Carbon $end): int
    {
        $count = 0;
        for ($date = $start->copy()->startOfDay(); $date->lte($end); $date->addDay()) {
            if (self::isWorkingDay($date)) {
                $count++;
            }
        }
        return $count;
    }
}
