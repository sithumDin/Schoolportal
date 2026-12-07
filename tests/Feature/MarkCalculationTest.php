<?php

use App\Enums\SubjectType;
use App\Models\Mark;
use App\Services\MarkStatisticsService;
use App\Services\RangeReportService;

function give(object $s, $student, $subject, float|string|null $value): void
{
    Mark::create([
        'student_id' => $student->id, 'subject_id' => $subject->id, 'class_id' => $s->class->id, 'term_id' => $s->term->id,
        'mark' => is_numeric($value) ? $value : null, 'is_absent' => $value === 'AB',
    ]);
}

it('averages over the subjects that have marks and ranks by total', function () {
    $s = school();
    [$a, $b, $c, $d] = [pupil($s->class, ['admission_no' => '1']), pupil($s->class, ['admission_no' => '2']), pupil($s->class, ['admission_no' => '3']), pupil($s->class, ['admission_no' => '4'])];

    give($s, $a, $s->maths, 80);
    give($s, $a, $s->science, 71);
    give($s, $b, $s->maths, 90);
    give($s, $b, $s->science, 'AB');
    give($s, $c, $s->maths, 45);
    give($s, $c, $s->science, 45);

    $sheet = app(MarkStatisticsService::class)->sheet($s->class, $s->term);

    expect($sheet['rows'][$a->id])->toMatchArray(['total' => 151.0, 'average' => 75.5, 'rank' => 1])
        ->and($sheet['rows'][$b->id])->toMatchArray(['total' => 90.0, 'average' => 90.0, 'rank' => 2])
        ->and($sheet['rows'][$c->id])->toMatchArray(['total' => 90.0, 'average' => 45.0, 'rank' => 2])
        ->and($sheet['rows'][$d->id])->toMatchArray(['total' => null, 'average' => null, 'rank' => null])
        ->and($sheet['footer'][$s->maths->id])->toBe(['count' => 3, 'average' => 71.67, 'highest' => 90.0, 'lowest' => 45.0])
        ->and($sheet['footer'][$s->science->id]['count'])->toBe(2) // AB did not sit
        ->and($sheet['incomplete'])->toBeTrue();
});

it('leaves A/L common subjects out of total, average and rank', function () {
    $s = school();
    $english = subject($s->grade, ['type' => SubjectType::AlCommon]);
    $student = pupil($s->class);
    $student->subjects()->attach($english->id, ['academic_year_id' => $s->year->id]);
    give($s, $student, $s->maths, 60);
    give($s, $student, $s->science, 40);
    give($s, $student, $english, 99);

    $row = app(MarkStatisticsService::class)->sheet($s->class, $s->term)['rows'][$student->id];

    expect($row['total'])->toBe(100.0)->and($row['average'])->toBe(50.0)->and($row['cells'])->toHaveCount(3);
});

it('only gives a student cells for subjects they take', function () {
    $s = school();
    $art = subject($s->grade, ['type' => SubjectType::Basket, 'basket_group' => 2]);
    [$artist, $other] = [pupil($s->class), pupil($s->class)];
    $artist->subjects()->attach($art->id, ['academic_year_id' => $s->year->id]);

    $sheet = app(MarkStatisticsService::class)->sheet($s->class, $s->term);

    expect($sheet['rows'][$artist->id]['cells'])->toHaveKey($art->id)
        ->and($sheet['rows'][$other->id]['cells'])->not->toHaveKey($art->id);
});

it('counts passes and grade bands for the office report', function () {
    $s = school();
    foreach ([75, 74.5, 65, 50, 35, 34.99] as $mark) {
        give($s, pupil($s->class), $s->maths, $mark);
    }

    $service = app(MarkStatisticsService::class);
    $sheet = $service->sheet($s->class, $s->term);
    $analysis = $service->subjectAnalysis($sheet)[$s->maths->id];

    expect($analysis['grades'])->toBe(['A' => 1, 'B' => 2, 'C' => 1, 'S' => 1, 'W' => 1])
        ->and($analysis['passed'])->toBe(5)
        ->and($analysis['pass_percent'])->toBe(83.3)
        ->and($service->topStudents($sheet))->toHaveCount(3);
});

it('filters the low-mark ranges inclusively and lists weaker students separately', function () {
    $s = school();
    $students = collect(['19', '20', '30', '30.5', '40', '41'])->mapWithKeys(fn ($m, $i) => [$m => pupil($s->class, ['admission_no' => (string) ($i + 1)])]);
    $students->each(fn ($student, $mark) => give($s, $student, $s->maths, (float) $mark));
    give($s, $students['20'], $s->science, 25);
    give($s, $students['19'], $s->science, 'AB');

    $sheet = app(MarkStatisticsService::class)->sheet($s->class, $s->term);
    $marks = fn (array $entries) => array_column($entries, 'mark');

    $narrow = app(RangeReportService::class)->build($sheet, 20, 30);
    $wide = app(RangeReportService::class)->build($sheet, 20, 40);

    expect($marks($narrow['sections'][0]['in_range']))->toBe([20.0, 30.0])
        ->and($marks($narrow['sections'][0]['below']))->toBe([19.0])
        ->and($narrow['sections'][0]['percent'])->toBe(33.3)
        ->and($marks($wide['sections'][0]['in_range']))->toBe([20.0, 30.0, 30.5, 40.0])
        ->and($narrow['multiple'])->toHaveCount(1)
        ->and($narrow['multiple'][0]['student']->id)->toBe($students['20']->id);
});
