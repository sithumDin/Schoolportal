<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Term extends Model
{
    use HasFactory;

    protected $fillable = ['academic_year_id', 'number', 'name_si', 'name_en', 'start_date', 'end_date', 'is_open_for_marks'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date', 'is_open_for_marks' => 'boolean'];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function displayName(): string
    {
        return app()->getLocale() === 'si' ? $this->name_si : $this->name_en;
    }

    /** The date whose class list is used for this term's marks. */
    public function rosterDate(): Carbon
    {
        return today()->max($this->start_date)->min($this->end_date)->copy();
    }
}
