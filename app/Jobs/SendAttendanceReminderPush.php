<?php
namespace App\Jobs;
use App\Models\{AttendanceReminderNotice, ChatDevice};
use App\Services\ChatFcmService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\{InteractsWithQueue, SerializesModels};
use Illuminate\Support\Facades\DB;
class SendAttendanceReminderPush implements ShouldQueue {
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public $tries = 4;
    public $timeout = 180;
    public function __construct(public int $noticeId) { $this->afterCommit(); }
    public function backoff(): array { return [30, 120, 300]; }
    public function handle(ChatFcmService $fcm): void {
        $notice = AttendanceReminderNotice::find($this->noticeId);
        if (!$notice || $notice->push_sent_at || $notice->created_at->lt(now()->subDay())) { return; }
        foreach (ChatDevice::where('user_id', $notice->user_id)->get() as $device) {
            DB::table('attendance_reminder_deliveries')->insertOrIgnore([
                'notice_id' => $notice->id, 'token_hash' => $device->token_hash,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            // Serialize jobs per token; retries skip devices already delivered.
            DB::transaction(function () use ($notice, $device, $fcm) {
                $delivery = DB::table('attendance_reminder_deliveries')->where('notice_id', $notice->id)
                    ->where('token_hash', $device->token_hash)->lockForUpdate()->first();
                if ($delivery->sent_at) { return; }
                $fcm->send($device, [
                    'type' => 'attendance_reminder', 'notification_id' => $notice->id,
                    'message_id' => 'attendance-' . $notice->id, 'conversation_id' => '',
                    'url' => url('/attendance-reminders/inbox'),
                ], ['title' => $notice->title, 'body' => $notice->body]);
                DB::table('attendance_reminder_deliveries')->where('id', $delivery->id)
                    ->update(['sent_at' => now(), 'updated_at' => now()]);
            });
        }
        $notice->update(['push_sent_at' => now()]);
    }
}
