<?php

namespace App\Livewire\Admin;

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Term;
use App\Services\AuditLogger;
use App\Services\PromotionService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class Years extends AdminComponent
{
    public array $newYear = ['name' => '', 'start_date' => '', 'end_date' => ''];

    public ?int $editingYearId = null;

    public array $yearForm = [];

    public array $termForm = [];

    public ?int $fromYearId = null;

    public ?int $toYearId = null;

    public array $mapping = [];

    public function addYear(): void
    {
        $data = $this->validate([
            'newYear.name' => ['required', 'string', 'max:20', 'unique:academic_years,name'],
            'newYear.start_date' => ['required', 'date'],
            'newYear.end_date' => ['required', 'date', 'after:newYear.start_date'],
        ], [], $this->names('newYear'))['newYear'];

        DB::transaction(function () use ($data) {
            $year = AcademicYear::create($data + ['is_current' => ! AcademicYear::current()]);

            // Three equal terms to start with; the admin adjusts the dates.
            $start = Carbon::parse($data['start_date']);
            $third = intdiv((int) $start->diffInDays(Carbon::parse($data['end_date'])), 3);

            foreach ([1, 2, 3] as $n) {
                $year->terms()->create([
                    'number' => $n,
                    'name_si' => "{$n} වන වාරය",
                    'name_en' => "Term {$n}",
                    'start_date' => $start->copy()->addDays(($n - 1) * $third),
                    'end_date' => $n === 3 ? $data['end_date'] : $start->copy()->addDays($n * $third - 1),
                    'is_open_for_marks' => true,
                ]);
            }
        });

        $this->reset('newYear');
        $this->toast(__('admin.saved'));
    }

    public function setCurrent(int $id, AuditLogger $audit): void
    {
        $year = AcademicYear::findOrFail($id);

        DB::transaction(function () use ($year) {
            AcademicYear::where('id', '!=', $year->id)->update(['is_current' => false]);
            $year->update(['is_current' => true]);
        });

        $audit->log('year.current', $year, null, ['name' => $year->name]);
        $this->toast(__('admin.saved'));
    }

    public function edit(int $id): void
    {
        $this->resetValidation();
        $year = AcademicYear::with('terms')->findOrFail($id);
        $this->editingYearId = $id;
        $this->yearForm = ['start_date' => $year->start_date->toDateString(), 'end_date' => $year->end_date->toDateString()];
        $this->termForm = $year->terms->mapWithKeys(fn (Term $t) => [$t->id => [
            'name_si' => $t->name_si, 'name_en' => $t->name_en,
            'start_date' => $t->start_date->toDateString(), 'end_date' => $t->end_date->toDateString(),
        ]])->all();
    }

    public function saveDates(): void
    {
        $year = AcademicYear::with('terms')->findOrFail($this->editingYearId);

        $this->validate([
            'yearForm.start_date' => ['required', 'date'],
            'yearForm.end_date' => ['required', 'date', 'after:yearForm.start_date'],
            'termForm.*.name_si' => ['required', 'string', 'max:100'],
            'termForm.*.name_en' => ['required', 'string', 'max:100'],
            'termForm.*.start_date' => ['required', 'date', 'after_or_equal:yearForm.start_date'],
            'termForm.*.end_date' => ['required', 'date', 'after:termForm.*.start_date', 'before_or_equal:yearForm.end_date'],
        ], [], $this->names('yearForm') + $this->names('termForm.*'));

        DB::transaction(function () use ($year) {
            $year->update($this->yearForm);

            foreach ($year->terms as $term) {
                $term->update(array_intersect_key($this->termForm[$term->id] ?? [], array_flip(['name_si', 'name_en', 'start_date', 'end_date'])));
            }
        });

        $this->editingYearId = null;
        $this->toast(__('admin.saved'));
    }

    public function toggleTerm(int $id, AuditLogger $audit): void
    {
        $term = Term::findOrFail($id);
        $term->update(['is_open_for_marks' => ! $term->is_open_for_marks]);
        $audit->log($term->is_open_for_marks ? 'term.opened' : 'term.locked', $term, null, ['term' => $term->name_en]);
    }

    public function updatedFromYearId(): void
    {
        $this->prepareMapping();
    }

    public function updatedToYearId(): void
    {
        $this->prepareMapping();
    }

    private function prepareMapping(): void
    {
        $this->mapping = [];

        if (! $this->fromYearId || ! $this->toYearId) {
            return;
        }

        foreach (SchoolClass::where('academic_year_id', $this->fromYearId)->with('grade')->get() as $class) {
            $this->mapping[$class->id] = in_array($class->grade->number, [11, 13], true) ? '' : 'create';
        }
    }

    public function promote(PromotionService $promotion, AuditLogger $audit): void
    {
        $from = AcademicYear::findOrFail($this->fromYearId);
        $to = AcademicYear::findOrFail($this->toYearId);
        abort_unless($to->start_date->gt($from->start_date), 422);

        $count = $promotion->promote($from, $to, $this->mapping);
        $audit->log('students.promoted', $to, null, ['from' => $from->name, 'to' => $to->name, 'count' => $count]);

        $this->reset('fromYearId', 'toYearId', 'mapping');
        $this->toast(__('admin.promoted', ['count' => $count]));
    }

    private function names(string $prefix): array
    {
        return collect(['name', 'start_date', 'end_date', 'name_si', 'name_en'])
            ->mapWithKeys(fn ($f) => ["$prefix.$f" => __("validation.attributes.$f")])->all();
    }

    public function render()
    {
        $years = AcademicYear::with('terms')->orderByDesc('start_date')->get();
        $from = $years->firstWhere('id', $this->fromYearId);

        return $this->page('livewire.admin.years', 'menu.years', [
            'years' => $years,
            'laterYears' => $from ? $years->filter(fn ($y) => $y->start_date->gt($from->start_date)) : collect(),
            'oldClasses' => $this->mapping ? SchoolClass::where('academic_year_id', $this->fromYearId)->ordered()->with('grade')->get() : collect(),
            'newClasses' => $this->toYearId ? SchoolClass::where('academic_year_id', $this->toYearId)->ordered()->with('grade')->get() : collect(),
        ]);
    }
}
