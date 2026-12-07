<div class="space-y-4">
    <div class="flex flex-wrap items-end gap-2">
        <div class="w-40">
            <x-select model="yearId" :label="__('app.year')" live>
                @foreach ($years as $y)<option value="{{ $y->id }}">{{ $y->name }}</option>@endforeach
            </x-select>
        </div>
        @if ($years->isNotEmpty())<button class="btn-primary" wire:click="create">{{ __('app.add') }}</button>@endif
    </div>

    @if ($years->isEmpty())<div class="alert-warning">{{ __('app.no_year') }}</div>@endif

    @if ($showForm)
        <form wire:submit="save" class="card">
            <div class="grid gap-3 sm:grid-cols-3">
                <x-select model="form.grade_id" :label="__('admin.grade')">
                    <option value="">{{ __('app.select') }}</option>
                    @foreach ($grades as $g)<option value="{{ $g->id }}">{{ $g->number }}</option>@endforeach
                </x-select>
                <x-input model="form.division" :label="__('admin.division')" placeholder="A" />
                <x-select model="form.class_teacher_id" :label="__('app.class_teacher')">
                    <option value="">{{ __('app.none') }}</option>
                    @foreach ($teachers as $t)<option value="{{ $t->id }}">{{ $t->displayName() }} ({{ $t->teacher_no }})</option>@endforeach
                </x-select>
            </div>
            <x-save-bar cancel="$set('showForm', false)" />
        </form>
    @endif

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th class="sticky-col">{{ __('app.class') }}</th><th>{{ __('app.class_teacher') }}</th><th>{{ __('admin.students') }}</th><th>{{ __('app.actions') }}</th></tr></thead>
            <tbody>
                @foreach ($classes as $class)
                    <tr wire:key="c{{ $class->id }}">
                        <td class="sticky-col font-semibold">{{ $class->display_name }}</td>
                        <td>{{ $class->classTeacher?->displayName() ?? '—' }}</td>
                        <td>{{ $class->students_count }}</td>
                        <td><div class="flex gap-1 whitespace-nowrap">
                            <button class="btn-secondary" wire:click="edit({{ $class->id }})">{{ __('app.edit') }}</button>
                            <a class="btn-secondary" href="{{ route('students.index', ['class' => $class->id]) }}">{{ __('admin.students') }}</a>
                            <button class="btn-secondary text-red-700" wire:click="delete({{ $class->id }})" wire:confirm="{{ __('admin.confirm_delete') }}">{{ __('app.delete') }}</button>
                        </div></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
