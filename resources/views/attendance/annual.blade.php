<x-layouts::app :title="__('attendance.annual')" :crumbs="$class ? [$class->display_name, $year->name] : []" :back="route('dashboard')">
    <style>
        @page { size: A4 landscape; margin: 8mm; }
        @media print { .report.grid-sheet { font-size: 9px; } .report.grid-sheet th, .report.grid-sheet td { padding: 0 3px; } .signatures { margin-top: 1.75rem; } }
    </style>
    @if (! $class)
        <div class="alert-info">{{ __('app.no_classes') }}</div>
    @else
        <x-report-toolbar :$years :$year :$classes :$class />
        @if ($data['school_days'] === 0)
            <div class="alert-info">{{ __('attendance.no_days') }}</div>
        @else
            <div class="sheet">
                <table class="report grid-sheet compact">
                    <thead>
                        <tr><th class="plain" colspan="{{ count($data['months']) + 4 }}"><x-report-head :title="__('attendance.annual')" :$class /></th></tr>
                        <tr>
                            <th>{{ __('app.admission_no') }}</th><th>{{ __('app.name') }}</th>
                            @foreach ($data['months'] as $m)<th class="num">{{ $m }}</th>@endforeach
                            <th class="num">{{ __('app.total') }}</th><th class="num">%</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($data['rows'] as $row)
                            <tr>
                                <td class="num">{{ $row['student']->admission_no }}</td>
                                <td style="white-space:nowrap">{{ $row['student']->name_with_initials }}</td>
                                @foreach ($data['months'] as $m)<td class="num">{{ $data['per_month'][$m]['school_days'] ? $row['months'][$m] : '' }}</td>@endforeach
                                <td class="num"><b>{{ $row['present'] }}</b></td>
                                <td class="num">{{ $row['percent'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        @foreach ([
                            ['attendance.class_total', fn ($f) => $f['totals']['all']],
                            ['attendance.girls_total', fn ($f) => $f['totals']['girls']],
                            ['attendance.boys_total', fn ($f) => $f['totals']['boys']],
                            ['attendance.school_days', fn ($f) => $f['school_days']],
                            ['attendance.girls_average', fn ($f) => $f['averages']['girls'] === null ? '' : number_format($f['averages']['girls'], 2)],
                            ['attendance.boys_average', fn ($f) => $f['averages']['boys'] === null ? '' : number_format($f['averages']['boys'], 2)],
                        ] as [$label, $pick])
                            <tr>
                                <td colspan="2">{{ __($label) }}</td>
                                @foreach ($data['months'] as $m)<td class="num">{{ $data['per_month'][$m]['school_days'] ? $pick($data['per_month'][$m]) : '' }}</td>@endforeach
                                <td class="num">{{ $pick($data) }}</td><td></td>
                            </tr>
                        @endforeach
                    </tfoot>
                </table>
                <x-signatures :roles="['class_teacher', 'principal']" />
            </div>
        @endif
    @endif
</x-layouts::app>
