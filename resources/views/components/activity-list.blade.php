@props(['items', 'full' => false])
@php
    $tone = ['marks' => 'badge-green', 'attendance' => 'badge-amber', 'accounts' => 'badge-red'];
@endphp
<ul class="divide-y divide-slate-100">
    @foreach ($items as $item)
        <li class="py-2.5" wire:key="a{{ $item['id'] }}">
            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                <span class="{{ $tone[$item['group']] ?? 'badge-grey' }}">{{ __('activity.group_'.$item['group']) }}</span>
                <span class="min-w-0 flex-1 leading-snug font-semibold">{{ $item['text'] }}</span>
            </div>
            <p class="mt-1 text-sm text-slate-600">{{ $item['who'] }} · {{ $item['when'] }}@if ($full && $item['ip']) · {{ $item['ip'] }}@endif</p>
            @if ($full && $item['detail'])<p class="text-sm break-words text-slate-500">{{ $item['detail'] }}</p>@endif
        </li>
    @endforeach
</ul>
