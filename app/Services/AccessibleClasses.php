<?php

namespace App\Services;

use App\Models\SchoolClass;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use Illuminate\Support\Collection;

/** The class lists offered in dropdowns. Authorisation itself is in the policy. */
class AccessibleClasses
{
    /** Classes whose reports and attendance the user may see (current year by default). */
    public function viewable(Teacher $teacher, ?int $academicYearId = null): Collection
    {
        return SchoolClass::query()
            ->when($academicYearId, fn ($q) => $q->where('academic_year_id', $academicYearId), fn ($q) => $q->inCurrentYear())
            ->when(! $teacher->isAdmin() && ! $teacher->isViewer(), fn ($q) => $q->where('class_teacher_id', $teacher->id))
            ->ordered()->with(['academicYear', 'grade', 'classTeacher'])
            ->get();
    }

    /** Classes in which the user may enter at least one subject's marks. */
    public function forMarks(Teacher $teacher): Collection
    {
        return SchoolClass::inCurrentYear()->ordered()->with(['academicYear', 'grade'])
            ->when(! $teacher->isAdmin(), fn ($q) => $q->where(fn ($w) => $w
                ->where('class_teacher_id', $teacher->id)
                ->orWhereIn('id', TeachingAssignment::where('teacher_id', $teacher->id)->select('class_id'))))
            ->get();
    }

    /** Classes in which the user may take attendance. */
    public function forAttendance(Teacher $teacher): Collection
    {
        return SchoolClass::inCurrentYear()->ordered()->with('academicYear')
            ->when(! $teacher->isAdmin(), fn ($q) => $q->where('class_teacher_id', $teacher->id))
            ->get();
    }
}
