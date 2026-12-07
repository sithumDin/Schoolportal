<div class="space-y-4">
    @foreach ($years as $year)
        <section class="card" wire:key="y{{ $year->id }}">
            <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                <h2>{{ $year->name }} @if ($year->is_current)<span class="badge-green">{{ __('admin.current') }}</span>@endif
                    <span class="text-sm font-normal text-slate-600">{{ $year->start_date->format('Y-m-d') }} – {{ $year->end_date->format('Y-m-d') }}</span></h2>
                <div class="flex gap-2">
                    @unless ($year->is_current)<button class="btn-secondary" wire:click="setCurrent({{ $year->id }})" wire:confirm="{{ __('admin.confirm_current') }}">{{ __('admin.set_current') }}</button>@endunless
                    <button class="btn-secondary" wire:click="edit({{ $year->id }})">{{ __('app.edit') }}</button>
                </div>
            </div>

            @if ($editingYearId === $year->id)
                <form wire:submit="saveDates" class="space-y-3">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <x-input model="yearForm.start_date" type="date" :label="__('admin.start')" />
                        <x-input model="yearForm.end_date" type="date" :label="__('admin.end')" />
                    </div>
                    @foreach ($year->terms as $term)
                        <div class="grid gap-3 border-t border-slate-200 pt-3 sm:grid-cols-4" wire:key="tf{{ $term->id }}">
                            <x-input model="termForm.{{ $term->id }}.name_si" :label="__('admin.term_name_si')" />
                            <x-input model="termForm.{{ $term->id }}.name_en" :label="__('admin.term_name_en')" />
                            <x-input model="termForm.{{ $term->id }}.start_date" type="date" :label="__('admin.start')" />
                            <x-input model="termForm.{{ $term->id }}.end_date" type="date" :label="__('admin.end')" />
                        </div>
                    @endforeach
                    <x-save-bar cancel="$set('editingYearId', null)" />
                </form>
            @else
                <ul class="divide-y divide-slate-200">
                    @foreach ($year->terms as $term)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2" wire:key="t{{ $term->id }}">
                            <span>{{ $term->displayName() }} <span class="text-sm text-slate-600">{{ $term->start_date->format('Y-m-d') }} – {{ $term->end_date->format('Y-m-d') }}</span></span>
                            <span class="flex items-center gap-2">
                                <span class="{{ $term->is_open_for_marks ? 'badge-green' : 'badge-grey' }}">{{ $term->is_open_for_marks ? __('admin.open_for_marks') : __('admin.locked') }}</span>
                                <button class="btn-secondary" wire:click="toggleTerm({{ $term->id }})">{{ $term->is_open_for_marks ? __('admin.lock') : __('admin.unlock') }}</button>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endforeach

    <form wire:submit="addYear" class="card">
        <h2 class="mb-2">{{ __('admin.add_year') }}</h2>
        <div class="grid gap-3 sm:grid-cols-3">
            <x-input model="newYear.name" :label="__('admin.year_name')" />
            <x-input model="newYear.start_date" type="date" :label="__('admin.start')" />
            <x-input model="newYear.end_date" type="date" :label="__('admin.end')" />
        </div>
        <x-save-bar />
    </form>

    <section class="card">
        <h2 class="mb-1">{{ __('admin.promote') }}</h2>
        <p class="hint mb-3">{{ __('admin.promote_help') }}</p>
        @if ($years->count() < 2)
            <div class="alert-info">{{ __('admin.need_next_year') }}</div>
        @else
            <div class="grid gap-3 sm:grid-cols-2">
                <x-select model="fromYearId" :label="__('admin.promote_from')" live>
                    <option value="">{{ __('app.select') }}</option>
                    @foreach ($years as $y)<option value="{{ $y->id }}">{{ $y->name }}</option>@endforeach
                </x-select>
                <x-select model="toYearId" :label="__('admin.promote_to')" live>
                    <option value="">{{ __('app.select') }}</option>
                    @foreach ($laterYears as $y)<option value="{{ $y->id }}">{{ $y->name }}</option>@endforeach
                </x-select>
            </div>
            @if ($oldClasses->isNotEmpty())
                <ul class="mt-3 divide-y divide-slate-200">
                    @foreach ($oldClasses as $old)
                        @php $number = $old->grade->number; @endphp
                        <li class="flex flex-wrap items-center gap-3 py-2" wire:key="m{{ $old->id }}">
                            <strong class="w-32">{{ $old->display_name }}</strong> <span>→</span>
                            <select class="input max-w-xs" wire:model="mapping.{{ $old->id }}" aria-label="{{ __('admin.promote_target') }}">
                                <option value="">{{ __('admin.no_promote') }}</option>
                                @unless (in_array($number, [11, 13]))
                                    <option value="create">{{ __('admin.new_class_option', ['name' => ($number + 1).'-'.$old->division]) }}</option>
                                @endunless
                                @foreach ($newClasses->filter(fn ($c) => $c->grade->number === $number + 1) as $c)
                                    <option value="{{ $c->id }}">{{ $c->display_name }}</option>
                                @endforeach
                            </select>
                        </li>
                    @endforeach
                </ul>
                <button class="btn-primary mt-3" wire:click="promote" wire:confirm="{{ __('admin.confirm_promote') }}" wire:loading.attr="disabled">{{ __('admin.run_promote') }}</button>
            @endif
        @endif
    </section>
</div>
