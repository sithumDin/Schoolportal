<x-layouts::guest :title="__('auth.change_title')">
    @if (auth()->user()->must_change_password)<div class="alert-warning mb-4">{{ __('auth.must_change') }}</div>@endif
    <form method="POST" action="{{ route('password.update') }}">
        @csrf @method('PUT')
        <x-field name="current_password" type="password" :label="__('auth.current_password')" autocomplete="current-password" required />
        <x-field name="password" type="password" :label="__('auth.new_password')" :hint="__('auth.password_hint')" autocomplete="new-password" required />
        <x-field name="password_confirmation" type="password" :label="__('auth.password_confirm')" autocomplete="new-password" required />
        <button class="btn-primary w-full">{{ __('app.save') }}</button>
    </form>
    <div class="mt-3 flex gap-2">
        @unless (auth()->user()->must_change_password)<a href="{{ route('dashboard') }}" class="btn-secondary flex-1">{{ __('app.back') }}</a>@endunless
        <form method="POST" action="{{ route('logout') }}" class="flex-1">@csrf<button class="btn-secondary w-full">{{ __('app.logout') }}</button></form>
    </div>
</x-layouts::guest>
