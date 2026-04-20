import { defineStore } from 'pinia';
import { ref, watch } from 'vue';

export type ThemeMode = 'light' | 'dark' | 'system';

export const useThemeStore = defineStore('theme', () => {
    const stored = localStorage.getItem('civis-theme') as ThemeMode | null;
    const mode = ref<ThemeMode>(stored ?? 'system');

    function applyTheme(m: ThemeMode): void {
        const root = document.documentElement;
        if (m === 'system') {
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            root.classList.toggle('dark', prefersDark);
        } else {
            root.classList.toggle('dark', m === 'dark');
        }
    }

    function setMode(m: ThemeMode): void {
        mode.value = m;
        localStorage.setItem('civis-theme', m);
        applyTheme(m);
    }

    function cycle(): void {
        const order: ThemeMode[] = ['system', 'light', 'dark'];
        const idx = order.indexOf(mode.value);
        setMode(order[(idx + 1) % order.length]);
    }

    // Apply on init
    applyTheme(mode.value);

    // Listen for system preference changes
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
        if (mode.value === 'system') {
            applyTheme('system');
        }
    });

    return { mode, setMode, cycle };
});
