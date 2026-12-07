<?php

namespace App\Services;

use App\Models\AttendanceDay;
use App\Models\SchoolClass;
use App\Models\Teacher;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public function __construct(
        private ClassRoster $roster,
        private SchoolCalendar $calendar,
        private AuditLogger $audit,
    ) {}

    /** Why attendance cannot be taken on this date, or null if it can. */
    public function dateProblem(SchoolClass $class, CarbonInterface $date): ?string
    {
        $year = $class->academicYear;

        if ($date->toDateString() > today()->toDateString()) {
            return __('attendance.future_date');
        }

        if ($date->toDateString() < $year->start_date->toDateString() || $date->toDateString() > $year->end_date->toDateString()) {
            return __('attendance.outside_year');
        }

        // A day already submitted stays editable even if it was later declared a holiday.
        if (! $this->calendar->isSchoolDay($date) && ! $this->find($class, $date)) {
            return __('attendance.not_school_day');
        }

        return null;
    }

    public function find(SchoolClass $class, CarbonInterface $date): ?AttendanceDay
    {
        return AttendanceDay::where('class_id', $class->id)->whereDate('date', $date)->with('absences')->first();
    }

    /** @param  int[]  $absentIds  students who did not come */
    public function submit(SchoolClass $class, CarbonInterface $date, array $absentIds, Teacher $teacher): AttendanceDay
    {
        if ($problem = $this->dateProblem($class, $date)) {
            throw ValidationException::withMessages(['date' => $problem]);
        }

        $enrolled = $this->roster->students($class, $date);

        if ($enrolled->isEmpty()) {
            throw ValidationException::withMessages(['date' => __('attendance.no_students')]);
        }

        $absentIds = array_values(array_unique(array_map('intval', $absentIds)));
        sort($absentIds);

        if (array_diff($absentIds, $enrolled->pluck('id')->all()) !== []) {
            throw ValidationException::withMessages(['absent' => __('attendance.unknown_student')]);
        }

        return DB::transaction(function () use ($class, $date, $absentIds, $teacher, $enrolled) {
            $day = $this->find($class, $date);
            $before = $day ? $day->absences->pluck('student_id')->sort()->values()->all() : null;
            $day ??= AttendanceDay::create(['class_id' => $class->id, 'date' => $date->toDateString()]);

            $day->fill(['submitted_by' => $teacher->id, 'submitted_at' => now()])->save();
            $day->absences()->delete();
            $day->absences()->createMany(array_map(fn ($id) => ['student_id' => $id], $absentIds));

            if ($before !== $absentIds) {
                $numbers = fn (array $ids) => $enrolled->whereIn('id', $ids)->pluck('admission_no')->values()->all();

                $this->audit->log(
                    $before === null ? 'attendance.submitted' : 'attendance.updated',
                    $day,
                    $before === null ? null : ['absent' => $numbers($before)],
                    ['class' => $class->display_name, 'date' => $date->toDateString(), 'absent' => $numbers($absentIds)],
                    $teacher->id,
                );
            }

            return $day->load('absences');
        });
    }
}
