<x-layouts::app :title="$title" :crumbs="[$class->display_name, $term->displayName()]" :back="route('reports.index', ['class' => $class->id])">
    <x-report-toolbar :$years :$year :$classes :$class :$term />
    @if ($sheet['incomplete'])<div class="alert-warning no-print mb-3">{{ __('reports.incomplete') }}</div>@endif
    <x-approval-note :$sheet />
    @php $percent = fn ($v) => $v === null ? '—' : $v.'%'; @endphp

    <div class="sheet">
        <x-report-head :$title :$class :$term />
        <table class="report" style="margin-bottom:0.75rem">
            <tr><th>{{ __('reports.students_count') }}</th><th class="num">{{ __('app.boys') }}</th><td class="num">{{ $boys }}</td><th class="num">{{ __('app.girls') }}</th><td class="num">{{ $girls }}</td><th class="num">{{ __('app.total') }}</th><td class="num">{{ $boys + $girls }}</td></tr>
        </table>
        <table class="report">
            <thead>
                <tr>
                    <th rowspan="2">{{ __('app.subject') }}</th><th rowspan="2" class="num">{{ __('reports.sat') }}</th><th rowspan="2" class="num">{{ __('app.average') }}</th>
                    <th rowspan="2" class="num">{{ __('reports.highest') }}</th><th rowspan="2" class="num">{{ __('reports.lowest') }}</th>
                    <th rowspan="2" class="num">{{ __('reports.pass') }}</th><th rowspan="2" class="num">{{ __('reports.pass_percent') }}</th>
                    <th colspan="5" class="num">{{ __('reports.grades') }}</th>
                </tr>
                <tr>@foreach (['A', 'B', 'C', 'S', 'W'] as $g)<th class="num">{{ $g }}</th>@endforeach</tr>
            </thead>
            <tbody>
                @foreach ($sheet['subjects'] as $s)
                    @php $a = $analysis[$s->id]; @endphp
                    <tr>
                        <td>{{ $s->displayName() }}</td><td class="num">{{ $a['count'] }}</td><td class="num">{{ $a['average'] === null ? '' : number_format($a['average'], 2) }}</td><td class="num">{{ $a['highest'] }}</td><td class="num">{{ $a['lowest'] }}</td>
                        <td class="num">{{ $a['passed'] }}</td><td class="num">{{ $percent($a['pass_percent']) }}</td>
                        @foreach ($a['grades'] as $count)<td class="num">{{ $count }}</td>@endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p style="font-size:0.75rem">{{ __('reports.pass_mark', ['mark' => $settings->passMark()]) }}</p>

        <div class="avoid-break">
            <h2 style="margin:0.75rem 0 0.4rem">{{ __('reports.top') }}</h2>
            <table class="report">
                <thead><tr><th class="num">{{ __('reports.rank') }}</th><th>{{ __('app.name') }}</th><th class="num">{{ __('app.total') }}</th><th class="num">{{ __('app.average') }}</th></tr></thead>
                <tbody>
                    @forelse ($top as $row)
                        <tr><td class="num">{{ $row['rank'] }}</td><td>{{ $row['student']->name_with_initials }}</td><td class="num">{{ $row['total'] }}</td><td class="num">{{ number_format($row['average'], 2) }}</td></tr>
                    @empty
                        <tr><td colspan="4">{{ __('reports.none_found') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
            <table class="report" style="margin-top:0.75rem">
                <tr><th>{{ __('reports.overall') }}</th><td class="num" colspan="6">{{ $sheet['overall'] === null ? '—' : number_format($sheet['overall'], 2) }}</td></tr>
                <tr><th>{{ __('reports.attendance_percent') }}</th><th class="num">{{ __('app.total') }}</th><td class="num">{{ $percent($percentages['all']) }}</td><th class="num">{{ __('app.boys') }}</th><td class="num">{{ $percent($percentages['boys']) }}</td><th class="num">{{ __('app.girls') }}</th><td class="num">{{ $percent($percentages['girls']) }}</td></tr>
            </table>
            <x-signatures :roles="['class_teacher', 'section', 'principal']" />
        </div>
    </div>
</x-layouts::app>
