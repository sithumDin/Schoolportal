<?php

namespace App\Http\Controllers;

use App\Exports\TableExport;
use App\Http\Controllers\Concerns\SelectsClass;
use App\Models\AttendanceDay;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\AccessibleClasses;
use App\Services\AttendanceExportRows;
use App\Services\AttendanceService;
use App\Services\AttendanceSummaryService;
use App\Services\ClassRoster;
use App\Services\SchoolCalendar;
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

    public function monthly(Request $request, AttendanceSummaryService $summary, AttendanceExportRows $rows)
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
            return Excel::download(new TableExport($rows->monthly($class, $month, $data), $month, [1, 2, 3]), "attendance-{$class->display_name}-{$month}.xlsx");
        }

        return view('attendance.monthly', $selection + compact('month', 'data'));
    }

    public function annual(Request $request, AttendanceSummaryService $summary, AttendanceExportRows $rows)
    {
        $selection = $this->selectClass($request);
        ['class' => $class, 'year' => $year] = $selection;
        $data = null;

        if ($class) {
            Gate::authorize('view', $class);
            $data = $summary->annual($class, $year);
        }

        if ($data && $request->boolean('export')) {
            return Excel::download(new TableExport($rows->annual($class, $data), $class->academicYear->name, [1, 2, 3]), "attendance-{$class->display_name}-{$class->academicYear->name}.xlsx");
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
}
