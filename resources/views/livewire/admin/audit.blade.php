<div class="space-y-4">
    <div class="card grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <x-select model="group" :label="__('activity.type')" live><option value="">{{ __('app.all') }}</option>@foreach (\App\Services\ActivityFeed::GROUPS as $g)<option value="{{ $g }}">{{ __('activity.group_'.$g) }}</option>@endforeach</x-select>
        <x-select model="teacherId" :label="__('admin.who')" live><option value="">{{ __('app.all') }}</option>@foreach ($teachers as $t)<option value="{{ $t->id }}">{{ $t->displayName() }}</option>@endforeach</x-select>
        <div><label class="label" for="from">{{ __('admin.from') }}</label><input id="from" type="date" class="input" wire:model.live="from"></div>
        <div><label class="label" for="to">{{ __('admin.to') }}</label><input id="to" type="date" class="input" wire:model.live="to"></div>
    </div>
    <div class="card">
        @if ($items->isEmpty())
            <p class="text-slate-600">{{ __('activity.none') }}</p>
        @else
            <x-activity-list :$items full />
        @endif
    </div>
    {{ $logs->links() }}
</div>
