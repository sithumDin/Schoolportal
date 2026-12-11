<?php

namespace App\Enums;

/**
 * Core subjects apply to every student in the grade. All other types are chosen
 * per student through the student_subjects table.
 */
enum SubjectType: string
{
    case Core = 'core';
    case Religion = 'religion';
    case Aesthetic = 'aesthetic';
    case Basket = 'basket';
    case AlSubject = 'al_subject';
    case AlCommon = 'al_common';

    public function label(): string
    {
        return __('app.subject_type.'.$this->value);
    }

    /** A/L common subjects are not part of a student's total, average or rank. */
    public function countsTowardTotal(): bool
    {
        return $this !== self::AlCommon;
    }
}
