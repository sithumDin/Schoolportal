<div x-data="{ message: @js(session('status')), timer: null, show(m) { this.message = m; clearTimeout(this.timer); this.timer = setTimeout(() => this.message = null, 4000) } }"
     x-init="message && show(message)"
     x-on:toast.window="show($event.detail.message ?? $event.detail[0]?.message ?? $event.detail)"
     class="no-print pointer-events-none fixed inset-x-0 top-1 z-50 flex justify-center px-4 lg:top-auto lg:bottom-6" role="status" aria-live="polite">
    <div x-show="message" x-cloak x-transition x-text="message" class="rounded-lg bg-green-800 px-5 py-3 font-semibold text-white shadow-lg"></div>
</div>
