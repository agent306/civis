import { defineStore } from 'pinia';
import { ref } from 'vue';
import type { User } from '@/types';

export const usePrivacyStore = defineStore('privacy', () => {
    const stored = localStorage.getItem('civis-privacy-locked');
    const isLocked = ref<boolean>(stored !== null ? stored === 'true' : true);

    function toggle(user: User | null): boolean {
        if (user?.role === 'viewer') {
            return false;
        }

        isLocked.value = !isLocked.value;
        localStorage.setItem('civis-privacy-locked', String(isLocked.value));
        return true;
    }

    function lock(): void {
        isLocked.value = true;
        localStorage.setItem('civis-privacy-locked', 'true');
    }

    return { isLocked, toggle, lock };
});
