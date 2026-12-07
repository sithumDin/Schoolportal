<?php

namespace App\Services;

use App\Models\Mark;
use App\Models\MarkSubmission;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\Term;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class MarkEntryService
{
    public function __construct(private ClassRoster $roster) {}

    /**
     * Turns what a teacher typed into [mark, is_absent].
     * "" clears the mark, "AB" records an absence.
     *
     * @return array{0: float|null, 1: bool}
     */
    public function parse(?string $input): array
    {
        $input = trim((string) $input);

        if ($input === '') {
            return [null, false];
        }

        if (strcasecmp($input, 'AB') === 0) {
            return [null, true];
        }

        if (! preg_match('/^\d{1,3}(\.\d{1,2})?$/', $input) || (float) $input > 100) {
            throw ValidationException::withMessages(['value' => __('marks.invalid')]);
        }

        return [(float) $input, false];
    }

    public function save(SchoolClass $class, Subject $subject, Term $term, Student $student, ?string $input, Teacher $teacher): Mark
    {
        $this->assertOpen($class, $term);

        if (! $this->roster->studentsTaking($class, $subject, $term->rosterDate())->contains('id', $student->id)) {
            throw ValidationException::withMessages(['value' => __('marks.not_taking')]);
        }

        [$value, $absent] = $this->parse($input);

        return DB::transaction(function () use ($class, $subject, $term, $student, $teacher, $value, $absent) {
            $mark = Mark::firstOrNew(['student_id' => $student->id, 'subject_id' => $subject->id, 'term_id' => $term->id]);
            $isNew = ! $mark->exists;

            $unchanged = $mark->is_absent === $absent
                && ($mark->mark === null ? $value === null : $value !== null && (float) $mark->mark === $value);

            // Nothing typed for a student without a mark, or the same value sent again.
            if (($isNew && $value === null && ! $absent) || (! $isNew && $unchanged)) {
                return $mark;
            }

            $mark->fill(['class_id' => $class->id, 'mark' => $value, 'is_absent' => $absent]);
            if ($isNew) {
                $mark->entered_by = $teacher->id;
            } else {
                $mark->updated_by = $teacher->id;
            }
            $mark->save();

            $submission = MarkSubmission::firstOrCreate(['class_id' => $class->id, 'subject_id' => $subject->id, 'term_id' => $term->id]);

            // A change by anyone else to approved marks has to be approved again.
            if ($submission->isSubmitted() && ! $this->approves($teacher, $class)) {
                $submission->update(['status' => 'pending', 'approved_by' => null, 'approved_at' => null]);
            }

            return $mark;
        });
    }

    /** Counts of what is entered and missing, for the review screen. */
    public function progress(SchoolClass $class, Subject $subject, Term $term): array
    {
        $ids = $this->roster->studentsTaking($class, $subject, $term->rosterDate())->pluck('id');
        $marks = Mark::where(['subject_id' => $subject->id, 'term_id' => $term->id])
            ->whereIn('student_id', $ids)
            ->where(fn ($q) => $q->whereNotNull('mark')->orWhere('is_absent', true))
            ->get();

        return [
            'students' => $ids->count(),
            'entered' => $marks->count(),
            'missing' => $ids->count() - $marks->count(),
        ];
    }

    /** The class teacher's own entry is final; anyone else's waits for their approval. */
    public function submit(SchoolClass $class, Subject $subject, Term $term, Teacher $teacher): MarkSubmission
    {
        $this->assertOpen($class, $term);

        $final = $this->approves($teacher, $class);
        $submission = $this->find($class, $subject, $term) ?? new MarkSubmission(['class_id' => $class->id, 'subject_id' => $subject->id, 'term_id' => $term->id]);
        $submission->fill([
            'status' => $final ? 'submitted' : 'pending',
            'submitted_by' => $teacher->id,
            'submitted_at' => now(),
            'approved_by' => $final ? $teacher->id : null,
            'approved_at' => $final ? now() : null,
            'return_note' => null,
        ])->save();

        return $submission;
    }

    /** $seen is the fingerprint of the marks the approver was looking at. */
    public function approve(SchoolClass $class, Subject $subject, Term $term, Teacher $teacher, string $seen): void
    {
        $submission = $this->waiting($class, $subject, $term);

        if (! hash_equals($this->fingerprint($class, $subject, $term), $seen)) {
            throw ValidationException::withMessages(['approval' => __('marks.changed_since')]);
        }

        $submission->update(['status' => 'submitted', 'approved_by' => $teacher->id, 'approved_at' => now(), 'return_note' => null]);
    }

    public function sendBack(SchoolClass $class, Subject $subject, Term $term, string $note): void
    {
        $this->assertOpen($class, $term);
        $this->waiting($class, $subject, $term)->update(['status' => 'draft', 'return_note' => $note]);
    }

    /** Changes whenever any mark of this class and subject changes. */
    public function fingerprint(SchoolClass $class, Subject $subject, Term $term): string
    {
        return sha1(Mark::where(['class_id' => $class->id, 'subject_id' => $subject->id, 'term_id' => $term->id])
            ->orderBy('student_id')->get()
            ->map(fn (Mark $m) => $m->student_id.':'.$m->inputValue())->implode(','));
    }

    private function find(SchoolClass $class, Subject $subject, Term $term): ?MarkSubmission
    {
        return MarkSubmission::where(['class_id' => $class->id, 'subject_id' => $subject->id, 'term_id' => $term->id])->first();
    }

    private function waiting(SchoolClass $class, Subject $subject, Term $term): MarkSubmission
    {
        $submission = $this->find($class, $subject, $term);

        if (! $submission?->isPending()) {
            throw ValidationException::withMessages(['approval' => __('marks.not_pending')]);
        }

        return $submission;
    }

    private function approves(Teacher $teacher, SchoolClass $class): bool
    {
        return Gate::forUser($teacher)->allows('approveMarks', $class);
    }

    private function assertOpen(SchoolClass $class, Term $term): void
    {
        abort_unless($term->academic_year_id === $class->academic_year_id, 404);

        if (! $term->is_open_for_marks) {
            throw ValidationException::withMessages(['term' => __('marks.term_locked')]);
        }
    }
}
