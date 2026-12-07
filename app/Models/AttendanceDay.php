<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceDay extends Model
{
    use HasFactory;

    protected $fillable = ['class_id', 'date', 'submitted_by', 'submitted_at'];

    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d', 'submitted_at' => 'datetime'];
    }

    public function absences(): HasMany
    {
        return $this->hasMany(AttendanceAbsence::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'submitted_by');
    }
}
