<?php

namespace App\Services;

/**
 * Finds students who need extra support (the "20-30" and "20-40" reports).
 * Both ends of a range are inclusive. Marks under the range are listed
 * separately so the weakest students are never left out.
 */
class RangeReportService
{
    /**
     * @param  array  $sheet  result of MarkStatisticsService::sheet()
     */
    public function build(array $sheet, float $min, float $max): array
    {
        $classSize = count($sheet['rows']);
        $sections = [];
        $perStudent = [];

        foreach ($sheet['subjects'] as $subject) {
            $inRange = [];
            $below = [];

            foreach ($sheet['rows'] as $id => $row) {
                $mark = $row['cells'][$subject->id]['mark'] ?? null;

                if ($mark === null) {
                    continue;
                }

                $entry = ['student' => $row['student'], 'mark' => $mark];

                if ($mark >= $min && $mark <= $max) {
                    $inRange[] = $entry;
                    $perStudent[$id]['student'] = $row['student'];
                    $perStudent[$id]['subjects'][] = ['subject' => $subject, 'mark' => $mark];
                } elseif ($mark < $min) {
                    $below[] = $entry;
                }
            }

            $sections[] = [
                'subject' => $subject,
                'in_range' => $inRange,
                'below' => $below,
                'percent' => $classSize ? round(count($inRange) * 100 / $classSize, 1) : 0.0,
            ];
        }

        // Keep the sheet's admission-number order.
        $multiple = [];

        foreach (array_keys($sheet['rows']) as $id) {
            if (count($perStudent[$id]['subjects'] ?? []) >= 2) {
                $multiple[] = $perStudent[$id];
            }
        }

        return ['min' => $min, 'max' => $max, 'sections' => $sections, 'multiple' => $multiple, 'class_size' => $classSize];
    }
}
