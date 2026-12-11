@props(['years', 'year', 'classes', 'class', 'term' => null, 'export' => true])
<form method="GET" class="no-print card mb-4" x-data>
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <label class="label" for="year">{{ __('app.year') }}</label>
            <select class="input" id="year" name="year" x-on:change="$el.form.submit()">
                @foreach ($years as $y)<option value="{{ $y->id }}" @selected($year?->id === $y->id)>{{ $y->name }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="label" for="class">{{ __('app.select_class') }}</label>
            <select class="input" id="class" name="class" x-on:change="$el.form.submit()">
                @foreach ($classes as $c)<option value="{{ $c->id }}" @selected($class?->id === $c->id)>{{ $c->display_name }}</option>@endforeach
            </select>
        </div>
        @if ($term)
            <div>
                <label class="label" for="term">{{ __('app.term') }}</label>
                <select class="input" id="term" name="term" x-on:change="$el.form.submit()">
                    @foreach ($year->terms as $t)<option value="{{ $t->id }}" @selected($term->id === $t->id)>{{ $t->displayName() }}</option>@endforeach
                </select>
            </div>
        @endif
        {{ $slot }}
    </div>
    <div class="mt-3 flex flex-wrap gap-2">
        <button type="button" class="btn-primary" onclick="window.print()"><x-icon name="printer" class="size-5" />{{ __('app.print') }}</button>
        @if ($export)<a class="btn-secondary" href="{{ request()->fullUrlWithQuery(['export' => 1, 'year' => $year?->id, 'class' => $class?->id]) }}">{{ __('app.excel') }}</a>@endif
        <noscript><button class="btn-secondary">{{ __('app.show') }}</button></noscript>
    </div>
</form>
