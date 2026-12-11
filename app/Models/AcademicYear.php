<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicYear extends Model
{
    use Auditable, HasFactory;

    /** Changing is_current is logged by the screen that does it. */
    public function auditValues(array $values): array
    {
        return array_diff_key($values, array_flip(['is_current', 'created_at', 'updated_at']));
    }

    protected $fillable = ['name', 'start_date', 'end_date', 'is_current'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date', 'is_current' => 'boolean'];
    }

    public function terms(): HasMany
    {
        return $this->hasMany(Term::class)->orderBy('number');
    }

    public function classes(): HasMany
    {
        return $this->hasMany(SchoolClass::class);
    }

    public static function current(): ?self
    {
        return static::where('is_current', true)->first();
    }

    /** The term to show by default: today's term, else the latest one started. */
    public function defaultTerm(): ?Term
    {
        $today = today();
        $terms = $this->terms;

        return $terms->first(fn (Term $t) => $t->start_date <= $today && $t->end_date >= $today)
            ?? $terms->filter(fn (Term $t) => $t->start_date <= $today)->last()
            ?? $terms->first();
    }
}
