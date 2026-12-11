@props(['model', 'label', 'live' => false])
<div>
    <label class="label" for="{{ $model }}">{{ $label }}</label>
    <select class="input" id="{{ $model }}" @if ($live) wire:model.live="{{ $model }}" @else wire:model="{{ $model }}" @endif {{ $attributes }}>
        {{ $slot }}
    </select>
    @error($model)<p class="error" role="alert">{{ $message }}</p>@enderror
</div>
