<?php

namespace App\Livewire\Admin;

use App\Services\AuditLogger;
use App\Services\ImportService;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use Livewire\WithFileUploads;
use RuntimeException;

class Import extends AdminComponent
{
    use WithFileUploads;

    public string $type = 'students';

    public $file = null;

    #[Locked]
    public ?string $path = null;

    #[Locked]
    public ?string $checkedType = null;

    public ?string $result = null;

    public function updatedType(): void
    {
        $this->discard();
    }

    public function updatedFile(): void
    {
        $this->discard(keepUpload: true);
    }

    public function check(): void
    {
        $this->validate([
            'type' => ['required', 'in:teachers,students,assignments'],
            'file' => ['required', 'file', 'extensions:xlsx,xls,csv', 'max:5120'],
        ], [], ['file' => __('validation.attributes.file')]);

        $extension = strtolower($this->file->getClientOriginalExtension());
        $this->path = $this->file->storeAs('imports', bin2hex(random_bytes(12)).'.'.$extension, 'local');
        $this->checkedType = $this->type;
        $this->result = null;
        $this->file = null;
    }

    public function confirm(ImportService $imports, AuditLogger $audit): void
    {
        if (! $this->path) {
            return;
        }

        set_time_limit(300);

        try {
            $counts = $imports->import($this->checkedType, Storage::disk('local')->path($this->path));
        } catch (RuntimeException $e) {
            $this->addError('file', $e->getMessage());

            return;
        }

        $audit->log('import.'.$this->checkedType, null, null, $counts);
        $this->discard();
        $this->result = __('import.done', $counts);
    }

    public function discard(bool $keepUpload = false): void
    {
        if ($this->path) {
            Storage::disk('local')->delete($this->path);
        }

        $this->reset($keepUpload ? ['path', 'checkedType', 'result'] : ['path', 'checkedType', 'result', 'file']);
        $this->resetValidation();
    }

    public function render(ImportService $imports)
    {
        return $this->page('livewire.admin.import', 'menu.import', [
            'preview' => $this->path ? $imports->preview($this->checkedType, Storage::disk('local')->path($this->path)) : null,
        ]);
    }
}
