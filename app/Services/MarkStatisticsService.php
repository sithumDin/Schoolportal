<?php

namespace App\Services;

use App\Models\Mark;
use App\Models\MarkSubmission;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Term;
use Illuminate\Support\Collection;

class MarkStatisticsService
{
    public function __construct(
        private ClassRoster $roster,
        private RankingService $ranking,
        private SchoolSettings $settings,
    ) {}

    /**
     * The class mark sheet for one term.
     *
     * rows:     one per student, in admission number order
     * subjects: footer statistics per subject id
     *
     * @return array{students: Collection, subjects: Collection, rows: array, footer: array, overall: float|null, incomplete: bool, unapproved: int}
     */
    public function sheet(SchoolClass $class, Term $term): array
    {
        $students = $this->roster->students($class, $term->rosterDate());
        $subjects = $this->roster->subjects($class, $students);
        $takes = $this->roster->subjectMap($class, $students, $subjects);

        $marks = Mark::where('class_id', $class->id)->where('term_id', $term->id)->get()
            ->groupBy('student_id')->map->keyBy('subject_id');

        $rows = [];
        $totals = [];
        $incomplete = false;

        foreach ($students as $student) {
            $cells = [];
            $counted = [];

            foreach ($subjects as $subject) {
                if (! isset($takes[$student->id][$subject->id])) {
                    continue;
                }

                $mark = $marks[$student->id][$subject->id] ?? null;
                $value = $mark?->mark !== null ? (float) $mark->mark : null;
                $absent = (bool) $mark?->is_absent;
                $cells[$subject->id] = ['mark' => $value, 'absent' => $absent];

                if ($value === null && ! $absent) {
                    $incomplete = true;
                }

                if ($value !== null && $subject->type->countsTowardTotal()) {
                    $counted[] = $value;
                }
            }

            $total = $counted === [] ? null : array_sum($counted);
            $totals[$student->id] = $total;

            $rows[$student->id] = [
                'student' => $student,
                'cells' => $cells,
                'total' => $total,
                'average' => $total === null ? null : round($total / count($counted), 2),
                'rank' => null,
            ];
        }

        foreach ($this->ranking->rank($totals) as $id => $rank) {
            $rows[$id]['rank'] = $rank;
        }

        $footer = [];

        foreach ($subjects as $subject) {
            $footer[$subject->id] = $this->summarise($this->values($rows, $subject));
        }

        $averages = array_filter(array_column($rows, 'average'), fn ($a) => $a !== null);

        return [
            'students' => $students,
            'subjects' => $subjects,
            'rows' => $rows,
            'footer' => $footer,
            // Overall class average = mean of the students' averages.
            'overall' => $averages === [] ? null : round(array_sum($averages) / count($averages), 2),
            'incomplete' => $incomplete,
            'unapproved' => MarkSubmission::where(['class_id' => $class->id, 'term_id' => $term->id])
                ->where('status', '!=', 'submitted')->count(),
        ];
    }

    /** @param  float[]  $values */
    public function summarise(array $values): array
    {
        $count = count($values);

        return [
            'count' => $count,
            'average' => $count ? round(array_sum($values) / $count, 2) : null,
            'highest' => $count ? max($values) : null,
            'lowest' => $count ? min($values) : null,
        ];
    }

    /** Per-subject pass and grade figures for the office report. */
    public function subjectAnalysis(array $sheet): array
    {
        $result = [];

        foreach ($sheet['subjects'] as $subject) {
            $values = $this->values($sheet['rows'], $subject);
            $grades = ['A' => 0, 'B' => 0, 'C' => 0, 'S' => 0, 'W' => 0];

            foreach ($values as $value) {
                $grades[$this->settings->gradeFor($value)]++;
            }

            $passed = count(array_filter($values, fn ($v) => $v >= $this->settings->passMark()));

            $result[$subject->id] = $this->summarise($values) + [
                'passed' => $passed,
                'pass_percent' => $values === [] ? null : round($passed * 100 / count($values), 1),
                'grades' => $grades,
            ];
        }

        return $result;
    }

    /** Students ranked 1-3 (ties can make this more than three rows). */
    public function topStudents(array $sheet, int $upTo = 3): array
    {
        $top = array_filter($sheet['rows'], fn ($r) => $r['rank'] !== null && $r['rank'] <= $upTo);
        usort($top, fn ($a, $b) => $a['rank'] <=> $b['rank']);

        return $top;
    }

    /** @return float[] marks of the students who sat the subject */
    private function values(array $rows, Subject $subject): array
    {
        $values = [];

        foreach ($rows as $row) {
            if (($row['cells'][$subject->id]['mark'] ?? null) !== null) {
                $values[] = $row['cells'][$subject->id]['mark'];
            }
        }

        return $values;
    }
}
