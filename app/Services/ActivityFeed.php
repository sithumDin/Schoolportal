<?php

namespace App\Services;

use App\Models\AttendanceDay;
use App\Models\AuditLog;
use App\Models\Enrolment;
use App\Models\Mark;
use App\Models\MarkSubmission;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Turns audit log entries into sentences the principal can read. */
class ActivityFeed
{
    public const GROUPS = ['marks', 'attendance', 'students', 'accounts', 'logins', 'setup'];

    private const TYPES = [
        'marks' => ['Mark', 'MarkSubmission'],
        'attendance' => ['AttendanceDay'],
        'students' => ['Student', 'Enrolment'],
        'accounts' => ['Teacher'],
    ];

    private const SIGN_INS = ['login', 'logout'];

    private array $names = [];

    public static function filter(Builder $query, string $group): void
    {
        match (true) {
            $group === 'logins' => $query->whereIn('action', self::SIGN_INS),
            $group === 'setup' => $query->whereNotIn('action', self::SIGN_INS)->where(fn ($q) => $q
                ->whereNull('auditable_type')->orWhereNotIn('auditable_type', array_merge(...array_values(self::TYPES)))),
            isset(self::TYPES[$group]) => $query->whereNotIn('action', self::SIGN_INS)->whereIn('auditable_type', self::TYPES[$group]),
            default => null,
        };
    }

    public function describe(Collection $logs): Collection
    {
        return $logs->map(fn (AuditLog $log) => [
            'id' => $log->id,
            'when' => $log->created_at->format('Y-m-d H:i'),
            'who' => $log->teacher?->displayName() ?? '—',
            'group' => $this->group($log),
            'text' => $this->text($log),
            'detail' => $this->detail($log),
            'ip' => $log->ip,
        ]);
    }

    private function group(AuditLog $log): string
    {
        if (in_array($log->action, self::SIGN_INS, true)) {
            return 'logins';
        }

        foreach (self::TYPES as $group => $types) {
            if (in_array($log->auditable_type, $types, true)) {
                return $group;
            }
        }

        return 'setup';
    }

    private function text(AuditLog $log): string
    {
        $old = $log->old_values ?? [];
        $new = $log->new_values ?? [];
        $id = $log->auditable_id;
        $say = fn (string $key, array $with = []) => __('activity.'.$key, $with);
        // "created", "updated" and "deleted" come from the models themselves.
        $verb = ['created' => 'added', 'updated' => 'changed', 'deleted' => 'removed'][$log->action] ?? null;

        switch ($log->auditable_type) {
            case 'Mark':
                $mark = $this->find(Mark::class, $id);
                $values = $new + $old + ($mark?->getAttributes() ?? []);
                $with = [
                    'student' => $this->student($values['student_id'] ?? null),
                    'subject' => $this->subject($values['subject_id'] ?? null),
                    'class' => $this->schoolClass($values['class_id'] ?? null),
                    'old' => $this->mark($old),
                    'new' => $this->mark($new),
                ];

                return $say('mark_'.($verb ?? 'changed'), $with);

            case 'MarkSubmission':
                $submission = $this->find(MarkSubmission::class, $id);
                $values = $new + ($submission?->getAttributes() ?? []);
                $with = [
                    'subject' => $this->subject($values['subject_id'] ?? null),
                    'class' => $this->schoolClass($values['class_id'] ?? null),
                    'note' => $new['return_note'] ?? '',
                ];
                $status = $new['status'] ?? null;

                return $say(match (true) {
                    ($new['return_note'] ?? null) !== null => 'marks_returned',
                    $status === 'pending' => 'marks_pending',
                    $status === 'submitted' && ($old['status'] ?? null) === 'pending' => 'marks_approved',
                    $status === 'draft' => 'marks_started',
                    default => 'marks_submitted',
                }, $with);

            case 'AttendanceDay':
                $day = $this->find(AttendanceDay::class, $id);

                return $say($log->action === 'attendance.updated' ? 'attendance_changed' : 'attendance_added', [
                    'class' => $new['class'] ?? $this->schoolClass($day?->class_id),
                    'date' => $new['date'] ?? $day?->date->toDateString(),
                    'count' => count($new['absent'] ?? []),
                ]);

            case 'Student':
                $with = ['student' => $this->student($id, $new + $old)];

                return $say($log->action === 'subjects.changed' ? 'student_subjects' : 'student_'.($verb ?? 'changed'), $with);

            case 'Enrolment':
                $values = $new + $old + ($this->find(Enrolment::class, $id)?->getAttributes() ?? []);

                return $say('enrolment_'.($verb ?? 'changed'), [
                    'student' => $this->student($values['student_id'] ?? null),
                    'class' => $this->schoolClass($values['class_id'] ?? null),
                ]);

            case 'Teacher':
                $with = ['name' => $this->teacher($id, $new + $old)];

                return $say(match (true) {
                    $verb !== null => 'teacher_'.$verb,
                    default => str_replace('.', '_', $log->action),
                }, $with);

            case 'TeachingAssignment':
                $values = $new + $old;

                return $say('assignment_'.($verb ?? 'changed'), [
                    'name' => $this->teacher($values['teacher_id'] ?? null),
                    'subject' => $this->subject($values['subject_id'] ?? null),
                    'class' => $this->schoolClass($values['class_id'] ?? null),
                ]);

            case 'SchoolClass':
                return $say(str_replace('.', '_', $log->action), ['class' => $new['display_name'] ?? $old['display_name'] ?? $this->schoolClass($id)]);

            case 'Subject':
                return $say(str_replace('.', '_', $log->action), ['subject' => $new['code'] ?? $old['code'] ?? $this->subject($id)]);

            case 'Holiday':
                return $say('holiday_'.($verb ?? 'changed'), ['name' => $new['name'] ?? $old['name'] ?? '']);

            case 'Term':
                return $verb ? $say('term_'.$verb) : $say(str_replace('.', '_', $log->action), ['term' => $new['term'] ?? '']);

            case 'AcademicYear':
                return $log->action === 'students.promoted'
                    ? $say('students_promoted', ['count' => $new['count'] ?? 0, 'from' => $new['from'] ?? '', 'to' => $new['to'] ?? ''])
                    : $say($verb ? 'year_'.$verb : 'year_current', ['name' => $new['name'] ?? '']);
        }

        return str_starts_with($log->action, 'import.')
            ? $say('import', ['type' => substr($log->action, 7)])
            : $say(str_replace('.', '_', $log->action));
    }

    /** Changed fields of an edit, without the internal bookkeeping columns. */
    private function detail(AuditLog $log): string
    {
        $old = $log->old_values ?? [];
        $new = $log->new_values ?? [];

        // For marks and approvals the sentence already says what changed.
        if ($old === [] || $new === [] || in_array($log->auditable_type, ['Mark', 'MarkSubmission'], true)) {
            return '';
        }

        $show = fn ($v) => is_array($v) ? implode(', ', $v) : (is_bool($v) ? ($v ? '✓' : '✕') : (string) ($v ?? '—'));

        return collect($new)->reject(fn ($v, $k) => str_ends_with($k, '_by') || str_ends_with($k, '_at') || $k === 'class' || $k === 'date')
            ->map(fn ($v, $k) => $k.': '.$show($old[$k] ?? null).' → '.$show($v))->implode(' · ');
    }

    private function mark(array $values): string
    {
        return ! empty($values['is_absent']) ? 'AB' : (isset($values['mark']) ? (string) (float) $values['mark'] : '—');
    }

    private function find(string $model, mixed $id): mixed
    {
        if (! $id) {
            return null;
        }

        return array_key_exists("$model:$id", $this->names) ? $this->names["$model:$id"] : $this->names["$model:$id"] = $model::find($id);
    }

    private function student(mixed $id, array $values = []): string
    {
        $student = $this->find(Student::class, $id);

        return $student ? $student->admission_no.' '.$student->name_with_initials : ($values['name_with_initials'] ?? '#'.$id);
    }

    private function teacher(mixed $id, array $values = []): string
    {
        return $this->find(Teacher::class, $id)?->displayName() ?? $values['name_with_initials'] ?? $values['name'] ?? '#'.$id;
    }

    private function subject(mixed $id): string
    {
        return $this->find(Subject::class, $id)?->displayName() ?? '—';
    }

    private function schoolClass(mixed $id): string
    {
        return $this->find(SchoolClass::class, $id)?->display_name ?? '—';
    }
}
