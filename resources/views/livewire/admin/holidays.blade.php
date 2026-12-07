<div class="space-y-4">
    <form wire:submit="add" class="card">
        <div class="grid gap-3 sm:grid-cols-3">
            <x-input model="form.date" type="date" :label="__('app.date')" />
            <x-input model="form.name" :label="__('admin.holiday_name')" />
            <x-select model="form.type" :label="__('admin.holiday_type')">
                <option value="holiday">{{ __('admin.type_holiday') }}</option>
                <option value="working">{{ __('admin.type_working') }}</option>
            </x-select>
        </div>
        <x-save-bar />
    </form>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>{{ __('app.date') }}</th><th>{{ __('admin.holiday_name') }}</th><th>{{ __('admin.holiday_type') }}</th><th></th></tr></thead>
            <tbody>
                @foreach ($holidays as $h)
                    <tr wire:key="h{{ $h->id }}">
                        <td class="whitespace-nowrap">{{ $h->date->format('Y-m-d') }}</td>
                        <td>{{ $h->name }}</td>
                        <td><span class="{{ $h->type === 'holiday' ? 'badge-amber' : 'badge-green' }}">{{ __('admin.type_'.$h->type) }}</span></td>
                        <td><button class="btn-secondary text-red-700" wire:click="delete({{ $h->id }})" wire:confirm="{{ __('admin.confirm_delete') }}">{{ __('app.delete') }}</button></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $holidays->links() }}
</div>
