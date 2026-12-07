<?php

use App\Models\AuditLog;
use App\Models\Mark;
use App\Models\MarkSubmission;
use App\Models\Teacher;
use App\Models\TeachingAssignment;

beforeEach(function () {
    $this->s = school();
    $this->a = pupil($this->s->class);
    $this->b = pupil($this->s->class);
    $this->subjectTeacher = Teacher::factory()->create();
    TeachingAssignment::create(['class_id' => $this->s->class->id, 'subject_id' => $this->s->maths->id, 'teacher_id' => $this->subjectTeacher->id]);
    $this->url = "/marks/{$this->s->class->id}/{$this->s->maths->id}/{$this->s->term->id}";
    $this->save = fn ($student, $value) => $this->postJson($this->url, ['student_id' => $student->id, 'value' => $value]);
});

it('autosaves a draft, accepts AB and rejects out-of-range input', function () {
    $this->actingAs($this->subjectTeacher);

    ($this->save)($this->a, '67.5')->assertOk()->assertJson(['value' => '67.5']);
    ($this->save)($this->b, 'ab')->assertOk()->assertJson(['value' => 'AB']);

    foreach (['101', '-1', 'abc', '12.345', '1e2'] as $bad) {
        ($this->save)($this->a, $bad)->assertStatus(422);
    }

    expect(MarkSubmission::sole()->status)->toBe('draft')
        ->and((float) Mark::where('student_id', $this->a->id)->value('mark'))->toBe(67.5);
});

it('asks for confirmation when marks are missing, then records who submitted', function () {
    $this->actingAs($this->subjectTeacher);
    ($this->save)($this->a, '40');

    $this->postJson($this->url.'/submit')->assertStatus(409)->assertJson(['missing' => 1]);
    $this->postJson($this->url.'/submit', ['confirm_missing' => true])->assertOk();

    expect(MarkSubmission::sole())->status->toBe('pending')->submitted_by->toBe($this->subjectTeacher->id);
});

it('tracks edits and writes an audit entry with old and new values', function () {
    $this->actingAs($this->subjectTeacher);
    ($this->save)($this->a, '40')->assertOk();

    $this->flushSession(); // a different person on a different device
    $this->actingAs($this->s->teacher);
    ($this->save)($this->a, '45')->assertOk();

    $mark = Mark::sole();
    expect($mark->entered_by)->toBe($this->subjectTeacher->id)->and($mark->updated_by)->toBe($this->s->teacher->id);

    $log = AuditLog::where(['action' => 'updated', 'auditable_type' => 'Mark'])->sole();
    expect($log->old_values['mark'])->toEqual(40)->and($log->new_values['mark'])->toEqual(45);

    $this->get($this->url)->assertSee($this->subjectTeacher->displayName())->assertSee($this->s->teacher->displayName());
});

it('refuses changes in a locked term, even from an admin', function () {
    $this->s->term->update(['is_open_for_marks' => false]);

    $this->actingAs(Teacher::factory()->admin()->create());
    ($this->save)($this->a, '40')->assertStatus(422)->assertJsonValidationErrors('term');
    $this->assertDatabaseCount('marks', 0);
});

it('lists only subjects with marks on the edit screen, and highlights the chosen menu item', function () {
    $this->actingAs($this->s->teacher);
    $edit = "/marks?edit=1&class={$this->s->class->id}&term={$this->s->term->id}";

    $this->get($edit)->assertOk()->assertSee(__('marks.nothing_to_edit'));
    ($this->save)($this->a, '55')->assertOk();
    $page = $this->get($edit)->assertOk()->assertSee($this->url.'?edit=1')->getContent();

    expect($page)->toMatch('/\?edit=1" +aria-current="page"/');
});
