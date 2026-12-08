<?php

namespace App\Services;

use App\Models\AttendanceDay;
use App\Models\Enrolment;
use App\Models\SchoolClass;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/** What the principal needs to see each day: who has marked the register, and who came to school. */
class DailyOverview
{
    /** Registers are expected between 8 and 10 in the morning. */
    public const DEADLINE = '10:00';

    private const TREND_DAYS = 10;

    public function __construct(private SchoolCalendar $calendar) {}

    public function build(): array
    {
        $today = today();
        // Two weeks of school days fit easily into the last 30 calendar days, holidays included.
        $dates = array_slice($this->calendar->schoolDays($today->copy()->subDays(30), $today->copy()), -self::TREND_DAYS);
        $classes = SchoolClass::inCurrentYear()->ordered()->with('classTeacher')->get();
        $enrolments = Enrolment::whereIn('class_id', $classes->pluck('id'))->get()->groupBy('class_id');
        $days = AttendanceDay::whereIn('class_id', $classes->pluck('id'))
            ->whereDate('date', '>=', $dates[0] ?? $today)->whereDate('date', '<=', $today)
            ->withCount('absences')->get()
            ->groupBy(fn (AttendanceDay $d) => $d->date->toDateString());

        $schoolDay = $this->calendar->isSchoolDay($today);
        $marked = $days->get($today->toDateString(), collect())->keyBy('class_id');

        $rows = $classes->map(function (SchoolClass $class) use ($marked, $enrolments, $today) {
            $day = $marked->get($class->id);
            $total = $this->enrolled($enrolments->get($class->id), $today);
            $first = $day ? $this->firstMarked($day) : null;

            return [
                'class' => $class,
                'status' => match (true) {
                    $day !== null => $first->format('Y-m-d H:i') > $today->toDateString().' '.self::DEADLINE ? 'late' : 'on_time',
                    now()->format('H:i') > self::DEADLINE => 'missing',
                    default => 'waiting',
                },
                'at' => $first?->format('H:i'),
                'total' => $total,
                'present' => $day ? max(0, $total - $day->absences_count) : null,
            ];
        });

        $trend = collect($dates)->map(function (string $date) use ($days, $enrolments, $today) {
            $total = $present = 0;
            $on = $today->copy()->setDateFrom($date);

            foreach ($days->get($date, []) as $day) {
                $size = $this->enrolled($enrolments->get($day->class_id), $on);
                $total += $size;
                $present += max(0, $size - $day->absences_count);
            }

            return ['date' => $date, 'total' => $total, 'present' => $present, 'percent' => $total ? (int) round($present * 100 / $total) : null];
        });

        $done = $rows->whereNotNull('present');

        return [
            'schoolDay' => $schoolDay,
            'rows' => $rows,
            'trend' => $trend,
            'marked' => $done->count(),
            'present' => $done->sum('present'),
            'markedStudents' => $done->sum('total'),
        ];
    }

    /** A later correction must not turn a register that was on time into a late one. */
    private function firstMarked(AttendanceDay $day): CarbonInterface
    {
        return $day->created_at->lt($day->submitted_at ?? $day->created_at) ? $day->created_at : ($day->submitted_at ?? $day->created_at);
    }

    private function enrolled(?Collection $enrolments, CarbonInterface $date): int
    {
        return $enrolments?->filter(fn (Enrolment $e) => $e->covers($date))->count() ?? 0;
    }
}
