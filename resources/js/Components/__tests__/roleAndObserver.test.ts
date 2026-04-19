import { describe, test, expect, beforeEach, vi } from 'vitest';
import { setActivePinia, createPinia } from 'pinia';
import { usePrivacyStore } from '@/stores/privacy';
import { maskName, maskID, maskPhone } from '@/utils/masker';
import type { User, OperationalRole } from '@/types';
import { OPERATIONAL_ROLE_LABELS } from '@/types';

describe('role system types and labels', () => {
    test('all operational roles have labels', () => {
        const roles: OperationalRole[] = ['door_to_door', 'call_center', 'voting_day_observer'];

        roles.forEach(role => {
            expect(OPERATIONAL_ROLE_LABELS[role]).toBeDefined();
            expect(OPERATIONAL_ROLE_LABELS[role].length).toBeGreaterThan(0);
        });
    });

    test('operational role labels are correct', () => {
        expect(OPERATIONAL_ROLE_LABELS.door_to_door).toBe('Door to Door');
        expect(OPERATIONAL_ROLE_LABELS.call_center).toBe('Call Center');
        expect(OPERATIONAL_ROLE_LABELS.voting_day_observer).toBe('Voting Day Observer');
    });

    test('user with operational roles has correct type shape', () => {
        const user: User = {
            id: 1,
            name: 'Test Agent',
            email: 'agent@test.com',
            avatar: null,
            role: 'staff',
            operational_roles: ['door_to_door', 'call_center'],
            active_operational_role: 'door_to_door',
        };

        expect(user.operational_roles).toHaveLength(2);
        expect(user.active_operational_role).toBe('door_to_door');
    });

    test('user with no operational roles has empty array', () => {
        const user: User = {
            id: 1,
            name: 'Viewer User',
            email: 'viewer@test.com',
            avatar: null,
            role: 'viewer',
            operational_roles: [],
            active_operational_role: null,
        };

        expect(user.operational_roles).toHaveLength(0);
        expect(user.active_operational_role).toBeNull();
    });
});

describe('masking utility in role contexts', () => {
    beforeEach(() => {
        setActivePinia(createPinia());
        localStorage.clear();
    });

    test('masking utility produces correct output for voter interaction display', () => {
        expect(maskName('Ahmed Mohamed')).toBe('A******');
        expect(maskID('A04928')).toBe('A04****');
        expect(maskPhone('9991234')).toBe('999****');
    });

    test('masking is applied when privacy store is locked', () => {
        const store = usePrivacyStore();

        expect(store.isLocked).toBe(true);

        const name = 'Fatima Ali';
        const id = 'V00123';
        const phone = '7776543';

        const displayName = store.isLocked ? maskName(name) : name;
        const displayId = store.isLocked ? maskID(id) : id;
        const displayPhone = store.isLocked ? maskPhone(phone) : phone;

        expect(displayName).toBe('F******');
        expect(displayId).toBe('V00****');
        expect(displayPhone).toBe('777****');
    });

    test('masking is removed when privacy store is unlocked', () => {
        const store = usePrivacyStore();

        store.toggle({ id: 1, name: 'Admin', email: 'a@b.com', avatar: null, role: 'admin', operational_roles: [], active_operational_role: null });

        expect(store.isLocked).toBe(false);

        const name = 'Ibrahim Hassan';
        const displayName = store.isLocked ? maskName(name) : name;

        expect(displayName).toBe('Ibrahim Hassan');
    });
});

describe('observer voter list reactive behavior', () => {
    test('voter attendance toggle changes state locally', () => {
        const voters = [
            { voter_id: 'V001', name: 'Voter A', has_voted: false, voted_at: null },
            { voter_id: 'V002', name: 'Voter B', has_voted: false, voted_at: null },
            { voter_id: 'V003', name: 'Voter C', has_voted: true, voted_at: '2026-04-19T10:00:00Z' },
        ];

        // Simulate marking V001 as voted
        const idx = voters.findIndex(v => v.voter_id === 'V001');
        voters[idx].has_voted = true;
        voters[idx].voted_at = new Date().toISOString();

        const voted = voters.filter(v => v.has_voted);
        const pending = voters.filter(v => !v.has_voted);

        expect(voted).toHaveLength(2);
        expect(pending).toHaveLength(1);
        expect(pending[0].voter_id).toBe('V002');
    });

    test('tally percentage calculation', () => {
        const totalAssigned = 100;
        const totalVoted = 42;
        const percent = Math.round((totalVoted / totalAssigned) * 100);

        expect(percent).toBe(42);
    });

    test('tally percentage handles zero assigned', () => {
        const totalAssigned = 0;
        const totalVoted = 0;
        const percent = totalAssigned === 0 ? 0 : Math.round((totalVoted / totalAssigned) * 100);

        expect(percent).toBe(0);
    });

    test('filtering voters by search query', () => {
        const voters = [
            { voter_id: 'V001', name: 'Ahmed Mohamed', has_voted: false },
            { voter_id: 'V002', name: 'Fatima Ali', has_voted: true },
            { voter_id: 'V003', name: 'Ahmed Ali', has_voted: false },
        ];

        const query = 'ahmed';
        const filtered = voters.filter(v =>
            v.name.toLowerCase().includes(query) ||
            v.voter_id.toLowerCase().includes(query)
        );

        expect(filtered).toHaveLength(2);
    });

    test('filtering pending voters only', () => {
        const voters = [
            { voter_id: 'V001', name: 'A', has_voted: false },
            { voter_id: 'V002', name: 'B', has_voted: true },
            { voter_id: 'V003', name: 'C', has_voted: false },
            { voter_id: 'V004', name: 'D', has_voted: true },
        ];

        const pending = voters.filter(v => !v.has_voted);
        expect(pending).toHaveLength(2);
    });

    test('sorting voters alphabetically', () => {
        const voters = [
            { voter_id: 'V003', name: 'Charlie' },
            { voter_id: 'V001', name: 'Alpha' },
            { voter_id: 'V002', name: 'Bravo' },
        ];

        const sorted = [...voters].sort((a, b) => a.name.localeCompare(b.name));
        expect(sorted[0].name).toBe('Alpha');
        expect(sorted[1].name).toBe('Bravo');
        expect(sorted[2].name).toBe('Charlie');
    });

    test('sorting voters by ID', () => {
        const voters = [
            { voter_id: 'V003', name: 'C' },
            { voter_id: 'V001', name: 'A' },
            { voter_id: 'V002', name: 'B' },
        ];

        const sorted = [...voters].sort((a, b) => a.voter_id.localeCompare(b.voter_id));
        expect(sorted[0].voter_id).toBe('V001');
        expect(sorted[1].voter_id).toBe('V002');
        expect(sorted[2].voter_id).toBe('V003');
    });
});
