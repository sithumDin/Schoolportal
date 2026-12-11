<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarkSubmission extends Model
{
    use Auditable, HasFactory;

    protected $fillable = ['class_id', 'subject_id', 'term_id', 'status', 'submitted_by', 'submitted_at', 'approved_by', 'approved_at', 'return_note'];

    protected $attributes = ['status' => 'draft'];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'approved_at' => 'datetime'];
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'submitted_by');
    }

    /** Final: entered by the class teacher or an admin, or approved by one. */
    public function isSubmitted(): bool
    {
        return $this->status === 'submitted';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}
