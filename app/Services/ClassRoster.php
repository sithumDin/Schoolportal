<?php

namespace App\Services;

use App\Enums\SubjectType;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Answers "who is in this class" and "which subjects does each student take". */
class ClassRoster
{
    /** Students enrolled on the given date, in admission number order. */
    public function students(SchoolClass $class, CarbonInterface $date): Collection
    {
        return Student::query()
            ->whereIn('id', $class->enrolments()->activeOn($date)->select('student_id'))
            ->orderByAdmission()
            ->get();
    }

    /**
     * Subjects of a class: core subjects of its grade, plus any chosen by one of
     * the students or assigned to a teacher.
     */
    public function subjects(SchoolClass $class, Collection $students): Collection
    {
        $chosen = DB::table('student_subjects')
            ->where('academic_year_id', $class->academic_year_id)
            ->whereIn('student_id', $students->pluck('id'))
            ->distinct()->pluck('subject_id');

        $assigned = TeachingAssignment::where('class_id', $class->id)->pluck('subject_id');

        return Subject::query()
            ->where(function ($query) use ($class, $chosen, $assigned) {
                $query->where(fn ($q) => $q->where('type', SubjectType::Core->value)
                    ->whereHas('grades', fn ($g) => $g->where('grades.id', $class->grade_id)))
                    ->orWhereIn('id', $chosen->merge($assigned));
            })
            ->ordered()
            ->get();
    }

    /** @return array<int, array<int, true>> [student id => [subject id => true]] */
    public function subjectMap(SchoolClass $class, Collection $students, Collection $subjects): array
    {
        $core = $subjects->where('type', SubjectType::Core)->pluck('id');

        $choices = DB::table('student_subjects')
            ->where('academic_year_id', $class->academic_year_id)
            ->whereIn('student_id', $students->pluck('id'))
            ->get(['student_id', 'subject_id'])
            ->groupBy('student_id');

        $map = [];

        foreach ($students as $student) {
            $ids = $core->merge(($choices[$student->id] ?? collect())->pluck('subject_id'));
            $map[$student->id] = array_fill_keys($ids->all(), true);
        }

        return $map;
    }

    public function studentsTaking(SchoolClass $class, Subject $subject, CarbonInterface $date): Collection
    {
        $students = $this->students($class, $date);

        if ($subject->type === SubjectType::Core) {
            return $students;
        }

        $takers = DB::table('student_subjects')
            ->where('academic_year_id', $class->academic_year_id)
            ->where('subject_id', $subject->id)
            ->pluck('student_id')->flip();

        return $students->filter(fn (Student $s) => $takers->has($s->id))->values();
    }
}
