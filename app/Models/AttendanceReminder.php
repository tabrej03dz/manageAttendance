<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AttendanceReminder extends Model {
    protected $guarded = ['id'];
    protected $casts = ['enabled' => 'boolean', 'employee_ids' => 'array'];
}
