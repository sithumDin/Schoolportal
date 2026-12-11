<?php

namespace App\Services;

use App\Enums\Role;
use App\Enums\SubjectType;
use App\Exports\MultiSheetExport;
use App\Exports\TableExport;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Support\Nic;
use App\Support\Rules;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use RuntimeException;

/**
 * Excel/CSV import in two steps: preview() validates every row without writing,
 * import() writes only when there are no errors. Existing records are matched
 * by teacher number / admission number and updated; blank cells change nothing.
 */
class ImportService
{
    public const MAX_ROWS = 4000;

    public const COLUMNS = [
        'teachers' => ['nic', 'teacher_no', 'name', 'name_with_initials', 'phone', 'email', 'role'],
        'students' => ['admission_no', 'name', 'name_with_initials', 'gender', 'date_of_birth', 'address', 'phone', 'guardian_name', 'religion', 'class', 'subjects'],
        'assignments' => ['class', 'subject_code', 'teacher_no'],
    ];

    public function __construct(private EnrolmentService $enrolments, private StudentSubjects $studentSubjects) {}

    public function template(string $type)
    {
        $columns = self::COLUMNS[$type];
        $sheets = [new TableExport([$columns], $type)];

        $help = [['column', 'notes']];
        $notes = [
            'nic' => '123456789V / 200012345678', 'gender' => 'M / F', 'date_of_birth' => 'YYYY-MM-DD',
            'phone' => '07XXXXXXXX', 'role' => 'teacher / viewer / admin', 'religion' => implode(' / ', Student::RELIGIONS),
            'class' => 'e.g. 10-A', 'subjects' => 'subject codes separated by commas, e.g. BUD,BCOM,BART,BICT',
            'subject_code' => 'leave empty to set the class teacher',
        ];

        foreach ($columns as $column) {
            $help[] = [$column, $notes[$column] ?? ''];
        }

        $sheets[] = new TableExport($help, 'help');

        if ($type !== 'teachers') {
            $codes = [['code', 'සිංහල', 'English', 'type']];

            foreach (Subject::ordered()->get() as $s) {
                $codes[] = [$s->code, $s->name_si, $s->name_en, $s->type->value];
            }

            $sheets[] = new TableExport($codes, 'subject codes');
        }

        return Excel::download(new MultiSheetExport($sheets), "{$type}-template.xlsx");
    }

    /**
     * @return array{rows: array<int, array{line: int, data: array, errors: string[], exists: bool}>, error: string|null, invalid: int}
     */
    public function preview(string $type, string $path): array
    {
        try {
            $rows = $this->read($type, $path);
        } catch (RuntimeException $e) {
            return ['rows' => [], 'error' => $e->getMessage(), 'invalid' => 0];
        }

        $result = match ($type) {
            'teachers' => $this->checkTeachers($rows),
            'students' => $this->checkStudents($rows),
            'assignments' => $this->checkAssignments($rows),
        };

        return [
            'rows' => $result,
            'error' => $result === [] ? __('import.empty') : null,
            'invalid' => count(array_filter($result, fn ($r) => $r['errors'] !== [])),
        ];
    }

    /** @return array{created: int, updated: int} */
    public function import(string $type, string $path): array
    {
        $preview = $this->preview($type, $path);

        if ($preview['error'] || $preview['invalid']) {
            throw new RuntimeException($preview['error'] ?? __('import.has_errors', ['count' => $preview['invalid']]));
        }

        return DB::transaction(function () use ($type, $preview) {
            $counts = ['created' => 0, 'updated' => 0];

            foreach ($preview['rows'] as $row) {
                $created = match ($type) {
                    'teachers' => $this->saveTeacher($row['data']),
                    'students' => $this->saveStudent($row['data']),
                    'assignments' => $this->saveAssignment($row['data']),
                };
                $counts[$created ? 'created' : 'updated']++;
            }

            return $counts;
        });
    }

    /** First sheet only, as [line number => [column => trimmed string]]. */
    private function read(string $type, string $path): array
    {
        try {
            $sheets = Excel::toArray(new class implements ToArray
            {
                public function array(array $array): void {}
            }, $path);
        } catch (\Throwable $e) {
            report($e);

            throw new RuntimeException(__('import.unreadable'));
        }

        $sheet = $sheets[0] ?? [];
        $headings = array_map(
            fn ($h) => strtolower(trim(str_replace("\u{FEFF}", '', (string) $h))), // CSV files may start with a BOM
            array_shift($sheet) ?? [],
        );

        $missing = array_diff(self::COLUMNS[$type], $headings);

        if ($missing !== []) {
            throw new RuntimeException(__('import.bad_headings', ['columns' => implode(', ', $missing)]));
        }

        $rows = [];

        foreach ($sheet as $i => $cells) {
            $row = [];

            foreach (self::COLUMNS[$type] as $column) {
                $value = $cells[array_search($column, $headings, true)] ?? null;

                // Excel turns long numbers into floats; print them in full.
                if (is_float($value) && floor($value) === $value) {
                    $value = number_format($value, 0, '', '');
                }

                $row[$column] = trim((string) $value);
            }

            if (implode('', $row) !== '') {
                $rows[$i + 2] = $row;
            }
        }

        if (count($rows) > self::MAX_ROWS) {
            throw new RuntimeException(__('import.too_many', ['max' => self::MAX_ROWS]));
        }

        return $rows;
    }

    private function mobile(string $phone): string
    {
        $digits = preg_replace('/[\s-]+/', '', $phone);

        // Excel drops the leading zero from phone numbers.
        return preg_match('/^7\d{8}$/', $digits) ? '0'.$digits : $digits;
    }

    private function validate(array $data, array $rules): array
    {
        return Validator::make($data, $rules)->errors()->all();
    }

    /** Adds an error when a value that must be unique repeats within the file. */
    private function duplicate(array &$seen, string $field, string $value, array &$errors): void
    {
        if ($value === '') {
            return;
        }

        if (isset($seen[$field][mb_strtolower($value)])) {
            $errors[] = __('import.duplicate', ['field' => $field]);
        }

        $seen[$field][mb_strtolower($value)] = true;
    }

    private function checkTeachers(array $rows): array
    {
        $result = [];
        $seen = [];

        foreach ($rows as $line => $data) {
            $data['nic'] = Nic::normalise($data['nic']);
            $data['phone'] = $this->mobile($data['phone']);
            $data['role'] = strtolower($data['role']);
            $existing = Teacher::where('teacher_no', $data['teacher_no'])->first();

            $errors = $this->validate($data, [
                'teacher_no' => ['required', 'max:30'],
                'nic' => ['required', 'regex:'.Nic::PATTERN],
                'name' => [$existing ? 'nullable' : 'required', 'max:150'],
                'name_with_initials' => ['nullable', 'max:150'],
                'phone' => ['nullable', Rules::MOBILE],
                'email' => ['nullable', 'email', 'max:190'],
                'role' => ['nullable', 'in:'.implode(',', array_column(Role::cases(), 'value'))],
            ]);

            foreach (['nic', 'email'] as $field) {
                if ($data[$field] !== '' && Teacher::where($field, $data[$field])->where('id', '!=', $existing?->id ?? 0)->exists()) {
                    $errors[] = __('validation.unique', ['attribute' => __("validation.attributes.$field")]);
                }
            }

            if ($existing && $existing->id === auth()->id() && $data['role'] !== '' && $data['role'] !== $existing->role->value) {
                $errors[] = __('admin.not_self');
            }

            foreach (['teacher_no', 'nic', 'email'] as $field) {
                $this->duplicate($seen, $field, $data[$field], $errors);
            }

            $result[] = ['line' => $line, 'data' => $data, 'errors' => $errors, 'exists' => (bool) $existing];
        }

        return $result;
    }

    private function saveTeacher(array $data): bool
    {
        $teacher = Teacher::firstOrNew(['teacher_no' => $data['teacher_no']]);
        $teacher->fill(array_filter($data, fn ($v) => $v !== ''));
        $created = ! $teacher->exists;
        $teacher->save();

        return $created;
    }

    private function checkStudents(array $rows): array
    {
        $year = AcademicYear::current();
        $classes = $this->classesByName($year);
        $subjects = Subject::with('grades')->get()->keyBy(fn ($s) => strtoupper($s->code));
        $religions = $this->aliases(Student::RELIGIONS, 'students.religions.');
        $genders = ['m' => 'M', 'male' => 'M', 'පුරුෂ' => 'M', 'f' => 'F', 'female' => 'F', 'ස්ත්‍රී' => 'F'];
        $result = [];
        $seen = [];

        foreach ($rows as $line => $data) {
            $errors = [];
            $existing = Student::where('admission_no', $data['admission_no'])->first();

            $data['gender'] = $genders[mb_strtolower($data['gender'])] ?? $data['gender'];
            $data['phone'] = $this->mobile($data['phone']);
            $data['religion'] = $religions[mb_strtolower($data['religion'])] ?? $data['religion'];

            // A date typed in Excel arrives as a serial number.
            if (preg_match('/^\d{4,5}$/', $data['date_of_birth'])) {
                $data['date_of_birth'] = Carbon::instance(ExcelDate::excelToDateTimeObject((int) $data['date_of_birth']))->toDateString();
            }

            $required = $existing ? 'nullable' : 'required';
            $errors = $this->validate($data, [
                'admission_no' => ['required', 'max:20'],
                'name' => [$required, 'max:200'],
                'name_with_initials' => ['nullable', 'max:200'],
                'gender' => [$required, 'in:M,F'],
                'date_of_birth' => ['nullable', 'date_format:Y-m-d'],
                'address' => ['nullable', 'max:500'],
                'phone' => ['nullable', 'regex:/^0\d{9}$/'],
                'guardian_name' => ['nullable', 'max:200'],
                'religion' => ['nullable', 'in:'.implode(',', Student::RELIGIONS)],
            ]);
            $this->duplicate($seen, 'admission_no', $data['admission_no'], $errors);

            $class = $data['class'] === '' ? null : ($classes[mb_strtolower($data['class'])] ?? null);

            if ($data['class'] !== '' && ! $class) {
                $errors[] = __('import.unknown_class', ['value' => $data['class']]);
            }

            $codes = array_filter(array_map(fn ($c) => strtoupper(trim($c)), preg_split('/[,;]+/', $data['subjects'])));
            $chosen = collect();

            foreach ($codes as $code) {
                $subject = $subjects[$code] ?? null;

                if (! $subject) {
                    $errors[] = __('import.unknown_subject', ['value' => $code]);
                } elseif ($subject->type === SubjectType::Core) {
                    $errors[] = __('import.core_subject', ['value' => $code]);
                } else {
                    $chosen->push($subject);
                }
            }

            if ($codes !== [] && ! $class) {
                $errors[] = __('validation.required', ['attribute' => __('validation.attributes.class_id')]);
            } elseif ($class) {
                foreach ($chosen as $subject) {
                    if (! $subject->grades->contains('id', $class->grade_id)) {
                        $errors[] = __('import.wrong_grade', ['value' => $subject->code]);
                    }
                }
            }

            if ($this->studentSubjects->hasGroupClash($chosen)) {
                $errors[] = __('import.one_per_group');
            }

            $data['class_id'] = $class?->id;
            $data['subject_ids'] = $chosen->pluck('id')->all();
            $result[] = ['line' => $line, 'data' => $data, 'errors' => $errors, 'exists' => (bool) $existing];
        }

        return $result;
    }

    private function saveStudent(array $data): bool
    {
        $student = Student::firstOrNew(['admission_no' => $data['admission_no']]);
        $fields = array_intersect_key($data, array_flip(['name', 'name_with_initials', 'gender', 'date_of_birth', 'address', 'phone', 'guardian_name', 'religion']));
        $student->fill(array_filter($fields, fn ($v) => $v !== ''));
        $student->name_with_initials = $student->name_with_initials ?: $student->name;
        $created = ! $student->exists;
        $student->save();

        if ($data['class_id']) {
            $class = SchoolClass::with('academicYear')->findOrFail($data['class_id']);
            $from = $created || ! $this->enrolments->openEnrolment($student, $class->academic_year_id)
                ? $this->enrolments->defaultJoinDate($class)
                : today();
            $this->enrolments->enrol($student, $class, $from);

            if ($data['subject_ids'] !== []) {
                $this->studentSubjects->sync($student, $class->academic_year_id, $data['subject_ids']);
            }

            if ($student->status !== 'active') {
                $student->update(['status' => 'active']);
            }
        }

        return $created;
    }

    private function checkAssignments(array $rows): array
    {
        $classes = $this->classesByName(AcademicYear::current());
        $subjects = Subject::with('grades')->get()->keyBy(fn ($s) => strtoupper($s->code));
        $teachers = Teacher::get()->keyBy(fn ($t) => mb_strtolower($t->teacher_no));
        $result = [];
        $seen = [];
        $inCharge = [];

        foreach ($rows as $line => $data) {
            $errors = [];
            $class = $classes[mb_strtolower($data['class'])] ?? null;
            $teacher = $teachers[mb_strtolower($data['teacher_no'])] ?? null;
            $code = strtoupper($data['subject_code']);
            $subject = $code === '' ? null : ($subjects[$code] ?? null);

            if (! $class) {
                $errors[] = __('import.unknown_class', ['value' => $data['class']]);
            }

            if (! $teacher) {
                $errors[] = __('import.unknown_teacher', ['value' => $data['teacher_no']]);
            }

            if ($code !== '' && ! $subject) {
                $errors[] = __('import.unknown_subject', ['value' => $code]);
            } elseif ($subject && $class && ! $subject->grades->contains('id', $class->grade_id)) {
                $errors[] = __('import.wrong_grade', ['value' => $code]);
            }

            $this->duplicate($seen, 'class + subject_code', mb_strtolower($data['class']).' '.$code, $errors);

            if ($code === '' && $class && $teacher) {
                $inCharge[$teacher->id][] = count($result);
            }

            $result[] = [
                'line' => $line,
                'data' => $data + ['class_id' => $class?->id, 'subject_id' => $subject?->id, 'teacher_id' => $teacher?->id],
                'errors' => $errors,
                'exists' => $class && ($code === '' ? $class->class_teacher_id !== null
                    : TeachingAssignment::where(['class_id' => $class->id, 'subject_id' => $subject?->id])->exists()),
            ];
        }

        // A teacher can be class teacher of one class only, counting classes already saved.
        foreach ($inCharge as $teacherId => $indexes) {
            $named = array_map(fn ($i) => $result[$i]['data']['class_id'], $indexes);
            $replaced = [];

            foreach ($result as $row) {
                if ($row['data']['subject_code'] === '' && $row['data']['class_id']) {
                    $replaced[] = $row['data']['class_id'];
                }
            }

            $other = SchoolClass::inCurrentYear()->where('class_teacher_id', $teacherId)->whereNotIn('id', $replaced)->exists();

            if (count($named) > 1 || $other) {
                foreach ($indexes as $i) {
                    $result[$i]['errors'][] = __('import.class_teacher_conflict', ['value' => $result[$i]['data']['teacher_no']]);
                }
            }
        }

        return $result;
    }

    private function saveAssignment(array $data): bool
    {
        if ($data['subject_id'] === null) {
            // Free the teacher from a class this same file is reassigning.
            SchoolClass::inCurrentYear()->where('class_teacher_id', $data['teacher_id'])->where('id', '!=', $data['class_id'])
                ->update(['class_teacher_id' => null]);
            $class = SchoolClass::findOrFail($data['class_id']);
            $created = $class->class_teacher_id === null;
            $class->update(['class_teacher_id' => $data['teacher_id']]);

            return $created;
        }

        $assignment = TeachingAssignment::updateOrCreate(
            ['class_id' => $data['class_id'], 'subject_id' => $data['subject_id']],
            ['teacher_id' => $data['teacher_id']],
        );

        return $assignment->wasRecentlyCreated;
    }

    private function classesByName(?AcademicYear $year)
    {
        return SchoolClass::where('academic_year_id', $year?->id)->get()->keyBy(fn ($c) => mb_strtolower($c->display_name));
    }

    /** Accepts the key, the English label or the Sinhala label. */
    private function aliases(array $keys, string $prefix): array
    {
        $map = [];

        foreach ($keys as $key) {
            $map[$key] = $key;
            $map[mb_strtolower(__($prefix.$key, [], 'en'))] = $key;
            $map[mb_strtolower(__($prefix.$key, [], 'si'))] = $key;
        }

        return $map;
    }
}
