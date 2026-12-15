<x-layouts::app :title="__('reports.title')" :back="route('dashboard')">
    @if (! $class)
        <div class="alert-info">{{ __('app.no_classes') }}</div>
    @else
        @if ($classes->count() > 1)
            <form method="GET" class="mb-3 max-w-xs" x-data>
                <label class="label" for="class">{{ __('app.select_class') }}</label>
                <select class="input" id="class" name="class" x-on:change="$el.form.submit()">
                    @foreach ($classes as $c)<option value="{{ $c->id }}" @selected($class->id === $c->id)>{{ $c->display_name }}</option>@endforeach
                </select>
            </form>
        @endif
        <div class="grid grid-cols-2 gap-3 md:grid-cols-3">
            @foreach ($reports as $key => $label)
                <a href="{{ route('reports.show', ['report' => $key, 'class' => $class->id]) }}" class="card flex min-h-24 flex-col items-center justify-center gap-2 text-center font-semibold hover:border-primary"><x-icon name="printer" class="size-7 text-primary" />{{ $label }}</a>
            @endforeach
            <a href="{{ route('attendance.monthly', ['class' => $class->id]) }}" class="card flex min-h-24 flex-col items-center justify-center gap-2 text-center font-semibold hover:border-primary"><x-icon name="calendar" class="size-7 text-primary" />{{ __('menu.monthly') }}</a>
            <a href="{{ route('attendance.annual', ['class' => $class->id]) }}" class="card flex min-h-24 flex-col items-center justify-center gap-2 text-center font-semibold hover:border-primary"><x-icon name="chart" class="size-7 text-primary" />{{ __('menu.annual') }}</a>
        </div>
        <div class="mt-4 flex flex-wrap gap-3">
            <a href="{{ route('reports.workbook', ['class' => $class->id, 'year' => $year->id]) }}" class="btn-primary">{{ __('reports.workbook') }}</a>
            @if (auth()->user()->isAdmin() || auth()->user()->isViewer())
                <a href="{{ route('reports.workbooks', ['year' => $year->id]) }}" class="btn-secondary">{{ __('reports.workbook_all') }}</a>
            @endif
        </div>
    @endif
</x-layouts::app>
