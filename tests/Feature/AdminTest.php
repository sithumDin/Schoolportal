<?php

use App\Livewire\Admin;
use App\Livewire\Students\Form;
use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\Mark;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Services\EnrolmentService;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

beforeEach(function () {
    $this->s = school();
    $this->admin = Teacher::factory()->admin()->create();
});

it('lets a class teacher add a student with subjects', function () {
    $basket = subject($this->s->grade, ['type' => 'basket', 'basket_group' => 1]);

    Livewire::actingAs($this->s->teacher)->test(Form::class)
        ->set('form.admission_no', '900')->set('form.name', 'සඳුනි පෙරේරා')->set('form.name_with_initials', 'එස්. පෙරේරා')
        ->set('form.gender', 'F')->set('groups.basket1', (string) $basket->id)
        ->call('save')->assertHasNoErrors();

    $student = Student::where('admission_no', '900')->sole();
    expect($student->enrolments()->sole()->class_id)->toBe($this->s->class->id)
        ->and($student->subjects()->count())->toBe(1);
});

it('keeps history and moves open-term marks on a mid-year transfer', function () {
    $student = pupil($this->s->class);
    Mark::create(['student_id' => $student->id, 'subject_id' => $this->s->maths->id, 'class_id' => $this->s->class->id, 'term_id' => $this->s->term->id, 'mark' => 50]);
    $other = SchoolClass::create(['academic_year_id' => $this->s->year->id, 'grade_id' => $this->s->grade->id, 'division' => 'B', 'display_name' => '10-B']);

    app(EnrolmentService::class)->enrol($student, $other->load('academicYear'), Carbon::parse('2026-10-01'));

    $rows = $student->enrolments()->orderBy('joined_on')->get();
    expect($rows)->toHaveCount(2)
        ->and($rows[0]->left_on->toDateString())->toBe('2026-09-30')
        ->and($rows[1]->left_on)->toBeNull()
        ->and(Mark::sole()->class_id)->toBe($other->id);
});

it('creates a year with three terms and promotes students once', function () {
    $student = pupil($this->s->class);
    Grade::create(['number' => 11, 'level' => 'ol']);

    $page = Livewire::actingAs($this->admin)->test(Admin\Years::class)
        ->set('newYear', ['name' => '2027', 'start_date' => '2027-01-04', 'end_date' => '2027-12-10'])
        ->call('addYear')->assertHasNoErrors();

    $next = AcademicYear::where('name', '2027')->with('terms')->sole();
    expect($next->terms)->toHaveCount(3);

    foreach ([1, 2] as $run) {
        $page->set('fromYearId', $this->s->year->id)->set('toYearId', $next->id)->call('promote');
    }

    expect($student->enrolments()->where('academic_year_id', $next->id)->with('schoolClass')->sole()->schoolClass->display_name)->toBe('11-A');
});

it('allows only one class per class teacher', function () {
    Livewire::actingAs($this->admin)->test(Admin\Classes::class)->call('create')
        ->set('form.grade_id', (string) $this->s->grade->id)->set('form.division', 'C')
        ->set('form.class_teacher_id', (string) $this->s->teacher->id)
        ->call('save')->assertHasErrors('form.class_teacher_id');
});

it('saves settings and rejects grade bands out of order', function () {
    Livewire::actingAs($this->admin)->test(Admin\Settings::class)
        ->set('form.grade_b', '80')->call('save')->assertHasErrors('form.grade_a')
        ->set('form.grade_b', '60')->set('form.range1_max', '35')->call('save')->assertHasNoErrors();

    $this->assertDatabaseHas('settings', ['key' => 'range1_max', 'value' => '35']);
});

it('sets up a new school with school:install', function () {
    Teacher::query()->where('role', 'admin')->delete();

    $this->artisan('school:install')
        ->expectsQuestion('School name in Sinhala', 'මහා විද්‍යාලය')
        ->expectsQuestion('School name in English', 'Central College')
        ->expectsQuestion('School address', 'Kandy')
        ->expectsConfirmation('Load the standard grades and subject list? (You can edit them later)', 'yes')
        ->expectsQuestion('Admin name with initials', 'ඒ. පරිපාලක')
        ->expectsQuestion('Admin NIC', '901234567v')
        ->expectsQuestion('Admin teacher number', 'A1')
        ->expectsQuestion('Password (at least 8 characters)', 'first-password')
        ->expectsQuestion('Type the password again', 'first-password')
        ->assertSuccessful();

    $this->post('/login', ['login' => 'A1', 'password' => 'first-password'])->assertRedirect('/');
});
