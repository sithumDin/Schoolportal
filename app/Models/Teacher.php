<?php

namespace App\Models;

use App\Enums\Role;
use App\Enums\TeacherStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Teacher extends Authenticatable
{
    use Auditable, HasFactory;

    protected $fillable = [
        'name', 'name_with_initials', 'nic', 'teacher_no', 'phone', 'email',
        'password', 'role', 'status', 'must_change_password', 'locale',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['role' => 'teacher', 'status' => 'not_registered', 'locale' => 'si', 'must_change_password' => false];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => Role::class,
            'status' => TeacherStatus::class,
            'must_change_password' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isViewer(): bool
    {
        return $this->role === Role::Viewer;
    }

    public function isActive(): bool
    {
        return $this->status === TeacherStatus::Active;
    }

    public function displayName(): string
    {
        return $this->name_with_initials ?: $this->name;
    }

    public function classesInCharge(): HasMany
    {
        return $this->hasMany(SchoolClass::class, 'class_teacher_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class);
    }

    /** The class this teacher is class teacher of in the current academic year. */
    public function currentClass(): ?SchoolClass
    {
        return $this->classesInCharge()
            ->whereHas('academicYear', fn ($q) => $q->where('is_current', true))
            ->first();
    }

    /** Secrets and bookkeeping stay out; password changes have their own log line. */
    public function auditValues(array $values): array
    {
        return array_diff_key($values, array_flip(['password', 'remember_token', 'must_change_password', 'created_at', 'updated_at', 'locale']));
    }
}
