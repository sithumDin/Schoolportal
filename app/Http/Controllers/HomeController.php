<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\MarkSubmission;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Services\AttendanceService;
use App\Services\ClassRoster;
use App\Services\DailyOverview;
use App\Services\ImportService;
use App\Services\SchoolCalendar;
use App\Services\SchoolSettings;
use App\Support\Navigation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class HomeController extends Controller
{
    public function dashboard(Request $request, ClassRoster $roster, AttendanceService $attendance, SchoolCalendar $calendar, DailyOverview $overview)
    {
        $user = $request->user();
        $year = AcademicYear::current();
        $term = $year?->defaultTerm();
        $class = $user->currentClass()?->load('academicYear');
        $status = null;

        if ($class && $term) {
            $subjects = $roster->subjects($class, $roster->students($class, $term->rosterDate()));
            $status = [
                'done' => MarkSubmission::where(['class_id' => $class->id, 'term_id' => $term->id, 'status' => 'submitted'])
                    ->whereIn('subject_id', $subjects->pluck('id'))->count(),
                'total' => $subjects->count(),
                'attendance' => $attendance->find($class, today()) ? 'done' : ($calendar->isSchoolDay(today()) ? 'pending' : 'holiday'),
            ];
        }

        // The principal (admin) sees every class and term of this year; a class teacher sees their own class.
        $waiting = match (true) {
            $user->isAdmin() => MarkSubmission::where('status', 'pending')
                ->whereHas('schoolClass', fn ($q) => $q->inCurrentYear()),
            $class && $term => MarkSubmission::where(['class_id' => $class->id, 'term_id' => $term->id, 'status' => 'pending']),
            default => null,
        };
        $waiting = $waiting?->with(['schoolClass', 'subject', 'term', 'submitter'])
            ->orderBy('class_id')->orderBy('term_id')->get() ?? collect();

        return view('dashboard', [
            'daily' => $user->isAdmin() && $year ? $overview->build() : null,
            'waiting' => $waiting,
            'year' => $year,
            'term' => $term,
            'class' => $class,
            'status' => $status,
            'cards' => Navigation::main($user),
            'adminCards' => Navigation::admin($user),
            'assignments' => TeachingAssignment::where('teacher_id', $user->id)
                ->whereHas('schoolClass', fn ($q) => $q->inCurrentYear())
                ->with(['schoolClass', 'subject'])->get(),
            'submissions' => $term
                ? MarkSubmission::where('term_id', $term->id)->get()->keyBy(fn (MarkSubmission $s) => $s->class_id.':'.$s->subject_id)
                : collect(),
            'pending' => $user->isAdmin() ? Teacher::where('status', 'pending')->count() : 0,
        ]);
    }

    public function menu(Request $request)
    {
        return view('menu', [
            'cards' => Navigation::main($request->user()),
            'adminCards' => Navigation::admin($request->user()),
        ]);
    }

    public function locale(Request $request, string $locale)
    {
        $request->session()->put('locale', $locale);
        $request->user()?->update(['locale' => $locale]);

        return back();
    }

    public function logo(SchoolSettings $settings)
    {
        $path = $settings->get('logo_path');
        abort_unless($path !== '' && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'public, max-age=86400']);
    }

    public function importTemplate(string $type, ImportService $imports)
    {
        return $imports->template($type);
    }
}
