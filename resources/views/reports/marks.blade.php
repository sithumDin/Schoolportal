<x-layouts::app :title="$title" :crumbs="[$class->display_name, $term->displayName()]" :back="route('reports.index', ['class' => $class->id])">
    <style>
        @page { size: A4 landscape; margin: 8mm; }
        .report th.vertical { vertical-align: bottom; text-align: center; padding: 0.3rem 0.1rem; }
        .report th.vertical span { display: inline-block; writing-mode: vertical-rl; transform: rotate(180deg); max-height: 9rem; line-height: 1.05; text-align: left; }
        @media print {
            .report.mark-sheet { font-size: 8.5px; }
            .report.mark-sheet th, .report.mark-sheet td { padding: 0 2px; }
            /* Chrome repeats a table header only if it is under a quarter of the page. */
            .report.mark-sheet th.vertical span { max-height: 76px; font-size: 7.5px; }
            .report.mark-sheet .report-head { font-size: 8.5px; }
            .report.mark-sheet .report-head .school { font-size: 11px; }
            .report.mark-sheet .report-head img { height: 1.8rem !important; }
            .report.mark-sheet .report-meta { font-size: 8.5px; }
            .signatures { margin-top: 1.75rem; }
        }
    </style>
    <x-report-toolbar :$years :$year :$classes :$class :$term>
        <div>
            <label class="label" for="sort">&nbsp;</label>
            <select class="input" id="sort" name="sort" x-on:change="$el.form.submit()">
                <option value="admission" @selected($sort === 'admission')>{{ __('reports.sort_admission') }}</option>
                <option value="rank" @selected($sort === 'rank')>{{ __('reports.sort_rank') }}</option>
            </select>
        </div>
    </x-report-toolbar>

    @if ($sheet['rows'] === [])
        <div class="alert-info">{{ __('reports.no_data') }}</div>
    @else
        @if ($sheet['incomplete'])<div class="alert-warning no-print mb-3">{{ __('reports.incomplete') }}</div>@endif
        <x-approval-note :$sheet />
        <div class="sheet">
            <table class="report mark-sheet compact">
                <thead>
                    <tr><th class="plain" colspan="{{ $sheet['subjects']->count() + 5 }}"><x-report-head :$title :$class :$term /></th></tr>
                    <tr>
                        <th>{{ __('app.admission_no') }}</th>
                        <th>{{ __('app.name') }}</th>
                        @foreach ($sheet['subjects'] as $s)<th class="vertical"><span>{{ $s->displayName() }}{{ $s->type->countsTowardTotal() ? '' : ' *' }}</span></th>@endforeach
                        <th class="num">{{ __('app.total') }}</th><th class="num">{{ __('app.average') }}</th><th class="num">{{ __('reports.rank') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sheet['rows'] as $row)
                        <tr>
                            <td class="num">{{ $row['student']->admission_no }}</td>
                            <td style="white-space:nowrap">{{ $row['student']->name_with_initials }}</td>
                            @foreach ($sheet['subjects'] as $s)
                                @php $cell = $row['cells'][$s->id] ?? null; @endphp
                                <td class="num">{{ $cell ? ($cell['absent'] ? 'AB' : $cell['mark']) : '' }}</td>
                            @endforeach
                            <td class="num"><b>{{ $row['total'] }}</b></td>
                            <td class="num">{{ $row['average'] === null ? '' : number_format($row['average'], 2) }}</td>
                            <td class="num"><b>{{ $row['rank'] }}</b></td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    @foreach (['average' => 'reports.class_average', 'highest' => 'reports.highest', 'lowest' => 'reports.lowest', 'count' => 'reports.entered'] as $key => $label)
                        <tr>
                            <td colspan="2">{{ __($label) }}</td>
                            @foreach ($sheet['subjects'] as $s)<td class="num">{{ $key === 'average' && $sheet['footer'][$s->id][$key] !== null ? number_format($sheet['footer'][$s->id][$key], 2) : $sheet['footer'][$s->id][$key] }}</td>@endforeach
                            <td colspan="3" class="num">@if ($key === 'average' && $sheet['overall'] !== null){{ number_format($sheet['overall'], 2) }}@endif</td>
                        </tr>
                    @endforeach
                </tfoot>
            </table>
            <p style="font-size:0.75rem">@if ($sheet['incomplete']){{ __('reports.incomplete') }} · @endif{{ __('reports.absent_note') }} @if ($sheet['subjects']->contains(fn ($s) => ! $s->type->countsTowardTotal())) · {{ __('reports.common_note') }}@endif</p>
            <x-signatures :roles="['class_teacher', 'principal']" />
        </div>
    @endif
</x-layouts::app>
