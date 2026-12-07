<x-layouts::guest :title="__('auth.submitted_title')">
    <div class="alert-warning mb-4">{{ __('auth.submitted') }}</div>
    <a href="{{ route('login') }}" class="btn-primary w-full">{{ __('auth.login') }}</a>
</x-layouts::guest>
