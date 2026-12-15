<?php
namespace App\Observers;
use App\Models\{AttendanceRecord, LunchBreak};
use App\Services\AttendanceReminderService;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Support\Facades\Log;
class AttendanceReminderObserver implements ShouldHandleEventsAfterCommit {
    public function saved($model): void {
        try {
            $service = app(AttendanceReminderService::class);
            if ($model instanceof AttendanceRecord && ($model->wasChanged('check_in') || $model->wasRecentlyCreated)) {
                $service->event('late_check_in', (int) $model->user_id, $model->check_in);
            }
            if ($model instanceof LunchBreak && ($model->wasChanged('end_time') || $model->wasRecentlyCreated)) {
                $service->lunchReturn($model);
            }
        } catch (\Throwable $e) {
            // Attendance stays successful; persisted events are recovered by reminders:run.
            Log::warning('Attendance reminder recovery required', ['model_id' => $model->id, 'exception' => get_class($e)]);
        }
    }
}
