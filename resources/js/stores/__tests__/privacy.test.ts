import { describe, test, expect, beforeEach } from 'vitest';
import { setActivePinia, createPinia } from 'pinia';
import { usePrivacyStore } from '@/stores/privacy';

describe('privacy store', () => {
    beforeEach(() => {
        setActivePinia(createPinia());
        localStorage.clear();
    });

    test('privacy shield persists after page reload', () => {
        const store = usePrivacyStore();

        expect(store.isLocked).toBe(true);

        store.toggle({ id: 1, name: 'Admin', email: 'a@b.com', avatar: null, role: 'admin', operational_roles: [], active_operational_role: null });
        expect(store.isLocked).toBe(false);
        expect(localStorage.getItem('civis-privacy-locked')).toBe('false');

        const pinia2 = createPinia();
        setActivePinia(pinia2);
        const store2 = usePrivacyStore();
        expect(store2.isLocked).toBe(false);
    });

    test('viewer role cannot toggle privacy shield', () => {
        const store = usePrivacyStore();

        expect(store.isLocked).toBe(true);

        const result = store.toggle({ id: 2, name: 'Viewer', email: 'v@b.com', avatar: null, role: 'viewer', operational_roles: [], active_operational_role: null });
        expect(result).toBe(false);
        expect(store.isLocked).toBe(true);
    });

    test('admin role can toggle privacy shield', () => {
        const store = usePrivacyStore();

        expect(store.isLocked).toBe(true);

        const result = store.toggle({ id: 1, name: 'Admin', email: 'a@b.com', avatar: null, role: 'admin', operational_roles: [], active_operational_role: null });
        expect(result).toBe(true);
        expect(store.isLocked).toBe(false);
    });

    test('staff role can toggle privacy shield', () => {
        const store = usePrivacyStore();

        const result = store.toggle({ id: 3, name: 'Staff', email: 's@b.com', avatar: null, role: 'staff', operational_roles: [], active_operational_role: null });
        expect(result).toBe(true);
        expect(store.isLocked).toBe(false);
    });
});
