<div
    x-data="{
        toasts: [],
        add(detail) {
            const payload = Array.isArray(detail) ? detail[0] : detail;
            const id = Date.now() + Math.random();
            this.toasts.push({
                id,
                message: payload?.message ?? '',
                type: payload?.type ?? 'success',
            });
            setTimeout(() => this.remove(id), 3500);
        },
        remove(id) {
            this.toasts = this.toasts.filter(t => t.id !== id);
        }
    }"
    x-on:toast.window="add($event.detail)"
    class="fixed bottom-5 right-5 z-50 flex flex-col gap-2.5 max-w-sm w-full pointer-events-none"
    aria-live="polite"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-2 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-2 scale-95"
            class="pointer-events-auto flex items-center justify-between gap-3 rounded-2xl px-4 py-3 text-xs font-medium bg-white dark:bg-[#111214] border border-[#E5E7EB] dark:border-[#1E2024] text-[#222527] dark:text-[#F5F6F8] shadow-[0_14px_34px_rgba(0,0,0,0.16)] dark:shadow-[0_14px_34px_rgba(0,0,0,0.6)]"
            role="status"
        >
            <div class="flex items-center gap-2.5 min-w-0">
                <span
                    class="w-2 h-2 rounded-full shrink-0"
                    :class="toast.type === 'error' ? 'bg-[#FF7162]' : 'bg-[#FFE171]'"
                ></span>
                <span class="truncate" x-text="toast.message"></span>
            </div>
            <button
                type="button"
                x-on:click="remove(toast.id)"
                aria-label="Fechar aviso"
                class="text-[#9CA3AF] hover:text-[#222527] dark:hover:text-white shrink-0 cursor-pointer"
            >
                <x-ui.icon name="x" class="w-3.5 h-3.5" />
            </button>
        </div>
    </template>
</div>
