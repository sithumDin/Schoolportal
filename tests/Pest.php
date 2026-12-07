<?php

use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\Term;
use App\Services\EnrolmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

uses(TestCase::class)->in('Unit');
uses(TestCase::class, RefreshDatabase::class)->in('Feature');

/** A small school: current year, one open term, grade 10 class with a class teacher. */
function school(): object
{
    $year = AcademicYear::factory()->create([
        'name' => '2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31',
    ]);
    $term = Term::factory()->create([
        'academic_year_id' => $year->id, 'number' => 3, 'start_date' => '2026-09-01', 'end_date' => '2026-12-18',
    ]);
    $grade = Grade::create(['number' => 10, 'level' => 'ol']);
    $teacher = Teacher::factory()->create();
    $class = SchoolClass::create([
        'academic_year_id' => $year->id, 'grade_id' => $grade->id, 'division' => 'A',
        'display_name' => '10-A', 'class_teacher_id' => $teacher->id,
    ]);
    $maths = subject($grade, ['code' => 'MAT', 'name_en' => 'Mathematics', 'display_order' => 1]);
    $science = subject($grade, ['code' => 'SCI', 'name_en' => 'Science', 'display_order' => 2]);

    return (object) compact('year', 'term', 'grade', 'teacher', 'class', 'maths', 'science');
}

function subject(Grade $grade, array $attributes = []): Subject
{
    $subject = Subject::factory()->create($attributes);
    $subject->grades()->attach($grade);

    return $subject;
}

function pupil(SchoolClass $class, array $attributes = [], string $joined = '2026-01-01'): Student
{
    $student = Student::factory()->create($attributes);
    app(EnrolmentService::class)->enrol($student, $class->load('academicYear'), Carbon::parse($joined));

    return $student;
}
