<?php

namespace App\Services;

use App\Models\Teacher;

/**
 * Plug-in point for SMS (Notify.lk, Text.lk) or email one-time codes.
 * To enable OTP: implement this interface, bind it in AppServiceProvider and
 * add a code-entry step where required() returns true (AccountSetupController).
 */
interface OtpVerifier
{
    public function required(): bool;

    public function send(Teacher $teacher): void;

    public function verify(Teacher $teacher, string $code): bool;
}
