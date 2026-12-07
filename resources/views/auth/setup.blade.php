<x-layouts::guest :title="__('auth.setup')">
    @if (session('setup_error') === 'not_member')
        <div class="alert-error mb-4" role="alert"><strong>{{ __('auth.not_member') }}</strong><br>{{ __('auth.contact_admin') }}</div>
    @elseif (session('setup_error') === 'pending')
        <div class="alert-warning mb-4" role="alert">{{ __('auth.already_pending') }}</div>
    @endif
    <form method="POST" action="{{ route('setup') }}">
        @csrf
        <x-field name="nic" :label="__('auth.nic')" required autofocus autocapitalize="characters" maxlength="20" />
        <x-field name="teacher_no" :label="__('auth.teacher_no')" required maxlength="30" />
        <button class="btn-primary w-full">{{ __('app.next') }}</button>
    </form>
    <a href="{{ route('login') }}" class="btn-secondary mt-3 w-full">{{ __('auth.login') }}</a>
</x-layouts::guest>
