<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Viewer = 'viewer';
    case Teacher = 'teacher';

    public function label(): string
    {
        return __('app.role.'.$this->value);
    }
}
