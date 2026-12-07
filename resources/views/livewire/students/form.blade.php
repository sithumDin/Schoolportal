<div class="space-y-4">
    <form wire:submit="save" class="space-y-4">
        <section class="card grid gap-3 md:grid-cols-2">
            <x-input model="form.admission_no" :label="__('app.admission_no')" />
            <x-input model="form.name" :label="__('students.full_name')" />
            <x-input model="form.name_with_initials" :label="__('students.name_with_initials')" />
            <x-select model="form.gender" :label="__('students.gender')">
                <option value="">{{ __('app.select') }}</option>
                <option value="F">{{ __('students.female') }}</option>
                <option value="M">{{ __('students.male') }}</option>
            </x-select>
            <x-input model="form.date_of_birth" type="date" :label="__('students.dob')" />
            <x-input model="form.address" :label="__('students.address')" />
            <x-input model="form.phone" :label="__('students.phone')" inputmode="numeric" />
            <x-input model="form.guardian_name" :label="__('students.guardian')" />
            <x-select model="form.religion" :label="__('students.religion')">
                <option value="">{{ __('app.select') }}</option>
                @foreach ($religions as $r)<option value="{{ $r }}">{{ __('students.religions.'.$r) }}</option>@endforeach
            </x-select>
        </section>

        @if (! $student || $student->status === 'active')
            <section class="card grid gap-3 md:grid-cols-3">
                <x-select model="classId" :label="__('students.enrolled_class')" live :disabled="! $isAdmin">
                    @if ($isAdmin)<option value="">{{ __('app.none') }}</option>@endif
                    @foreach ($classes as $c)<option value="{{ $c->id }}">{{ $c->display_name }}</option>@endforeach
                </x-select>
                <x-input model="joinedOn" type="date" :label="__('students.joined_on')" :hint="__('students.joined_hint')" />
                <x-input model="indexInClass" type="number" :label="__('students.index')" />
            </section>

            @if ($groupedSubjects->isNotEmpty() || $freeSubjects->isNotEmpty())
                <section class="card">
                    <h2 class="mb-2">{{ __('students.choose_subjects') }}</h2>
                    <div class="grid gap-3 md:grid-cols-2">
                        @foreach ($groupedSubjects as $group => $list)
                            <div wire:key="g{{ $group }}">
                                <label class="label" for="g-{{ $group }}">{{ str_starts_with($group, 'basket') ? __('students.basket_n', ['n' => substr($group, 6)]) : __('app.subject_type.'.$group) }}</label>
                                <select class="input" id="g-{{ $group }}" wire:model="groups.{{ $group }}">
                                    <option value="">{{ __('app.select') }}</option>
                                    @foreach ($list as $s)<option value="{{ $s->id }}">{{ $s->displayName() }}</option>@endforeach
                                </select>
                            </div>
                        @endforeach
                    </div>
                    @if ($freeSubjects->isNotEmpty())
                        <div class="mt-3 grid gap-x-4 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($freeSubjects as $s)
                                <label class="flex min-h-11 items-center gap-2" wire:key="f{{ $s->id }}"><input type="checkbox" class="check" value="{{ $s->id }}" wire:model="others">{{ $s->displayName() }}</label>
                            @endforeach
                        </div>
                    @endif
                    @error('others')<p class="error">{{ $message }}</p>@enderror
                </section>
            @endif
        @endif

        <x-save-bar />
    </form>

    @if ($student)
        <section class="card">
            @if ($student->status === 'active')
                <h2 class="mb-2">{{ __('students.mark_left') }}</h2>
                <div class="flex flex-wrap items-end gap-2">
                    <x-input model="leftOn" type="date" :label="__('students.left_date')" />
                    <button type="button" class="btn-danger" wire:click="markLeft" wire:confirm="{{ __('students.confirm_left') }}">{{ __('students.mark_left') }}</button>
                </div>
            @elseif ($isAdmin)
                <span class="badge-grey">{{ __('students.left') }}</span>
                <button type="button" class="btn-secondary ml-2" wire:click="readmit">{{ __('students.readmit') }}</button>
            @endif
        </section>
    @endif
</div>
