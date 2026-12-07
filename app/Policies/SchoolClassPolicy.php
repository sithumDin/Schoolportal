<?php

namespace App\Policies;

use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;

/**
 * Who may do what with a class. Writing depends on being assigned to the class
 * (this includes viewers who also teach) in the current year; admins may do
 * everything.
 */
class SchoolClassPolicy
{
    /** Reports, attendance summaries and student details of the class. */
    public function view(Teacher $teacher, SchoolClass $class): bool
    {
        return $teacher->isAdmin() || $teacher->isViewer() || $this->isClassTeacher($teacher, $class);
    }

    public function takeAttendance(Teacher $teacher, SchoolClass $class): bool
    {
        return $teacher->isAdmin() || ($this->isClassTeacher($teacher, $class) && $this->isCurrent($class));
    }

    public function manageStudents(Teacher $teacher, SchoolClass $class): bool
    {
        return $teacher->isAdmin() || ($this->isClassTeacher($teacher, $class) && $this->isCurrent($class));
    }

    /** Marks entered by other teachers are checked by the class's own teacher. */
    public function approveMarks(Teacher $teacher, SchoolClass $class): bool
    {
        return $teacher->isAdmin() || ($this->isClassTeacher($teacher, $class) && $this->isCurrent($class));
    }

    public function enterMarks(Teacher $teacher, SchoolClass $class, Subject $subject): bool
    {
        if ($teacher->isAdmin()) {
            return true;
        }

        return $this->isCurrent($class) && ($this->isClassTeacher($teacher, $class)
            || TeachingAssignment::where([
                'class_id' => $class->id,
                'subject_id' => $subject->id,
                'teacher_id' => $teacher->id,
            ])->exists());
    }

    private function isClassTeacher(Teacher $teacher, SchoolClass $class): bool
    {
        return $class->class_teacher_id === $teacher->id;
    }

    /** Past years are history: teachers can still read them but not change them. */
    private function isCurrent(SchoolClass $class): bool
    {
        return $class->academicYear()->where('is_current', true)->exists();
    }
}
