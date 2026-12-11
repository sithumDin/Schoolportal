@props(['title', 'class', 'term' => null, 'extra' => null])
@php $school = app(\App\Services\SchoolSettings::class); @endphp
<div class="report-head">
    <div style="display:flex;justify-content:center;align-items:center;gap:0.75rem">
        @if ($school->logoUrl())<img src="{{ $school->logoUrl() }}" alt="" style="height:3rem">@endif
        <div>
            <div class="school">{{ $school->schoolName() }}</div>
            @if ($school->get('school_address'))<div>{{ $school->get('school_address') }}</div>@endif
        </div>
    </div>
    <div style="font-weight:700">{{ $title }}</div>
    <div class="report-meta">
        <span>{{ __('app.class') }}: <b>{{ $class->display_name }}</b></span>
        @if ($term)<span>{{ __('app.term') }}: <b>{{ $term->displayName() }}</b></span>@endif
        @if ($extra)<span><b>{{ $extra }}</b></span>@endif
        <span>{{ __('app.year') }}: <b>{{ $class->academicYear->name }}</b></span>
        <span>{{ __('app.class_teacher') }}: <b>{{ $class->classTeacher?->displayName() ?? '—' }}</b></span>
        <span>{{ __('reports.generated') }}: {{ today()->format('Y-m-d') }}</span>
    </div>
</div>
