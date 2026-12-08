<?php

use App\Models\Mark;
use App\Models\MarkSubmission;
use App\Models\Teacher;
use App\Models\TeachingAssignment;

beforeEach(function () {
    $this->s = school();
    $this->pupil = pupil($this->s->class);
    $this->other = Teacher::factory()->create();
    TeachingAssignment::create(['class_id' => $this->s->class->id, 'subject_id' => $this->s->maths->id, 'teacher_id' => $this->other->id]);
    $this->url = "/marks/{$this->s->class->id}/{$this->s->maths->id}/{$this->s->term->id}";
    $this->enter = function (Teacher $who, string $value) {
        $this->flushSession();
        $this->actingAs($who)->postJson($this->url, ['student_id' => $this->pupil->id, 'value' => $value])->assertOk();
    };
    $this->send = fn () => $this->postJson($this->url.'/submit', ['confirm_missing' => true])->assertOk();
    $this->classTeacher = function () {
        $this->flushSession();

        return $this->actingAs($this->s->teacher);
    };
    // The fingerprint the approval form carries.
    $this->seen = fn () => preg_match('/name="seen" value="(\w{40})"/', ($this->classTeacher)()->get($this->url)->getContent(), $m) ? $m[1] : null;
});

it('holds another teacher\'s marks until the class teacher approves them', function () {
    ($this->enter)($this->other, '70');
    ($this->send)();
    expect(MarkSubmission::sole()->status)->toBe('pending');

    ($this->classTeacher)()->get('/')->assertSee(__('dashboard.approvals_waiting'));
    $this->get("/reports/marks?class={$this->s->class->id}")->assertSee(__('reports.unapproved', ['count' => 1]));

    $this->post($this->url.'/approve', ['seen' => ($this->seen)()])->assertRedirect('/');

    expect(MarkSubmission::sole())->status->toBe('submitted')->approved_by->toBe($this->s->teacher->id);
    $this->get("/reports/marks?class={$this->s->class->id}")->assertDontSee(__('reports.unapproved', ['count' => 1]));
});

it('does not let anyone else approve', function () {
    ($this->enter)($this->other, '70');
    ($this->send)();

    $this->post($this->url.'/approve', ['seen' => str_repeat('a', 40)])->assertForbidden();
    $this->post($this->url.'/return', ['note' => 'x'])->assertForbidden();
});

it('refuses an approval when the marks changed after they were seen', function () {
    ($this->enter)($this->other, '70');
    ($this->send)();
    $seen = ($this->seen)();
    ($this->enter)($this->other, '99');

    ($this->classTeacher)()->post($this->url.'/approve', ['seen' => $seen])->assertSessionHasErrors('approval');
    expect(MarkSubmission::sole()->status)->toBe('pending');
});

it('can send marks back with a reason', function () {
    ($this->enter)($this->other, '70');
    ($this->send)();

    ($this->classTeacher)()->post($this->url.'/return', ['note' => 'Check number 5'])->assertRedirect('/');
    expect(MarkSubmission::sole())->status->toBe('draft')->return_note->toBe('Check number 5');

    $this->flushSession();
    $this->actingAs($this->other)->get($this->url)->assertSee('Check number 5');
});

it('asks for approval again when another teacher changes approved marks', function () {
    ($this->enter)($this->s->teacher, '60');
    ($this->send)();
    expect(MarkSubmission::sole()->status)->toBe('submitted');

    ($this->enter)($this->other, '65');

    expect(MarkSubmission::sole())->status->toBe('pending')->approved_by->toBeNull()
        ->and((float) Mark::sole()->mark)->toBe(65.0);
});

it('lists pending marks to the principal, who can approve them', function () {
    ($this->enter)($this->other, '70');
    ($this->send)();
    $principal = Teacher::factory()->create(['role' => 'admin']);

    $this->flushSession();
    $this->actingAs($principal)->get('/')->assertSee(__('dashboard.approvals_waiting'))->assertSee($this->url);
    preg_match('/name="seen" value="(\w{40})"/', $this->get($this->url)->getContent(), $m);
    $this->post($this->url.'/approve', ['seen' => $m[1]])->assertRedirect('/');

    expect(MarkSubmission::sole())->status->toBe('submitted')->approved_by->toBe($principal->id);
});

it('shows who changed a mark, from what to what, and when', function () {
    ($this->enter)($this->other, '70');
    $this->travelTo(now()->setTime(10, 30));
    ($this->enter)($this->s->teacher, 'AB');

    ($this->classTeacher)()->get($this->url)
        ->assertViewHas('history', fn ($history) => $history->count() === 1
            && $history[0]['old'] === '70' && $history[0]['new'] === 'AB'
            && $history[0]['who'] === $this->s->teacher->displayName()
            && $history[0]['when'] === now()->format('Y-m-d H:i'));
});
