<x-layouts::app :title="$subject->displayName()" :crumbs="[$class->display_name, $term->displayName()]" :back="route('marks.index', ['class' => $class->id, 'term' => $term->id] + (request()->boolean('edit') ? ['edit' => 1] : []))">
    <div class="mb-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-slate-700">
        @if ($submission?->isSubmitted())<span class="badge-green">{{ __('marks.submitted') }}</span>@elseif ($submission?->isPending())<span class="badge-amber">{{ __('marks.pending') }}</span>@elseif ($submission)<span class="badge-amber">{{ __('marks.draft') }}</span>@endif
        @if ($enteredBy)<span><strong>{{ __('marks.entered_by') }}:</strong> {{ $enteredBy->displayName() }}</span>@endif
        @if ($lastEdit)<span><strong>{{ __('marks.last_edited') }}:</strong> {{ $lastEdit->editor?->displayName() }}, {{ $lastEdit->updated_at->format('Y-m-d H:i') }}</span>@endif
    </div>

    @error('approval')<div class="alert-error mb-3 font-semibold" role="alert">{{ $message }}</div>@enderror

    @if ($submission?->isPending() && $canApprove)
        <section class="card mb-3 border-2 border-amber-400 bg-amber-50" x-data="{ back: {{ $errors->has('note') ? 'true' : 'false' }} }">
            <h2>{{ __('marks.check_and_approve') }}</h2>
            <p class="text-slate-700">{{ __('marks.submitted_by', ['name' => $submission->submitter?->displayName() ?? '—', 'date' => $submission->submitted_at?->format('Y-m-d') ?? '—']) }}</p>
            <div class="mt-3 flex flex-wrap gap-2">
                <form method="POST" action="{{ route('marks.approve', [$class->id, $subject->id, $term->id]) }}" class="flex-1">
                    @csrf<input type="hidden" name="seen" value="{{ $fingerprint }}">
                    <button class="btn-success min-h-12 w-full">✓ {{ __('marks.approve') }}</button>
                </form>
                @if ($term->is_open_for_marks)<button type="button" class="btn-secondary min-h-12" x-on:click="back = ! back" :aria-expanded="back">{{ __('marks.send_back') }}</button>@endif
            </div>
            <form method="POST" action="{{ route('marks.return', [$class->id, $subject->id, $term->id]) }}" class="mt-3" x-show="back" x-cloak>
                @csrf
                <label class="label" for="note">{{ __('marks.return_note') }}</label>
                <input class="input" id="note" name="note" maxlength="300" required>
                @error('note')<p class="error" role="alert">{{ $message }}</p>@enderror
                <button class="btn-danger mt-2 w-full sm:w-auto">{{ __('marks.send_back') }}</button>
            </form>
        </section>
    @elseif ($submission?->isPending())
        <div class="alert-warning mb-3 font-semibold">{{ __('marks.waiting_for', ['name' => $class->classTeacher?->displayName() ?? '—']) }}</div>
    @elseif ($submission?->return_note)
        <div class="alert-error mb-3" role="alert"><strong>{{ __('marks.returned') }}</strong> {{ $submission->return_note }}</div>
    @endif

    @unless ($term->is_open_for_marks)<div class="alert-warning mb-3">{{ __('marks.term_locked') }}</div>@endunless

    @if ($config['students']->isEmpty())
        <div class="alert-info">{{ __('marks.no_students') }}</div>
    @else
        <div x-data="markEntry(@js($config))" x-cloak class="space-y-3">
            <div class="alert-error font-semibold" x-show="banner" x-text="banner" role="alert"></div>
            <div class="alert-warning" x-show="notice" x-text="notice" role="alert"></div>

            <div class="segmented grid-cols-2 sm:grid-cols-3">
                <button type="button" class="segment" :aria-pressed="mode === 'one'" x-on:click="setMode('one')">{{ __('marks.one_mode') }}</button>
                <button type="button" class="segment" :aria-pressed="mode === 'table'" x-on:click="setMode('table')">{{ __('marks.table_mode') }}</button>
                <button type="button" class="segment col-span-2 sm:col-span-1" :aria-pressed="mode === 'review'" x-on:click="setMode('review')">{{ __('marks.review') }}</button>
            </div>

            <div>
                <div class="flex justify-between text-sm">
                    <span x-text="text('entered', { done: entered, total: students.length })"></span>
                    <span x-show="state === 'saving'">{{ __('app.saving') }}</span>
                </div>
                <div class="h-2 overflow-hidden rounded bg-slate-200"><div class="h-full bg-green-700 transition-all" :style="`width: ${entered * 100 / students.length}%`"></div></div>
            </div>

            {{-- One student at a time --}}
            <section x-show="mode === 'one'" class="card mx-auto max-w-md text-center">
                <div class="text-sm text-slate-600"><span x-text="`${index + 1} / ${students.length}`"></span> · <b class="text-primary" x-text="current.no"></b></div>
                <div class="mb-2 text-xl font-semibold" x-text="current.name"></div>
                <input x-ref="single" type="text" inputmode="decimal" enterkeyhint="next" autocomplete="off" maxlength="6"
                    class="input mx-auto h-16 max-w-40 text-center !text-4xl font-bold"
                    :class="current.error && '!border-red-600 bg-red-50'" aria-label="{{ __('marks.mark') }}"
                    x-model="current.value" x-on:input="check(current)" x-on:change="commit(current)" x-on:keydown.enter.prevent="next()" :disabled="locked">
                <p class="error" x-show="current.error" x-text="current.error" role="alert"></p>
                <div class="mt-3 grid grid-cols-[1fr_auto_1.4fr] gap-2">
                    <button type="button" class="btn-secondary min-h-14" x-on:pointerdown.prevent x-on:click="go(index - 1)" :disabled="index === 0">{{ __('app.previous') }}</button>
                    <button type="button" class="btn-secondary min-h-14" x-on:pointerdown.prevent x-on:click="absent(current); next()" :disabled="locked" title="{{ __('marks.absent_button') }}">{{ __('marks.absent_short') }}</button>
                    <button type="button" class="btn-primary min-h-14 text-lg" x-on:pointerdown.prevent x-on:click="next()">{{ __('app.next') }}</button>
                </div>
                <p class="hint">{{ __('marks.hint') }} {{ __('reports.absent_note') }}</p>
                <label class="label mt-4 text-left" for="jump">{{ __('marks.jump') }}</label>
                <select id="jump" class="input" x-on:change="go($event.target.value); $event.target.value = ''">
                    <option value="">{{ __('app.select') }}</option>
                    <template x-for="(s, i) in students" :key="s.id">
                        <option :value="i" x-text="`${s.value === '' ? '● ' : ''}${s.no} — ${s.name}${s.value === '' ? '' : ' : ' + s.value}`"></option>
                    </template>
                </select>
            </section>

            {{-- Whole class in a table --}}
            <section x-show="mode === 'table'" class="table-wrap">
                <table class="table">
                    <thead><tr><th>{{ __('app.admission_no') }}</th><th>{{ __('app.name') }}</th><th>{{ __('marks.mark') }}</th></tr></thead>
                    <tbody>
                        <template x-for="s in students" :key="s.id">
                            <tr :class="s.error ? 'bg-red-50' : (s.value === '' && 'bg-amber-50')">
                                <td x-text="s.no"></td>
                                <td x-text="s.name"></td>
                                <td class="w-48">
                                    <div class="flex items-center gap-2">
                                        <input type="text" data-row inputmode="decimal" autocomplete="off" maxlength="6" class="input w-24 text-center" :aria-label="s.name"
                                            x-model="s.value" x-on:input="check(s)" x-on:change="commit(s)" x-on:focus="$el.select()" :disabled="locked"
                                            x-on:keydown.enter.prevent="move($event, 1)" x-on:keydown.arrow-down.prevent="move($event, 1)" x-on:keydown.arrow-up.prevent="move($event, -1)">
                                        <button type="button" class="btn-secondary px-2 text-sm" tabindex="-1" x-on:click="absent(s)" :disabled="locked">{{ __('marks.absent_short') }}</button>
                                    </div>
                                    <p class="error" x-show="s.error" x-text="s.error"></p>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
                <div class="p-3"><button type="button" class="btn-primary w-full sm:w-auto" x-on:click="setMode('review')">{{ __('marks.review') }}</button></div>
            </section>

            {{-- Review and submit --}}
            <section x-show="mode === 'review'" class="space-y-3">
                <div class="card flex flex-wrap items-center gap-3">
                    <span class="badge-green" x-text="text('entered', { done: entered, total: students.length })"></span>
                    <span class="badge-red" x-show="missing" x-text="text('missingCount', { count: missing })"></span>
                    <span>{{ __('marks.subject_average') }}: <strong x-text="average"></strong></span>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>{{ __('app.admission_no') }}</th><th>{{ __('app.name') }}</th><th>{{ __('marks.mark') }}</th></tr></thead>
                        <tbody>
                            <template x-for="(s, i) in students" :key="s.id">
                                <tr :class="(s.value === '' || s.error) && 'bg-red-50'" class="cursor-pointer" x-on:click="if (!locked) { mode = 'one'; index = i; focus() }">
                                    <td x-text="s.no"></td>
                                    <td x-text="s.name"></td>
                                    <td class="font-semibold">
                                        <span x-text="s.value === '' ? @js(__('marks.missing')) : s.value" :class="s.value === '' && 'text-red-700'"></span>
                                        <span class="badge-amber ml-1" x-show="pending[s.id] !== undefined">{{ __('marks.not_saved') }}</span>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <button type="button" class="btn-success min-h-14 w-full text-lg" x-on:click="submit()" :disabled="locked || submitting">
                    <span x-show="!submitting">{{ $canApprove ? __('app.submit') : __('marks.send_for_approval') }}</span><span x-show="submitting">{{ __('app.loading') }}</span>
                </button>
            </section>
        </div>
    @endif

    @if ($history->isNotEmpty())
        <details class="card mt-4" @if ($submission?->isPending() && $canApprove) open @endif>
            <summary class="min-h-11 cursor-pointer content-center font-semibold">{{ __('marks.history') }} ({{ $history->count() }})</summary>
            <div class="table-wrap table-stack mt-2">
                <table class="table">
                    <thead><tr><th>{{ __('marks.history_student') }}</th><th>{{ __('marks.history_change') }}</th><th>{{ __('admin.who') }}</th><th>{{ __('admin.when') }}</th></tr></thead>
                    <tbody>
                        @foreach ($history as $h)
                            <tr>
                                <td class="stack-title">{{ $h['student']->admission_no }} · {{ $h['student']->name_with_initials }}</td>
                                <td class="whitespace-nowrap" data-label="{{ __('marks.history_change') }}">{{ $h['old'] }} → <strong>{{ $h['new'] }}</strong></td>
                                <td data-label="{{ __('admin.who') }}">{{ $h['who'] }}</td>
                                <td class="whitespace-nowrap" data-label="{{ __('admin.when') }}">{{ $h['when'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    @endif
</x-layouts::app>
