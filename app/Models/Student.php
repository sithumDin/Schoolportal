<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use Auditable, HasFactory;

    public const RELIGIONS = ['buddhism', 'hinduism', 'islam', 'catholic', 'christian', 'other'];

    protected $fillable = [
        'admission_no', 'name', 'name_with_initials', 'gender', 'date_of_birth',
        'address', 'phone', 'guardian_name', 'religion', 'status',
    ];

    protected $attributes = ['status' => 'active'];

    protected function casts(): array
    {
        return ['date_of_birth' => 'date'];
    }

    public function enrolments(): HasMany
    {
        return $this->hasMany(Enrolment::class);
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'student_subjects')->withPivot('academic_year_id')->withTimestamps();
    }

    /** Admission numbers are text but must sort as numbers (999 before 1000). */
    public function scopeOrderByAdmission(Builder $query): void
    {
        $query->orderByRaw('LENGTH(students.admission_no)')->orderBy('students.admission_no');
    }
}
