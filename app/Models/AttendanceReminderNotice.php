<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AttendanceReminderNotice extends Model {
    protected $guarded = ['id'];
    protected $casts = ['read_at' => 'datetime', 'push_sent_at' => 'datetime'];
}
