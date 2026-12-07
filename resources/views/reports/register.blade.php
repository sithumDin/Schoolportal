<x-layouts::app :title="$title" :crumbs="[$class->display_name]" :back="route('reports.index', ['class' => $class->id])">
    <style>@page { size: A4 landscape; margin: 8mm; }</style>
    <x-report-toolbar :$years :$year :$classes :$class :$term />
    <div class="sheet">
        <table class="report">
            <thead>
                <tr><th class="plain" colspan="9"><x-report-head :$title :$class /></th></tr>
                <tr>
                    <th>{{ __('app.admission_no') }}</th><th>{{ __('app.name') }}</th><th>{{ __('students.gender') }}</th><th>{{ __('students.dob') }}</th>
                    <th>{{ __('students.address') }}</th><th>{{ __('students.phone') }}</th><th>{{ __('students.guardian') }}</th><th>{{ __('students.religion') }}</th><th>{{ __('reports.subjects') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($students as $s)
                    <tr>
                        <td class="num">{{ $s->admission_no }}</td>
                        <td>{{ $s->name_with_initials }}</td>
                        <td>{{ __($s->gender === 'M' ? 'students.male' : 'students.female') }}</td>
                        <td class="num">{{ $s->date_of_birth?->format('Y-m-d') }}</td>
                        <td>{{ $s->address }}</td>
                        <td class="num">{{ $s->phone }}</td>
                        <td>{{ $s->guardian_name }}</td>
                        <td>{{ $s->religion ? __('students.religions.'.$s->religion) : '' }}</td>
                        <td>{{ $choices[$s->id] ?? '' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9">{{ __('reports.no_data') }}</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr><td colspan="9">{{ __('app.boys') }}: {{ $boys }} · {{ __('app.girls') }}: {{ $girls }} · {{ __('app.total') }}: {{ $students->count() }}</td></tr>
            </tfoot>
        </table>
        <x-signatures :roles="['class_teacher', 'principal']" />
    </div>
</x-layouts::app>
