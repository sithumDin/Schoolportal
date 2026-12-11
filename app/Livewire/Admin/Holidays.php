<?php

namespace App\Livewire\Admin;

use App\Models\Holiday;
use Livewire\WithPagination;

class Holidays extends AdminComponent
{
    use WithPagination;

    public array $form = ['date' => '', 'name' => '', 'type' => 'holiday'];

    public function add(): void
    {
        $data = $this->validate([
            'form.date' => ['required', 'date_format:Y-m-d'],
            'form.name' => ['required', 'string', 'max:150'],
            'form.type' => ['required', 'in:holiday,working'],
        ], [], ['form.date' => __('validation.attributes.date'), 'form.name' => __('validation.attributes.name')])['form'];

        $holiday = Holiday::whereDate('date', $data['date'])->first() ?? new Holiday;
        $holiday->fill($data)->save();
        $this->reset('form');
        $this->toast(__('admin.saved'));
    }

    public function delete(int $id): void
    {
        Holiday::findOrFail($id)->delete();
        $this->toast(__('admin.deleted'));
    }

    public function render()
    {
        return $this->page('livewire.admin.holidays', 'menu.holidays', [
            'holidays' => Holiday::orderByDesc('date')->paginate(30),
        ]);
    }
}
