<x-layouts::app :title="__('dashboard.title')">
    <div class="mb-4 rounded-2xl bg-linear-to-r from-primary-dark to-blue-600 p-5 text-white shadow-md md:p-6">
        <p class="text-xl font-bold md:text-2xl">{{ __('dashboard.welcome', ['name' => auth()->user()->displayName()]) }}</p>
        @if ($term)
            <p class="mt-2 flex flex-wrap items-center gap-2 text-blue-100">
                <span>{{ $year->name }} · {{ $term->displayName() }}</span>
                <span class="{{ $term->is_open_for_marks ? 'badge-green' : 'badge-grey' }}">{{ $term->is_open_for_marks ? __('admin.open_for_marks') : __('admin.locked') }}</span>
            </p>
        @endif
    </div>

    @unless ($year)<div class="alert-warning mb-4">{{ __('app.no_year') }}</div>@endunless

    @if ($pending)
        <a href="{{ route('admin.teachers') }}" class="alert-warning mb-4 flex items-center justify-between gap-2 font-semibold">{{ __('dashboard.pending_accounts', ['count' => $pending]) }}<x-icon name="chevron" class="size-5" /></a>
    @endif

    @if ($daily)
        <div class="mb-4"><x-daily-overview :$daily /></div>
    @endif

    @if ($status)
        <section class="card mb-4">
            <h2 class="mb-3">{{ __('dashboard.my_class', ['class' => $class->display_name]) }}</h2>
            <div class="grid gap-3 md:grid-cols-2">
                <div @class(['flex flex-col justify-between gap-3 rounded-xl p-3', 'bg-amber-50 text-amber-950' => $status['attendance'] === 'pending', 'bg-green-50 text-green-900' => $status['attendance'] === 'done', 'bg-slate-100 text-slate-700' => $status['attendance'] === 'holiday'])>
                    <p class="font-semibold">{{ $status['attendance'] === 'done' ? '✓ ' : '' }}{{ __('dashboard.attendance_'.$status['attendance']) }}</p>
                    <a href="{{ route('attendance.index', ['class' => $class->id]) }}" class="{{ $status['attendance'] === 'pending' ? 'btn-primary' : 'btn-secondary' }} w-full">{{ __('dashboard.take_attendance') }}</a>
                </div>
                <div class="flex flex-col justify-between gap-3 rounded-xl bg-slate-100 p-3">
                    <div>
                        <p class="mb-2 font-semibold">{{ __('dashboard.marks_progress', ['done' => $status['done'], 'total' => $status['total']]) }}</p>
                        <div class="h-2.5 overflow-hidden rounded-full bg-slate-300"><div class="h-full rounded-full bg-green-700" style="width: {{ $status['total'] ? round($status['done'] * 100 / $status['total']) : 0 }}%"></div></div>
                    </div>
                    <a href="{{ route('marks.index', ['class' => $class->id]) }}" class="btn-secondary w-full">{{ __('menu.enter_marks') }}</a>
                </div>
            </div>
        </section>
    @endif

    @if ($assignments->isNotEmpty() && $term)
        <h2 class="section-title">{{ __('dashboard.my_subjects') }}</h2>
        <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($assignments->sortBy(fn ($a) => $submissions->get($a->class_id.':'.$a->subject_id)?->isSubmitted() ? 1 : 0) as $a)
                @php $submission = $submissions->get($a->class_id.':'.$a->subject_id); @endphp
                <a class="row-link flex-wrap" href="{{ route('marks.edit', [$a->class_id, $a->subject_id, $term->id]) }}">
                    <span class="flex min-w-14 justify-center rounded-lg bg-primary-soft px-2 py-1 font-bold whitespace-nowrap text-primary">{{ $a->schoolClass->display_name }}</span>
                    <span class="flex-1 leading-snug font-semibold">{{ $a->subject->displayName() }}</span>
                    <x-submission-badge :$submission />
                </a>
            @endforeach
        </div>
    @endif

    @if ($cards)
        <h2 class="section-title">{{ __('dashboard.shortcuts') }}</h2>
        <x-cards :items="$cards" />
    @else
        <div class="alert-info">{{ __('dashboard.nothing_assigned') }}</div>
    @endif

    @if ($waiting->isNotEmpty())
        <section class="mt-6 rounded-2xl border-2 border-amber-400 bg-amber-50 p-4" role="status">
            <h2 class="flex items-center gap-3">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-amber-500 text-lg font-bold text-white">{{ $waiting->count() }}</span>
                {{ __('dashboard.approvals_waiting') }}
            </h2>
            <div class="mt-3 grid gap-2 md:grid-cols-2">
                @foreach ($waiting as $w)
                    <a class="row-link" href="{{ route('marks.edit', [$w->class_id, $w->subject_id, $w->term_id]) }}">
                        <span class="flex min-w-14 justify-center rounded-lg bg-primary-soft px-2 py-1 font-bold whitespace-nowrap text-primary">{{ $w->schoolClass->display_name }}</span>
                        <span class="min-w-0 flex-1 leading-snug">
                            <span class="block font-semibold">{{ $w->subject->displayName() }}</span>
                            <span class="block text-sm text-slate-500">{{ $w->term->displayName() }} · {{ $w->submitter?->displayName() }}</span>
                        </span>
                        <span class="btn-primary btn-small shrink-0">{{ __('marks.check') }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @if ($adminCards)
        <h2 class="section-title">{{ __('menu.admin') }}</h2>
        <x-cards :items="$adminCards" />
    @endif
</x-layouts::app>
