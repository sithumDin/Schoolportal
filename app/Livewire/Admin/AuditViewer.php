<?php

namespace App\Livewire\Admin;

use App\Models\AuditLog;
use App\Models\Teacher;
use App\Services\ActivityFeed;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

class AuditViewer extends AdminComponent
{
    use WithPagination;

    #[Url]
    public string $teacherId = '';

    #[Url]
    public string $group = '';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $date = fn (string $v) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) === 1;

        $logs = AuditLog::with('teacher')
            ->when($this->teacherId !== '', fn ($q) => $q->where('teacher_id', (int) $this->teacherId))
            ->when($this->group !== '', fn ($q) => ActivityFeed::filter($q, $this->group))
            ->when($date($this->from), fn ($q) => $q->where('created_at', '>=', $this->from.' 00:00:00'))
            ->when($date($this->to), fn ($q) => $q->where('created_at', '<=', $this->to.' 23:59:59'))
            ->orderByDesc('id')->paginate(30);

        return $this->page('livewire.admin.audit', 'menu.audit', [
            'logs' => $logs,
            'items' => app(ActivityFeed::class)->describe($logs->getCollection()),
            'teachers' => Teacher::orderBy('name')->get(['id', 'name', 'name_with_initials']),
        ]);
    }
}
