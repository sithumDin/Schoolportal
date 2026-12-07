<?php

namespace App\Enums;

enum TeacherStatus: string
{
    case NotRegistered = 'not_registered';
    case Pending = 'pending';
    case Active = 'active';
    case Disabled = 'disabled';

    public function label(): string
    {
        return __('app.teacher_status.'.$this->value);
    }

    public function badge(): string
    {
        return match ($this) {
            self::Active => 'badge-green',
            self::Pending => 'badge-amber',
            self::Disabled => 'badge-red',
            self::NotRegistered => 'badge-grey',
        };
    }
}
