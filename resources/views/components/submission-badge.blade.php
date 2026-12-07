@props(['submission' => null])
@if (! $submission)
    <span class="badge-grey shrink-0">{{ __('marks.not_started') }}</span>
@elseif ($submission->isPending())
    <span class="badge-amber shrink-0">⏳ {{ __('marks.pending_short') }}</span>
@elseif (! $submission->isSubmitted())
    <span class="badge-amber shrink-0">{{ __('marks.draft') }}</span>
@else
    <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-green-100 font-bold text-green-800" title="{{ __('attendance.legend_done') }}"><span aria-hidden="true">✓</span><span class="sr-only">{{ __('attendance.legend_done') }}</span></span>
@endif
