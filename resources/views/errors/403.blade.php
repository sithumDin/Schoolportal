<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ __('app.forbidden_title') }}</title>@vite(['resources/css/app.css'])</head>
<body class="flex min-h-screen items-center justify-center p-4">
    <main class="card max-w-md text-center">
        <h1 class="mb-2">{{ __('app.forbidden_title') }}</h1>
        <p class="mb-4">{{ __('app.forbidden') }}</p>
        <a href="{{ url('/') }}" class="btn-primary">{{ __('app.home') }}</a>
    </main>
</body>
</html>
