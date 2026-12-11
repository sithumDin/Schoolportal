<div class="space-y-4">
    @if ($result)<div class="alert-success font-semibold" role="status">{{ $result }}</div>@endif

    <form wire:submit="check" class="card space-y-3">
        <x-select model="type" :label="__('import.what')" live>
            @foreach (['teachers', 'students', 'assignments'] as $t)<option value="{{ $t }}">{{ __('import.types.'.$t) }}</option>@endforeach
        </x-select>
        <a class="btn-secondary" href="{{ route('admin.import.template', $type) }}">{{ __('import.template') }}</a>
        <div>
            <label class="label" for="file">{{ __('import.file') }}</label>
            <input id="file" type="file" class="input" wire:model="file" accept=".xlsx,.xls,.csv">
            @error('file')<p class="error" role="alert">{{ $message }}</p>@enderror
        </div>
        <button class="btn-primary" wire:loading.attr="disabled" wire:target="file,check">{{ __('import.preview') }}</button>
        <span wire:loading wire:target="file,check,confirm" class="text-slate-600">{{ __('app.loading') }}</span>
    </form>

    @if ($preview)
        @if ($preview['error'])
            <div class="alert-error">{{ $preview['error'] }}</div>
        @else
            @if ($preview['invalid'])
                <div class="alert-error">{{ __('import.has_errors', ['count' => $preview['invalid']]) }}</div>
            @else
                <div class="alert-success">{{ __('import.all_ok', ['count' => count($preview['rows'])]) }}</div>
            @endif
            <div class="flex gap-2">
                @unless ($preview['invalid'])<button class="btn-primary" wire:click="confirm" wire:loading.attr="disabled">{{ __('import.confirm', ['count' => count($preview['rows'])]) }}</button>@endunless
                <button class="btn-secondary" wire:click="discard">{{ __('app.cancel') }}</button>
            </div>
            @php
                // Rows with problems first; keep the page light for large files.
                $shown = collect($preview['rows'])->sortBy(fn ($r) => $r['errors'] === [] ? 1 : 0)->take(200);
                $columns = \App\Services\ImportService::COLUMNS[$checkedType];
            @endphp
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>{{ __('import.row') }}</th><th>{{ __('app.status') }}</th>@foreach ($columns as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach ($shown as $row)
                            <tr @class(['bg-red-50' => $row['errors'] !== []])>
                                <td>{{ $row['line'] }}</td>
                                <td class="min-w-48">
                                    @if ($row['errors'])
                                        <ul class="text-red-800">@foreach ($row['errors'] as $e)<li>{{ $e }}</li>@endforeach</ul>
                                    @else
                                        <span class="{{ $row['exists'] ? 'badge-amber' : 'badge-green' }}">{{ __($row['exists'] ? 'import.update' : 'import.new') }}</span>
                                    @endif
                                </td>
                                @foreach ($columns as $c)<td class="whitespace-nowrap">{{ $row['data'][$c] ?? '' }}</td>@endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @endif
</div>
