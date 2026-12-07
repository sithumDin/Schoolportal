<div class="space-y-4">
    <div class="card grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <x-select model="teacherId" :label="__('admin.who')" live><option value="">{{ __('app.all') }}</option>@foreach ($teachers as $t)<option value="{{ $t->id }}">{{ $t->displayName() }}</option>@endforeach</x-select>
        <x-select model="action" :label="__('admin.action')" live><option value="">{{ __('app.all') }}</option>@foreach ($actions as $a)<option value="{{ $a }}">{{ $a }}</option>@endforeach</x-select>
        <x-select model="record" :label="__('admin.record')" live><option value="">{{ __('app.all') }}</option>@foreach ($records as $r)<option value="{{ $r }}">{{ $r }}</option>@endforeach</x-select>
        <div><label class="label" for="from">{{ __('admin.from') }}</label><input id="from" type="date" class="input" wire:model.live="from"></div>
        <div><label class="label" for="to">{{ __('admin.to') }}</label><input id="to" type="date" class="input" wire:model.live="to"></div>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>{{ __('admin.when') }}</th><th>{{ __('admin.who') }}</th><th>{{ __('admin.action') }}</th><th>{{ __('admin.record') }}</th><th>{{ __('admin.old') }}</th><th>{{ __('admin.new') }}</th><th>IP</th></tr></thead>
            <tbody>
                @foreach ($logs as $log)
                    <tr wire:key="l{{ $log->id }}">
                        <td class="whitespace-nowrap">{{ $log->created_at->format('Y-m-d H:i') }}</td>
                        <td class="whitespace-nowrap">{{ $log->teacher?->displayName() ?? '—' }}</td>
                        <td>{{ $log->action }}</td>
                        <td class="whitespace-nowrap">{{ $log->auditable_type }} {{ $log->auditable_id ? '#'.$log->auditable_id : '' }}</td>
                        @foreach ([$log->old_values, $log->new_values] as $values)
                            <td class="max-w-64 min-w-40 text-xs break-words">@foreach ($values ?? [] as $k => $v)<div><b>{{ $k }}</b>: {{ is_array($v) ? implode(', ', $v) : $v }}</div>@endforeach</td>
                        @endforeach
                        <td>{{ $log->ip }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
</div>
