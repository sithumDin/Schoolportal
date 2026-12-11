<?php

namespace App\Http\Controllers;

use App\Exports\TableExport;
use App\Http\Controllers\Concerns\SelectsClass;
use App\Models\AttendanceDay;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\AccessibleClasses;
use App\Services\AttendanceService;
use App\Services\AttendanceSummaryService;
use App\Services\ClassRoster;
use App\Services\SchoolCalendar;
use App\Services\SchoolSettings;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;

class AttendanceController extends Controller
{
    use SelectsClass;

    /** Daily entry. */
    public function index(Request $request, AccessibleClasses $accessible, AttendanceService $attendance, ClassRoster $roster, SchoolCalendar $calendar)
    {
        $classes = $accessible->forAttendance($request->user());
        $requested = (int) $request->query('class');

        if ($requested) {
            Gate::authorize('takeAttendance', SchoolClass::findOrFail($requested));
        }

        $class = $requested
            ? SchoolClass::with('academicYear')->find($requested)
            : ($classes->firstWhere('class_teacher_id', $request->user()->id) ?? $classes->first());

        if (! $class) {
            return view('attendance.index', ['class' => null, 'classes' => $classes]);
        }

        $date = $this->parseDate($request->query('date'));
        $problem = $attendance->dateProblem($class, $date);
        $day = $attendance->find($class, $date);
        $day?->load('submitter');
        $students = $problem ? collect() : $roster->students($class, $date);

        return view('attendance.index', [
            'classes' => $classes,
            'class' => $class,
            'date' => $date,
            'problem' => $problem,
            'day' => $day,
            'calendar' => $this->calendarMonth($class, $date, $calendar),
            'config' => [
                'students' => $students->map(fn (Student $s) => [
                    'id' => $s->id,
                    'no' => $s->admission_no,
                    'name' => $s->name_with_initials,
                    'gender' => $s->gender,
                    'absent' => (bool) $day?->absences->contains('student_id', $s->id),
                ])->values(),
                'url' => route('attendance.store', $class->id),
                'date' => $date->toDateString(),
                'messages' => [
                    'unknown' => __('attendance.unknown_number'),
                    'count' => __('attendance.live_count'),
                    'confirm' => __('attendance.confirm'),
                    'notSaved' => __('attendance.not_saved'),
                    'signedOut' => __('attendance.signed_out'),
                ],
            ],
        ]);
    }

    public function store(Request $request, SchoolClass $class, AttendanceService $attendance)
    {
        Gate::authorize('takeAttendance', $class);

        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'absent' => ['present', 'array', 'max:200'],
            'absent.*' => ['integer'],
        ]);

        $attendance->submit($class->load('academicYear'), Carbon::parse($data['date']), $data['absent'], $request->user());
        $request->session()->flash('status', __('attendance.submitted_ok'));

        return response()->json(['redirect' => route('attendance.index', ['class' => $class->id, 'date' => $data['date']])]);
    }

    public function monthly(Request $request, AttendanceSummaryService $summary, SchoolSettings $settings)
    {
        $selection = $this->selectClass($request);
        ['class' => $class, 'year' => $year] = $selection;

        $default = today()->min($year?->end_date ?? today())->format('Y-m');
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('month')) ? $request->query('month') : $default;

        $data = null;

        if ($class) {
            Gate::authorize('view', $class);
            $data = $summary->monthly($class, (int) substr($month, 0, 4), (int) substr($month, 5, 2));
        }

        if ($data && $request->boolean('export')) {
            return $this->exportMonthly($class, $month, $data, $settings);
        }

        return view('attendance.monthly', $selection + compact('month', 'data'));
    }

    public function annual(Request $request, AttendanceSummaryService $summary, SchoolSettings $settings)
    {
        $selection = $this->selectClass($request);
        ['class' => $class, 'year' => $year] = $selection;
        $data = null;

        if ($class) {
            Gate::authorize('view', $class);
            $data = $summary->annual($class, $year);
        }

        if ($data && $request->boolean('export')) {
            return $this->exportAnnual($class, $data, $settings);
        }

        return view('attendance.annual', $selection + compact('data'));
    }

    private function parseDate(mixed $value): Carbon
    {
        if (is_string($value) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return Carbon::parse($value);
        }

        return today();
    }

    /** One month of cells so that missing days stand out. */
    private function calendarMonth(SchoolClass $class, Carbon $date, SchoolCalendar $calendar): array
    {
        $first = CarbonImmutable::parse($date)->startOfMonth();
        $last = $first->endOfMonth()->startOfDay();
        $schoolDays = array_flip($calendar->schoolDays($first, $last));
        $submitted = AttendanceDay::where('class_id', $class->id)
            ->whereDate('date', '>=', $first)->whereDate('date', '<=', $last)
            ->get()->mapWithKeys(fn ($d) => [$d->date->toDateString() => true]);

        $cells = [];
        $today = today()->toDateString();
        $yearStart = $class->academicYear->start_date->toDateString();

        for ($d = $first; $d->lte($last); $d = $d->addDay()) {
            $key = $d->toDateString();
            $cells[$key] = match (true) {
                isset($submitted[$key]) => 'done',
                $key > $today || $key < $yearStart => 'future',
                isset($schoolDays[$key]) => 'missing',
                default => 'off',
            };
        }

        return [
            'month' => $first->format('Y-m'),
            'offset' => $first->dayOfWeekIso - 1,
            'cells' => $cells,
            'previous' => $first->subDay()->toDateString(),
            'next' => $last->addDay()->toDateString() <= $today ? $last->addDay()->toDateString() : null,
        ];
    }

    private function exportMonthly(SchoolClass $class, string $month, array $data, SchoolSettings $settings)
    {
        $heading = [__('app.admission_no'), __('app.name')];

        foreach ($data['weeks'] as $i => $dates) {
            foreach ($dates as $date) {
                $heading[] = substr($date, 8);
            }
            $heading[] = __('attendance.week', ['n' => $i + 1]);
        }

        $heading[] = __('attendance.days_present');

        $rows = [[$settings->schoolName()], [__('attendance.monthly').' — '.$class->display_name.' — '.$month], $heading];
        $totals = ['', __('attendance.week_total')];

        foreach ($data['rows'] as $row) {
            $line = [$row['student']->admission_no, $row['student']->name_with_initials];

            foreach ($data['weeks'] as $i => $dates) {
                foreach ($dates as $date) {
                    $line[] = match ($row['cells'][$date]) {
                        true => '✓', false => '✗', default => '–'
                    };
                }
                $line[] = $row['weeks'][$i];
            }

            $line[] = $row['present'];
            $rows[] = $line;
        }

        foreach ($data['weeks'] as $i => $dates) {
            array_push($totals, ...array_fill(0, count($dates), ''));
            $totals[] = $data['week_totals'][$i];
        }

        $totals[] = $data['totals']['all'];
        $rows[] = $totals;
        $rows[] = [];

        foreach ([
            [__('attendance.school_days'), $data['school_days']],
            [__('attendance.girls_total'), $data['totals']['girls']],
            [__('attendance.boys_total'), $data['totals']['boys']],
            [__('attendance.class_total'), $data['totals']['all']],
            [__('attendance.girls_average'), $data['averages']['girls']],
            [__('attendance.boys_average'), $data['averages']['boys']],
            [__('attendance.class_average'), $data['averages']['all']],
        ] as [$label, $value]) {
            $rows[] = ['', $label, $value];
        }

        return Excel::download(new TableExport($rows, $month, [1, 2, 3]), "attendance-{$class->display_name}-{$month}.xlsx");
    }

    private function exportAnnual(SchoolClass $class, array $data, SchoolSettings $settings)
    {
        $months = $data['months'];
        $rows = [
            [$settings->schoolName()],
            [__('attendance.annual').' — '.$class->display_name.' — '.$class->academicYear->name],
            [__('app.admission_no'), __('app.name'), ...$months, __('app.total'), __('attendance.percent')],
        ];

        foreach ($data['rows'] as $row) {
            $rows[] = [$row['student']->admission_no, $row['student']->name_with_initials, ...array_values($row['months']), $row['present'], $row['percent']];
        }

        foreach ([
            ['attendance.class_total', fn ($f) => $f['totals']['all']],
            ['attendance.girls_total', fn ($f) => $f['totals']['girls']],
            ['attendance.boys_total', fn ($f) => $f['totals']['boys']],
            ['attendance.school_days', fn ($f) => $f['school_days']],
            ['attendance.girls_average', fn ($f) => $f['averages']['girls']],
            ['attendance.boys_average', fn ($f) => $f['averages']['boys']],
        ] as [$label, $pick]) {
            $rows[] = ['', __($label), ...array_map(fn ($m) => $pick($data['per_month'][$m]), $months), $pick($data)];
        }

        return Excel::download(new TableExport($rows, $class->academicYear->name, [1, 2, 3]), "attendance-{$class->display_name}-{$class->academicYear->name}.xlsx");
    }
}
