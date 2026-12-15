<?php

namespace App\Http\Controllers;

use App\Exports\TableExport;
use App\Http\Controllers\Concerns\SelectsClass;
use App\Services\ClassWorkbook;
use App\Services\ReportBuilder;
use App\Services\SchoolSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Reports are print-ready HTML pages (browser print / Save as PDF) with an
 * Excel download. All figures come from the service classes.
 */
class ReportController extends Controller
{
    use SelectsClass;

    public const REPORTS = ['marks', 'progress', 'range1', 'range2', 'office', 'register'];

    public function __construct(
        private ReportBuilder $builder,
        private ClassWorkbook $workbook,
        private SchoolSettings $settings,
    ) {}

    public static function title(string $report, SchoolSettings $settings): string
    {
        if (str_starts_with($report, 'range')) {
            [$min, $max] = $settings->range((int) substr($report, 5));

            return __("reports.$report", ['min' => $min, 'max' => $max]);
        }

        return __("reports.$report");
    }

    public function index(Request $request)
    {
        $selection = $this->selectClass($request);

        return view('reports.index', $selection + [
            'reports' => collect(self::REPORTS)->mapWithKeys(fn ($r) => [$r => self::title($r, $this->settings)]),
        ]);
    }

    public function show(Request $request, string $report)
    {
        $selection = $this->selectClass($request);
        ['class' => $class, 'year' => $year] = $selection;
        $title = self::title($report, $this->settings);

        $term = $year?->terms->firstWhere('id', (int) $request->query('term')) ?? $year?->defaultTerm();

        if (! $class || ! $term) {
            abort_unless($request->user()->isAdmin() || $request->user()->isViewer(), 403);

            return view('reports.empty', compact('title'));
        }

        Gate::authorize('view', $class);

        $data = $this->builder->data($report, $class, $term, $request->query('sort') === 'rank' ? 'rank' : 'admission', (int) $request->query('student'));

        if ($request->boolean('export')) {
            $rows = [
                [$this->settings->schoolName()],
                ["$title — {$class->display_name} — {$term->displayName()} — {$year->name}"],
                [__('app.class_teacher').': '.($class->classTeacher?->displayName() ?? '—')],
                [],
                ...$this->builder->excelRows($report, $data),
            ];

            return Excel::download(new TableExport($rows, $class->display_name, [1, 2, 5]), "$report-{$class->display_name}-term{$term->number}.xlsx");
        }

        $view = str_starts_with($report, 'range') ? 'reports.range' : "reports.$report";

        return view($view, $selection + $data + compact('term', 'report', 'title') + ['settings' => $this->settings]);
    }

    /** Every report of one class in a single workbook. */
    public function workbook(Request $request)
    {
        ['class' => $class] = $this->selectClass($request);
        abort_unless($class, 404);
        Gate::authorize('view', $class);

        return $this->workbook->download($class);
    }

    /** One workbook per class, zipped. Only for people who may see every class. */
    public function workbooks(Request $request)
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isViewer(), 403);
        ['classes' => $classes, 'year' => $year] = $this->selectClass($request);
        abort_if($classes->isEmpty(), 404);

        return response()->download($this->workbook->zip($classes), "classes-{$year->name}.zip")->deleteFileAfterSend();
    }
}
