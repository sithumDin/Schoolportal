<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enrolment extends Model
{
    use Auditable, HasFactory;

    protected $table = 'class_student';

    protected $fillable = ['class_id', 'student_id', 'academic_year_id', 'index_in_class', 'joined_on', 'left_on'];

    protected function casts(): array
    {
        return ['joined_on' => 'date', 'left_on' => 'date'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function scopeActiveOn(Builder $query, CarbonInterface $date): void
    {
        $query->whereDate('joined_on', '<=', $date)
            ->where(fn ($q) => $q->whereNull('left_on')->orWhereDate('left_on', '>=', $date));
    }

    public function scopeOverlapping(Builder $query, CarbonInterface $from, CarbonInterface $to): void
    {
        $query->whereDate('joined_on', '<=', $to)
            ->where(fn ($q) => $q->whereNull('left_on')->orWhereDate('left_on', '>=', $from));
    }

    public function covers(CarbonInterface $date): bool
    {
        $day = $date->toDateString();

        return $this->joined_on->toDateString() <= $day && ($this->left_on === null || $this->left_on->toDateString() >= $day);
    }
}
