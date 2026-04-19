export interface User {
    id: number;
    name: string;
    email: string;
    avatar: string | null;
    role: 'admin' | 'staff' | 'viewer';
}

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
    house: string | null;
    voter_box_id: number | null;
    party?: Party | null;
    island?: Island | null;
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
