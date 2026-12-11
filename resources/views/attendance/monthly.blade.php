<x-layouts::app :title="__('attendance.monthly')" :crumbs="$class ? [$class->display_name, $month] : []" :back="route('dashboard')">
    <style>
        @page { size: A4 landscape; margin: 8mm; }
        @media print { .report.grid-sheet { font-size: 8.5px; } .report.grid-sheet th, .report.grid-sheet td { padding: 0 2px; } .signatures { margin-top: 1.75rem; } }
    </style>
    @if (! $class)
        <div class="alert-info">{{ __('app.no_classes') }}</div>
    @else
        <x-report-toolbar :$years :$year :$classes :$class>
            <div><label class="label" for="month">{{ __('app.month') }}</label><input class="input" type="month" id="month" name="month" value="{{ $month }}" x-on:change="$el.form.submit()"></div>
        </x-report-toolbar>

        @if ($data['school_days'] === 0)
            <div class="alert-info">{{ __('attendance.no_days') }}</div>
        @else
            <div class="sheet">
                <table class="report grid-sheet compact">
                    <thead>
                        <tr><th class="plain" colspan="{{ $data['school_days'] + count($data['weeks']) + 3 }}"><x-report-head :title="__('attendance.monthly')" :$class :extra="$month" /></th></tr>
                        <tr>
                            <th>{{ __('app.admission_no') }}</th><th>{{ __('app.name') }}</th>
                            @foreach ($data['weeks'] as $i => $dates)
                                @foreach ($dates as $date)<th class="num">{{ (int) substr($date, 8) }}</th>@endforeach
                                <th class="num" title="{{ __('attendance.week', ['n' => $i + 1]) }}">W{{ $i + 1 }}</th>
                            @endforeach
                            <th class="num">{{ __('app.total') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($data['rows'] as $row)
                            <tr>
                                <td class="num">{{ $row['student']->admission_no }}</td>
                                <td style="white-space:nowrap">{{ $row['student']->name_with_initials }}</td>
                                @foreach ($data['weeks'] as $i => $dates)
                                    @foreach ($dates as $date)
                                        @php $c = $row['cells'][$date]; @endphp
                                        <td class="num" @if ($c === false) style="color:#b91c1c;font-weight:700" @endif>{{ $c === null ? '–' : ($c ? '✓' : '✗') }}</td>
                                    @endforeach
                                    <td class="num" style="background:#f1f5f9">{{ $row['weeks'][$i] }}</td>
                                @endforeach
                                <td class="num"><b>{{ $row['present'] }}</b></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="2">{{ __('attendance.week_total') }}</td>
                            @foreach ($data['weeks'] as $i => $dates)<td colspan="{{ count($dates) }}"></td><td class="num">{{ $data['week_totals'][$i] }}</td>@endforeach
                            <td class="num">{{ $data['totals']['all'] }}</td>
                        </tr>
                    </tfoot>
                </table>

                <table class="report avoid-break" style="margin-top:0.75rem;max-width:32rem">
                    <tr><th>{{ __('attendance.school_days') }}</th><td class="num" colspan="3">{{ $data['school_days'] }}</td></tr>
                    <tr><th></th><th class="num">{{ __('app.girls') }}</th><th class="num">{{ __('app.boys') }}</th><th class="num">{{ __('app.total') }}</th></tr>
                    <tr><th>{{ __('app.total') }}</th><td class="num">{{ $data['totals']['girls'] }}</td><td class="num">{{ $data['totals']['boys'] }}</td><td class="num">{{ $data['totals']['all'] }}</td></tr>
                    <tr><th>{{ __('app.average') }}</th>@foreach (['girls', 'boys', 'all'] as $g)<td class="num">{{ number_format($data['averages'][$g], 2) }}</td>@endforeach</tr>
                </table>
                <x-signatures :roles="['class_teacher', 'principal']" />
            </div>
        @endif
    @endif
</x-layouts::app>
