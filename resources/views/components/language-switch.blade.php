<div class="flex shrink-0 gap-0.5 rounded-full bg-slate-100 p-0.5 text-sm font-semibold" role="group" aria-label="{{ __('app.language') }}">
    @foreach (['si' => 'සිං', 'en' => 'EN'] as $code => $text)
        <form method="POST" action="{{ route('locale', $code) }}">
            @csrf
            <button type="submit" lang="{{ $code }}" @class(['min-h-10 min-w-10 cursor-pointer rounded-full px-2', 'bg-white text-primary shadow-sm' => app()->getLocale() === $code, 'text-slate-600 hover:text-slate-900' => app()->getLocale() !== $code]) aria-pressed="{{ app()->getLocale() === $code ? 'true' : 'false' }}">{{ $text }}</button>
        </form>
    @endforeach
</div>
