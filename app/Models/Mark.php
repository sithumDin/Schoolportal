<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Mark extends Model
{
    use Auditable, HasFactory;

    protected $fillable = ['student_id', 'subject_id', 'class_id', 'term_id', 'mark', 'is_absent', 'entered_by', 'updated_by'];

    protected $attributes = ['is_absent' => false];

    protected function casts(): array
    {
        return ['mark' => 'decimal:2', 'is_absent' => 'boolean'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'updated_by');
    }

    public function enterer(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'entered_by');
    }

    /** What the input box shows: "", "AB" or a number without trailing zeros. */
    public function inputValue(): string
    {
        if ($this->is_absent) {
            return 'AB';
        }

        return $this->mark === null ? '' : (string) (float) $this->mark;
    }
}
