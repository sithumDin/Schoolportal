@props(['items'])
<div class="grid grid-cols-3 gap-2 sm:gap-3 md:grid-cols-4">
    @foreach ($items as $item)
        <a href="{{ route($item['route'], $item['params']) }}" class="card flex min-h-24 flex-col items-center justify-start gap-2 px-1.5 py-3 text-center text-sm leading-snug font-semibold transition hover:border-primary hover:bg-primary-soft active:scale-[0.98] sm:px-3 sm:text-base">
            <span class="flex size-10 items-center justify-center rounded-xl bg-primary-soft text-primary"><x-icon :name="$item['icon']" /></span>
            <span>{{ __($item['label']) }}</span>
        </a>
    @endforeach
</div>
