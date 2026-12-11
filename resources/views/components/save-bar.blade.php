@props(['cancel' => null])
<div class="mt-4 flex flex-wrap gap-2">
    <button type="submit" class="btn-primary" wire:loading.attr="disabled">{{ __('app.save') }}</button>
    @if ($cancel)<button type="button" class="btn-secondary" wire:click="{{ $cancel }}">{{ __('app.cancel') }}</button>@endif
    <span wire:loading class="self-center text-slate-600">{{ __('app.loading') }}</span>
</div>
