<?php

namespace App\Livewire\Admin;

use App\Enums\SubjectType;
use App\Models\Grade;
use App\Models\Mark;
use App\Models\Subject;
use App\Services\AuditLogger;
use Illuminate\Validation\Rule;

class Subjects extends AdminComponent
{
    public ?int $editingId = null;

    public bool $showForm = false;

    public array $form = [];

    public function create(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->form = ['code' => '', 'name_si' => '', 'name_en' => '', 'type' => 'core', 'basket_group' => '', 'display_order' => (string) (Subject::max('display_order') + 10), 'grades' => []];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->resetValidation();
        $subject = Subject::with('grades')->findOrFail($id);
        $this->editingId = $id;
        $this->form = [
            'code' => $subject->code, 'name_si' => $subject->name_si, 'name_en' => $subject->name_en,
            'type' => $subject->type->value, 'basket_group' => (string) $subject->basket_group,
            'display_order' => (string) $subject->display_order,
            'grades' => $subject->grades->pluck('id')->map(fn ($g) => (string) $g)->all(),
        ];
        $this->showForm = true;
    }

    public function save(AuditLogger $audit): void
    {
        $this->form['code'] = strtoupper(trim($this->form['code'] ?? ''));

        $this->validate([
            'form.code' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('subjects', 'code')->ignore($this->editingId)],
            'form.name_si' => ['required', 'string', 'max:150'],
            'form.name_en' => ['required', 'string', 'max:150'],
            'form.type' => ['required', Rule::enum(SubjectType::class)],
            'form.basket_group' => ['required_if:form.type,basket', 'nullable', 'integer', 'between:1,3'],
            'form.display_order' => ['required', 'integer', 'min:0', 'max:60000'],
            'form.grades' => ['required', 'array', 'min:1'],
            'form.grades.*' => ['exists:grades,id'],
        ], ['form.basket_group.required_if' => __('validation.required', ['attribute' => __('validation.attributes.basket_group')])],
            collect(['code', 'name_si', 'name_en', 'type', 'basket_group'])->mapWithKeys(fn ($f) => ["form.$f" => __("validation.attributes.$f")])->all()
            + ['form.grades' => __('admin.grades')]);

        $subject = $this->editingId ? Subject::findOrFail($this->editingId) : new Subject;
        $subject->fill([
            'code' => $this->form['code'],
            'name_si' => $this->form['name_si'],
            'name_en' => $this->form['name_en'],
            'type' => $this->form['type'],
            'basket_group' => $this->form['type'] === 'basket' ? (int) $this->form['basket_group'] : null,
            'display_order' => (int) $this->form['display_order'],
        ])->save();
        $subject->grades()->sync($this->form['grades']);

        $audit->log('subject.saved', $subject, null, ['code' => $subject->code, 'type' => $subject->type->value]);
        $this->showForm = false;
        $this->toast(__('admin.saved'));
    }

    public function delete(int $id, AuditLogger $audit): void
    {
        $subject = Subject::findOrFail($id);

        if (Mark::where('subject_id', $id)->exists()) {
            $this->toast(__('admin.cannot_delete'));

            return;
        }

        $audit->log('subject.deleted', $subject, ['code' => $subject->code]);
        $subject->delete();
        $this->toast(__('admin.deleted'));
    }

    public function render()
    {
        return $this->page('livewire.admin.subjects', 'menu.subjects', [
            'subjects' => Subject::ordered()->with('grades')->get(),
            'grades' => Grade::orderBy('number')->get(),
            'types' => SubjectType::cases(),
        ]);
    }
}
