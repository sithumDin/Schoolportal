<x-layouts::app :title="__('attendance.daily')" :crumbs="$class ? [$class->display_name, $date->format('Y-m-d')] : []" :back="route('dashboard')">
    @if (! $class)
        <div class="alert-info mb-3">{{ __('app.no_classes') }}</div>
        @if (auth()->user()->isViewer())
            <div class="flex gap-2"><a class="btn-secondary" href="{{ route('attendance.monthly') }}">{{ __('menu.monthly') }}</a><a class="btn-secondary" href="{{ route('attendance.annual') }}">{{ __('menu.annual') }}</a></div>
        @endif
    @else
        <div class="mb-3 flex flex-wrap gap-2">
            <a class="btn-secondary" href="{{ route('attendance.monthly', ['class' => $class->id]) }}">{{ __('menu.monthly') }}</a>
            <a class="btn-secondary" href="{{ route('attendance.annual', ['class' => $class->id]) }}">{{ __('menu.annual') }}</a>
        </div>

        <form method="GET" class="card mb-3 grid gap-3 sm:grid-cols-2" x-data>
            @if ($classes->count() > 1)
                <div>
                    <label class="label" for="class">{{ __('app.class') }}</label>
                    <select class="input" id="class" name="class" x-on:change="$el.form.submit()">
                        @foreach ($classes as $c)<option value="{{ $c->id }}" @selected($class->id === $c->id)>{{ $c->display_name }}</option>@endforeach
                    </select>
                </div>
            @else
                <input type="hidden" name="class" value="{{ $class->id }}">
            @endif
            <div>
                <label class="label" for="date">{{ __('app.date') }}</label>
                <input class="input" type="date" id="date" name="date" value="{{ $date->format('Y-m-d') }}" max="{{ today()->format('Y-m-d') }}" x-on:change="$el.form.submit()">
            </div>
        </form>

        <div class="grid items-start gap-4 lg:grid-cols-[1fr_20rem]">
            <div class="space-y-3">
                @if ($problem)
                    <div class="alert-warning">{{ $problem }}</div>
                @elseif ($config['students']->isEmpty())
                    <div class="alert-info">{{ __('attendance.no_students') }}</div>
                @else
                    @if ($day)<div class="alert-success">{{ __('attendance.already', ['name' => $day->submitter?->displayName() ?? '—']) }}</div>@endif

                    <div x-data="attendance(@js($config))" x-cloak class="space-y-3">
                        <div class="segmented grid-cols-2">
                            <button type="button" class="segment" :aria-pressed="mode === 'tap'" x-on:click="mode = 'tap'">{{ __('attendance.tap') }}</button>
                            <button type="button" class="segment" :aria-pressed="mode === 'quick'" x-on:click="mode = 'quick'; syncText()">{{ __('attendance.quick') }}</button>
                        </div>
                        <p class="hint !mt-2" x-show="mode === 'tap'">{{ __('attendance.tap_hint') }}</p>
                        <section x-show="mode === 'quick'" class="card">
                            <label class="label" for="absent">{{ __('attendance.quick_label') }}</label>
                            <textarea id="absent" class="input" rows="2" inputmode="numeric" x-model="text" x-on:input="parse()" x-on:blur="parse(true)"></textarea>
                            <p class="hint">{{ __('attendance.quick_hint') }}</p>
                            <p class="error" x-show="unknown.length" x-text="unknownText" role="alert"></p>
                            <div class="mt-2 flex flex-wrap gap-2">
                                <template x-for="s in absentees" :key="s.id">
                                    <button type="button" class="badge-red min-h-11 cursor-pointer gap-2" x-on:click="remove(s)"><b x-text="s.no"></b> <span x-text="s.name"></span> ✕</button>
                                </template>
                            </div>
                        </section>

                        <ul x-show="mode === 'tap'" class="divide-y divide-slate-200 overflow-hidden rounded-xl border border-slate-200 bg-white">
                            <template x-for="s in students" :key="s.id">
                                <li>
                                    <button type="button" class="flex min-h-14 w-full cursor-pointer items-center justify-between gap-3 px-3 py-2 text-left" :class="s.absent && 'bg-red-50'" x-on:click="toggle(s)" :aria-pressed="s.absent">
                                        <span><b class="text-primary" x-text="s.no"></b> <span x-text="s.name"></span></span>
                                        <span class="min-w-28 justify-center" :class="s.absent ? 'badge-red' : 'badge-green'" x-text="s.absent ? '✗ ' + @js(__('attendance.absent')) : '✓ ' + @js(__('attendance.present'))"></span>
                                    </button>
                                </li>
                            </template>
                        </ul>

                        <div class="sticky bottom-16 z-20 space-y-2 rounded-xl border border-slate-200 bg-white p-3 shadow-lg lg:bottom-2">
                            <div class="alert-error" x-show="notice" x-text="notice" role="alert"></div>
                            <div class="text-center font-semibold" x-text="countText" aria-live="polite"></div>
                            <button type="button" class="btn-success min-h-12 w-full text-lg" x-on:click="submit()" :disabled="submitting">
                                <span x-show="!submitting">{{ __('app.submit') }}</span><span x-show="submitting">{{ __('app.loading') }}</span>
                            </button>
                        </div>
                    </div>
                @endif
            </div>

            <section class="card">
                <div class="mb-2 flex items-center justify-between">
                    <a class="btn-secondary px-3" href="{{ route('attendance.index', ['class' => $class->id, 'date' => $calendar['previous']]) }}" aria-label="{{ __('app.previous') }}">‹</a>
                    <h2>{{ $calendar['month'] }}</h2>
                    @if ($calendar['next'])<a class="btn-secondary px-3" href="{{ route('attendance.index', ['class' => $class->id, 'date' => $calendar['next']]) }}" aria-label="{{ __('app.next') }}">›</a>@else<span class="w-11"></span>@endif
                </div>
                <div class="grid grid-cols-7 gap-1 text-center text-sm">
                    @for ($i = 0; $i < $calendar['offset']; $i++)<span></span>@endfor
                    @foreach ($calendar['cells'] as $key => $state)
                        @php $style = ['done' => 'bg-green-700 text-white font-bold', 'missing' => 'bg-amber-200 text-amber-950 font-bold', 'off' => 'bg-slate-100 text-slate-500', 'future' => 'text-slate-400'][$state]; @endphp
                        @if ($state === 'done' || $state === 'missing')
                            <a href="{{ route('attendance.index', ['class' => $class->id, 'date' => $key]) }}" title="{{ $key }} — {{ __('attendance.legend_'.$state) }}" @class(['flex aspect-square items-center justify-center rounded', $style, 'ring-2 ring-primary ring-offset-1' => $key === $date->toDateString()])>{{ (int) substr($key, 8) }}</a>
                        @else
                            <span @class(['flex aspect-square items-center justify-center rounded', $style])>{{ (int) substr($key, 8) }}</span>
                        @endif
                    @endforeach
                </div>
                <div class="mt-3 flex flex-wrap gap-2 text-sm">
                    <span class="badge bg-green-700 text-white">{{ __('attendance.legend_done') }}</span>
                    <span class="badge bg-amber-200 text-amber-950">{{ __('attendance.legend_missing') }}</span>
                    <span class="badge-grey">{{ __('attendance.legend_off') }}</span>
                </div>
            </section>
        </div>
    @endif
</x-layouts::app>
