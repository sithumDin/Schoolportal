<?php

namespace App\Livewire\Students;

use App\Models\Enrolment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\AccessibleClasses;
use App\Services\EnrolmentService;
use App\Services\StudentSubjects;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Add or edit a student. Class teachers work only within their own class;
 * only admins can move a student to another class or take one back.
 */
class Form extends Component
{
    private const FIELDS = ['admission_no', 'name', 'name_with_initials', 'gender', 'date_of_birth', 'address', 'phone', 'guardian_name', 'religion'];

    #[Locked]
    public ?int $studentId = null;

    public array $form = [
        'admission_no' => '', 'name' => '', 'name_with_initials' => '', 'gender' => '', 'date_of_birth' => '',
        'address' => '', 'phone' => '', 'guardian_name' => '', 'religion' => '',
    ];

    public string $classId = '';

    public string $joinedOn = '';

    public string $indexInClass = '';

    /** Chosen subject ids: one per exclusive group, plus any number of A/L subjects. */
    public array $groups = [];

    public array $others = [];

    public string $leftOn = '';

    public function mount(?Student $student = null): void
    {
        if ($student?->exists) {
            $this->studentId = $student->id;
            $this->authorizeStudent($student);

            $this->form = array_map(fn ($v) => (string) $v, $student->only(array_keys($this->form)));
            $this->form['date_of_birth'] = $student->date_of_birth?->toDateString() ?? '';

            if ($enrolment = $this->enrolment($student)) {
                $this->classId = (string) $enrolment->class_id;
                $this->joinedOn = $enrolment->joined_on->toDateString();
                $this->indexInClass = (string) $enrolment->index_in_class;
                $this->loadSubjects($student, $enrolment->schoolClass);
            }

            $this->leftOn = today()->toDateString();

            return;
        }

        $class = SchoolClass::find((int) request('class')) ?? auth()->user()->currentClass();

        if ($class) {
            $this->authorize('manageStudents', $class);
            $this->classId = (string) $class->id;
            $this->joinedOn = app(EnrolmentService::class)->defaultJoinDate($class->load('academicYear'))->toDateString();
        } else {
            abort_unless(auth()->user()->isAdmin(), 403);
        }
    }

    public function updatedClassId(): void
    {
        $this->groups = [];
        $this->others = [];

        $class = SchoolClass::with('academicYear')->find((int) $this->classId);

        if (! $class) {
            return;
        }

        $this->joinedOn = ($this->studentId ? today() : app(EnrolmentService::class)->defaultJoinDate($class))->toDateString();

        if ($this->studentId) {
            $this->loadSubjects(Student::findOrFail($this->studentId), $class);
        }
    }

    public function save(EnrolmentService $enrolments, StudentSubjects $subjects)
    {
        $user = auth()->user();
        $student = $this->studentId ? Student::findOrFail($this->studentId) : new Student;

        if ($student->exists) {
            $this->authorizeStudent($student);
        }

        $class = $this->classId !== '' ? SchoolClass::with(['academicYear', 'grade'])->findOrFail((int) $this->classId) : null;

        if (! $user->isAdmin()) {
            abort_unless($class !== null, 403);
            $this->authorize('manageStudents', $class);
        }

        // Only the fields on the form; a tampered request must not set anything else.
        $this->form = array_map(fn ($v) => trim((string) $v), array_intersect_key($this->form, array_flip(self::FIELDS)));
        $names = collect(['admission_no', 'name', 'name_with_initials', 'gender', 'date_of_birth', 'address', 'phone', 'guardian_name', 'religion'])
            ->mapWithKeys(fn ($f) => ["form.$f" => __("validation.attributes.$f")])->all();

        $this->validate([
            'form.admission_no' => ['required', 'string', 'max:20', Rule::unique('students', 'admission_no')->ignore($student->id)],
            'form.name' => ['required', 'string', 'max:200'],
            'form.name_with_initials' => ['required', 'string', 'max:200'],
            'form.gender' => ['required', 'in:M,F'],
            'form.date_of_birth' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'form.address' => ['nullable', 'string', 'max:500'],
            'form.phone' => ['nullable', 'regex:/^0\d{9}$/'],
            'form.guardian_name' => ['nullable', 'string', 'max:200'],
            'form.religion' => ['nullable', Rule::in(Student::RELIGIONS)],
            'joinedOn' => $class ? ['required', 'date_format:Y-m-d', 'after_or_equal:'.$class->academicYear->start_date->toDateString(), 'before_or_equal:'.$class->academicYear->end_date->toDateString()] : [],
            'indexInClass' => ['nullable', 'integer', 'between:1,999'],
        ], [], $names + ['joinedOn' => __('validation.attributes.joined_on')]);

        $chosen = collect();

        if ($class) {
            $ids = array_map('intval', array_filter([...array_values($this->groups), ...$this->others]));
            $chosen = $subjects->choosable($class->grade)->whereIn('id', $ids);

            if ($subjects->hasGroupClash($chosen)) {
                $this->addError('others', __('import.one_per_group'));

                return null;
            }
        }

        DB::transaction(function () use ($student, $class, $chosen, $enrolments, $subjects) {
            $student->fill(array_map(fn ($v) => $v === '' ? null : $v, $this->form))->save();

            if (! $class || $student->status !== 'active') {
                return;
            }

            $open = $enrolments->openEnrolment($student, $class->academic_year_id);
            $enrolment = $enrolments->enrol($student, $class, Carbon::parse($this->joinedOn));
            $changes = ['index_in_class' => $this->indexInClass ?: null];

            // Correcting the join date of an unchanged enrolment.
            if ($open && $open->class_id === $class->id) {
                $changes['joined_on'] = $this->joinedOn;
            }

            $enrolment->update($changes);
            $subjects->sync($student, $class->academic_year_id, $chosen->pluck('id')->all());
        });

        session()->flash('status', __('students.saved'));

        return $this->redirectRoute('students.index', ['class' => $class?->id ?? 0]);
    }

    public function markLeft(EnrolmentService $enrolments)
    {
        $student = Student::findOrFail($this->studentId);
        $this->authorizeStudent($student);
        $classId = $this->enrolment($student)?->class_id;

        $this->validate(['leftOn' => ['required', 'date_format:Y-m-d', 'before_or_equal:today']], [], ['leftOn' => __('validation.attributes.left_on')]);
        $enrolments->leave($student, Carbon::parse($this->leftOn));
        session()->flash('status', __('students.saved'));

        return $this->redirectRoute('students.index', ['class' => $classId ?? 0]);
    }

    public function readmit()
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        Student::findOrFail($this->studentId)->update(['status' => 'active']);
        $this->classId = '';
    }

    /** Admins may edit anyone; a class teacher only students now in their class. */
    private function authorizeStudent(Student $student): void
    {
        if (auth()->user()->isAdmin()) {
            return;
        }

        $enrolment = $this->enrolment($student);
        abort_unless($enrolment && auth()->user()->can('manageStudents', $enrolment->schoolClass), 403);
    }

    private function enrolment(Student $student): ?Enrolment
    {
        return $student->enrolments()->whereNull('left_on')
            ->whereHas('schoolClass', fn ($q) => $q->inCurrentYear())
            ->with('schoolClass.academicYear')->first();
    }

    private function loadSubjects(Student $student, SchoolClass $class): void
    {
        $service = app(StudentSubjects::class);
        $chosen = $service->chosenIds($student, $class->academic_year_id);

        foreach ($service->choosable($class->grade()->first())->whereIn('id', $chosen) as $subject) {
            $group = $service->exclusiveGroup($subject);
            $group ? $this->groups[$group] = (string) $subject->id : $this->others[] = (string) $subject->id;
        }
    }

    public function render(AccessibleClasses $classes, StudentSubjects $subjects)
    {
        $class = $this->classId !== '' ? SchoolClass::with('grade')->find((int) $this->classId) : null;
        $choosable = $class ? $subjects->choosable($class->grade) : collect();
        $student = $this->studentId ? Student::find($this->studentId) : null;

        return view('livewire.students.form', [
            'student' => $student,
            'isAdmin' => auth()->user()->isAdmin(),
            'classes' => $classes->viewable(auth()->user()),
            'groupedSubjects' => $choosable->filter(fn ($s) => $subjects->exclusiveGroup($s))->groupBy(fn ($s) => $subjects->exclusiveGroup($s))->sortKeys(),
            'freeSubjects' => $choosable->reject(fn ($s) => $subjects->exclusiveGroup($s)),
            'religions' => Student::RELIGIONS,
        ])->layoutData([
            'title' => __($this->studentId ? 'students.edit' : 'students.add'),
            'back' => route('students.index', ['class' => $class?->id ?? 0]),
        ]);
    }
}
