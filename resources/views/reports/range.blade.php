<x-layouts::app :title="$title" :crumbs="[$class->display_name, $term->displayName()]" :back="route('reports.index', ['class' => $class->id])">
    <x-report-toolbar :$years :$year :$classes :$class :$term />
    @php $labels = ['min' => $result['min'], 'max' => $result['max']]; @endphp

    @if ($sheet['incomplete'])<div class="alert-warning no-print mb-3">{{ __('reports.incomplete') }}</div>@endif
    <x-approval-note :$sheet />

    <div class="sheet">
        <table class="report">
            <thead>
                <tr><th class="plain" colspan="4"><x-report-head :$title :$class :$term /></th></tr>
                <tr><th>{{ __('app.subject') }}</th><th class="num">{{ __('reports.in_range') }}</th><th class="num">{{ __('reports.percent_class') }}</th><th class="num">{{ __('reports.below', $labels) }}</th></tr>
            </thead>
            <tbody>
                @foreach ($result['sections'] as $section)
                    <tr><td>{{ $section['subject']->displayName() }}</td><td class="num">{{ count($section['in_range']) }}</td><td class="num">{{ $section['percent'] }}%</td><td class="num">{{ count($section['below']) }}</td></tr>
                @endforeach
            </tbody>
        </table>

        @foreach (['in_range' => 'reports.between', 'below' => 'reports.below'] as $key => $label)
            <h2 style="margin:1rem 0 0.4rem">{{ __($label, $labels) }}</h2>
            <table class="report">
                <thead><tr><th>{{ __('app.admission_no') }}</th><th>{{ __('app.name') }}</th><th class="num">{{ __('marks.mark') }}</th></tr></thead>
                @php $any = false; @endphp
                @foreach ($result['sections'] as $section)
                    @continue($section[$key] === [])
                    @php $any = true; @endphp
                    <tbody>
                        <tr><th colspan="3">{{ $section['subject']->displayName() }} — {{ __('reports.count') }}: {{ count($section[$key]) }}</th></tr>
                        @foreach ($section[$key] as $entry)
                            <tr><td>{{ $entry['student']->admission_no }}</td><td>{{ $entry['student']->name_with_initials }}</td><td class="num">{{ $entry['mark'] }}</td></tr>
                        @endforeach
                    </tbody>
                @endforeach
                @unless ($any)<tbody><tr><td colspan="3">{{ __('reports.none_found') }}</td></tr></tbody>@endunless
            </table>
        @endforeach

        <h2 style="margin:1rem 0 0.4rem">{{ __('reports.multiple') }}</h2>
        <table class="report">
            <thead><tr><th>{{ __('app.admission_no') }}</th><th>{{ __('app.name') }}</th><th>{{ __('reports.subjects') }}</th></tr></thead>
            <tbody>
                @forelse ($result['multiple'] as $entry)
                    <tr>
                        <td>{{ $entry['student']->admission_no }}</td>
                        <td>{{ $entry['student']->name_with_initials }}</td>
                        <td>{{ collect($entry['subjects'])->map(fn ($s) => $s['subject']->displayName().' ('.$s['mark'].')')->implode(', ') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3">{{ __('reports.none_found') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        <x-signatures :roles="['class_teacher', 'section', 'principal']" />
    </div>
</x-layouts::app>
