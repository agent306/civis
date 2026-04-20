export interface User {
    id: number;
    name: string;
    email: string;
    avatar: string | null;
    role: 'admin' | 'staff' | 'viewer';
    operational_roles: OperationalRole[];
    active_operational_role: OperationalRole | null;
}

export type OperationalRole = 'door_to_door' | 'call_center' | 'voting_day_observer' | 'admin';

export const OPERATIONAL_ROLE_LABELS: Record<OperationalRole, string> = {
    door_to_door: 'Door to Door',
    call_center: 'Call Center',
    voting_day_observer: 'Voting Day Observer',
    admin: 'Admin',
};

export const OPERATIONAL_ROLE_ICONS = {
    door_to_door: 'Footprints',
    call_center: 'Headphones',
    voting_day_observer: 'ClipboardCheck',
    admin: 'ShieldCheck',
} as const;

export interface Party {
    id: number;
    name: string;
}

export interface Atoll {
    id: number;
    name: string;
    name_dv: string | null;
    code: string;
}

export interface Island {
    id: number;
    atoll_id: number;
    name: string;
    name_dv: string | null;
    atoll?: Atoll;
}

export interface VoterBox {
    id: number;
    island_id: number;
    consit: string;
    box_name: string;
    island?: Island;
}

export interface District {
    id: number;
    island_id: number | null;
    name: string;
    name_dv: string | null;
    island?: Island;
}

export interface Address {
    id: string;
    name: string;
    name_dv: string;
    postalcode: number | null;
    district_id: number | null;
    lat: number | null;
    lng: number | null;
    road: string | null;
    road_dv: string | null;
    island_id: number | null;
    island?: Island;
    district?: District | null;
}

export interface Voter {
    voter_id: string;
    name: string;
    photo: string | null;
    gender: 'M' | 'F';
    mobile: string | null;
    party_id: number | null;
    age: number | null;
    island_id: number | null;
    address_id: string | null;
    voter_box_id: number | null;
    notes: string | null;
    party?: Party | null;
    island?: Island | null;
    address?: Address | null;
    voter_box?: VoterBox | null;
}

export interface StagedConflict {
    id: number;
    voter_id: string;
    field: string;
    current_value: string | null;
    imported_value: string | null;
    batch_id: string;
    resolved: boolean;
    chosen_value: string | null;
    meta: AddressCandidate[] | null;
}

export interface AddressCandidate {
    id: string;
    name: string;
    name_dv: string | null;
}

export interface SearchResult {
    voters: Array<Voter & { relevance: number }>;
    addresses: Array<Address & { relevance: number }>;
}

export interface PaginatedData<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
}

export interface DashboardStats {
    total_voters: number;
    total_addresses: number;
    gender_distribution: Array<{ gender: string; count: number }>;
    party_distribution: Array<{ name: string; count: number }>;
    age_distribution: Array<{ bracket: string; count: number }>;
    recent_imports: number;
}

export interface PageProps {
    auth: {
        user: User | null;
    };
    flash: {
        success: string | null;
        error: string | null;
    };
}

export interface VoterInteraction {
    id: number;
    voter_id: string;
    user_id: number;
    voting_preference: string | null;
    needs: string | null;
    other_details: string | null;
    visit_type: string | null;
    visited_at: string | null;
    created_at: string;
    updated_at: string;
    user?: User;
}

export interface VoterAttendance {
    id: number;
    voter_id: string;
    voter_box_id: number;
    marked_by: number;
    voted_at: string;
}

export interface ObserverVoter {
    voter_id: string;
    name: string;
    photo: string | null;
    gender: 'M' | 'F';
    age: number | null;
    party: Party | null;
    has_voted: boolean;
    voted_at: string | null;
}

export interface TallyData {
    total_assigned: number;
    total_voted: number;
    recent_votes: Array<{
        voter_id: string;
        voter_name: string | null;
        voted_at: string;
    }>;
}

export interface BuildingData {
    address: Address;
    voters: Voter[];
    total_count: number;
}

export type CallOutcome = 'convinced' | 'needs_convincing' | 'deal_made' | 'already_convinced';

export const CALL_OUTCOME_LABELS: Record<CallOutcome, string> = {
    convinced: 'Convinced',
    needs_convincing: 'Needs Convincing',
    deal_made: 'Deal Made',
    already_convinced: 'Already Convinced',
};

export interface CallLog {
    id: number;
    voter_id: string;
    user_id: number;
    outcome: CallOutcome;
    notes: string | null;
    callback_at: string | null;
    created_at: string;
    updated_at: string;
    voter?: Voter;
    user?: User;
}

export interface AuthorizedUserEntry {
    id: number;
    email: string;
    role: 'admin' | 'staff' | 'viewer';
    created_at: string;
    updated_at: string;
}

export interface AdminUser {
    id: number;
    name: string;
    email: string;
    avatar: string | null;
    role: 'admin' | 'staff' | 'viewer';
    operational_roles: Array<{
        id: number;
        role: OperationalRole;
        assigned_box_id: number | null;
    }>;
}
