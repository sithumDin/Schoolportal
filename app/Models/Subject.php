<?php

namespace App\Models;

use App\Enums\SubjectType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Subject extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'name_si', 'name_en', 'type', 'basket_group', 'display_order'];

    protected function casts(): array
    {
        return ['type' => SubjectType::class];
    }

    public function grades(): BelongsToMany
    {
        return $this->belongsToMany(Grade::class)->withTimestamps();
    }

    public function displayName(): string
    {
        return app()->getLocale() === 'si' ? $this->name_si : $this->name_en;
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('display_order')->orderBy('id');
    }
}
