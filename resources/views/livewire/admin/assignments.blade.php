<div class="space-y-4">
    <p class="hint">{{ __('admin.matrix_help') }}</p>
    <div class="w-40">
        <x-select model="gradeId" :label="__('admin.grade')" live>
            @foreach ($grades as $g)<option value="{{ $g->id }}">{{ $g->number }}</option>@endforeach
        </x-select>
    </div>
    @if ($classes->isEmpty())
        <div class="alert-info">{{ __('app.no_classes') }}</div>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th class="sticky-col">{{ __('app.class') }}</th>@foreach ($subjects as $subject)<th>{{ $subject->displayName() }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($classes as $class)
                        <tr wire:key="c{{ $class->id }}">
                            <td class="sticky-col font-semibold whitespace-nowrap">{{ $class->display_name }}</td>
                            @foreach ($subjects as $subject)
                                @php $current = $class->assignments->firstWhere('subject_id', $subject->id)?->teacher_id; @endphp
                                <td wire:key="a{{ $class->id }}-{{ $subject->id }}">
                                    <select class="input min-w-44" wire:change="assign({{ $class->id }}, {{ $subject->id }}, $event.target.value)" aria-label="{{ $class->display_name }} {{ $subject->displayName() }}">
                                        <option value="">—</option>
                                        @foreach ($teachers as $t)<option value="{{ $t->id }}" @selected($current === $t->id)>{{ $t->displayName() }}</option>@endforeach
                                    </select>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
