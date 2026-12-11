<x-layouts::app :title="__($editing ? 'menu.edit_marks' : 'menu.enter_marks')" :back="route('dashboard')">
    @if (! $year)
        <div class="alert-warning">{{ __('app.no_year') }}</div>
    @elseif ($classes->isEmpty())
        <div class="alert-info">{{ __('app.no_classes') }}</div>
    @else
        @php $link = fn (array $q) => route('marks.index', $q + ($editing ? ['edit' => 1] : [])); @endphp

        @if ($editing)<div class="alert-info mb-3 flex items-center gap-3"><x-icon name="edit" class="size-5" />{{ __('marks.edit_hint') }}</div>@endif

        <nav class="segmented mb-3 auto-cols-fr grid-flow-col" aria-label="{{ __('app.term') }}">
            @foreach ($terms as $t)
                <a class="segment" href="{{ $link(['term' => $t->id, 'class' => $class?->id]) }}" @if ($term?->id === $t->id) aria-current="true" @endif>{{ $t->displayName() }}@unless ($t->is_open_for_marks) 🔒@endunless</a>
            @endforeach
        </nav>

        @if ($classes->count() > 1)
            <nav class="-mx-3 mb-4 flex gap-2 overflow-x-auto px-3 py-1 md:mx-0 md:flex-wrap md:px-0" aria-label="{{ __('app.select_class') }}">
                @foreach ($classes as $c)
                    <a class="chip" href="{{ $link(['term' => $term?->id, 'class' => $c->id]) }}" @if ($class?->id === $c->id) aria-current="true" @endif>{{ $c->display_name }}</a>
                @endforeach
            </nav>
        @endif

        @if ($class && $term)
            @unless ($term->is_open_for_marks)<div class="alert-warning mb-3">{{ __('marks.term_locked') }}</div>@endunless
            <h2 class="mb-2">{{ __('app.select_subject') }} — {{ $class->display_name }}</h2>
            <div class="grid gap-2 md:grid-cols-2">
                @forelse ($subjects as ['subject' => $subject, 'submission' => $submission])
                    <a href="{{ route('marks.edit', [$class->id, $subject->id, $term->id]) }}{{ $editing ? '?edit=1' : '' }}" class="row-link">
                        <span class="min-w-0 flex-1 leading-snug">
                            <span class="block font-semibold">{{ $subject->displayName() }}</span>
                            @if ($submission?->isSubmitted() || $submission?->isPending())
                                <span class="block text-sm text-slate-500">{{ __('marks.submitted_by', ['name' => $submission->submitter?->displayName() ?? '—', 'date' => $submission->submitted_at->format('Y-m-d')]) }}</span>
                            @endif
                        </span>
                        <x-submission-badge :$submission />
                        <x-icon name="chevron" class="size-4 text-slate-400" />
                    </a>
                @empty
                    <div class="alert-info md:col-span-2">{{ __($editing ? 'marks.nothing_to_edit' : 'marks.no_subjects') }}</div>
                @endforelse
            </div>
        @endif
    @endif
</x-layouts::app>
