<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\SchoolClass;
use Illuminate\Support\Facades\DB;

/** Moves students into the next academic year's classes. Safe to run twice. */
class PromotionService
{
    public function __construct(private EnrolmentService $enrolments, private StudentSubjects $subjects) {}

    /**
     * @param  array<int, string>  $mapping  old class id => "" (skip), "create", or a class id of the new year
     * @return int number of students promoted
     */
    public function promote(AcademicYear $from, AcademicYear $to, array $mapping): int
    {
        return DB::transaction(function () use ($from, $to, $mapping) {
            $count = 0;
            $classes = SchoolClass::where('academic_year_id', $from->id)->with('grade')->get();

            foreach ($classes as $old) {
                $choice = (string) ($mapping[$old->id] ?? '');

                if ($choice === '') {
                    continue;
                }

                $new = $choice === 'create'
                    ? $this->nextClass($old, $to)
                    : SchoolClass::where('academic_year_id', $to->id)->findOrFail((int) $choice);

                if (! $new) {
                    continue;
                }

                $new->load(['grade', 'academicYear']);
                $allowed = $this->subjects->choosable($new->grade)->pluck('id')->all();

                $enrolments = $old->enrolments()->whereNull('left_on')
                    ->whereHas('student', fn ($q) => $q->where('status', 'active'))
                    ->with('student')->get();

                foreach ($enrolments as $enrolment) {
                    if ($this->enrolments->openEnrolment($enrolment->student, $to->id)) {
                        continue;
                    }

                    $this->enrolments->enrol($enrolment->student, $new, $to->start_date);
                    $carried = array_intersect($this->subjects->chosenIds($enrolment->student, $from->id), $allowed);
                    $this->subjects->sync($enrolment->student, $to->id, $carried);
                    $count++;
                }
            }

            return $count;
        });
    }

    /** Same division, one grade up. Not offered after grade 11 (stream choice) or 13. */
    public function nextClass(SchoolClass $old, AcademicYear $to): ?SchoolClass
    {
        $number = $old->grade->number;

        if (in_array($number, [11, 13], true)) {
            return null;
        }

        $grade = Grade::where('number', $number + 1)->first();

        if (! $grade) {
            return null;
        }

        return SchoolClass::firstOrCreate(
            ['academic_year_id' => $to->id, 'grade_id' => $grade->id, 'division' => $old->division],
            ['display_name' => $grade->number.'-'.$old->division],
        );
    }
}
