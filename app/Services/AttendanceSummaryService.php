<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\AttendanceDay;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Term;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * All attendance arithmetic. A "school day" is a date the class submitted
 * attendance for. A student counts only for the days they were enrolled.
 * Average = total attendance of the group / number of school days.
 */
class AttendanceSummaryService
{
    /**
     * @return array{
     *   dates: string[], weeks: array<int, string[]>, rows: array, week_totals: int[],
     *   school_days: int, totals: array, averages: array
     * }
     */
    public function monthly(SchoolClass $class, int $year, int $month): array
    {
        $from = CarbonImmutable::create($year, $month, 1);
        $data = $this->load($class, $from, $from->endOfMonth());

        // Monday-to-Sunday weeks, cut off at the month's edges.
        $weeks = array_values(collect($data['dates'])
            ->groupBy(fn (string $d) => CarbonImmutable::parse($d)->startOfWeek(CarbonInterface::MONDAY)->toDateString())
            ->map->all()->all());

        $rows = [];
        $weekTotals = array_fill(0, count($weeks), 0);

        foreach ($data['students'] as $student) {
            $cells = $data['cells'][$student->id];
            $perWeek = [];

            foreach ($weeks as $i => $dates) {
                $perWeek[$i] = count(array_filter($dates, fn ($d) => $cells[$d] === true));
                $weekTotals[$i] += $perWeek[$i];
            }

            $rows[] = ['student' => $student, 'cells' => $cells, 'weeks' => $perWeek, 'present' => array_sum($perWeek)];
        }

        return [
            'dates' => $data['dates'],
            'weeks' => $weeks,
            'rows' => $rows,
            'week_totals' => $weekTotals,
        ] + $this->groupFigures($rows, count($data['dates']));
    }

    /** Month columns across an academic year. */
    public function annual(SchoolClass $class, AcademicYear $academicYear): array
    {
        $data = $this->load($class, $academicYear->start_date->toImmutable(), $academicYear->end_date->toImmutable());

        $months = [];

        for ($m = $academicYear->start_date->toImmutable()->startOfMonth(); $m->lte($academicYear->end_date); $m = $m->addMonth()) {
            $months[] = $m->format('Y-m');
        }

        $datesByMonth = collect($data['dates'])->groupBy(fn ($d) => substr($d, 0, 7));
        $rows = [];

        foreach ($data['students'] as $student) {
            $cells = $data['cells'][$student->id];
            $perMonth = [];

            foreach ($months as $month) {
                $perMonth[$month] = $datesByMonth->get($month, collect())->filter(fn ($d) => $cells[$d] === true)->count();
            }

            $enrolledDays = count(array_filter($cells, fn ($c) => $c !== null));
            $present = array_sum($perMonth);

            $rows[] = [
                'student' => $student,
                'months' => $perMonth,
                'present' => $present,
                'possible' => $enrolledDays,
                'percent' => $enrolledDays ? round($present * 100 / $enrolledDays, 1) : null,
            ];
        }

        $perMonth = [];

        foreach ($months as $month) {
            $monthRows = array_map(fn ($r) => ['student' => $r['student'], 'present' => $r['months'][$month]], $rows);
            $perMonth[$month] = $this->groupFigures($monthRows, $datesByMonth->get($month, collect())->count());
        }

        return ['months' => $months, 'rows' => $rows, 'per_month' => $perMonth]
            + $this->groupFigures($rows, count($data['dates']));
    }

    /** One student's attendance in a term, for the term report. Keyed by student id. */
    public function term(SchoolClass $class, Term $term): array
    {
        $data = $this->load($class, $term->start_date->toImmutable(), $term->end_date->toImmutable());
        $result = [];

        foreach ($data['students'] as $student) {
            $cells = array_filter($data['cells'][$student->id], fn ($c) => $c !== null);
            $result[$student->id] = ['present' => count(array_filter($cells)), 'possible' => count($cells), 'gender' => $student->gender];
        }

        return $result;
    }

    /** Attendance percentage of all / boys / girls, from term() rows. */
    public function percentages(array $termRows): array
    {
        $percent = function (array $rows) {
            $possible = array_sum(array_column($rows, 'possible'));

            return $possible ? round(array_sum(array_column($rows, 'present')) * 100 / $possible, 1) : null;
        };

        return [
            'all' => $percent($termRows),
            'boys' => $percent(array_filter($termRows, fn ($r) => $r['gender'] === 'M')),
            'girls' => $percent(array_filter($termRows, fn ($r) => $r['gender'] === 'F')),
        ];
    }

    private function groupFigures(array $rows, int $schoolDays): array
    {
        $sum = fn (?string $gender) => array_sum(array_map(
            fn ($r) => $gender === null || $r['student']->gender === $gender ? $r['present'] : 0,
            $rows,
        ));

        $totals = ['girls' => $sum('F'), 'boys' => $sum('M'), 'all' => $sum(null)];

        return [
            'school_days' => $schoolDays,
            'totals' => $totals,
            'averages' => array_map(fn ($t) => $schoolDays ? round($t / $schoolDays, 2) : null, $totals),
        ];
    }

    /**
     * cells[student][date] is true (present), false (absent) or null (not enrolled).
     *
     * @return array{dates: string[], students: Collection, cells: array}
     */
    private function load(SchoolClass $class, CarbonInterface $from, CarbonInterface $to): array
    {
        $days = AttendanceDay::where('class_id', $class->id)
            ->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)
            ->with('absences')->orderBy('date')->get();

        $enrolments = $class->enrolments()->overlapping($from, $to)->get()->groupBy('student_id');
        $students = Student::whereIn('id', $enrolments->keys())->orderByAdmission()->get();

        $cells = [];

        foreach ($students as $student) {
            $cells[$student->id] = [];
        }

        foreach ($days as $day) {
            $absent = $day->absences->pluck('student_id')->flip();

            foreach ($students as $student) {
                $enrolled = $enrolments[$student->id]->contains(fn ($e) => $e->covers($day->date));
                $cells[$student->id][$day->date->toDateString()] = $enrolled ? ! $absent->has($student->id) : null;
            }
        }

        return [
            'dates' => $days->map(fn ($d) => $d->date->toDateString())->all(),
            'students' => $students,
            'cells' => $cells,
        ];
    }
}
