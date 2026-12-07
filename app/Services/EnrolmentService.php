<?php

namespace App\Services;

use App\Models\Enrolment;
use App\Models\Mark;
use App\Models\SchoolClass;
use App\Models\Student;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/** The only place that changes class_student, so a student has one open class per year. */
class EnrolmentService
{
    /** Puts a student into a class, moving them out of their current class if needed. */
    public function enrol(Student $student, SchoolClass $class, CarbonInterface $from): Enrolment
    {
        return DB::transaction(function () use ($student, $class, $from) {
            $open = $this->openEnrolment($student, $class->academic_year_id);

            if ($open && $open->class_id === $class->id) {
                return $open;
            }

            if ($open) {
                // Marks of terms still open follow the student to the new class.
                Mark::where('student_id', $student->id)
                    ->where('class_id', $open->class_id)
                    ->whereIn('term_id', $class->academicYear->terms()->where('is_open_for_marks', true)->select('id'))
                    ->update(['class_id' => $class->id]);

                // Moved on or before the day they joined: a correction, not a transfer.
                if ($from->toDateString() <= $open->joined_on->toDateString()) {
                    $open->update(['class_id' => $class->id]);

                    return $open;
                }

                $open->update(['left_on' => $from->copy()->subDay()]);
            }

            return Enrolment::updateOrCreate(
                ['class_id' => $class->id, 'student_id' => $student->id, 'joined_on' => $from->toDateString()],
                ['academic_year_id' => $class->academic_year_id, 'left_on' => null],
            );
        });
    }

    public function openEnrolment(Student $student, int $academicYearId): ?Enrolment
    {
        return Enrolment::where('student_id', $student->id)
            ->where('academic_year_id', $academicYearId)
            ->whereNull('left_on')
            ->first();
    }

    /** Marks the student as having left the school. $lastDay is their last day. */
    public function leave(Student $student, CarbonInterface $lastDay): void
    {
        DB::transaction(function () use ($student, $lastDay) {
            $student->enrolments()->whereNull('left_on')->get()
                ->each(fn (Enrolment $e) => $e->update(['left_on' => $lastDay->max($e->joined_on)]));
            $student->update(['status' => 'left']);
        });
    }

    /** First day of the year, or today once the class has started taking attendance. */
    public function defaultJoinDate(SchoolClass $class): CarbonInterface
    {
        $started = DB::table('attendance_days')->where('class_id', $class->id)->exists();

        return $started ? today() : $class->academicYear->start_date;
    }
}
