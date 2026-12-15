<?php

namespace App\Services;

use App\Exports\MultiSheetExport;
use App\Exports\TableExport;
use App\Http\Controllers\ReportController;
use App\Models\SchoolClass;
use App\Models\Term;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;
use ZipArchive;

/**
 * One Excel workbook holding every report of a single class for the whole
 * academic year: student list, each term's mark sheet, the two range reports
 * and the office report, then monthly attendance, the annual sheet and a summary.
 */
class ClassWorkbook
{
    public function __construct(
        private ReportBuilder $reports,
        private AttendanceSummaryService $attendance,
        private AttendanceExportRows $attendanceRows,
        private SchoolSettings $settings,
    ) {}

    public function fileName(SchoolClass $class): string
    {
        return 'Grade-'.preg_replace('/[^\p{L}\p{N}_-]+/u', '', $class->display_name).'.xlsx';
    }

    public function build(SchoolClass $class): MultiSheetExport
    {
        $class->loadMissing(['academicYear.terms', 'classTeacher']);
        $year = $class->academicYear;
        $sheets = [];

        $first = $year->terms->sortBy('number')->first();

        if ($first) {
            $sheets[] = new TableExport($this->withHeading(__('reports.register'), $class, $first, $this->reports->excelRows('register', $this->reports->data('register', $class, $first))), __('reports.register'), [1, 2, 5]);
        }

        // Terms that have not started have nothing to report yet.
        foreach ($year->terms->sortBy('number')->filter(fn (Term $t) => $t->start_date->lte(today())) as $term) {
            foreach (['marks', 'range1', 'range2', 'office'] as $report) {
                $title = ReportController::title($report, $this->settings);
                $rows = $this->reports->excelRows($report, $this->reports->data($report, $class, $term));
                $sheets[] = new TableExport($this->withHeading($title, $class, $term, $rows), "T{$term->number} ".$this->sheetLabel($report), [1, 2, 5]);
            }
        }

        $annual = $this->attendance->annual($class, $year);

        foreach ($annual['months'] as $month) {
            $monthly = $this->attendance->monthly($class, (int) substr($month, 0, 4), (int) substr($month, 5, 2));

            if ($monthly['school_days'] > 0) {
                $sheets[] = new TableExport($this->attendanceRows->monthly($class, $month, $monthly), CarbonImmutable::parse("$month-01")->translatedFormat('M Y'), [1, 2, 3]);
            }
        }

        $sheets[] = new TableExport($this->attendanceRows->annual($class, $annual), __('attendance.annual'), [1, 2, 3]);
        $sheets[] = new TableExport($this->summary($class, $annual), __('reports.summary'), [1, 2, 3]);

        return new MultiSheetExport($sheets);
    }

    public function download(SchoolClass $class)
    {
        return Excel::download($this->build($class), $this->fileName($class));
    }

    /** One zip with a workbook per class. Returns the path of a temporary file. */
    public function zip(Collection $classes): string
    {
        $path = tempnam(sys_get_temp_dir(), 'classes');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);

        foreach ($classes as $class) {
            $zip->addFromString($this->fileName($class), Excel::raw($this->build($class), \Maatwebsite\Excel\Excel::XLSX));
        }

        $zip->close();

        return $path;
    }

    private function sheetLabel(string $report): string
    {
        return match (true) {
            str_starts_with($report, 'range') => implode('-', $this->settings->range((int) substr($report, 5))),
            $report === 'marks' => __('reports.marks_short'),
            default => __('reports.office_short'),
        };
    }

    private function withHeading(string $title, SchoolClass $class, Term $term, array $rows): array
    {
        return [
            [$this->settings->schoolName()],
            ["$title — {$class->display_name} — {$term->displayName()} — {$class->academicYear->name}"],
            [__('app.class_teacher').': '.($class->classTeacher?->displayName() ?? '—')],
            [],
            ...$rows,
        ];
    }

    /** Boys and girls count, attendance and averages for each month. */
    private function summary(SchoolClass $class, array $annual): array
    {
        $boys = count(array_filter($annual['rows'], fn ($r) => $r['student']->gender === 'M'));
        $girls = count($annual['rows']) - $boys;

        $rows = [
            [$this->settings->schoolName()],
            [__('reports.summary').' — '.$class->display_name.' — '.$class->academicYear->name],
            [__('reports.month'), __('app.boys'), __('app.girls'), __('attendance.boys_total'), __('attendance.girls_total'), __('attendance.school_days'), __('attendance.boys_average'), __('attendance.girls_average')],
        ];

        foreach ($annual['months'] as $month) {
            $f = $annual['per_month'][$month];

            if ($f['school_days'] > 0) {
                $rows[] = [$month, $boys, $girls, $f['totals']['boys'], $f['totals']['girls'], $f['school_days'], $f['averages']['boys'], $f['averages']['girls']];
            }
        }

        return $rows;
    }
}
