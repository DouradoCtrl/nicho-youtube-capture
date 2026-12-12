<button
    type="button"
    x-data="{
        dark: document.documentElement.classList.contains('dark'),
        toggle() {
            this.dark = !this.dark;
            document.documentElement.classList.toggle('dark', this.dark);
            localStorage.setItem('nicho-theme', this.dark ? 'dark' : 'light');
        }
    }"
    x-on:click="toggle()"
    aria-label="Alternar tema"
    title="Alternar tema claro/escuro"
    class="w-9 h-9 rounded-full bg-white/95 dark:bg-[#111214] border border-white dark:border-[#1E2024] shadow-[0_4px_14px_rgba(34,37,39,0.06)] flex items-center justify-center text-[#222527] dark:text-[#FFE171] hover:bg-[#FFE171] dark:hover:bg-[#181A1D] transition-colors cursor-pointer"
>
    <svg x-show="!dark" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79Z" />
    </svg>
    <svg x-show="dark" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
        <circle cx="12" cy="12" r="4" />
        <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32 1.41-1.41" />
    </svg>
</button>
