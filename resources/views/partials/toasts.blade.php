<div x-data="{
        items: [],
        add(detail) {
            const id = Date.now() + Math.random();
            this.items.push({ id, message: detail.message ?? '', type: detail.type ?? 'success' });
            setTimeout(() => this.remove(id), 4500);
        },
        remove(id) { this.items = this.items.filter(i => i.id !== id); },
    }"
     x-on:toast.window="add($event.detail)"
     class="pointer-events-none fixed inset-x-0 top-3 z-50 flex flex-col items-center gap-2 px-3"
     aria-live="polite">
    <template x-for="t in items" :key="t.id">
        <div x-transition.opacity
             class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-xl px-4 py-3 text-sm font-medium shadow-lg ring-1"
             :class="{
                'bg-emerald-50 text-emerald-800 ring-emerald-200': t.type === 'success',
                'bg-red-50 text-red-800 ring-red-200': t.type === 'error',
                'bg-amber-50 text-amber-800 ring-amber-200': t.type === 'warning',
             }"
             role="status">
            <span class="flex-1" x-text="t.message"></span>
            <button type="button" class="opacity-60 hover:opacity-100" x-on:click="remove(t.id)" aria-label="{{ __('app.actions.close') }}">&times;</button>
        </div>
    </template>
</div>
