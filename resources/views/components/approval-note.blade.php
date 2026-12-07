@props(['sheet'])
@if ($sheet['unapproved'])
    <p class="mb-2 border border-amber-500 p-1 text-center text-sm font-semibold">{{ __('reports.unapproved', ['count' => $sheet['unapproved']]) }}</p>
@endif
