<?php

namespace App\Services;

use App\Enums\SubjectType;
use App\Models\SchoolClass;
use App\Models\Term;
use Illuminate\Support\Facades\DB;

/** Figures and Excel rows of each report; shared by the report pages and the class workbook. */
class ReportBuilder
{
    public function __construct(
        private MarkStatisticsService $statistics,
        private RangeReportService $ranges,
        private AttendanceSummaryService $attendance,
        private ClassRoster $roster,
        private SchoolSettings $settings,
    ) {}

    public function data(string $report, SchoolClass $class, Term $term, string $sort = 'admission', int $student = 0): array
    {
        return match ($report) {
            'marks' => $this->markSheet($class, $term, $sort),
            'progress' => $this->progress($class, $term, $student),
            'range1', 'range2' => $this->range($class, $term, (int) substr($report, 5)),
            'office' => $this->office($class, $term),
            'register' => $this->register($class, $term),
        };
    }

    public function markSheet(SchoolClass $class, Term $term, string $sort = 'admission'): array
    {
        $sheet = $this->statistics->sheet($class, $term);
        if ($sort === 'rank') {
            // Stable sort: equal ranks stay in admission order; unranked go last.
            uasort($sheet['rows'], fn ($a, $b) => ($a['rank'] ?? PHP_INT_MAX) <=> ($b['rank'] ?? PHP_INT_MAX));
        }

        return compact('sheet', 'sort');
    }

    public function progress(SchoolClass $class, Term $term, int $selected = 0): array
    {
        $sheet = $this->statistics->sheet($class, $term);

        return [
            'sheet' => $sheet,
            'selected' => $selected,
            'pages' => $selected ? array_intersect_key($sheet['rows'], [$selected => 1]) : $sheet['rows'],
            'attendanceRows' => $this->attendance->term($class, $term),
            'ranked' => count(array_filter($sheet['rows'], fn ($r) => $r['rank'] !== null)),
        ];
    }

    public function range(SchoolClass $class, Term $term, int $number): array
    {
        $sheet = $this->statistics->sheet($class, $term);

        return ['sheet' => $sheet, 'result' => $this->ranges->build($sheet, ...$this->settings->range($number))];
    }

    public function office(SchoolClass $class, Term $term): array
    {
        $sheet = $this->statistics->sheet($class, $term);

        return [
            'sheet' => $sheet,
            'analysis' => $this->statistics->subjectAnalysis($sheet),
            'top' => $this->statistics->topStudents($sheet),
            'boys' => $sheet['students']->where('gender', 'M')->count(),
            'girls' => $sheet['students']->where('gender', 'F')->count(),
            'percentages' => $this->attendance->percentages($this->attendance->term($class, $term)),
        ];
    }

    public function register(SchoolClass $class, Term $term): array
    {
        $students = $this->roster->students($class, $term->rosterDate());

        $choices = DB::table('student_subjects')
            ->join('subjects', 'subjects.id', '=', 'student_subjects.subject_id')
            ->where('academic_year_id', $class->academic_year_id)
            ->whereIn('student_id', $students->pluck('id'))
            ->whereIn('subjects.type', [SubjectType::Basket->value, SubjectType::AlSubject->value, SubjectType::AlCommon->value])
            ->orderBy('subjects.display_order')
            ->get(['student_id', 'name_si', 'name_en'])
            ->groupBy('student_id')
            ->map(fn ($rows) => $rows->pluck(app()->getLocale() === 'si' ? 'name_si' : 'name_en')->implode(', '));

        return [
            'students' => $students,
            'choices' => $choices,
            'boys' => $students->where('gender', 'M')->count(),
            'girls' => $students->where('gender', 'F')->count(),
        ];
    }

    public function excelRows(string $report, array $data): array
    {
        $head = [__('app.admission_no'), __('app.name')];
        $who = fn ($student) => [$student->admission_no, $student->name_with_initials];

        switch ($report) {
            case 'marks':
                $sheet = $data['sheet'];
                $rows = [[...$head, ...$sheet['subjects']->map->displayName(), __('app.total'), __('app.average'), __('reports.rank')]];

                foreach ($sheet['rows'] as $row) {
                    $cells = $sheet['subjects']->map(fn ($s) => isset($row['cells'][$s->id])
                        ? ($row['cells'][$s->id]['absent'] ? 'AB' : $row['cells'][$s->id]['mark'])
                        : null);
                    $rows[] = [...$who($row['student']), ...$cells, $row['total'], $row['average'], $row['rank']];
                }

                foreach (['average' => 'reports.class_average', 'highest' => 'reports.highest', 'lowest' => 'reports.lowest', 'count' => 'reports.entered'] as $key => $label) {
                    $rows[] = ['', __($label), ...$sheet['subjects']->map(fn ($s) => $sheet['footer'][$s->id][$key])];
                }

                return $rows;

            case 'progress':
                $rows = [[...$head, __('app.subject'), __('marks.mark'), __('app.total'), __('app.average'), __('reports.rank'), __('reports.attendance_term')]];

                foreach ($data['pages'] as $id => $row) {
                    $present = $data['attendanceRows'][$id] ?? null;

                    foreach ($data['sheet']['subjects'] as $s) {
                        if (isset($row['cells'][$s->id])) {
                            $rows[] = [...$who($row['student']), $s->displayName(),
                                $row['cells'][$s->id]['absent'] ? 'AB' : $row['cells'][$s->id]['mark'],
                                $row['total'], $row['average'], $row['rank'],
                                $present ? "{$present['present']} / {$present['possible']}" : ''];
                        }
                    }
                }

                return $rows;

            case 'range1':
            case 'range2':
                $rows = [[__('app.subject'), ...$head, __('marks.mark'), '']];

                foreach ($data['result']['sections'] as $section) {
                    foreach (['in_range' => 'reports.between', 'below' => 'reports.below'] as $key => $label) {
                        foreach ($section[$key] as $entry) {
                            $rows[] = [$section['subject']->displayName(), ...$who($entry['student']), $entry['mark'],
                                __($label, ['min' => $data['result']['min'], 'max' => $data['result']['max']])];
                        }
                    }
                }

                return $rows;

            case 'office':
                $rows = [
                    [__('app.boys'), $data['boys']], [__('app.girls'), $data['girls']], [__('app.total'), $data['boys'] + $data['girls']], [],
                    [__('app.subject'), __('reports.sat'), __('app.average'), __('reports.highest'), __('reports.lowest'), __('reports.pass'), __('reports.pass_percent'), 'A', 'B', 'C', 'S', 'W'],
                ];

                foreach ($data['sheet']['subjects'] as $s) {
                    $a = $data['analysis'][$s->id];
                    $rows[] = [$s->displayName(), $a['count'], $a['average'], $a['highest'], $a['lowest'], $a['passed'], $a['pass_percent'], ...array_values($a['grades'])];
                }

                $rows[] = [];
                $rows[] = [__('reports.top')];

                foreach ($data['top'] as $row) {
                    $rows[] = [$row['rank'], $row['student']->name_with_initials, $row['total'], $row['average']];
                }

                $rows[] = [];
                $rows[] = [__('reports.overall'), $data['sheet']['overall']];
                $rows[] = [__('reports.attendance_percent'), $data['percentages']['all'], __('app.boys'), $data['percentages']['boys'], __('app.girls'), $data['percentages']['girls']];

                return $rows;

            default:
                $rows = [[...$head, __('students.gender'), __('students.dob'), __('students.address'), __('students.phone'), __('students.guardian'), __('students.religion'), __('reports.subjects')]];

                foreach ($data['students'] as $s) {
                    $rows[] = [...$who($s), __($s->gender === 'M' ? 'students.male' : 'students.female'), $s->date_of_birth?->format('Y-m-d'),
                        $s->address, $s->phone, $s->guardian_name, $s->religion ? __('students.religions.'.$s->religion) : '', $data['choices'][$s->id] ?? ''];
                }

                $rows[] = [__('app.boys'), $data['boys'], __('app.girls'), $data['girls'], __('app.total'), $data['students']->count()];

                return $rows;
        }
    }
}
