<?php

namespace App\Livewire\Admin;

use Livewire\Component;

/** Base class: every admin component re-checks the role on every request. */
abstract class AdminComponent extends Component
{
    public function boot(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    protected function toast(string $message): void
    {
        $this->dispatch('toast', message: $message);
    }

    protected function page(string $view, string $titleKey, array $data = [])
    {
        return view($view, $data)->layoutData(['title' => __($titleKey), 'back' => route('dashboard')]);
    }
}
