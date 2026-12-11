<x-layouts::app :title="$title" :crumbs="[$class->display_name, $term->displayName()]" :back="route('reports.index', ['class' => $class->id])">
    <x-report-toolbar :$years :$year :$classes :$class :$term>
        <div>
            <label class="label" for="student">{{ __('reports.student') }}</label>
            <select class="input" id="student" name="student" x-on:change="$el.form.submit()">
                <option value="">{{ __('reports.all_students') }}</option>
                @foreach ($sheet['rows'] as $id => $row)<option value="{{ $id }}" @selected($selected === $id)>{{ $row['student']->admission_no }} — {{ $row['student']->name_with_initials }}</option>@endforeach
            </select>
        </div>
    </x-report-toolbar>

    @if ($sheet['incomplete'])<div class="alert-warning no-print mb-3">{{ __('reports.incomplete') }}</div>@endif
    <x-approval-note :$sheet />

    @forelse ($pages as $id => $row)
        <div class="sheet">
            <x-report-head :$title :$class :$term />
            <table class="report" style="margin-bottom:0.75rem">
                <tr><th>{{ __('app.name') }}</th><td>{{ $row['student']->name }}</td><th>{{ __('app.admission_no') }}</th><td>{{ $row['student']->admission_no }}</td></tr>
            </table>
            <table class="report">
                <thead><tr><th>{{ __('app.subject') }}</th><th class="num">{{ __('marks.mark') }}</th><th class="num">{{ __('reports.class_average') }}</th></tr></thead>
                <tbody>
                    @foreach ($sheet['subjects'] as $s)
                        @continue(! isset($row['cells'][$s->id]))
                        <tr>
                            <td>{{ $s->displayName() }}{{ $s->type->countsTowardTotal() ? '' : ' *' }}</td>
                            <td class="num">{{ $row['cells'][$s->id]['absent'] ? 'AB' : $row['cells'][$s->id]['mark'] }}</td>
                            <td class="num">{{ $sheet['footer'][$s->id]['average'] === null ? '' : number_format($sheet['footer'][$s->id]['average'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <table class="report" style="margin-top:0.75rem">
                <tr><th>{{ __('app.total') }}</th><td class="num">{{ $row['total'] ?? '—' }}</td></tr>
                <tr><th>{{ __('app.average') }}</th><td class="num">{{ $row['average'] === null ? '—' : number_format($row['average'], 2) }}</td></tr>
                <tr><th>{{ __('reports.rank_of') }}</th><td class="num">{{ $row['rank'] === null ? '—' : $row['rank'].' / '.$ranked }}</td></tr>
                <tr><th>{{ __('reports.class_average') }}</th><td class="num">{{ $sheet['overall'] === null ? '—' : number_format($sheet['overall'], 2) }}</td></tr>
                <tr><th>{{ __('reports.attendance_term') }}</th><td class="num">{{ isset($attendanceRows[$id]) ? $attendanceRows[$id]['present'].' / '.$attendanceRows[$id]['possible'] : '—' }}</td></tr>
            </table>
            <div style="border:1px solid #475569;min-height:6rem;padding:0.4rem;margin-top:0.75rem"><b>{{ __('reports.remarks') }}</b></div>
            <x-signatures :roles="['class_teacher', 'principal', 'parent']" />
        </div>
    @empty
        <div class="alert-info">{{ __('reports.no_data') }}</div>
    @endforelse
</x-layouts::app>
