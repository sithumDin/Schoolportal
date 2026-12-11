<?php

namespace App\Livewire\Admin;

use App\Models\AcademicYear;
use App\Models\AttendanceDay;
use App\Models\Grade;
use App\Models\Mark;
use App\Models\SchoolClass;
use App\Models\Teacher;
use App\Services\AuditLogger;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;

class Classes extends AdminComponent
{
    #[Url]
    public ?int $yearId = null;

    public ?int $editingId = null;

    public bool $showForm = false;

    public array $form = [];

    public function mount(): void
    {
        $this->yearId ??= AcademicYear::current()?->id ?? AcademicYear::latest('start_date')->value('id');
    }

    public function create(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->form = ['grade_id' => '', 'division' => '', 'class_teacher_id' => ''];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->resetValidation();
        $class = SchoolClass::findOrFail($id);
        $this->editingId = $id;
        $this->form = ['grade_id' => (string) $class->grade_id, 'division' => $class->division, 'class_teacher_id' => (string) $class->class_teacher_id];
        $this->showForm = true;
    }

    public function save(AuditLogger $audit): void
    {
        $this->form['division'] = trim($this->form['division'] ?? '');

        $this->validate([
            'form.grade_id' => ['required', 'exists:grades,id'],
            'form.division' => ['required', 'string', 'max:40', Rule::unique('classes', 'division')
                ->where('academic_year_id', $this->yearId)->where('grade_id', $this->form['grade_id'] ?: 0)->ignore($this->editingId)],
            'form.class_teacher_id' => ['nullable', 'exists:teachers,id', Rule::unique('classes', 'class_teacher_id')
                ->where('academic_year_id', $this->yearId)->ignore($this->editingId)],
        ], [
            'form.division.unique' => __('admin.class_exists'),
            'form.class_teacher_id.unique' => __('admin.class_teacher_taken'),
        ], [
            'form.grade_id' => __('validation.attributes.grade_id'),
            'form.division' => __('validation.attributes.division'),
        ]);

        $grade = Grade::findOrFail($this->form['grade_id']);
        $class = $this->editingId
            ? SchoolClass::findOrFail($this->editingId)
            : new SchoolClass(['academic_year_id' => AcademicYear::findOrFail($this->yearId)->id]);

        $before = $class->exists ? $class->only(['display_name', 'class_teacher_id']) : null;
        $class->fill([
            'grade_id' => $grade->id,
            'division' => $this->form['division'],
            'display_name' => $grade->number.'-'.$this->form['division'],
            'class_teacher_id' => $this->form['class_teacher_id'] ?: null,
        ])->save();

        $audit->log($before ? 'class.updated' : 'class.created', $class, $before, $class->only(['display_name', 'class_teacher_id']));
        $this->showForm = false;
        $this->toast(__('admin.saved'));
    }

    public function delete(int $id, AuditLogger $audit): void
    {
        $class = SchoolClass::findOrFail($id);

        if ($class->enrolments()->exists() || Mark::where('class_id', $id)->exists() || AttendanceDay::where('class_id', $id)->exists()) {
            $this->toast(__('admin.cannot_delete'));

            return;
        }

        $audit->log('class.deleted', $class, ['display_name' => $class->display_name]);
        $class->delete();
        $this->toast(__('admin.deleted'));
    }

    public function render()
    {
        return $this->page('livewire.admin.classes', 'menu.classes', [
            'years' => AcademicYear::orderByDesc('start_date')->get(),
            'grades' => Grade::orderBy('number')->get(),
            'teachers' => Teacher::where('status', '!=', 'disabled')->orderBy('name')->get(),
            'classes' => SchoolClass::where('academic_year_id', $this->yearId)->ordered()
                ->with('classTeacher')
                ->withCount(['enrolments as students_count' => fn ($q) => $q->whereNull('left_on')])->get(),
        ]);
    }
}
