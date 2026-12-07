@props(['model', 'label', 'type' => 'text', 'hint' => null])
<div>
    <label class="label" for="{{ $model }}">{{ $label }}</label>
    <input class="input" id="{{ $model }}" type="{{ $type }}" wire:model="{{ $model }}" {{ $attributes }}>
    @if ($hint)<p class="hint">{{ $hint }}</p>@endif
    @error($model)<p class="error" role="alert">{{ $message }}</p>@enderror
</div>
