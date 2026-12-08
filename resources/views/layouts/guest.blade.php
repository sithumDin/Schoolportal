@props(['title'])
@php $school = app(\App\Services\SchoolSettings::class); @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<x-layouts::head :title="$title" />
<body class="min-h-screen">
    <div class="absolute inset-x-0 top-0 -z-10 h-80 rounded-b-[2.5rem] bg-linear-to-br from-primary-dark to-blue-600"></div>
    <div class="mx-auto flex min-h-screen max-w-md flex-col p-4">
        <div class="flex justify-end"><x-language-switch /></div>
        <div class="my-6 text-center">
            <img src="{{ $school->logoUrl() ?? '/icons/icon-192.png' }}" alt="" class="mx-auto mb-3 size-24 rounded-full bg-white object-contain p-2.5 shadow-lg">
            <div class="text-xl font-bold text-white">{{ $school->schoolName() }}</div>
            <div class="text-blue-100">{{ __('app.system') }}</div>
        </div>
        <main class="card p-5 shadow-xl sm:p-7">
            <h1 class="mb-4">{{ $title }}</h1>
            {{ $slot }}
        </main>
    </div>
    <x-layouts::toast />
    @livewireScriptConfig
</body>
</html>
