@props(['name', 'label', 'type' => 'text', 'value' => '', 'hint' => null])
<div class="mb-4">
    <label class="label" for="{{ $name }}">{{ $label }}</label>
    <div class="relative" @if ($type === 'password') x-data="{ show: false }" @endif>
        <input class="input @if ($type === 'password') pr-12 @endif" id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
            @if ($type !== 'password') value="{{ old($name, $value) }}" @else x-bind:type="show ? 'text' : 'password'" @endif
            @error($name) aria-invalid="true" @enderror {{ $attributes }}>
        @if ($type === 'password')
            <button type="button" class="absolute inset-y-0 right-0 flex w-11 cursor-pointer items-center justify-center rounded-xl text-slate-500" x-on:click="show = ! show"
                :aria-pressed="show" :class="show && '!text-primary'" aria-label="{{ __('app.show_password') }}"><x-icon name="eye" class="size-5" /></button>
        @endif
    </div>
    @if ($hint)<p class="hint">{{ $hint }}</p>@endif
    @error($name)<p class="error" role="alert">{{ $message }}</p>@enderror
</div>
