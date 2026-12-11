<?php

namespace App\Services;

use App\Models\Holiday;
use Carbon\CarbonInterface;

/** Weekdays are school days; holidays are not; "working" entries add weekend days. */
class SchoolCalendar
{
    public function isSchoolDay(CarbonInterface $date): bool
    {
        $entry = Holiday::whereDate('date', $date)->first();

        return $entry ? $entry->type === 'working' : $date->isWeekday();
    }

    /** @return string[] dates (Y-m-d) between the two dates that are school days */
    public function schoolDays(CarbonInterface $from, CarbonInterface $to): array
    {
        $entries = Holiday::whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->get()
            ->mapWithKeys(fn (Holiday $h) => [$h->date->toDateString() => $h->type]);

        $days = [];

        for ($date = $from->copy(); $date->lte($to); $date = $date->addDay()) {
            $type = $entries[$date->toDateString()] ?? null;

            if ($type ? $type === 'working' : $date->isWeekday()) {
                $days[] = $date->toDateString();
            }
        }

        return $days;
    }
}
