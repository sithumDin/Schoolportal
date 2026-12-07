<?php

namespace App\Services;

use App\Enums\SubjectType;
use App\Models\Grade;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Rules for the subjects a student chooses (everything that is not core). */
class StudentSubjects
{
    /** Subjects a student of this grade can choose. */
    public function choosable(Grade $grade): Collection
    {
        return $grade->subjects()->where('type', '!=', SubjectType::Core->value)
            ->orderBy('display_order')->orderBy('subjects.id')->get();
    }

    /**
     * Name of the "pick only one" group a subject belongs to, or null when any
     * number may be chosen (A/L subjects).
     */
    public function exclusiveGroup(Subject $subject): ?string
    {
        return match ($subject->type) {
            SubjectType::Religion => 'religion',
            SubjectType::Aesthetic => 'aesthetic',
            SubjectType::Basket => 'basket'.($subject->basket_group ?? 0),
            default => null,
        };
    }

    public function hasGroupClash(Collection $subjects): bool
    {
        $groups = $subjects->map(fn (Subject $s) => $this->exclusiveGroup($s))->filter();

        return $groups->count() !== $groups->unique()->count();
    }

    public function chosenIds(Student $student, int $academicYearId): array
    {
        return DB::table('student_subjects')
            ->where(['student_id' => $student->id, 'academic_year_id' => $academicYearId])
            ->pluck('subject_id')->map(fn ($id) => (int) $id)->all();
    }

    public function sync(Student $student, int $academicYearId, array $subjectIds): void
    {
        $before = $this->chosenIds($student, $academicYearId);
        $subjectIds = array_values(array_unique(array_map('intval', $subjectIds)));
        $add = array_diff($subjectIds, $before);
        $remove = array_diff($before, $subjectIds);

        if ($add === [] && $remove === []) {
            return;
        }

        DB::table('student_subjects')->where(['student_id' => $student->id, 'academic_year_id' => $academicYearId])
            ->whereIn('subject_id', $remove)->delete();

        foreach ($add as $id) {
            $student->subjects()->attach($id, ['academic_year_id' => $academicYearId]);
        }

        if (auth()->check()) {
            $codes = fn (array $ids) => Subject::whereIn('id', $ids)->orderBy('display_order')->pluck('code')->all();
            app(AuditLogger::class)->log('subjects.changed', $student, ['subjects' => $codes($before)], ['subjects' => $codes($subjectIds)]);
        }
    }
}
