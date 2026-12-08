<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Term extends Model
{
    use Auditable, HasFactory;

    /** Changing is_open_for_marks is logged by the screen that does it. */
    public function auditValues(array $values): array
    {
        return array_diff_key($values, array_flip(['is_open_for_marks', 'created_at', 'updated_at']));
    }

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
