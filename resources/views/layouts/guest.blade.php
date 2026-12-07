@props(['title'])
@php $school = app(\App\Services\SchoolSettings::class); @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<x-layouts::head :title="$title" />
<body class="min-h-screen bg-linear-to-b !from-primary-soft to-slate-100">
    <div class="mx-auto flex min-h-screen max-w-md flex-col p-4">
        <div class="flex justify-end"><x-language-switch /></div>
        <div class="my-6 text-center">
            <img src="{{ $school->logoUrl() ?? '/icons/icon-192.png' }}" alt="" class="mx-auto mb-3 size-20 rounded-2xl object-contain">
            <div class="text-xl font-bold text-primary">{{ $school->schoolName() }}</div>
            <div class="text-slate-600">{{ __('app.system') }}</div>
        </div>
        <main class="card p-5 shadow-lg sm:p-7">
            <h1 class="mb-4">{{ $title }}</h1>
            {{ $slot }}
        </main>
    </div>
    <x-layouts::toast />
    @livewireScriptConfig
</body>
</html>
