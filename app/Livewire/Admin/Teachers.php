<?php

namespace App\Livewire\Admin;

use App\Enums\Role;
use App\Enums\TeacherStatus;
use App\Models\Teacher;
use App\Services\AuditLogger;
use App\Support\Nic;
use App\Support\Rules;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

class Teachers extends AdminComponent
{
    use WithPagination;

    #[Url]
    public string $search = '';

    public ?int $editingId = null;

    public bool $showForm = false;

    public array $form = [];

    /** Shown once, in a large dialog, right after a password reset. */
    public ?array $newPassword = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->form = ['name' => '', 'name_with_initials' => '', 'nic' => '', 'teacher_no' => '', 'phone' => '', 'email' => '', 'role' => 'teacher'];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->resetValidation();
        $teacher = Teacher::findOrFail($id);
        $this->editingId = $id;
        $this->form = array_map(fn ($v) => (string) $v, $teacher->only(['name', 'name_with_initials', 'nic', 'teacher_no', 'phone', 'email']))
            + ['role' => $teacher->role->value];
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->form['nic'] = Nic::normalise($this->form['nic'] ?? '');
        $this->form['teacher_no'] = trim($this->form['teacher_no'] ?? '');
        $unique = fn (string $column) => Rule::unique('teachers', $column)->ignore($this->editingId);

        $data = $this->validate([
            'form.name' => ['required', 'string', 'max:150'],
            'form.name_with_initials' => ['nullable', 'string', 'max:150'],
            'form.nic' => ['required', 'regex:'.Nic::PATTERN, $unique('nic')],
            'form.teacher_no' => ['required', 'string', 'max:30', $unique('teacher_no')],
            'form.phone' => ['nullable', Rules::MOBILE],
            'form.email' => ['nullable', 'email', 'max:190', $unique('email')],
            'form.role' => ['required', Rule::enum(Role::class)],
        ], ['form.nic.regex' => __('admin.invalid_nic')], $this->attributeNames())['form'];

        $teacher = $this->editingId ? Teacher::findOrFail($this->editingId) : new Teacher;

        if ($teacher->id === auth()->id() && $data['role'] !== $teacher->role->value) {
            $this->addError('form.role', __('admin.not_self'));

            return;
        }

        $teacher->fill(array_map(fn ($v) => $v === '' ? null : $v, $data))->save();
        $this->showForm = false;
        $this->toast(__('admin.saved'));
    }

    public function approve(int $id, AuditLogger $audit): void
    {
        $teacher = Teacher::where('status', TeacherStatus::Pending->value)->findOrFail($id);
        $teacher->update(['status' => TeacherStatus::Active]);
        $audit->log('account.approved', $teacher);
        $this->toast(__('admin.approved'));
    }

    public function reject(int $id, AuditLogger $audit): void
    {
        $teacher = Teacher::where('status', TeacherStatus::Pending->value)->findOrFail($id);
        $teacher->forceFill(['status' => TeacherStatus::NotRegistered, 'password' => null])->save();
        $audit->log('account.rejected', $teacher);
        $this->toast(__('admin.rejected'));
    }

    public function disable(int $id): void
    {
        $teacher = $this->other($id);
        $teacher?->forceFill(['status' => TeacherStatus::Disabled, 'remember_token' => Str::random(60)])->save();
    }

    public function enable(int $id): void
    {
        $teacher = Teacher::findOrFail($id);
        $teacher->update(['status' => $teacher->password ? TeacherStatus::Active : TeacherStatus::NotRegistered]);
    }

    public function resetPassword(int $id, AuditLogger $audit): void
    {
        $teacher = $this->other($id);

        if (! $teacher || ! $teacher->password) {
            return;
        }

        // Digits only: easy to read out and to type on a phone. It works once, because the
        // teacher must choose their own at the next login, and login attempts are limited.
        $temporary = (string) random_int(10_000_000, 99_999_999);
        $teacher->forceFill(['password' => $temporary, 'must_change_password' => true, 'remember_token' => Str::random(60)])->save();
        $audit->log('password.reset', $teacher);
        $this->newPassword = ['name' => $teacher->displayName(), 'teacher_no' => $teacher->teacher_no, 'password' => $temporary];
    }

    public function closeNewPassword(): void
    {
        $this->newPassword = null;
    }

    public function delete(int $id): void
    {
        $teacher = Teacher::where('status', TeacherStatus::NotRegistered->value)->findOrFail($id);

        if ($teacher->assignments()->exists() || $teacher->classesInCharge()->exists()) {
            $this->toast(__('admin.cannot_delete'));

            return;
        }

        $teacher->delete();
        $this->toast(__('admin.deleted'));
    }

    /** The teacher, unless it is the admin's own account. */
    private function other(int $id): ?Teacher
    {
        if ($id === auth()->id()) {
            $this->toast(__('admin.not_self'));

            return null;
        }

        return Teacher::findOrFail($id);
    }

    private function attributeNames(): array
    {
        return collect(['name', 'name_with_initials', 'nic', 'teacher_no', 'phone', 'email', 'role'])
            ->mapWithKeys(fn ($f) => ["form.$f" => __("validation.attributes.$f")])->all();
    }

    public function render()
    {
        $term = trim($this->search);

        return $this->page('livewire.admin.teachers', 'menu.teachers', [
            'pending' => Teacher::where('status', TeacherStatus::Pending->value)->orderBy('updated_at')->get(),
            'teachers' => Teacher::query()
                ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                    ->where('name', 'like', "%$term%")->orWhere('name_with_initials', 'like', "%$term%")
                    ->orWhere('nic', 'like', "%$term%")->orWhere('teacher_no', 'like', "%$term%")))
                ->orderBy('name')->paginate(25),
        ]);
    }
}
