<?php

use App\Livewire\Admin\Teachers;
use App\Livewire\Students\Form;
use App\Livewire\Students\Index;
use App\Models\SchoolClass;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use Livewire\Livewire;

beforeEach(function () {
    $this->s = school();
    $this->student = pupil($this->s->class);

    $this->otherTeacher = Teacher::factory()->create();
    $this->other = SchoolClass::create([
        'academic_year_id' => $this->s->year->id, 'grade_id' => $this->s->grade->id, 'division' => 'B',
        'display_name' => '10-B', 'class_teacher_id' => $this->otherTeacher->id,
    ]);
    $this->stranger = pupil($this->other);

    $this->subjectTeacher = Teacher::factory()->create();
    TeachingAssignment::create(['class_id' => $this->s->class->id, 'subject_id' => $this->s->maths->id, 'teacher_id' => $this->subjectTeacher->id]);

    $this->marks = fn ($class, $subject) => "/marks/{$class->id}/{$subject->id}/{$this->s->term->id}";
});

it('requires a login everywhere', function (string $url) {
    $this->get($url)->assertRedirect('/login');
})->with(['/', '/marks', '/attendance', '/reports', '/reports/marks', '/students', '/admin/teachers']);

it('limits a subject teacher to the assigned class and subject', function () {
    $this->actingAs($this->subjectTeacher);
    $save = ['student_id' => $this->student->id, 'value' => '50'];

    $this->get(($this->marks)($this->s->class, $this->s->maths))->assertOk();
    $this->postJson(($this->marks)($this->s->class, $this->s->maths), $save)->assertOk();

    foreach ([[$this->s->class, $this->s->science], [$this->other, $this->s->maths]] as [$class, $subject]) {
        $this->get(($this->marks)($class, $subject))->assertForbidden();
        $this->postJson(($this->marks)($class, $subject), $save)->assertForbidden();
        $this->postJson(($this->marks)($class, $subject).'/submit')->assertForbidden();
    }

    $this->get('/reports/marks?class='.$this->s->class->id)->assertForbidden();
    $this->get('/attendance?class='.$this->s->class->id)->assertForbidden();
    $this->postJson('/attendance/'.$this->s->class->id, ['date' => '2026-12-09', 'absent' => []])->assertForbidden();
});

it('limits a class teacher to their own class', function () {
    $this->actingAs($this->s->teacher);
    $own = $this->s->class->id;
    $other = $this->other->id;

    $this->get(($this->marks)($this->s->class, $this->s->science))->assertOk();
    $this->get("/attendance?class=$own")->assertOk();
    $this->get("/reports/marks?class=$own")->assertOk();
    $this->get("/students/{$this->student->id}/edit")->assertOk();

    $this->get(($this->marks)($this->other, $this->s->maths))->assertForbidden();
    $this->get("/attendance?class=$other")->assertForbidden();
    $this->postJson("/attendance/$other", ['date' => '2026-12-09', 'absent' => []])->assertForbidden();

    $this->get("/reports/workbook?class=$own")->assertOk()->assertDownload();
    $this->get("/reports/workbook?class=$other")->assertForbidden();
    $this->get('/reports/workbooks')->assertForbidden();

    foreach (['marks', 'progress', 'range1', 'range2', 'office', 'register'] as $report) {
        $this->get("/reports/$report?class=$other")->assertForbidden();
        $this->get("/reports/$report?class=$other&export=1")->assertForbidden();
    }

    // Adding a year parameter must not open another class either.
    $this->get("/reports/register?class=$other&year={$this->s->year->id}")->assertOk()->assertDontSee($this->stranger->name);
    $this->get("/attendance/monthly?class=$other")->assertForbidden();
    $this->get("/attendance/annual?class=$other")->assertForbidden();
    $this->get("/students?class=$other")->assertForbidden();
    $this->get('/students?class=0')->assertForbidden();
    $this->get("/students/{$this->stranger->id}/edit")->assertForbidden();
    $this->get("/students/create?class=$other")->assertForbidden();
    $this->get('/admin/teachers')->assertForbidden();
});

it('does not let a student from another class be written to', function () {
    $this->actingAs($this->s->teacher);

    $this->postJson(($this->marks)($this->s->class, $this->s->maths), ['student_id' => $this->stranger->id, 'value' => '1'])->assertStatus(422);
    $this->postJson('/attendance/'.$this->s->class->id, ['date' => '2026-12-09', 'absent' => [$this->stranger->id]])->assertStatus(422);
    $this->assertDatabaseCount('marks', 0);
    $this->assertDatabaseCount('attendance_days', 0);
});

it('re-checks permissions inside Livewire actions', function () {
    // Choosing another class in the browser must not move or create anything there.
    Livewire::actingAs($this->s->teacher)->test(Form::class, ['student' => $this->student])
        ->set('classId', (string) $this->other->id)->call('save')->assertForbidden();

    Livewire::actingAs($this->s->teacher)->test(Index::class)->set('classId', $this->other->id)->assertForbidden();
    Livewire::actingAs($this->s->teacher)->test(Teachers::class)->assertForbidden();
});

it('gives a viewer read-only access to every class', function () {
    $this->actingAs(Teacher::factory()->viewer()->create());
    $id = $this->other->id;

    $this->get("/reports/office?class=$id")->assertOk();
    $this->get("/attendance/monthly?class=$id")->assertOk();
    $this->get("/students?class=$id")->assertOk()->assertDontSee("/students/{$this->stranger->id}/edit");

    $this->get(($this->marks)($this->other, $this->s->maths))->assertForbidden();
    $this->postJson("/attendance/$id", ['date' => '2026-12-09', 'absent' => []])->assertForbidden();
    $this->get("/students/{$this->stranger->id}/edit")->assertForbidden();
    $this->get('/admin/settings')->assertForbidden();
});

it('lets a viewer who also teaches write only there', function () {
    $viewer = Teacher::factory()->viewer()->create();
    TeachingAssignment::create(['class_id' => $this->other->id, 'subject_id' => $this->s->maths->id, 'teacher_id' => $viewer->id]);
    $this->actingAs($viewer);

    $this->get(($this->marks)($this->other, $this->s->maths))->assertOk();
    $this->get(($this->marks)($this->s->class, $this->s->maths))->assertForbidden();
});

it('makes a finished year read-only for its teachers', function () {
    $this->s->year->update(['is_current' => false]);
    $this->actingAs($this->s->teacher);
    $id = $this->s->class->id;

    $this->get("/reports/marks?class=$id&year={$this->s->year->id}")->assertOk();
    $this->get(($this->marks)($this->s->class, $this->s->maths))->assertForbidden();
    $this->postJson("/attendance/$id", ['date' => '2026-12-09', 'absent' => []])->assertForbidden();
    $this->get("/students/create?class=$id")->assertForbidden();
});

it('ignores fields that are not on the student form', function () {
    Livewire::actingAs($this->s->teacher)->test(Form::class, ['student' => $this->student])
        ->set('form.status', 'left')->set('form.gender', 'F')->call('save')->assertHasNoErrors();

    expect($this->student->refresh()->status)->toBe('active');
});
