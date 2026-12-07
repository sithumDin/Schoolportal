<?php

namespace App\Http\Controllers;

use App\Enums\SubjectType;
use App\Exports\TableExport;
use App\Http\Controllers\Concerns\SelectsClass;
use App\Models\SchoolClass;
use App\Models\Term;
use App\Services\AttendanceSummaryService;
use App\Services\ClassRoster;
use App\Services\MarkStatisticsService;
use App\Services\RangeReportService;
use App\Services\SchoolSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Reports are print-ready HTML pages (browser print / Save as PDF) with an
 * Excel download. All figures come from the service classes.
 */
class ReportController extends Controller
{
    use SelectsClass;

    public const REPORTS = ['marks', 'progress', 'range1', 'range2', 'office', 'register'];

    public function __construct(
        private MarkStatisticsService $statistics,
        private RangeReportService $ranges,
        private AttendanceSummaryService $attendance,
        private ClassRoster $roster,
        private SchoolSettings $settings,
    ) {}

    public static function title(string $report, SchoolSettings $settings): string
    {
        if (str_starts_with($report, 'range')) {
            [$min, $max] = $settings->range((int) substr($report, 5));

            return __("reports.$report", ['min' => $min, 'max' => $max]);
        }

        return __("reports.$report");
    }

    public function index(Request $request)
    {
        $selection = $this->selectClass($request);

        return view('reports.index', $selection + [
            'reports' => collect(self::REPORTS)->mapWithKeys(fn ($r) => [$r => self::title($r, $this->settings)]),
        ]);
    }

    public function show(Request $request, string $report)
    {
        $selection = $this->selectClass($request);
        ['class' => $class, 'year' => $year] = $selection;
        $title = self::title($report, $this->settings);

        $term = $year?->terms->firstWhere('id', (int) $request->query('term')) ?? $year?->defaultTerm();

        if (! $class || ! $term) {
            abort_unless($request->user()->isAdmin() || $request->user()->isViewer(), 403);

            return view('reports.empty', compact('title'));
        }

        Gate::authorize('view', $class);

        $data = match ($report) {
            'marks' => $this->markSheet($class, $term, $request),
            'progress' => $this->progress($class, $term, $request),
            'range1', 'range2' => $this->range($class, $term, (int) substr($report, 5)),
            'office' => $this->office($class, $term),
            'register' => $this->register($class, $term),
        };

        if ($request->boolean('export')) {
            $rows = [
                [$this->settings->schoolName()],
                ["$title — {$class->display_name} — {$term->displayName()} — {$year->name}"],
                [__('app.class_teacher').': '.($class->classTeacher?->displayName() ?? '—')],
                [],
                ...$this->excelRows($report, $data),
            ];

            return Excel::download(new TableExport($rows, $class->display_name, [1, 2, 5]), "$report-{$class->display_name}-term{$term->number}.xlsx");
        }

        $view = str_starts_with($report, 'range') ? 'reports.range' : "reports.$report";

        return view($view, $selection + $data + compact('term', 'report', 'title') + ['settings' => $this->settings]);
    }

    private function markSheet(SchoolClass $class, Term $term, Request $request): array
    {
        $sheet = $this->statistics->sheet($class, $term);
        $sort = $request->query('sort') === 'rank' ? 'rank' : 'admission';

        if ($sort === 'rank') {
            // Stable sort: equal ranks stay in admission order; unranked go last.
            uasort($sheet['rows'], fn ($a, $b) => ($a['rank'] ?? PHP_INT_MAX) <=> ($b['rank'] ?? PHP_INT_MAX));
        }

        return compact('sheet', 'sort');
    }

    private function progress(SchoolClass $class, Term $term, Request $request): array
    {
        $sheet = $this->statistics->sheet($class, $term);
        $selected = (int) $request->query('student');

        return [
            'sheet' => $sheet,
            'selected' => $selected,
            'pages' => $selected ? array_intersect_key($sheet['rows'], [$selected => 1]) : $sheet['rows'],
            'attendanceRows' => $this->attendance->term($class, $term),
            'ranked' => count(array_filter($sheet['rows'], fn ($r) => $r['rank'] !== null)),
        ];
    }

    private function range(SchoolClass $class, Term $term, int $number): array
    {
        $sheet = $this->statistics->sheet($class, $term);

        return ['sheet' => $sheet, 'result' => $this->ranges->build($sheet, ...$this->settings->range($number))];
    }

    private function office(SchoolClass $class, Term $term): array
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

    private function register(SchoolClass $class, Term $term): array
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

    private function excelRows(string $report, array $data): array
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
