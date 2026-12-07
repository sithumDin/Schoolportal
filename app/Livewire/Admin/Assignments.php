<?php

namespace App\Livewire\Admin;

use App\Models\Grade;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use Livewire\Attributes\Url;

class Assignments extends AdminComponent
{
    #[Url]
    public ?int $gradeId = null;

    public function mount(): void
    {
        $this->gradeId ??= SchoolClass::inCurrentYear()->ordered()->value('grade_id') ?? Grade::orderBy('number')->value('id');
    }

    public function assign(int $classId, int $subjectId, string $teacherId): void
    {
        $class = SchoolClass::findOrFail($classId);
        $subject = Subject::findOrFail($subjectId);
        $existing = TeachingAssignment::where(['class_id' => $class->id, 'subject_id' => $subject->id])->first();

        if ($teacherId === '') {
            $existing?->delete();
        } else {
            $teacher = Teacher::findOrFail((int) $teacherId);
            $assignment = $existing ?? new TeachingAssignment(['class_id' => $class->id, 'subject_id' => $subject->id]);
            $assignment->fill(['teacher_id' => $teacher->id])->save();
        }

        $this->toast(__('app.saved'));
    }

    public function render()
    {
        $classes = SchoolClass::inCurrentYear()->where('grade_id', $this->gradeId)->ordered()->with('assignments')->get();

        return $this->page('livewire.admin.assignments', 'menu.assignments', [
            'grades' => Grade::orderBy('number')->get(),
            'classes' => $classes,
            'subjects' => Subject::ordered()->whereHas('grades', fn ($q) => $q->where('grades.id', $this->gradeId))->get(),
            'teachers' => Teacher::where('status', '!=', 'disabled')->orderBy('name')->get(),
        ]);
    }
}
