{{-- A message that must not be missed: covers the screen until it is closed. --}}
@props(['title', 'close'])
<div {{ $attributes->merge(['class' => 'no-print fixed inset-0 z-[60] flex items-center justify-center overflow-y-auto bg-slate-900/70 p-4']) }} role="alertdialog" aria-modal="true" aria-label="{{ $title }}">
    <div class="my-auto w-full max-w-md rounded-3xl bg-white p-6 text-center shadow-2xl sm:p-8">
        <div class="mx-auto mb-4 flex size-20 items-center justify-center rounded-full bg-green-100 text-5xl font-bold text-green-700" aria-hidden="true">✓</div>
        <p class="text-2xl leading-snug font-bold">{{ $title }}</p>
        {{ $slot }}
        <button type="button" class="btn-primary mt-6 min-h-14 w-full text-lg" x-data x-init="$nextTick(() => $el.focus())" {{ $close->attributes }}>{{ $close }}</button>
    </div>
</div>
