<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonImmutable;

class AttendanceHours
{
    public function forDay(User $employee, iterable $records, string $date): array
    {
        $required = $this->requiredMinutes($employee, $date);
        $intervals = [];

        foreach ($records as $record) {
            if ($record->check_in?->toDateString() !== $date) {
                continue;
            }

            if (!$record->check_out) {
                return $this->result($required, null, 'Check-out pending');
            }

            $start = $record->check_in->getTimestamp();
            $end = $record->check_out->getTimestamp();

            if ($end < $start) {
                return $this->result($required, null, 'Check punch times');
            }

            $intervals[] = [$start, $end];
        }

        if ($intervals === []) {
            return $this->result(null, null);
        }

        // Overlapping punches count once. Gaps between sessions are excluded.
        sort($intervals);

        $workedSeconds = 0;
        $countedUntil = $intervals[0][0];

        foreach ($intervals as [$start, $end]) {
            $workedSeconds += max(0, $end - max($start, $countedUntil));
            $countedUntil = max($countedUntil, $end);
        }

        return $this->result(
            $required,
            intdiv($workedSeconds, 60),
            $required === null ? 'Set employee shift timings' : null
        );
    }

    private function requiredMinutes(User $employee, string $date): ?int
    {
        if (!$employee->check_in_time || !$employee->check_out_time) {
            return null;
        }

        $start = CarbonImmutable::parse(
            $date . ' ' . $employee->check_in_time->format('H:i:s')
        );

        $end = CarbonImmutable::parse(
            $date . ' ' . $employee->check_out_time->format('H:i:s')
        );

        if ($end->equalTo($start)) {
            return null;
        }

        // For an overnight shift, the scheduled checkout is on the next day.
        if ($end->lessThan($start)) {
            $end = $end->addDay();
        }

        return intdiv($end->getTimestamp() - $start->getTimestamp(), 60);
    }

    public function monthlyTotals(iterable $days): array
    {
        $totals = [
            'worked' => 0,
            'required' => 0,
            'extra' => 0,
            'short' => 0,
            'balance' => 0,
            'days' => 0,
        ];

        foreach ($days as $day) {
            if ($day['balance'] === null) {
                continue;
            }

            $balance = $day['balance'];

            $totals['worked'] += $day['worked'];
            $totals['required'] += $day['required'];
            $totals['extra'] += max(0, $balance);
            $totals['short'] += max(0, -$balance);
            $totals['balance'] += $balance;
            $totals['days']++;
        }

        return $totals;
    }

    public static function format(int $minutes, bool $signed = false): string
    {
        $sign = $minutes < 0 ? '−' : ($signed && $minutes > 0 ? '+' : '');
        $minutes = abs($minutes);

        return sprintf('%s%dh %02dm', $sign, intdiv($minutes, 60), $minutes % 60);
    }

    private function result(?int $required, ?int $worked, ?string $status = null): array
    {
        return [
            'required' => $required,
            'worked' => $worked,
            'balance' => $worked !== null && $required !== null
                ? $worked - $required
                : null,
            'status' => $status,
        ];
    }
}