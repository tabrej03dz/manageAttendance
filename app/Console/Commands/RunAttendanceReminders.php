<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use App\Services\AttendanceReminderService;
class RunAttendanceReminders extends Command {
    protected $signature = 'attendance-reminders:run';
    protected $description = 'Recover attendance reminders';
    public function handle(AttendanceReminderService $service): int {
        $service->recoverAndSchedule(); $this->info('Attendance reminders processed.'); return self::SUCCESS;
    }
}
