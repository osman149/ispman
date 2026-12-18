<?php
declare(strict_types=1);
namespace App\Support;

use DateTimeImmutable as D;

/**
 * Billing cycles are defined by one "boundary day" per customer:
 *   calendar      -> 1st of every month
 *   fixed_monthly -> the customer's chosen day (1-28)
 *   anniversary   -> the day-of-month of the anniversary date (29-31 clamp to the month's last day, no drift)
 * A period runs from a start date to the day before the next boundary.
 */
final class BillingCalendar
{
    public static function boundary(int $year, int $month, int $day): D
    {
        $first = new D(sprintf('%04d-%02d-01', $year, $month));
        return $first->modify('+' . (min($day, (int) $first->format('t')) - 1) . ' days');
    }

    public static function nextBoundaryAfter(D $d, int $day): D
    {
        $b = self::boundary((int) $d->format('Y'), (int) $d->format('n'), $day);
        if ($b > $d) { return $b; }
        $n = $d->modify('first day of next month');
        return self::boundary((int) $n->format('Y'), (int) $n->format('n'), $day);
    }

    public static function cycleStartOnOrBefore(D $d, int $day): D
    {
        $b = self::boundary((int) $d->format('Y'), (int) $d->format('n'), $day);
        if ($b <= $d) { return $b; }
        $p = $d->modify('first day of last month');
        return self::boundary((int) $p->format('Y'), (int) $p->format('n'), $day);
    }

    /** @return array{start:D,end:D,cycle_start:D,cycle_end:D,days:int,cycle_days:int,full:bool} */
    public static function periodFrom(D $start, int $day): array
    {
        $cycleStart = self::cycleStartOnOrBefore($start, $day);
        $next = self::nextBoundaryAfter($start, $day);
        $end = $next->modify('-1 day');
        $cycleEnd = self::nextBoundaryAfter($cycleStart, $day)->modify('-1 day');
        return [
            'start' => $start, 'end' => $end, 'cycle_start' => $cycleStart, 'cycle_end' => $cycleEnd,
            'days' => (int) $start->diff($end)->days + 1, 'cycle_days' => (int) $cycleStart->diff($cycleEnd)->days + 1,
            'full' => $start == $cycleStart,
        ];
    }
}
