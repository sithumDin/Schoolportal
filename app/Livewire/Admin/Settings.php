<?php

namespace App\Livewire\Admin;

use App\Services\AuditLogger;
use App\Services\SchoolSettings;
use Illuminate\Support\Facades\Storage;
use Livewire\WithFileUploads;

class Settings extends AdminComponent
{
    use WithFileUploads;

    public array $form = [];

    public $logo = null;

    public function mount(SchoolSettings $settings): void
    {
        $this->form = array_diff_key($settings->all(), ['logo_path' => 1]);
    }

    public function save(SchoolSettings $settings, AuditLogger $audit): void
    {
        $number = ['required', 'numeric', 'between:0,100'];

        $this->validate([
            'form.school_name_si' => ['required', 'string', 'max:200'],
            'form.school_name_en' => ['required', 'string', 'max:200'],
            'form.school_address' => ['nullable', 'string', 'max:300'],
            'form.pass_mark' => $number,
            'form.grade_a' => $number,
            'form.grade_b' => $number,
            'form.grade_c' => $number,
            'form.grade_s' => $number,
            'form.range1_min' => $number,
            'form.range1_max' => [...$number, 'gte:form.range1_min'],
            'form.range2_min' => $number,
            'form.range2_max' => [...$number, 'gte:form.range2_min'],
            // SVG is refused on purpose: it can carry scripts.
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg', 'max:1024'],
        ], [], ['form.pass_mark' => __('validation.attributes.pass_mark'), 'logo' => __('validation.attributes.logo')]);

        if (! ($this->form['grade_a'] > $this->form['grade_b'] && $this->form['grade_b'] > $this->form['grade_c'] && $this->form['grade_c'] > $this->form['grade_s'])) {
            $this->addError('form.grade_a', __('admin.bands_order'));

            return;
        }

        $before = $settings->all();
        $values = array_diff_key($this->form, ['logo_path' => 1]);

        if ($this->logo) {
            $this->deleteLogo($settings);
            $values['logo_path'] = $this->logo->store('logos', 'local');
            $this->logo = null;
        }

        $settings->set($values);
        $after = $settings->all();
        $changed = array_diff_assoc($after, $before);

        if ($changed) {
            $audit->log('settings.updated', null, array_intersect_key($before, $changed), $changed);
        }

        $this->toast(__('admin.saved'));
    }

    public function removeLogo(SchoolSettings $settings): void
    {
        $this->deleteLogo($settings);
        $settings->set(['logo_path' => '']);
    }

    private function deleteLogo(SchoolSettings $settings): void
    {
        if ($path = $settings->get('logo_path')) {
            Storage::disk('local')->delete($path);
        }
    }

    public function render(SchoolSettings $settings)
    {
        return $this->page('livewire.admin.settings', 'menu.settings', ['logoUrl' => $settings->logoUrl(), 'hasUpload' => $settings->get('logo_path') !== '']);
    }
}
