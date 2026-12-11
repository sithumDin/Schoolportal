@props(['items'])
<div class="grid grid-cols-3 gap-2 sm:gap-3 md:grid-cols-4">
    @foreach ($items as $item)
        @php
            // One colour per kind of work, so teachers find a card without reading every label.
            $tone = match ($item['icon']) {
                'pencil', 'edit', 'table' => 'bg-blue-100 text-blue-700',
                'check', 'calendar', 'chart' => 'bg-emerald-100 text-emerald-700',
                'printer', 'book', 'upload' => 'bg-violet-100 text-violet-700',
                default => 'bg-amber-100 text-amber-700',
            };
        @endphp
        <a href="{{ route($item['route'], $item['params']) }}" class="card flex min-h-24 flex-col items-center justify-start gap-2 px-1.5 py-3 text-center text-sm leading-snug font-semibold transition hover:-translate-y-0.5 hover:border-primary hover:shadow-md active:scale-[0.98] sm:px-3 sm:text-base">
            <span class="flex size-12 items-center justify-center rounded-2xl {{ $tone }}"><x-icon :name="$item['icon']" /></span>
            <span>{{ __($item['label']) }}</span>
        </a>
    @endforeach
</div>
