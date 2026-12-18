<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('attendance_reminders', function (Blueprint $t) {
            $t->id(); $t->foreignId('office_id')->constrained();
            $t->foreignId('created_by')->constrained('users');
            $t->string('title', 120); $t->string('type', 30);
            $t->time('time'); $t->time('until')->default('23:59:59'); $t->string('timezone', 64)->default('Asia/Kolkata');
            $t->text('message'); $t->json('employee_ids')->nullable();
            $t->boolean('enabled')->default(true); $t->timestamps();
        });
        Schema::create('attendance_reminder_notices', function (Blueprint $t) {
            $t->id(); $t->foreignId('reminder_id')->constrained('attendance_reminders');
            $t->foreignId('user_id')->constrained('users'); $t->date('day');
            $t->string('title', 120); $t->text('body'); $t->timestamp('read_at')->nullable();
            $t->timestamp('push_sent_at')->nullable(); $t->timestamps();
            $t->unique(['reminder_id', 'user_id', 'day'], 'attendance_reminder_daily_unique');
            $t->index(['user_id', 'read_at']);
        });
        Schema::create('attendance_reminder_deliveries', function (Blueprint $t) {
            $t->id(); $t->foreignId('notice_id')->constrained('attendance_reminder_notices');
            $t->string('token_hash', 64); $t->timestamp('sent_at')->nullable(); $t->timestamps();
            $t->unique(['notice_id', 'token_hash']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('attendance_reminder_deliveries');
        Schema::dropIfExists('attendance_reminder_notices');
        Schema::dropIfExists('attendance_reminders');
    }
};
