// Livewire ships Alpine; we start both here so our components are registered first.
import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import markEntry from './mark-entry';
import attendance from './attendance';

Alpine.data('markEntry', markEntry);
Alpine.data('attendance', attendance);

// Stop double submits on ordinary forms.
document.addEventListener('submit', (event) => {
    const form = event.target;

    if (form.hasAttribute('wire:submit') || event.defaultPrevented) {
        return;
    }

    setTimeout(() => form.querySelectorAll('button:not([type="button"])').forEach((b) => (b.disabled = true)));
});

if ('serviceWorker' in navigator && window.isSecureContext) {
    navigator.serviceWorker.register('/sw.js');
}

Livewire.start();
