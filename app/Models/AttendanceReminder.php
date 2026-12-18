<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AttendanceReminder extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'enabled' => 'boolean',
        'employee_ids' => 'array',
    ];
}
