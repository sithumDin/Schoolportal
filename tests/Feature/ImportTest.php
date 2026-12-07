<?php

use App\Enums\SubjectType;
use App\Models\Student;
use App\Models\Teacher;
use App\Services\ImportService;
use PhpOffice\PhpSpreadsheet\IOFactory;

function csv(array $rows): string
{
    $path = tempnam(sys_get_temp_dir(), 'imp').'.csv';
    $handle = fopen($path, 'w');
    fwrite($handle, "\u{FEFF}"); // as Excel saves "CSV UTF-8"

    foreach ($rows as $row) {
        fputcsv($handle, $row, escape: '');
    }

    fclose($handle);

    return $path;
}

beforeEach(function () {
    $this->s = school();
    subject($this->s->grade, ['code' => 'BART', 'type' => SubjectType::Basket, 'basket_group' => 2]);
    subject($this->s->grade, ['code' => 'BMUS', 'type' => SubjectType::Basket, 'basket_group' => 2]);
    $this->imports = app(ImportService::class);
    $this->head = ImportService::COLUMNS['students'];
});

it('imports Sinhala text with class and subjects', function () {
    $path = csv([$this->head, ['5001', 'නිමාලි ප්‍රනාන්දු', 'එන්. ප්‍රනාන්දු', 'ස්ත්‍රී', '2011-03-04', 'මහනුවර', '712345678', '', 'බෞද්ධ', '10-a', 'bart']]);

    expect($this->imports->preview('students', $path)['invalid'])->toBe(0)
        ->and($this->imports->import('students', $path))->toBe(['created' => 1, 'updated' => 0]);

    $student = Student::sole();
    expect($student)->name->toBe('නිමාලි ප්‍රනාන්දු')->gender->toBe('F')->phone->toBe('0712345678')->religion->toBe('buddhism')
        ->and($student->enrolments()->sole()->class_id)->toBe($this->s->class->id)
        ->and($student->subjects()->pluck('code')->all())->toBe(['BART']);
});

it('reports problems row by row and imports nothing', function () {
    $path = csv([
        $this->head,
        ['1', 'Good', '', 'M', '', '', '', '', '', '10-A', ''],
        ['1', 'Duplicate', '', 'X', '04/03/2011', '', '12', '', '', '9-Z', ''],
        ['', '', '', '', '', '', '', '', '', '10-A', 'MAT,NOPE,BART,BMUS'],
    ]);

    $preview = $this->imports->preview('students', $path);

    expect($preview['invalid'])->toBe(2)
        ->and($preview['rows'][0]['errors'])->toBe([])
        ->and(count($preview['rows'][1]['errors']))->toBeGreaterThanOrEqual(4)
        ->and(implode(' ', $preview['rows'][2]['errors']))->toContain('MAT')->toContain('NOPE')
        ->and(fn () => $this->imports->import('students', $path))->toThrow(RuntimeException::class);
    $this->assertDatabaseCount('students', 0);
});

it('rejects a file without the template columns', function () {
    expect($this->imports->preview('teachers', csv([['foo'], ['bar']]))['error'])->toContain('teacher_no');
});

it('validates teachers and assignments', function () {
    $existing = Teacher::factory()->create(['nic' => '851234567V', 'teacher_no' => 'T1']);

    $teachers = $this->imports->preview('teachers', csv([
        ImportService::COLUMNS['teachers'],
        ['851234567V', 'T2', 'Copy', '', '', '', ''],
        ['123', 'T3', '', '', '0112', 'bad', 'boss'],
    ]));
    expect($teachers['invalid'])->toBe(2);

    $assignments = $this->imports->preview('assignments', csv([
        ImportService::COLUMNS['assignments'],
        ['10-A', 'MAT', 'T1'],
        ['10-A', '', 'T1'],
        ['10-Z', 'XXX', 'T9'],
    ]));
    expect($assignments['invalid'])->toBe(1)->and($assignments['rows'][2]['errors'])->toHaveCount(3);
});

it('never turns imported or exported text into a spreadsheet formula', function () {
    pupil($this->s->class, ['name_with_initials' => '=HYPERLINK("http://example.com")']);
    $this->actingAs($this->s->teacher);

    $response = $this->get('/reports/register?class='.$this->s->class->id.'&export=1')->assertOk();
    $sheet = IOFactory::load($response->baseResponse->getFile()->getPathname())->getActiveSheet();
    $cell = $sheet->getCell('B6');

    expect($cell->getValue())->toStartWith('=HYPERLINK')->and($cell->getDataType())->toBe('s');
});
