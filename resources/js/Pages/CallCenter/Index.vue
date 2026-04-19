<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import SearchPalette from '@/Components/SearchPalette.vue';
import PrivacyLayer from '@/Components/PrivacyLayer.vue';
import VoterInteractionModal from '@/Components/VoterInteractionModal.vue';
import { usePrivacyStore } from '@/stores/privacy';
import { maskName, maskID, maskPhone } from '@/utils/masker';
import {
    Search, Filter, X, ChevronLeft, ChevronRight,
    Phone, UserCheck, Loader2, SlidersHorizontal,
} from 'lucide-vue-next';
import type {
    Voter, Party, VoterBox, PaginatedData, PageProps,
} from '@/types';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    voters: PaginatedData<Voter>;
    parties: Party[];
    voterBoxes: VoterBox[];
    filters: {
        search?: string;
        party_id?: string;
        age_min?: string;
        age_max?: string;
        voter_box_id?: string;
        gender?: string;
    };
}>();

const privacy = usePrivacyStore();

const searchQuery = ref(props.filters.search ?? '');
const partyFilter = ref(props.filters.party_id ?? '');
const ageMinFilter = ref(props.filters.age_min ?? '');
const ageMaxFilter = ref(props.filters.age_max ?? '');
const boxFilter = ref(props.filters.voter_box_id ?? '');
const genderFilter = ref(props.filters.gender ?? '');
const filtersOpen = ref(false);

const selectedVoter = ref<Voter | null>(null);
const interactionOpen = ref(false);

let searchDebounce: ReturnType<typeof setTimeout>;

function applyFilters() {
    const params: Record<string, string> = {};
    if (searchQuery.value) params.search = searchQuery.value;
    if (partyFilter.value) params.party_id = partyFilter.value;
    if (ageMinFilter.value) params.age_min = ageMinFilter.value;
    if (ageMaxFilter.value) params.age_max = ageMaxFilter.value;
    if (boxFilter.value) params.voter_box_id = boxFilter.value;
    if (genderFilter.value) params.gender = genderFilter.value;

    router.get('/callcenter', params, {
        preserveState: true,
        preserveScroll: true,
    });
}

watch(searchQuery, () => {
    clearTimeout(searchDebounce);
    searchDebounce = setTimeout(applyFilters, 300);
});

function clearFilters() {
    searchQuery.value = '';
    partyFilter.value = '';
    ageMinFilter.value = '';
    ageMaxFilter.value = '';
    boxFilter.value = '';
    genderFilter.value = '';
    router.get('/callcenter', {}, { preserveState: true });
}

function openVoter(voter: Voter) {
    selectedVoter.value = voter;
    interactionOpen.value = true;
}

function goToPage(url: string | null) {
    if (url) router.get(url, {}, { preserveState: true });
}

function displayName(name: string): string {
    return privacy.isLocked ? maskName(name) : name;
}

function displayId(id: string): string {
    return privacy.isLocked ? maskID(id) : id;
}

function displayPhone(phone: string | null): string {
    if (!phone) return '—';
    return privacy.isLocked ? maskPhone(phone) : phone;
}

const hasActiveFilters = computed(() => {
    return partyFilter.value || ageMinFilter.value || ageMaxFilter.value || boxFilter.value || genderFilter.value;
});

const activeFilterCount = computed(() => {
    let count = 0;
    if (partyFilter.value) count++;
    if (ageMinFilter.value || ageMaxFilter.value) count++;
    if (boxFilter.value) count++;
    if (genderFilter.value) count++;
    return count;
});
</script>

<template>
    <Head title="Call Center" />

    <div class="space-y-3">
        <!-- Header -->
        <div class="flex items-center justify-between gap-3">
            <div>
                <h1 class="text-[15px] font-semibold text-ink-primary">Call Center</h1>
                <p class="text-[11px] text-ink-tertiary mt-0.5">
                    {{ props.voters.total }} voters
                    <span v-if="hasActiveFilters" class="text-accent ml-1">(filtered)</span>
                </p>
            </div>
        </div>

        <!-- Search + Filter Bar -->
        <div class="flex items-center gap-2">
            <div class="flex-1 relative">
                <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-ink-muted" />
                <input
                    v-model="searchQuery"
                    type="text"
                    placeholder="Search by name, ID, or phone..."
                    class="w-full bg-surface-input border border-border-default rounded-[4px] pl-9 pr-3 py-2.5
                           text-[13px] text-ink-primary placeholder:text-ink-muted
                           focus:outline-none focus:border-border-focus transition-colors min-h-[44px]"
                />
                <button
                    v-if="searchQuery"
                    @click="searchQuery = ''; applyFilters()"
                    class="absolute right-2 top-1/2 -translate-y-1/2 p-1 rounded-[3px] hover:bg-surface-elevated transition-colors"
                >
                    <X class="w-3.5 h-3.5 text-ink-tertiary" />
                </button>
            </div>
            <button
                @click="filtersOpen = !filtersOpen"
                class="flex items-center gap-1.5 px-3 py-2.5 rounded-[4px] border transition-colors min-h-[44px]"
                :class="hasActiveFilters
                    ? 'bg-accent-muted border-accent/30 text-accent'
                    : 'bg-surface-card border-border-default text-ink-secondary hover:text-ink-primary'"
            >
                <SlidersHorizontal class="w-3.5 h-3.5" />
                <span class="text-[12px] font-medium hidden sm:inline">Filters</span>
                <span
                    v-if="activeFilterCount > 0"
                    class="text-[9px] font-bold bg-accent text-surface-base rounded-full w-4 h-4 flex items-center justify-center"
                >
                    {{ activeFilterCount }}
                </span>
            </button>
        </div>

        <!-- Filter Panel (collapsible) -->
        <Transition
            enter-active-class="transition-all duration-200"
            enter-from-class="opacity-0 -translate-y-2 max-h-0"
            enter-to-class="opacity-100 translate-y-0 max-h-96"
            leave-active-class="transition-all duration-150"
            leave-from-class="opacity-100 translate-y-0 max-h-96"
            leave-to-class="opacity-0 -translate-y-2 max-h-0"
        >
            <div v-if="filtersOpen" class="bg-surface-card border border-border-default rounded-[4px] p-3 overflow-hidden">
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                    <!-- Party Filter -->
                    <div>
                        <label class="text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em] mb-1 block">Party</label>
                        <select
                            v-model="partyFilter"
                            @change="applyFilters"
                            class="w-full bg-surface-input border border-border-default rounded-[4px] px-2.5 py-2
                                   text-[12px] text-ink-primary focus:outline-none focus:border-border-focus min-h-[40px]"
                        >
                            <option value="">All Parties</option>
                            <option v-for="party in parties" :key="party.id" :value="party.id">
                                {{ party.name }}
                            </option>
                        </select>
                    </div>

                    <!-- Gender Filter -->
                    <div>
                        <label class="text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em] mb-1 block">Gender</label>
                        <select
                            v-model="genderFilter"
                            @change="applyFilters"
                            class="w-full bg-surface-input border border-border-default rounded-[4px] px-2.5 py-2
                                   text-[12px] text-ink-primary focus:outline-none focus:border-border-focus min-h-[40px]"
                        >
                            <option value="">All</option>
                            <option value="M">Male</option>
                            <option value="F">Female</option>
                        </select>
                    </div>

                    <!-- Age Range -->
                    <div>
                        <label class="text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em] mb-1 block">Age Range</label>
                        <div class="flex items-center gap-1">
                            <input
                                v-model="ageMinFilter"
                                type="number"
                                placeholder="Min"
                                @change="applyFilters"
                                class="w-full bg-surface-input border border-border-default rounded-[4px] px-2 py-2
                                       text-[12px] text-ink-primary focus:outline-none focus:border-border-focus min-h-[40px]"
                            />
                            <span class="text-ink-muted text-[10px]">–</span>
                            <input
                                v-model="ageMaxFilter"
                                type="number"
                                placeholder="Max"
                                @change="applyFilters"
                                class="w-full bg-surface-input border border-border-default rounded-[4px] px-2 py-2
                                       text-[12px] text-ink-primary focus:outline-none focus:border-border-focus min-h-[40px]"
                            />
                        </div>
                    </div>

                    <!-- Voting Box -->
                    <div>
                        <label class="text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em] mb-1 block">Voting Box</label>
                        <select
                            v-model="boxFilter"
                            @change="applyFilters"
                            class="w-full bg-surface-input border border-border-default rounded-[4px] px-2.5 py-2
                                   text-[12px] text-ink-primary focus:outline-none focus:border-border-focus min-h-[40px]"
                        >
                            <option value="">All Boxes</option>
                            <option v-for="box in voterBoxes" :key="box.id" :value="box.id">
                                {{ box.box_name }} ({{ box.consit }})
                            </option>
                        </select>
                    </div>
                </div>

                <div class="flex justify-end mt-2 pt-2 border-t border-border-subtle">
                    <button
                        @click="clearFilters"
                        class="text-[11px] font-medium text-ink-tertiary hover:text-accent transition-colors px-2 py-1"
                    >
                        Clear all filters
                    </button>
                </div>
            </div>
        </Transition>

        <!-- Voter List -->
        <div class="bg-surface-card border border-border-default rounded-[4px] overflow-hidden">
            <!-- Desktop Table -->
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full text-[12px]">
                    <thead>
                        <tr class="border-b border-border-default">
                            <th class="text-left px-3 py-2.5 text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em]">Voter</th>
                            <th class="text-left px-3 py-2.5 text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em]">ID</th>
                            <th class="text-left px-3 py-2.5 text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em]">Phone</th>
                            <th class="text-left px-3 py-2.5 text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em]">Party</th>
                            <th class="text-left px-3 py-2.5 text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em]">Age</th>
                            <th class="text-left px-3 py-2.5 text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em]">Box</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="voter in voters.data"
                            :key="voter.voter_id"
                            @click="openVoter(voter)"
                            class="border-b border-border-subtle hover:bg-surface-elevated transition-colors cursor-pointer"
                        >
                            <td class="px-3 py-2.5">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-7 h-7 rounded-[4px] bg-surface-elevated flex items-center justify-center shrink-0 overflow-hidden">
                                        <template v-if="voter.photo && !privacy.isLocked">
                                            <img :src="voter.photo" class="w-full h-full object-cover" />
                                        </template>
                                        <template v-else-if="voter.photo && privacy.isLocked">
                                            <img :src="voter.photo" class="w-full h-full object-cover blur-xl grayscale brightness-50" />
                                        </template>
                                        <span v-else class="text-[10px] font-mono text-ink-tertiary">{{ voter.name.charAt(0) }}</span>
                                    </div>
                                    <span class="font-medium text-ink-primary">{{ displayName(voter.name) }}</span>
                                </div>
                            </td>
                            <td class="px-3 py-2.5 font-mono text-ink-secondary">{{ displayId(voter.voter_id) }}</td>
                            <td class="px-3 py-2.5">
                                <div v-if="voter.mobile" class="flex items-center gap-1">
                                    <Phone class="w-3 h-3 text-ink-muted" />
                                    <span class="text-ink-secondary">{{ displayPhone(voter.mobile) }}</span>
                                </div>
                                <span v-else class="text-ink-muted">—</span>
                            </td>
                            <td class="px-3 py-2.5 text-ink-secondary">{{ voter.party?.name ?? '—' }}</td>
                            <td class="px-3 py-2.5 text-ink-secondary">{{ voter.age ?? '—' }}</td>
                            <td class="px-3 py-2.5 text-ink-tertiary text-[11px]">{{ voter.voter_box?.box_name ?? '—' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Mobile Cards -->
            <div class="lg:hidden divide-y divide-border-subtle">
                <div
                    v-for="voter in voters.data"
                    :key="voter.voter_id"
                    @click="openVoter(voter)"
                    class="flex items-center gap-3 px-3 py-3 hover:bg-surface-elevated transition-colors cursor-pointer min-h-[56px]"
                >
                    <div class="w-10 h-10 rounded-[4px] bg-surface-elevated flex items-center justify-center shrink-0 overflow-hidden">
                        <template v-if="voter.photo && !privacy.isLocked">
                            <img :src="voter.photo" class="w-full h-full object-cover" />
                        </template>
                        <template v-else-if="voter.photo && privacy.isLocked">
                            <img :src="voter.photo" class="w-full h-full object-cover blur-xl grayscale brightness-50" />
                        </template>
                        <span v-else class="text-[12px] font-mono text-ink-tertiary">{{ voter.name.charAt(0) }}</span>
                    </div>

                    <div class="flex-1 min-w-0">
                        <p class="text-[13px] font-medium text-ink-primary truncate">{{ displayName(voter.name) }}</p>
                        <div class="flex items-center gap-2 mt-0.5">
                            <span class="text-[11px] font-mono text-ink-tertiary">{{ displayId(voter.voter_id) }}</span>
                            <span v-if="voter.party" class="text-[10px] text-ink-muted">· {{ voter.party.name }}</span>
                        </div>
                    </div>

                    <div class="text-right shrink-0">
                        <div v-if="voter.mobile" class="flex items-center gap-1">
                            <Phone class="w-3 h-3 text-ink-muted" />
                            <span class="text-[11px] text-ink-secondary">{{ displayPhone(voter.mobile) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div v-if="voters.data.length === 0" class="px-4 py-12 text-center">
                <p class="text-[13px] text-ink-muted">No voters found</p>
            </div>
        </div>

        <!-- Pagination -->
        <div v-if="voters.last_page > 1" class="flex items-center justify-between">
            <p class="text-[11px] text-ink-muted">
                Page {{ voters.current_page }} of {{ voters.last_page }}
                <span class="text-ink-tertiary ml-1">({{ voters.total }} total)</span>
            </p>
            <div class="flex items-center gap-1">
                <button
                    v-for="link in voters.links"
                    :key="link.label"
                    @click="goToPage(link.url)"
                    :disabled="!link.url"
                    class="px-2.5 py-1.5 rounded-[4px] text-[11px] font-medium transition-colors min-h-[36px] min-w-[36px]
                           flex items-center justify-center"
                    :class="link.active
                        ? 'bg-accent text-surface-base'
                        : link.url
                            ? 'text-ink-secondary hover:bg-surface-elevated'
                            : 'text-ink-muted cursor-not-allowed'"
                    v-html="link.label"
                />
            </div>
        </div>
    </div>

    <!-- Voter Interaction Modal -->
    <VoterInteractionModal
        :voter="selectedVoter"
        :open="interactionOpen"
        save-url="/callcenter/interaction"
        @close="interactionOpen = false"
        @saved="() => {}"
    />
</template>
