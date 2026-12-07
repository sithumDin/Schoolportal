<x-layouts::guest :title="__('auth.login_title')">
    @if (session('info'))<div class="alert-info mb-4">{{ session('info') }}</div>@endif
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <x-field name="login" :label="__('auth.login_id')" required autofocus autocomplete="username" autocapitalize="characters" />
        <x-field name="password" type="password" :label="__('auth.password')" required autocomplete="current-password" />
        <label class="mb-4 flex min-h-11 items-center gap-2"><input type="checkbox" name="remember" value="1" class="check">{{ __('auth.remember') }}</label>
        <button class="btn-primary w-full">{{ __('auth.login') }}</button>
    </form>
    <p class="hint mt-4">{{ __('auth.forgot') }}</p>
    <hr class="my-4 border-slate-200">
    <p class="mb-2 text-center text-slate-600">{{ __('auth.first_time') }}</p>
    <a href="{{ route('setup') }}" class="btn-secondary w-full">{{ __('auth.setup') }}</a>
</x-layouts::guest>
