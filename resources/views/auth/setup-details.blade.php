<x-layouts::guest :title="__('auth.setup')">
    <div class="alert-success mb-4"><strong>{{ __('auth.member') }}</strong><br>{{ $teacher->name }}</div>
    <form method="POST" action="{{ route('setup.details') }}">
        @csrf
        <x-field name="name_with_initials" :label="__('auth.name_with_initials')" :value="$teacher->name_with_initials" required />
        <x-field name="phone" type="tel" :label="__('auth.phone')" :value="$teacher->phone" :hint="__('auth.phone_hint')" inputmode="numeric" maxlength="10" required />
        <x-field name="email" type="email" :label="__('auth.email')" :value="$teacher->email" required />
        <x-field name="password" type="password" :label="__('auth.password')" :hint="__('auth.password_hint')" autocomplete="new-password" required />
        <x-field name="password_confirmation" type="password" :label="__('auth.password_confirm')" autocomplete="new-password" required />
        <button class="btn-primary w-full">{{ __('auth.send_for_approval') }}</button>
    </form>
</x-layouts::guest>
