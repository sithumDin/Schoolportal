<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\Holiday;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Services\ClassRoster;
use App\Services\SchoolCalendar;
use App\Services\SchoolSettings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Fictitious demo school. Dates are relative to today so there is always a
 * current term and two months of attendance. All demo passwords: password123
 */
class DemoSeeder extends Seeder
{
    private const BOYS = ['කසුන්', 'නිමල්', 'සුනිල්', 'තරිඳු', 'දිනේෂ්', 'චමිඳු', 'ඉසුරු', 'ලහිරු', 'මලිත්', 'පවන්', 'රවිඳු', 'සචින්ත', 'තිසර', 'විමුක්ති', 'අකලංක', 'බිනුර', 'හසිත', 'ජනිත්', 'නවෝද්', 'ශෙහාන්'];

    private const GIRLS = ['නිමාලි', 'සඳුනි', 'තරුෂි', 'දිල්කි', 'චතුරිකා', 'ඉෂාරා', 'හිරුනි', 'මධුෂා', 'පියුමි', 'රශ්මි', 'සෙව්වන්දි', 'තිළිණි', 'විහඟි', 'අමායා', 'භාග්‍යා', 'ගයත්‍රි', 'කවිෂා', 'නෙත්මි', 'ශානිකා', 'උදාරි'];

    private const SURNAMES = ['පෙරේරා', 'සිල්වා', 'ප්‍රනාන්දු', 'ජයසිංහ', 'බණ්ඩාර', 'විජේසිංහ', 'ගුණවර්ධන', 'රත්නායක', 'දිසානායක', 'හේරත්', 'කුමාර', 'වීරසිංහ', 'සේනානායක', 'එදිරිසිංහ', 'මැන්දිස්'];

    public function run(): void
    {
        mt_srand(2026);

        $this->call(CurriculumSeeder::class);

        app(SchoolSettings::class)->set([
            'school_name_si' => 'සඳලංකා මධ්‍ය විද්‍යාලය',
            'school_name_en' => 'Sandalanka Central College',
            'school_address' => 'ගොනුල්ල පාර, සඳලංකාව',
        ]);

        [$year, $terms] = $this->year();
        $teachers = $this->teachers();
        $classes = $this->classes($year, $teachers);
        $this->students($year, $classes);
        $this->assignments($classes, $teachers);
        $this->marks($classes, $terms);
        $this->attendance($year, $classes);
    }

    private function year(): array
    {
        $start = today()->subMonths(9)->startOfMonth();
        $year = AcademicYear::create([
            'name' => (string) today()->year,
            'start_date' => $start,
            'end_date' => $start->copy()->addMonths(12)->subDay(),
            'is_current' => true,
        ]);

        $terms = collect([1, 2, 3])->map(fn (int $n) => $year->terms()->create([
            'number' => $n,
            'name_si' => "{$n} වන වාරය",
            'name_en' => "Term {$n}",
            'start_date' => $start->copy()->addMonths(($n - 1) * 4),
            'end_date' => $start->copy()->addMonths($n * 4)->subDay(),
            'is_open_for_marks' => $n > 1,
        ]));

        Holiday::create(['date' => today()->subDays(20)->startOfWeek()->addDays(2), 'name' => 'පෝය නිවාඩුව']);

        return [$year, $terms];
    }

    /** @return array<string, Teacher> */
    private function teachers(): array
    {
        $password = Hash::make('password123');
        $names = [
            'admin' => ['එස්. විදුහල්පති', 'admin'],
            'viewer' => ['කේ. අංශ ප්‍රධානී', 'viewer'],
            'c6a' => ['ඒ. බී. පෙරේරා', 'teacher'],
            'c6b' => ['ඩබ්. එම්. සිල්වා', 'teacher'],
            'c10a' => ['ආර්. පී. ජයසිංහ', 'teacher'],
            'c10b' => ['එන්. කේ. බණ්ඩාර', 'teacher'],
            'c12a' => ['ටී. ජී. හේරත්', 'teacher'],
            'c12b' => ['එම්. ඩී. කුමාර', 'teacher'],
            's1' => ['පී. එල්. රත්නායක', 'teacher'],
            's2' => ['යූ. එස්. ගුණවර්ධන', 'teacher'],
        ];

        $teachers = [];
        $i = 0;

        foreach ($names as $key => [$name, $role]) {
            $i++;
            $teachers[$key] = Teacher::create([
                'name' => $name,
                'name_with_initials' => $name,
                'nic' => sprintf('1980%08d', $i),
                'teacher_no' => sprintf('T%03d', $i),
                'phone' => sprintf('0710000%03d', $i),
                'role' => $role,
                'status' => 'active',
            ]);
            // Already hashed: avoid hashing the same demo password ten times.
            DB::table('teachers')->where('id', $teachers[$key]->id)->update(['password' => $password]);
        }

        // One waiting for approval and one who has not set up an account yet.
        Teacher::create(['name' => 'ඩී. අලුත් ගුරු', 'name_with_initials' => 'ඩී. අලුත් ගුරු', 'nic' => '198000000011', 'teacher_no' => 'T011', 'phone' => '0710000011', 'password' => 'password123', 'status' => 'pending']);
        Teacher::create(['name' => 'එෆ්. නව ගුරු', 'nic' => '198000000012', 'teacher_no' => 'T012']);

        return $teachers;
    }

    private function classes(AcademicYear $year, array $teachers): array
    {
        $classes = [];

        foreach (['c6a' => [6, 'A'], 'c6b' => [6, 'B'], 'c10a' => [10, 'A'], 'c10b' => [10, 'B'], 'c12a' => [12, 'Science'], 'c12b' => [12, 'Commerce']] as $key => [$grade, $division]) {
            $classes[$key] = SchoolClass::create([
                'academic_year_id' => $year->id,
                'grade_id' => Grade::where('number', $grade)->value('id'),
                'division' => $division,
                'display_name' => "{$grade}-{$division}",
                'class_teacher_id' => $teachers[$key]->id,
            ]);
        }

        return $classes;
    }

    private function students(AcademicYear $year, array $classes): void
    {
        $subjects = Subject::pluck('id', 'code');
        $admission = 1000;
        $pick = fn (array $list) => $list[mt_rand(0, count($list) - 1)];

        foreach ($classes as $key => $class) {
            $grade = (int) substr($key, 1);

            for ($i = 1; $i <= 35; $i++) {
                $gender = mt_rand(0, 1) ? 'M' : 'F';
                $first = $pick($gender === 'M' ? self::BOYS : self::GIRLS);
                $surname = $pick(self::SURNAMES);
                $religion = mt_rand(1, 20) <= 17 ? 'buddhism' : $pick(['hinduism', 'islam', 'catholic']);

                $student = Student::create([
                    'admission_no' => (string) ++$admission,
                    'name' => "{$first} {$surname}",
                    'name_with_initials' => $pick(['ඒ.', 'බී.', 'කේ.', 'එම්.', 'ඩබ්.', 'ආර්.', 'එස්.']).' '.$first.' '.$surname,
                    'gender' => $gender,
                    'date_of_birth' => today()->subYears($grade + 5)->subDays(mt_rand(0, 360)),
                    'address' => mt_rand(1, 250).', විහාර පාර, මහනුවර',
                    'phone' => '07'.str_pad((string) mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT),
                    'guardian_name' => $pick(self::BOYS).' '.$surname,
                    'religion' => $religion,
                ]);

                DB::table('class_student')->insert([
                    'class_id' => $class->id, 'student_id' => $student->id, 'academic_year_id' => $year->id,
                    'index_in_class' => $i, 'joined_on' => $year->start_date->toDateString(),
                    'created_at' => now(), 'updated_at' => now(),
                ]);

                $religionCode = ['buddhism' => 'BUD', 'hinduism' => 'HIN', 'islam' => 'ISL', 'catholic' => 'CAT'][$religion];

                $codes = match (true) {
                    $grade <= 9 => [$religionCode, $pick(['ART', 'MUS', 'DAN', 'DRA'])],
                    $grade <= 11 => [$religionCode, $pick(['BCOM', 'BGEO', 'BCIV', 'BTAM']), $pick(['BART', 'BMUS', 'BDAN', 'BLIT']), $pick(['BICT', 'BAGR', 'BHEC', 'BHPE'])],
                    $class->division === 'Science' => ['PHY', 'CHE', $pick(['CMT', 'BIO']), 'GEN', 'GIT'],
                    default => ['ACC', 'BST', 'ECO', 'GEN', 'GIT'],
                };

                $student->subjects()->attach($subjects->only($codes)->values()->all(), ['academic_year_id' => $year->id]);
            }
        }
    }

    private function assignments(array $classes, array $teachers): void
    {
        $roster = app(ClassRoster::class);
        $pool = array_values(array_diff_key($teachers, ['admin' => 1, 'viewer' => 1]));

        foreach (array_values($classes) as $c => $class) {
            $students = $roster->students($class, today());

            foreach ($roster->subjects($class, $students)->values() as $s => $subject) {
                TeachingAssignment::create([
                    'class_id' => $class->id,
                    'subject_id' => $subject->id,
                    'teacher_id' => $pool[($c + $s) % count($pool)]->id,
                ]);
            }
        }
    }

    private function marks(array $classes, $terms): void
    {
        $roster = app(ClassRoster::class);
        $assigned = TeachingAssignment::all()->groupBy('class_id');
        $ability = [];

        foreach ($classes as $class) {
            $students = $roster->students($class, today());
            $subjects = $roster->subjects($class, $students);
            $takes = $roster->subjectMap($class, $students, $subjects);

            foreach ($terms as $term) {
                $rows = [];
                $waiting = false;

                foreach ($subjects->values() as $s => $subject) {
                    $teacherId = $assigned[$class->id]->firstWhere('subject_id', $subject->id)?->teacher_id;
                    // Current term: most subjects submitted, one a draft, the last not started.
                    $state = $term->number < 3 ? 'submitted' : ($s === $subjects->count() - 1 ? 'none' : ($s === $subjects->count() - 2 ? 'draft' : 'submitted'));

                    // The first current-term subject taught by someone else waits for approval.
                    if ($state === 'submitted' && $term->number === 3 && $teacherId !== $class->class_teacher_id && ! $waiting) {
                        $state = 'pending';
                        $waiting = true;
                    }

                    if ($state === 'none') {
                        continue;
                    }

                    $takers = $students->filter(fn ($st) => isset($takes[$st->id][$subject->id]))->values();

                    foreach ($takers as $n => $student) {
                        if ($state === 'draft' && $n >= intdiv($takers->count(), 2)) {
                            break;
                        }

                        $ability[$student->id] ??= mt_rand(30, 80);
                        $absent = mt_rand(1, 100) === 1;

                        $rows[] = [
                            'student_id' => $student->id, 'subject_id' => $subject->id, 'class_id' => $class->id, 'term_id' => $term->id,
                            'mark' => $absent ? null : max(8, min(99, $ability[$student->id] + mt_rand(-18, 18))),
                            'is_absent' => $absent, 'entered_by' => $teacherId,
                            'created_at' => now(), 'updated_at' => now(),
                        ];
                    }

                    DB::table('mark_submissions')->insert([
                        'class_id' => $class->id, 'subject_id' => $subject->id, 'term_id' => $term->id,
                        'status' => $state, 'submitted_by' => $state === 'draft' ? null : $teacherId,
                        'submitted_at' => $state === 'draft' ? null : now(),
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }

                foreach (array_chunk($rows, 200) as $chunk) {
                    DB::table('marks')->insert($chunk);
                }
            }
        }
    }

    private function attendance(AcademicYear $year, array $classes): void
    {
        $from = today()->subMonths(2)->max($year->start_date);
        // Today is left open so it can be tried out.
        $days = app(SchoolCalendar::class)->schoolDays($from, today()->subDay());

        foreach ($classes as $class) {
            $studentIds = DB::table('class_student')->where('class_id', $class->id)->pluck('student_id')->all();

            foreach ($days as $date) {
                $dayId = DB::table('attendance_days')->insertGetId([
                    'class_id' => $class->id, 'date' => $date, 'submitted_by' => $class->class_teacher_id,
                    'submitted_at' => $date.' 08:15:00', 'created_at' => now(), 'updated_at' => now(),
                ]);

                $absent = array_filter($studentIds, fn () => mt_rand(1, 100) <= 7);

                DB::table('attendance_absences')->insert(array_map(fn ($id) => [
                    'attendance_day_id' => $dayId, 'student_id' => $id, 'created_at' => now(), 'updated_at' => now(),
                ], array_values($absent)));
            }
        }
    }
}
