<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchoolClass extends Model
{
    use HasFactory;

    protected $table = 'classes';

    protected $fillable = ['academic_year_id', 'grade_id', 'division', 'display_name', 'class_teacher_id'];

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    public function classTeacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'class_teacher_id');
    }

    public function enrolments(): HasMany
    {
        return $this->hasMany(Enrolment::class, 'class_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class, 'class_id');
    }

    public function scopeInCurrentYear(Builder $query): void
    {
        $query->whereHas('academicYear', fn ($q) => $q->where('is_current', true));
    }

    /** Grade 6 first, then by division. */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy(Grade::select('number')->whereColumn('grades.id', 'classes.grade_id'))->orderBy('division');
    }
}
