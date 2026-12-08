@props(['title' => '', 'back' => null, 'crumbs' => []])
@php
    $user = auth()->user();
    $school = app(\App\Services\SchoolSettings::class);
    $main = \App\Support\Navigation::main($user);
    $admin = \App\Support\Navigation::admin($user);
    $bottom = [
        ['dashboard', [], 'app.home', 'home', 'dashboard'],
        ['marks.index', [], 'app.marks', 'pencil', 'marks.*'],
        ['attendance.index', [], 'app.attendance', 'check', 'attendance.*'],
        ['reports.index', [], 'app.reports', 'printer', 'reports.*'],
        ['menu', [], 'app.menu', 'menu', 'menu'],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<x-layouts::head :title="$title" />
<body class="min-h-screen">
    <aside class="no-print fixed inset-y-0 left-0 hidden w-64 flex-col overflow-y-auto bg-linear-to-b from-primary-dark to-blue-950 p-3 text-white lg:flex">
        <a href="{{ route('dashboard') }}" class="mb-4 flex items-center gap-3 px-1 leading-snug font-bold">
            <img src="{{ $school->logoUrl() ?? '/icons/icon-192.png' }}" alt="" class="size-11 shrink-0 rounded-xl bg-white object-contain p-1">
            <span>{{ $school->schoolName() }}</span>
        </a>
        <nav class="flex-1 space-y-0.5 text-[0.95rem]">
            @foreach ([[['route' => 'dashboard', 'params' => [], 'label' => 'app.home', 'icon' => 'home', 'active' => 'dashboard'], ...$main], $admin] as $group)
                @if ($loop->index === 1 && $group !== [])<div class="mt-5 mb-1 border-t border-white/15 px-3 pt-4 text-sm font-semibold text-blue-200">{{ __('menu.admin') }}</div>@endif
                @foreach ($group as $item)
                    @php $on = \App\Support\Navigation::isActive($item); @endphp
                    <a href="{{ route($item['route'], $item['params']) }}" @if ($on) aria-current="page" @endif @class(['flex min-h-10 items-center gap-3 rounded-xl px-3 py-1.5 leading-tight', 'bg-white font-semibold text-primary shadow-md' => $on, 'text-blue-50 hover:bg-white/10' => ! $on])><x-icon :name="$item['icon']" class="size-5" />{{ __($item['label']) }}</a>
                @endforeach
            @endforeach
        </nav>
        <div class="mt-4 border-t border-white/15 pt-3">
            <a href="{{ route('password.edit') }}" class="flex items-center gap-3 rounded-xl px-2 py-1.5 hover:bg-white/10">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-white/15 text-white"><x-icon name="user" class="size-5" /></span>
                <span class="min-w-0 leading-tight"><span class="block truncate font-semibold">{{ $user->displayName() }}</span><span class="block text-sm text-blue-200">{{ $user->role->label() }}</span></span>
            </a>
            <form method="POST" action="{{ route('logout') }}" class="mt-2">@csrf<button class="btn btn-small w-full border-white/25 text-white hover:bg-white/10">{{ __('app.logout') }}</button></form>
        </div>
    </aside>

    <div class="print-reset lg:ml-64">
        <header class="no-print sticky top-0 z-30 flex items-center gap-2 border-b border-slate-200 bg-white/95 px-3 py-2 backdrop-blur md:px-5">
            @if ($back)
                <a href="{{ $back }}" class="btn-secondary size-11 border-0 px-0" aria-label="{{ __('app.back') }}"><x-icon name="back" class="size-5" /></a>
            @endif
            <div class="min-w-0 flex-1">
                @if ($crumbs)<div class="truncate text-sm text-slate-600">{{ implode(' › ', $crumbs) }}</div>@endif
                <h1 class="truncate !text-lg md:!text-xl">{{ $title }}</h1>
            </div>
            <x-language-switch />
        </header>

        <main class="print-reset mx-auto max-w-6xl p-3 pb-28 md:p-5 lg:pb-8">
            {{ $slot }}
        </main>
    </div>

    <nav class="no-print fixed inset-x-0 bottom-0 z-40 grid grid-cols-5 border-t border-slate-200 bg-white pb-[env(safe-area-inset-bottom)] lg:hidden">
        @foreach ($bottom as [$route, $params, $label, $icon, $active])
            <a href="{{ route($route, $params) }}" @class(['group flex min-h-15 flex-col items-center justify-center gap-0.5 px-1 text-xs', 'font-bold text-primary' => request()->routeIs($active), 'text-slate-600' => ! request()->routeIs($active)])>
                <span @class(['rounded-full px-4 py-0.5', 'bg-primary-soft' => request()->routeIs($active)])><x-icon :name="$icon" class="size-5" /></span><span class="max-w-full truncate">{{ __($label) }}</span>
            </a>
        @endforeach
    </nav>

    @if ($big = session('big'))
        <x-big-notice :title="$big[0]" x-data="{ open: true }" x-show="open" x-on:keydown.escape.window="open = false">
            <p class="mt-3 text-lg text-slate-600">{{ $big[1] }}</p>
            <x-slot:close x-on:click="open = false">{{ __('app.ok') }}</x-slot:close>
        </x-big-notice>
    @endif

    <x-layouts::toast />
    @livewireScriptConfig
</body>
</html>
