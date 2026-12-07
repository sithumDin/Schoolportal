<?php

namespace App\Services;

use App\Models\Teacher;

class NullOtpVerifier implements OtpVerifier
{
    public function required(): bool
    {
        return false;
    }

    public function send(Teacher $teacher): void {}

    public function verify(Teacher $teacher, string $code): bool
    {
        return true;
    }
}
