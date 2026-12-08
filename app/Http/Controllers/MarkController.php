<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\Mark;
use App\Models\MarkSubmission;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Services\AccessibleClasses;
use App\Services\ClassRoster;
use App\Services\MarkEntryService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MarkController extends Controller
{
    /** Choose term, class and subject. */
    public function index(Request $request, AccessibleClasses $accessible, ClassRoster $roster)
    {
        $user = $request->user();
        $year = AcademicYear::current();
        $terms = $year?->terms ?? collect();
        $default = $year?->defaultTerm();

        if ($default && ! $default->is_open_for_marks) {
            $default = $terms->firstWhere('is_open_for_marks', true) ?? $default;
        }

        $term = $terms->firstWhere('id', (int) $request->query('term')) ?? $default;
        $classes = $accessible->forMarks($user);
        $class = $classes->firstWhere('id', (int) $request->query('class'))
            // Nothing chosen yet: open the teacher's own class, so subjects are one tap away.
            ?? $classes->firstWhere('class_teacher_id', $user->id)
            ?? $classes->first();
        $subjects = collect();

        if ($class && $term) {
            $students = $roster->students($class, $term->rosterDate());
            $submissions = MarkSubmission::where(['class_id' => $class->id, 'term_id' => $term->id])
                ->with('submitter')->get()->keyBy('subject_id');

            $subjects = $roster->subjects($class, $students)
                ->filter(fn (Subject $s) => $user->can('enterMarks', [$class, $s]))
                ->map(fn (Subject $s) => ['subject' => $s, 'submission' => $submissions->get($s->id)])
                // "Edit marks" lists only what has something to correct.
                ->when($request->boolean('edit'), fn ($list) => $list->whereNotNull('submission'));
        }

        return view('marks.index', compact('year', 'terms', 'term', 'classes', 'class', 'subjects') + ['editing' => $request->boolean('edit')]);
    }

    public function edit(Request $request, SchoolClass $class, Subject $subject, Term $term, ClassRoster $roster)
    {
        $this->check($class, $subject, $term);

        $students = $roster->studentsTaking($class, $subject, $term->rosterDate());
        $marks = Mark::where(['subject_id' => $subject->id, 'term_id' => $term->id])
            ->whereIn('student_id', $students->pluck('id'))->get()->keyBy('student_id');
        $submission = MarkSubmission::where(['class_id' => $class->id, 'subject_id' => $subject->id, 'term_id' => $term->id])
            ->with('submitter')->first();

        $classMarks = Mark::where(['class_id' => $class->id, 'subject_id' => $subject->id, 'term_id' => $term->id]);
        $enteredBy = $submission?->submitter
            ?? (clone $classMarks)->whereNotNull('entered_by')->with('enterer')->oldest()->first()?->enterer;
        $lastEdit = (clone $classMarks)->whereNotNull('updated_by')->with('editor')->latest('updated_at')->first();

        $route = [$class->id, $subject->id, $term->id];

        $canApprove = $request->user()->can('approveMarks', $class);

        return view('marks.edit', [
            'canApprove' => $canApprove,
            'fingerprint' => app(MarkEntryService::class)->fingerprint($class, $subject, $term),
            'class' => $class,
            'subject' => $subject,
            'term' => $term,
            'submission' => $submission,
            'enteredBy' => $enteredBy,
            'lastEdit' => $lastEdit,
            'history' => $this->history((clone $classMarks)->with('student')->get()->keyBy('id')),
            'config' => [
                'students' => $students->map(fn (Student $s) => [
                    'id' => $s->id,
                    'no' => $s->admission_no,
                    'name' => $s->name_with_initials,
                    'value' => $marks->get($s->id)?->inputValue() ?? '',
                ])->values(),
                'saveUrl' => route('marks.save', $route),
                'submitUrl' => route('marks.submit', $route),
                'storageKey' => 'marks:'.$request->user()->id.':'.implode(':', $route),
                'locked' => ! $term->is_open_for_marks,
                // An approver opening waiting marks starts on the overview.
                'startMode' => $canApprove && $submission?->isPending() ? 'review' : null,
                'messages' => [
                    'invalid' => __('marks.invalid'),
                    'retrying' => __('marks.retrying'),
                    'signedOut' => __('marks.signed_out'),
                    'wait' => __('marks.wait_save'),
                    'fix' => __('marks.fix_errors'),
                    'confirm' => __('marks.confirm_submit'),
                    'confirmMissing' => __('marks.confirm_missing'),
                    'saved' => __('app.saved'),
                    'forbidden' => __('app.forbidden'),
                    'entered' => __('marks.entered_count'),
                    'missingCount' => __('marks.missing_count'),
                ],
            ],
        ]);
    }

    public function save(Request $request, SchoolClass $class, Subject $subject, Term $term, MarkEntryService $entry)
    {
        $this->check($class, $subject, $term);

        $data = $request->validate([
            'student_id' => ['required', 'integer'],
            'value' => ['present', 'nullable', 'string', 'max:10'],
        ]);

        $mark = $entry->save($class, $subject, $term, Student::findOrFail($data['student_id']), $data['value'], $request->user());

        return response()->json(['value' => $mark->inputValue()]);
    }

    public function submit(Request $request, SchoolClass $class, Subject $subject, Term $term, MarkEntryService $entry)
    {
        $this->check($class, $subject, $term);

        $progress = $entry->progress($class, $subject, $term);

        // Missing marks need an explicit confirmation.
        if ($progress['missing'] > 0 && ! $request->boolean('confirm_missing')) {
            return response()->json($progress, 409);
        }

        if ($entry->submit($class, $subject, $term, $request->user())->isPending()) {
            $request->session()->flash('big', [__('marks.sent_for_approval'), __('marks.sent_for_approval_hint', ['name' => $class->classTeacher?->displayName() ?? '—'])]);
        } else {
            $request->session()->flash('status', __('marks.submit_ok'));
        }

        return response()->json(['redirect' => route('marks.index', ['class' => $class->id, 'term' => $term->id])]);
    }

    public function approve(Request $request, SchoolClass $class, Subject $subject, Term $term, MarkEntryService $entry)
    {
        $this->checkApproval($class, $subject, $term);
        $data = $request->validate(['seen' => ['required', 'string', 'size:40']]);
        $entry->approve($class, $subject, $term, $request->user(), $data['seen']);

        return redirect()->route('dashboard')->with('big', [__('marks.approved'), $class->display_name.' · '.$subject->displayName()]);
    }

    public function sendBack(Request $request, SchoolClass $class, Subject $subject, Term $term, MarkEntryService $entry)
    {
        $this->checkApproval($class, $subject, $term);
        $data = $request->validate(['note' => ['required', 'string', 'max:300']], [], ['note' => __('marks.return_note')]);
        $entry->sendBack($class, $subject, $term, $data['note']);

        return redirect()->route('dashboard')->with('big', [__('marks.sent_back'), $class->display_name.' · '.$subject->displayName()]);
    }

    /** Latest changes to already entered marks: which student, from what to what, who and when. */
    private function history(Collection $marks): \Illuminate\Support\Collection
    {
        // The log holds only the fields that changed.
        $shown = fn (array $v) => ! empty($v['is_absent']) ? 'AB' : (isset($v['mark']) ? (string) (float) $v['mark'] : '—');

        return AuditLog::where(['auditable_type' => 'Mark', 'action' => 'updated'])
            ->whereIn('auditable_id', $marks->keys())
            ->with('teacher')->latest('id')->limit(50)->get()
            ->map(fn (AuditLog $log) => [
                'student' => $marks[$log->auditable_id]->student,
                'old' => $shown($log->old_values ?? []),
                'new' => $shown($log->new_values ?? []),
                'who' => $log->teacher?->displayName() ?? '—',
                'when' => $log->created_at->format('Y-m-d H:i'),
            ]);
    }

    private function checkApproval(SchoolClass $class, Subject $subject, Term $term): void
    {
        $this->check($class, $subject, $term);
        Gate::authorize('approveMarks', $class);
    }

    private function check(SchoolClass $class, Subject $subject, Term $term): void
    {
        Gate::authorize('enterMarks', [$class, $subject]);
        abort_unless($term->academic_year_id === $class->academic_year_id, 404);
        $class->load('academicYear');
    }
}
