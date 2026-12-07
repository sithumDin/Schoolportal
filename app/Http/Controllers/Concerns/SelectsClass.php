<?php

namespace App\Http\Controllers\Concerns;

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Services\AccessibleClasses;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

trait SelectsClass
{
    /**
     * Year + class chosen from the query string, limited to what the user may see.
     * Asking for any other class id is refused.
     *
     * @return array{years: Collection, year: ?AcademicYear, classes: Collection, class: ?SchoolClass}
     */
    protected function selectClass(Request $request): array
    {
        $user = $request->user();
        $years = AcademicYear::orderByDesc('start_date')->with('terms')->get();
        $year = $years->firstWhere('id', (int) $request->query('year')) ?? $years->firstWhere('is_current', true);
        $classes = $year ? app(AccessibleClasses::class)->viewable($user, $year->id) : collect();
        $requested = (int) $request->query('class');

        if ($requested && ! $classes->contains('id', $requested)) {
            // Changing the year keeps the old class id in the form; ignore it then.
            abort_unless($request->has('year'), 403);
            $requested = 0;
        }

        $class = $requested ? $classes->firstWhere('id', $requested) : $classes->first();

        return compact('years', 'year', 'classes', 'class');
    }
}
