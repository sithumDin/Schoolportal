<div class="space-y-4">
    <div class="flex flex-wrap items-end gap-2">
        @if ($seesAll || $classes->count() > 1)
            <div class="w-44">
                <x-select model="classId" :label="__('app.class')" live>
                    @if ($seesAll)<option value="0">{{ __('app.all') }}</option>@endif
                    @foreach ($classes as $c)<option value="{{ $c->id }}">{{ $c->display_name }}</option>@endforeach
                </x-select>
            </div>
        @endif
        <input type="search" class="input max-w-xs" wire:model.live.debounce.300ms="search" placeholder="{{ __('app.search') }}" aria-label="{{ __('app.search') }}">
        <label class="flex min-h-11 items-center gap-2"><input type="checkbox" class="check" wire:model.live="showLeft">{{ __('students.show_left') }}</label>
        @if ($canAdd)<a class="btn-primary" href="{{ route('students.create', $class ? ['class' => $class->id] : []) }}">{{ __('students.add') }}</a>@endif
    </div>

    @if ($students->isEmpty())
        <div class="alert-info">{{ __('students.empty') }}</div>
    @else
        <div class="table-wrap table-stack">
            <table class="table">
                <thead><tr><th>{{ __('app.admission_no') }}</th><th>{{ __('app.name') }}</th><th>{{ __('students.gender') }}</th><th>{{ __('students.guardian') }}</th><th>{{ __('students.phone') }}</th><th></th></tr></thead>
                <tbody>
                    @foreach ($students as $s)
                        <tr wire:key="s{{ $s->id }}">
                            <td data-label="{{ __('app.admission_no') }}">{{ $s->admission_no }}</td>
                            <td class="stack-title min-w-44">{{ $s->name_with_initials }} @if ($s->status === 'left')<span class="badge-grey">{{ __('students.left') }}</span>@endif</td>
                            <td data-label="{{ __('students.gender') }}">{{ __($s->gender === 'M' ? 'students.male' : 'students.female') }}</td>
                            <td data-label="{{ __('students.guardian') }}">{{ $s->guardian_name }}</td>
                            <td data-label="{{ __('students.phone') }}">{{ $s->phone }}</td>
                            <td class="stack-actions">@if ($canEdit)<a class="btn-secondary btn-small" href="{{ route('students.edit', $s) }}">{{ __('app.edit') }}</a>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $students->links() }}
    @endif
</div>
