<?php

use App\Livewire\Admin\AuditViewer;
use App\Models\AuditLog;
use App\Models\Teacher;
use App\Services\ActivityFeed;
use Livewire\Livewire;

beforeEach(function () {
    app()->setLocale('en');
    $this->s = school();
    $this->admin = Teacher::factory()->create(['role' => 'admin']);
});

it('records logging in and out', function () {
    $this->post('/login', ['login' => $this->admin->teacher_no, 'password' => 'password123']);
    $this->post('/logout');

    expect(AuditLog::pluck('action')->all())->toBe(['login', 'logout']);
});

it('describes new students and marks in words', function () {
    $this->actingAs($this->admin);
    $pupil = pupil($this->s->class, ['name_with_initials' => 'A. Test']);
    $this->postJson("/marks/{$this->s->class->id}/{$this->s->maths->id}/{$this->s->term->id}", ['student_id' => $pupil->id, 'value' => '64'])->assertOk();
    app()->setLocale('en');

    $text = app(ActivityFeed::class)->describe(AuditLog::with('teacher')->get())->pluck('text')->implode("\n");

    expect($text)->toContain('Student added: '.$pupil->admission_no.' A. Test')
        ->toContain('mark 64 added for '.$pupil->admission_no)
        ->toContain('added to class 10-A');
});

it('can be filtered by type, by the principal only', function () {
    $this->actingAs($this->admin);
    pupil($this->s->class);

    Livewire::test(AuditViewer::class)->set('group', 'students')->assertViewHas('items', fn ($i) => $i->isNotEmpty() && $i->every(fn ($row) => $row['group'] === 'students'))
        ->set('group', 'marks')->assertViewHas('items', fn ($i) => $i->isEmpty());

    $this->flushSession();
    $this->actingAs($this->s->teacher)->get('/admin/audit')->assertForbidden();
});
