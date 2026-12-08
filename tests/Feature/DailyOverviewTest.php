<?php

use App\Models\Teacher;
use App\Services\AttendanceService;
use App\Services\DailyOverview;

beforeEach(function () {
    $this->s = school();
    $this->pupils = [pupil($this->s->class), pupil($this->s->class)];
    $this->mark = fn (array $absent = []) => app(AttendanceService::class)->submit($this->s->class, today(), $absent, $this->s->teacher);
    $this->row = fn () => app(DailyOverview::class)->build()['rows'][0];
});

it('shows a register as waiting before 10 and missing after', function () {
    $this->travelTo('2026-12-08 09:00');
    expect(($this->row)()['status'])->toBe('waiting');

    $this->travelTo('2026-12-08 10:01');
    expect(($this->row)()['status'])->toBe('missing');
});

it('keeps a register on time when it is corrected later', function () {
    $this->travelTo('2026-12-08 08:30');
    ($this->mark)();
    $this->travelTo('2026-12-08 13:00');
    ($this->mark)([$this->pupils[0]->id]);

    expect(($this->row)())->status->toBe('on_time')->at->toBe('08:30')->present->toBe(1)->total->toBe(2);
});

it('shows a register marked after 10 as late', function () {
    $this->travelTo('2026-12-08 11:15');
    ($this->mark)();

    expect(($this->row)())->status->toBe('late')->at->toBe('11:15');
});

it('is only on the principal\'s home page', function () {
    $this->travelTo('2026-12-08 11:00');

    $this->actingAs(Teacher::factory()->create(['role' => 'admin']))->get('/')->assertViewHas('daily', fn ($d) => $d !== null);
    $this->flushSession();
    $this->actingAs($this->s->teacher)->get('/')->assertViewHas('daily', null);
});
