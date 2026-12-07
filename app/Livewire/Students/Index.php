<?php

namespace App\Livewire\Students;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\AccessibleClasses;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    /** 0 = every student (admins and viewers). */
    #[Url(as: 'class')]
    public ?int $classId = null;

    #[Url]
    public string $search = '';

    public bool $showLeft = false;

    public function mount(AccessibleClasses $classes): void
    {
        if ($this->classId === null) {
            $this->classId = auth()->user()->currentClass()?->id ?? $classes->viewable(auth()->user())->first()?->id ?? 0;
        }
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render(AccessibleClasses $classes)
    {
        $user = auth()->user();
        $seesAll = $user->isAdmin() || $user->isViewer();
        $class = null;

        if ($this->classId) {
            $class = SchoolClass::findOrFail($this->classId);
            $this->authorize('view', $class);
        } else {
            abort_unless($seesAll, 403);
        }

        $term = trim($this->search);

        $students = Student::query()
            ->when(! $this->showLeft, fn ($q) => $q->where('status', 'active'))
            ->when($class, fn ($q) => $q->whereIn('id', $class->enrolments()
                ->when(! $this->showLeft, fn ($e) => $e->whereNull('left_on'))->select('student_id')))
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('admission_no', 'like', "$term%")->orWhere('name', 'like', "%$term%")->orWhere('name_with_initials', 'like', "%$term%")))
            ->orderByAdmission()
            ->paginate(50);

        return view('livewire.students.index', [
            'students' => $students,
            'class' => $class,
            'classes' => $classes->viewable($user),
            'seesAll' => $seesAll,
            'canAdd' => $class ? $user->can('manageStudents', $class) : $user->isAdmin(),
            'canEdit' => $user->isAdmin() || ($class && $user->can('manageStudents', $class)),
        ])->layoutData(['title' => __('students.title'), 'back' => route('dashboard'), 'crumbs' => $class ? [$class->display_name] : []]);
    }
}
