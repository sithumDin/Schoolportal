<x-layouts::app :title="__('app.menu')" :back="route('dashboard')">
    <x-cards :items="$cards" />
    @if ($adminCards)
        <h2 class="mt-6 mb-2">{{ __('menu.admin') }}</h2>
        <x-cards :items="$adminCards" />
    @endif
    <div class="card mt-6 flex flex-wrap items-center justify-between gap-3">
        <span class="font-semibold">{{ auth()->user()->displayName() }} <span class="badge-grey">{{ auth()->user()->role->label() }}</span></span>
        <div class="flex gap-2">
            <a href="{{ route('password.edit') }}" class="btn-secondary">{{ __('menu.change_password') }}</a>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn-danger">{{ __('app.logout') }}</button></form>
        </div>
    </div>
    <p class="hint">{{ __('app.install_hint') }}</p>
</x-layouts::app>
