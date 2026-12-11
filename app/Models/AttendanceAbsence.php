<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceAbsence extends Model
{
    protected $fillable = ['attendance_day_id', 'student_id'];
}
