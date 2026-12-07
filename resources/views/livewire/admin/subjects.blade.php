<div class="space-y-4">
    @if ($showForm)
        <form wire:submit="save" class="card">
            <div class="grid gap-3 md:grid-cols-3">
                <x-input model="form.code" :label="__('admin.code')" />
                <x-input model="form.name_si" :label="__('admin.name_si')" />
                <x-input model="form.name_en" :label="__('admin.name_en')" />
                <x-select model="form.type" :label="__('admin.type')" live>
                    @foreach ($types as $type)<option value="{{ $type->value }}">{{ $type->label() }}</option>@endforeach
                </x-select>
                @if ($form['type'] === 'basket')
                    <x-select model="form.basket_group" :label="__('admin.basket_group')">
                        <option value="">{{ __('app.select') }}</option><option value="1">1</option><option value="2">2</option><option value="3">3</option>
                    </x-select>
                @endif
                <x-input model="form.display_order" type="number" :label="__('admin.order')" />
            </div>
            <fieldset class="mt-3">
                <legend class="label">{{ __('admin.grades') }}</legend>
                <div class="flex flex-wrap gap-x-4">
                    @foreach ($grades as $g)
                        <label class="flex min-h-11 items-center gap-2"><input type="checkbox" class="check" value="{{ $g->id }}" wire:model="form.grades">{{ $g->number }}</label>
                    @endforeach
                </div>
                @error('form.grades')<p class="error">{{ $message }}</p>@enderror
            </fieldset>
            <x-save-bar cancel="$set('showForm', false)" />
        </form>
    @else
        <button class="btn-primary" wire:click="create">{{ __('app.add') }}</button>
    @endif

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th class="sticky-col">{{ __('app.subject') }}</th><th>{{ __('admin.code') }}</th><th>{{ __('admin.type') }}</th><th>{{ __('admin.grades') }}</th><th>{{ __('app.actions') }}</th></tr></thead>
            <tbody>
                @foreach ($subjects as $subject)
                    <tr wire:key="s{{ $subject->id }}">
                        <td class="sticky-col">{{ $subject->displayName() }}</td>
                        <td>{{ $subject->code }}</td>
                        <td>{{ $subject->type->label() }} {{ $subject->basket_group }}</td>
                        <td>{{ $subject->grades->pluck('number')->sort()->implode(', ') }}</td>
                        <td><div class="flex gap-1 whitespace-nowrap">
                            <button class="btn-secondary" wire:click="edit({{ $subject->id }})">{{ __('app.edit') }}</button>
                            <button class="btn-secondary text-red-700" wire:click="delete({{ $subject->id }})" wire:confirm="{{ __('admin.confirm_delete') }}">{{ __('app.delete') }}</button>
                        </div></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
