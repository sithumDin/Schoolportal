<form wire:submit="save" class="space-y-4">
    <section class="card grid gap-3 md:grid-cols-2">
        <x-input model="form.school_name_si" :label="__('admin.school_name_si')" />
        <x-input model="form.school_name_en" :label="__('admin.school_name_en')" />
        <x-input model="form.school_address" :label="__('admin.school_address')" />
        <div>
            <label class="label" for="logo">{{ __('admin.logo') }}</label>
            <input id="logo" type="file" class="input" wire:model="logo" accept="image/png,image/jpeg">
            @error('logo')<p class="error">{{ $message }}</p>@enderror
            @if ($logoUrl)
                <div class="mt-2 flex items-center gap-3"><img src="{{ $logoUrl }}" alt="" class="size-16 object-contain">@if ($hasUpload)<button type="button" class="btn-secondary" wire:click="removeLogo">{{ __('admin.remove_logo') }}</button>@endif</div>
            @endif
        </div>
    </section>
    <section class="card">
        <h2 class="mb-2">{{ __('admin.grade_bands') }}</h2>
        <div class="grid grid-cols-2 gap-3 md:grid-cols-5">
            @foreach (['a', 'b', 'c', 's'] as $g)<x-input model="form.grade_{{ $g }}" type="number" :label="strtoupper($g)" />@endforeach
            <x-input model="form.pass_mark" type="number" :label="__('admin.pass_mark')" />
        </div>
    </section>
    <section class="card">
        <h2 class="mb-2">{{ __('admin.ranges') }}</h2>
        @foreach ([1, 2] as $n)
            <div class="mb-2 grid grid-cols-2 gap-3">
                <x-input model="form.range{{ $n }}_min" type="number" :label="__('admin.report_n', ['n' => $n]).' — '.__('admin.min')" />
                <x-input model="form.range{{ $n }}_max" type="number" :label="__('admin.report_n', ['n' => $n]).' — '.__('admin.max')" />
            </div>
        @endforeach
    </section>
    <x-save-bar />
</form>
