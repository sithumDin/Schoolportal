<?php

use App\Models\Holiday;
use App\Services\AttendanceService;
use App\Services\AttendanceSummaryService;
use App\Services\EnrolmentService;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

function take(object $s, string $date, array $absent = []): void
{
    app(AttendanceService::class)->submit($s->class->load('academicYear'), Carbon::parse($date), array_map(fn ($p) => $p->id, $absent), $s->teacher);
}

beforeEach(function () {
    $this->s = school();
    $this->girl = pupil($this->s->class, ['admission_no' => '1', 'gender' => 'F']);
    $this->boy = pupil($this->s->class, ['admission_no' => '2', 'gender' => 'M']);
    // Joins in the second week of November.
    $this->late = pupil($this->s->class, ['admission_no' => '3', 'gender' => 'M'], '2026-11-09');
});

it('totals a month by student, week and gender over the days held', function () {
    take($this->s, '2026-11-02');
    take($this->s, '2026-11-03', [$this->girl]);
    take($this->s, '2026-11-09', [$this->boy]);
    take($this->s, '2026-11-10');

    $m = app(AttendanceSummaryService::class)->monthly($this->s->class, 2026, 11);

    expect($m['school_days'])->toBe(4)
        ->and($m['weeks'])->toBe([['2026-11-02', '2026-11-03'], ['2026-11-09', '2026-11-10']])
        ->and(array_column($m['rows'], 'present'))->toBe([3, 3, 2])
        ->and($m['rows'][2]['cells']['2026-11-02'])->toBeNull()
        ->and($m['week_totals'])->toBe([3, 5])
        ->and($m['totals'])->toBe(['girls' => 3, 'boys' => 5, 'all' => 8])
        ->and($m['averages'])->toBe(['girls' => 0.75, 'boys' => 1.25, 'all' => 2.0]);
});

it('totals a year by month with a percentage over enrolled days only', function () {
    take($this->s, '2026-10-05', [$this->girl]);
    take($this->s, '2026-11-02');
    take($this->s, '2026-11-09', [$this->late]);
    take($this->s, '2026-11-10');

    $y = app(AttendanceSummaryService::class)->annual($this->s->class, $this->s->year);

    expect($y['months'])->toHaveCount(12)
        ->and($y['school_days'])->toBe(4)
        ->and($y['rows'][0])->toMatchArray(['present' => 3, 'possible' => 4, 'percent' => 75.0])
        ->and($y['rows'][2])->toMatchArray(['present' => 1, 'possible' => 2, 'percent' => 50.0])
        ->and($y['per_month']['2026-10']['totals'])->toBe(['girls' => 0, 'boys' => 1, 'all' => 1])
        ->and($y['per_month']['2026-11']['school_days'])->toBe(3)
        ->and($y['per_month']['2026-11']['averages']['girls'])->toBe(1.0)
        ->and($y['totals'])->toBe(['girls' => 3, 'boys' => 5, 'all' => 8]);
});

it('stops counting a student after they leave', function () {
    take($this->s, '2026-11-02');
    app(EnrolmentService::class)->leave($this->boy, Carbon::parse('2026-11-02'));
    take($this->s, '2026-11-03');

    $rows = app(AttendanceSummaryService::class)->monthly($this->s->class, 2026, 11)['rows'];

    expect($rows[1]['cells'])->toBe(['2026-11-02' => true, '2026-11-03' => null]);
});

it('refuses future dates, weekends and holidays but allows an added Saturday', function (string $date) {
    Holiday::create(['date' => '2026-12-01', 'name' => 'holiday']);

    expect(fn () => take($this->s, $date))->toThrow(ValidationException::class);
})->with(['2026-12-10', '2026-12-05', '2026-12-01', '2025-12-01']);

it('allows a working Saturday', function () {
    Holiday::create(['date' => '2026-12-05', 'name' => 'extra', 'type' => 'working']);
    take($this->s, '2026-12-05');

    $this->assertDatabaseCount('attendance_days', 1);
});

it('replaces absences on edit and audits the change', function () {
    take($this->s, '2026-12-08', [$this->girl]);
    take($this->s, '2026-12-08', [$this->boy]);

    $this->assertDatabaseCount('attendance_days', 1);
    $this->assertDatabaseCount('attendance_absences', 1);
    $this->assertDatabaseHas('audit_logs', ['action' => 'attendance.updated', 'teacher_id' => $this->s->teacher->id]);
});
