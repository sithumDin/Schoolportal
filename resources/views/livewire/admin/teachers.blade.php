<div class="space-y-4">
    @if ($newPassword)
        <x-big-notice :title="__('admin.password_reset_done')" wire:key="new-password">
            <p class="mt-3 text-lg">{{ $newPassword['name'] }} <span class="text-slate-500">({{ $newPassword['teacher_no'] }})</span></p>
            <p class="mt-4 font-semibold text-slate-600">{{ __('admin.temp_password') }}</p>
            <p class="mt-1 rounded-2xl border-2 border-dashed border-amber-400 bg-amber-50 py-4 font-mono text-5xl font-bold tracking-widest select-all">{{ $newPassword['password'] }}</p>
            <p class="mt-3 font-semibold text-amber-900">{{ __('admin.temp_password_hint') }}</p>
            <x-slot:close wire:click="closeNewPassword">{{ __('admin.noted') }}</x-slot:close>
        </x-big-notice>
    @endif

    @if ($pending->isNotEmpty())
        <section class="card border-amber-300">
            <h2 class="mb-2">{{ __('admin.pending') }} ({{ $pending->count() }})</h2>
            <ul class="divide-y divide-slate-200">
                @foreach ($pending as $t)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2" wire:key="p{{ $t->id }}">
                        <div>
                            <strong>{{ $t->displayName() }}</strong> <span class="text-slate-600">({{ $t->name }})</span>
                            <div class="text-sm text-slate-600">{{ $t->teacher_no }} · {{ $t->nic }} · {{ $t->phone }} · {{ $t->email }}</div>
                        </div>
                        <div class="flex gap-2">
                            <button class="btn-success" wire:click="approve({{ $t->id }})" wire:confirm="{{ __('admin.confirm_approve') }}">{{ __('admin.approve') }}</button>
                            <button class="btn-danger" wire:click="reject({{ $t->id }})" wire:confirm="{{ __('admin.confirm_reject') }}">{{ __('admin.reject') }}</button>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($showForm)
        <form wire:submit="save" class="card">
            <div class="grid gap-3 md:grid-cols-2">
                <x-input model="form.name" :label="__('admin.full_name')" />
                <x-input model="form.name_with_initials" :label="__('auth.name_with_initials')" />
                <x-input model="form.nic" :label="__('auth.nic')" />
                <x-input model="form.teacher_no" :label="__('auth.teacher_no')" />
                <x-input model="form.phone" :label="__('auth.phone')" inputmode="numeric" />
                <x-input model="form.email" type="email" :label="__('auth.email')" />
                <x-select model="form.role" :label="__('admin.role')">
                    @foreach (\App\Enums\Role::cases() as $role)<option value="{{ $role->value }}">{{ $role->label() }}</option>@endforeach
                </x-select>
            </div>
            <x-save-bar cancel="$set('showForm', false)" />
        </form>
    @else
        <div class="flex flex-wrap gap-2">
            <input type="search" class="input max-w-xs" wire:model.live.debounce.300ms="search" placeholder="{{ __('app.search') }}" aria-label="{{ __('app.search') }}">
            <button class="btn-primary" wire:click="create">{{ __('app.add') }}</button>
        </div>
    @endif

    <div class="table-wrap table-stack">
        <table class="table">
            <thead><tr><th class="sticky-col">{{ __('app.name') }}</th><th>{{ __('auth.teacher_no') }}</th><th>{{ __('auth.nic') }}</th><th>{{ __('admin.role') }}</th><th>{{ __('app.status') }}</th><th>{{ __('app.actions') }}</th></tr></thead>
            <tbody>
                @foreach ($teachers as $t)
                    <tr wire:key="t{{ $t->id }}">
                        <td class="sticky-col stack-title">{{ $t->displayName() }}</td>
                        <td data-label="{{ __('auth.teacher_no') }}">{{ $t->teacher_no }}</td>
                        <td data-label="{{ __('auth.nic') }}">{{ $t->nic }}</td>
                        <td data-label="{{ __('admin.role') }}">{{ $t->role->label() }}</td>
                        <td data-label="{{ __('app.status') }}"><span class="{{ $t->status->badge() }}">{{ $t->status->label() }}</span></td>
                        <td class="stack-actions">
                            <div class="flex flex-wrap gap-1">
                                <button class="btn-secondary btn-small" wire:click="edit({{ $t->id }})">{{ __('app.edit') }}</button>
                                @if ($t->password)<button class="btn-secondary btn-small" wire:click="resetPassword({{ $t->id }})" wire:confirm="{{ __('admin.confirm_reset') }}">{{ __('admin.reset_password') }}</button>@endif
                                @if ($t->status === \App\Enums\TeacherStatus::Disabled)
                                    <button class="btn-secondary btn-small" wire:click="enable({{ $t->id }})">{{ __('admin.enable') }}</button>
                                @elseif ($t->id !== auth()->id())
                                    <button class="btn-secondary btn-small text-red-700" wire:click="disable({{ $t->id }})" wire:confirm="{{ __('admin.confirm_disable') }}">{{ __('admin.disable') }}</button>
                                @endif
                                @if ($t->status === \App\Enums\TeacherStatus::NotRegistered)
                                    <button class="btn-secondary btn-small text-red-700" wire:click="delete({{ $t->id }})" wire:confirm="{{ __('admin.confirm_delete') }}">{{ __('app.delete') }}</button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $teachers->links() }}
</div>
