@props(['daily'])
@php
    $rows = $daily['rows'];
    $open = $rows->whereIn('status', ['missing', 'waiting']);
    $late = $rows->where('status', 'late');
    $percent = $daily['markedStudents'] ? (int) round($daily['present'] * 100 / $daily['markedStudents']) : null;
    // Status is never colour alone: every colour comes with a mark and a word.
    $status = [
        'on_time' => ['✓', 'bg-[#0ca30c]'],
        'late' => ['⏰', 'bg-[#fab219]'],
        'missing' => ['✕', 'bg-[#d03b3b]'],
        'waiting' => ['…', 'bg-slate-300'],
    ];
@endphp
<h2 class="section-title !mt-0">{{ __('dashboard.today') }} · {{ today()->format('Y-m-d') }}</h2>

@if ($daily['schoolDay'])
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ([
            [__('dashboard.registers_marked'), $daily['marked'].' / '.$rows->count()],
            [__('dashboard.students_present'), $percent === null ? '—' : $percent.'%'],
            [__('dashboard.students_absent'), $daily['markedStudents'] ? $daily['markedStudents'] - $daily['present'] : '—'],
            [__('dashboard.marked_late', ['time' => \App\Services\DailyOverview::DEADLINE]), $late->count()],
        ] as [$label, $value])
            <div class="card"><p class="text-sm leading-snug text-slate-600">{{ $label }}</p><p class="mt-1 text-3xl font-semibold">{{ $value }}</p></div>
        @endforeach
    </div>

    <section class="card mt-3">
        <h3 class="font-semibold">{{ __('dashboard.register_title', ['time' => \App\Services\DailyOverview::DEADLINE]) }}</h3>
        @if ($rows->isNotEmpty())
            <div class="mt-3 flex h-4 gap-0.5 overflow-hidden rounded-full" aria-hidden="true">
                @foreach ($status as $key => [$mark, $colour])
                    @if ($count = $rows->where('status', $key)->count())<div class="{{ $colour }}" style="flex: {{ $count }}" title="{{ __('dashboard.status_'.$key) }}: {{ $count }}"></div>@endif
                @endforeach
            </div>
            <ul class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm">
                @foreach ($status as $key => [$mark, $colour])
                    @if ($count = $rows->where('status', $key)->count())<li class="flex items-center gap-1.5"><span class="size-3 rounded-sm {{ $colour }}"></span>{{ $mark }} {{ __('dashboard.status_'.$key) }}: <strong>{{ $count }}</strong></li>@endif
                @endforeach
            </ul>
        @endif

        @if ($open->isEmpty() && $late->isEmpty())
            <p class="mt-3 font-semibold text-green-800">✓ {{ __('dashboard.all_on_time') }}</p>
        @else
            <ul class="mt-3 divide-y divide-slate-100">
                @foreach ($open->concat($late) as $row)
                    <li>
                        <a href="{{ route('attendance.index', ['class' => $row['class']->id]) }}" class="flex min-h-12 items-center gap-3 py-1.5 hover:bg-primary-soft">
                            <span class="min-w-14 rounded-lg bg-primary-soft px-2 py-1 text-center font-bold whitespace-nowrap text-primary">{{ $row['class']->display_name }}</span>
                            <span class="min-w-0 flex-1 leading-snug">{{ $row['class']->classTeacher?->displayName() ?? __('dashboard.no_class_teacher') }}</span>
                            <span @class(['shrink-0', 'badge-red' => $row['status'] === 'missing', 'badge-amber' => $row['status'] === 'late', 'badge-grey' => $row['status'] === 'waiting'])>{{ $status[$row['status']][0] }} {{ __('dashboard.status_'.$row['status']) }}{{ $row['at'] ? ' · '.$row['at'] : '' }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@else
    <div class="alert-info">{{ __('dashboard.attendance_holiday') }}</div>
@endif

<div class="mt-3 grid gap-3 lg:grid-cols-2">
    <section class="card">
        <h3 class="font-semibold">{{ __('dashboard.trend_title') }}</h3>
        <div class="mt-3 flex h-44 items-stretch gap-0.5 border-b border-slate-300">
            @foreach ($daily['trend'] as $day)
                <div class="flex min-w-0 flex-1 flex-col items-center justify-end" title="{{ $day['date'] }}: {{ $day['percent'] === null ? __('dashboard.status_missing') : $day['percent'].'% ('.$day['present'].' / '.$day['total'].')' }}">
                    <span class="text-xs text-slate-600">{{ $day['percent'] === null ? '—' : $day['percent'] }}</span>
                    {{-- 85% of the plot is the 100% mark, which leaves room for the number above. --}}
                    <div class="w-full max-w-6 rounded-t bg-[#2a78d6]" style="height: {{ ($day['percent'] ?? 0) * 0.85 }}%"></div>
                </div>
            @endforeach
        </div>
        <div class="mt-1 flex gap-0.5 text-center text-[0.65rem] text-slate-500">
            @foreach ($daily['trend'] as $day)<span class="min-w-0 flex-1">{{ substr($day['date'], 8) }}</span>@endforeach
        </div>
        <details class="mt-2 text-sm">
            <summary class="cursor-pointer text-slate-600">{{ __('dashboard.show_numbers') }}</summary>
            <table class="table mt-1"><tbody>
                @foreach ($daily['trend'] as $day)<tr><td>{{ $day['date'] }}</td><td>{{ $day['percent'] === null ? '—' : $day['percent'].'%' }}</td><td>{{ $day['present'] }} / {{ $day['total'] }}</td></tr>@endforeach
            </tbody></table>
        </details>
    </section>

    @if ($daily['schoolDay'])
        <section class="card">
            <h3 class="font-semibold">{{ __('dashboard.by_class_title') }}</h3>
            <div class="mt-3 max-h-64 space-y-2 overflow-y-auto">
                @foreach ($rows as $row)
                    @php $share = $row['present'] !== null && $row['total'] ? (int) round($row['present'] * 100 / $row['total']) : null; @endphp
                    <div class="flex items-center gap-2 text-sm" title="{{ $row['class']->display_name }}: {{ $share === null ? __('dashboard.status_'.$row['status']) : $row['present'].' / '.$row['total'] }}">
                        <span class="w-24 shrink-0 truncate font-semibold">{{ $row['class']->display_name }}</span>
                        <div class="h-3.5 flex-1 rounded-r bg-slate-100">@if ($share !== null)<div class="h-full rounded-r bg-[#2a78d6]" style="width: {{ $share }}%"></div>@endif</div>
                        <span class="w-20 shrink-0 text-right">{{ $share === null ? '—' : $share.'%' }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
