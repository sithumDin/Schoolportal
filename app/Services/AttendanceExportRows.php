<?php

namespace App\Services;

use App\Models\SchoolClass;

/** Excel rows of the monthly and annual attendance sheets. */
class AttendanceExportRows
{
    public function __construct(private SchoolSettings $settings) {}

    public function monthly(SchoolClass $class, string $month, array $data): array
    {
        $heading = [__('app.admission_no'), __('app.name')];

        foreach ($data['weeks'] as $i => $dates) {
            foreach ($dates as $date) {
                $heading[] = substr($date, 8);
            }
            $heading[] = __('attendance.week', ['n' => $i + 1]);
        }

        $heading[] = __('attendance.days_present');

        $rows = [[$this->settings->schoolName()], [__('attendance.monthly').' — '.$class->display_name.' — '.$month], $heading];
        $totals = ['', __('attendance.week_total')];

        foreach ($data['rows'] as $row) {
            $line = [$row['student']->admission_no, $row['student']->name_with_initials];

            foreach ($data['weeks'] as $i => $dates) {
                foreach ($dates as $date) {
                    $line[] = match ($row['cells'][$date]) {
                        true => '✓', false => '✗', default => '–'
                    };
                }
                $line[] = $row['weeks'][$i];
            }

            $line[] = $row['present'];
            $rows[] = $line;
        }

        foreach ($data['weeks'] as $i => $dates) {
            array_push($totals, ...array_fill(0, count($dates), ''));
            $totals[] = $data['week_totals'][$i];
        }

        $totals[] = $data['totals']['all'];
        $rows[] = $totals;
        $rows[] = [];

        foreach ([
            [__('attendance.school_days'), $data['school_days']],
            [__('attendance.girls_total'), $data['totals']['girls']],
            [__('attendance.boys_total'), $data['totals']['boys']],
            [__('attendance.class_total'), $data['totals']['all']],
            [__('attendance.girls_average'), $data['averages']['girls']],
            [__('attendance.boys_average'), $data['averages']['boys']],
            [__('attendance.class_average'), $data['averages']['all']],
        ] as [$label, $value]) {
            $rows[] = ['', $label, $value];
        }

        return $rows;
    }

    public function annual(SchoolClass $class, array $data): array
    {
        $months = $data['months'];
        $rows = [
            [$this->settings->schoolName()],
            [__('attendance.annual').' — '.$class->display_name.' — '.$class->academicYear->name],
            [__('app.admission_no'), __('app.name'), ...$months, __('app.total'), __('attendance.percent')],
        ];

        foreach ($data['rows'] as $row) {
            $rows[] = [$row['student']->admission_no, $row['student']->name_with_initials, ...array_values($row['months']), $row['present'], $row['percent']];
        }

        foreach ([
            ['attendance.class_total', fn ($f) => $f['totals']['all']],
            ['attendance.girls_total', fn ($f) => $f['totals']['girls']],
            ['attendance.boys_total', fn ($f) => $f['totals']['boys']],
            ['attendance.school_days', fn ($f) => $f['school_days']],
            ['attendance.girls_average', fn ($f) => $f['averages']['girls']],
            ['attendance.boys_average', fn ($f) => $f['averages']['boys']],
        ] as [$label, $pick]) {
            $rows[] = ['', __($label), ...array_map(fn ($m) => $pick($data['per_month'][$m]), $months), $pick($data)];
        }

        return $rows;
    }
}
