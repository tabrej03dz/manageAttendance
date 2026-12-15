<?php
namespace App\Services;

use App\Jobs\SendAttendanceReminderPush;
use App\Models\{AttendanceRecord, AttendanceReminder, AttendanceReminderNotice, LunchBreak, User};
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\{DB, Log};

class AttendanceReminderService
{
    public function event(string $type, int $userId, $at): void
    {
        $user = User::find($userId);
        if (!$user || !$user->status || !$user->office_id || !$at) { return; }
        foreach (AttendanceReminder::where('office_id', $user->office_id)->where('enabled', true)
            ->where('type', $type)->get() as $rule) {
            $event = CarbonImmutable::parse($at, config('app.timezone'))->setTimezone($rule->timezone);
            $now = CarbonImmutable::now($rule->timezone);
            // Ignore manual backdating, future entries and events before this rule existed.
            if (!$event->isSameDay($now) || $event->gt($now) || $event->lt($rule->updated_at)) { continue; }
            if ($event->gt($event->setTimeFromTimeString($rule->time))
                && $event->lte($event->setTimeFromTimeString($rule->until))) {
                $this->record($rule, $user, $event);
            }
        }
    }

    public function record(AttendanceReminder $rule, User $user, CarbonImmutable $at): void
    {
        if ($rule->employee_ids && !in_array((int) $user->id, array_map('intval', $rule->employee_ids), true)) { return; }
        $body = strtr($rule->message, [
            '{name}' => $user->name, '{time}' => substr($rule->time, 0, 5),
            '{actual_time}' => $at->format('H:i'), '{date}' => $at->format('d-m-Y'),
        ]);
        if (!str_contains($rule->message, '{name}')) { $body = $user->name . ', ' . $body; }
        $notice = AttendanceReminderNotice::firstOrCreate([
            'reminder_id' => $rule->id, 'user_id' => $user->id, 'day' => $at->toDateString(),
        ], ['title' => $rule->title, 'body' => $body]);
        if ($notice->wasRecentlyCreated) {
            DB::afterCommit(function () use ($notice) {
                try { SendAttendanceReminderPush::dispatch($notice->id); }
                catch (\Throwable $e) { Log::warning('Reminder push will retry via scheduler', ['notice_id' => $notice->id]); }
            });
        }
    }

    public function recoverAndSchedule(): void
    {
        // Replay persisted events to recover a queue/observer failure. Daily unique key prevents duplicates.
        $start = CarbonImmutable::now(config('app.timezone'))->subHours(48);
        AttendanceRecord::where('check_in', '>=', $start)->whereNotNull('check_in')
            ->chunkById(200, function ($rows) {
                foreach ($rows as $row) { $this->event('late_check_in', $row->user_id, $row->check_in); }
            });
        LunchBreak::where('updated_at', '>=', $start)->whereNotNull('end_time')
            ->chunkById(200, function ($rows) {
                foreach ($rows as $row) { $this->lunchReturn($row); }
            });
        AttendanceReminderNotice::whereNull('push_sent_at')->where('created_at', '>=', now()->subDay())
            ->chunkById(200, function ($rows) {
                foreach ($rows as $row) { SendAttendanceReminderPush::dispatch($row->id); }
            });
    }

    public function lunchReturn(LunchBreak $break): void
    {
        if (!$break->end_time) { return; }
        $time = (string) $break->end_time;
        // Existing API used 12-hour time without AM/PM. New returns use H:i:s.
        $at = CarbonImmutable::parse($break->created_at->toDateString() . ' ' . $time, config('app.timezone'));
        if ($break->created_at->toDateString() !== $break->updated_at->toDateString()) { return; }
        $this->event('late_lunch_return', (int) $break->user_id, $at);
    }
}
