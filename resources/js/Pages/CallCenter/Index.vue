<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import PrivacyLayer from '@/Components/PrivacyLayer.vue';
import { usePrivacyStore } from '@/stores/privacy';
import { maskName, maskID, maskPhone } from '@/utils/masker';
import {
    Dialog,
    DialogPanel,
    TransitionRoot,
    TransitionChild,
    RadioGroup,
    RadioGroupOption,
} from '@headlessui/vue';
import {
    Search, Filter, X, ChevronLeft, ChevronRight,
    Phone, UserCheck, Loader2, SlidersHorizontal,
    Clock, PhoneCall, CalendarClock, CheckCircle2,
    MessageSquare, Heart, FileText, Save,
    AlertCircle, ThumbsUp, Handshake, UserCheck2,
} from 'lucide-vue-next';
import type {
    Voter, Party, VoterBox, PaginatedData, PageProps,
    CallLog, CallOutcome, VoterInteraction,
} from '@/types';
import { CALL_OUTCOME_LABELS } from '@/types';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    voters: PaginatedData<Voter>;
    parties: Party[];
    voterBoxes: VoterBox[];
    dueCallbacks: CallLog[];
    outcomeOptions: Record<string, string>;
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
const dialogOpen = ref(false);
const saving = ref(false);
const loadingData = ref(false);
const savingCallLog = ref(false);

// Interaction form
const votingPreference = ref('');
const needs = ref('');
const otherDetails = ref('');

// Call Log form
const callOutcome = ref<CallOutcome | ''>('');
const callNotes = ref('');
const callbackDate = ref('');
const callbackTime = ref('');

// Call history
const callHistory = ref<CallLog[]>([]);

let searchDebounce: ReturnType<typeof setTimeout>;

const outcomeIcons: Record<CallOutcome, typeof ThumbsUp> = {
    convinced: ThumbsUp,
    needs_convincing: AlertCircle,
    deal_made: Handshake,
    already_convinced: UserCheck2,
};

const outcomeColors: Record<CallOutcome, string> = {
    convinced: 'border-emerald-400/30 bg-emerald-400/10 text-emerald-400 data-[checked]:bg-emerald-400/20 data-[checked]:border-emerald-400/50 data-[checked]:ring-1 data-[checked]:ring-emerald-400/30',
    needs_convincing: 'border-amber-400/30 bg-amber-400/10 text-amber-400 data-[checked]:bg-amber-400/20 data-[checked]:border-amber-400/50 data-[checked]:ring-1 data-[checked]:ring-amber-400/30',
    deal_made: 'border-sky-400/30 bg-sky-400/10 text-sky-400 data-[checked]:bg-sky-400/20 data-[checked]:border-sky-400/50 data-[checked]:ring-1 data-[checked]:ring-sky-400/30',
    already_convinced: 'border-violet-400/30 bg-violet-400/10 text-violet-400 data-[checked]:bg-violet-400/20 data-[checked]:border-violet-400/50 data-[checked]:ring-1 data-[checked]:ring-violet-400/30',
};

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

async function openVoter(voter: Voter) {
    selectedVoter.value = voter;
    dialogOpen.value = true;
    votingPreference.value = '';
    needs.value = '';
    otherDetails.value = '';
    callOutcome.value = '';
    callNotes.value = '';
    callbackDate.value = '';
    callbackTime.value = '';
    callHistory.value = [];

    loadingData.value = true;
    try {
        const headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
        const [interactionRes, historyRes] = await Promise.all([
            fetch(`/callcenter/interaction/${voter.voter_id}`, { headers }),
            fetch(`/callcenter/call-history/${voter.voter_id}`, { headers }),
        ]);

        if (interactionRes.ok) {
            const data = await interactionRes.json();
            if (data.interaction) {
                votingPreference.value = data.interaction.voting_preference ?? '';
                needs.value = data.interaction.needs ?? '';
                otherDetails.value = data.interaction.other_details ?? '';
            }
        }

        if (historyRes.ok) {
            const data = await historyRes.json();
            callHistory.value = data.call_logs ?? [];
        }
    } finally {
        loadingData.value = false;
    }
}

async function saveInteraction() {
    if (!selectedVoter.value || saving.value) return;
    saving.value = true;

    try {
        const token = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
        const response = await fetch(`/callcenter/interaction/${selectedVoter.value.voter_id}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': token,
            },
            body: JSON.stringify({
                voting_preference: votingPreference.value || null,
                needs: needs.value || null,
                other_details: otherDetails.value || null,
            }),
        });

        if (response.ok) {
            dialogOpen.value = false;
        }
    } finally {
        saving.value = false;
    }
}

async function submitCallLog() {
    if (!selectedVoter.value || savingCallLog.value || !callOutcome.value) return;
    savingCallLog.value = true;

    const callbackAt = callbackDate.value && callbackTime.value
        ? `${callbackDate.value}T${callbackTime.value}`
        : null;

    try {
        const token = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
        const response = await fetch(`/callcenter/call-log/${selectedVoter.value.voter_id}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': token,
            },
            body: JSON.stringify({
                outcome: callOutcome.value,
                notes: callNotes.value || null,
                callback_at: callbackAt,
            }),
        });

        if (response.ok) {
            const data = await response.json();
            callHistory.value.unshift(data.call_log);
            // Reset call log form
            callOutcome.value = '';
            callNotes.value = '';
            callbackDate.value = '';
            callbackTime.value = '';
        }
    } finally {
        savingCallLog.value = false;
    }
}

async function dismissCallback(callLog: CallLog) {
    const token = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
    await fetch(`/callcenter/callback/${callLog.id}/dismiss`, {
        method: 'POST',
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': token,
        },
    });
    // Remove from the list
    const idx = props.dueCallbacks.findIndex(c => c.id === callLog.id);
    if (idx !== -1) props.dueCallbacks.splice(idx, 1);
}

function callbackVoter(callLog: CallLog) {
    if (callLog.voter) {
        openVoter(callLog.voter);
    }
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

function formatCallbackTime(dateStr: string): string {
    const d = new Date(dateStr);
    const now = new Date();
    const diff = now.getTime() - d.getTime();
    const mins = Math.floor(diff / 60000);
    if (mins < 1) return 'Now';
    if (mins < 60) return `${mins}m overdue`;
    const hours = Math.floor(mins / 60);
    if (hours < 24) return `${hours}h overdue`;
    return `${Math.floor(hours / 24)}d overdue`;
}

function formatLogDate(dateStr: string): string {
    return new Date(dateStr).toLocaleString(undefined, {
        month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit',
    });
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

const todayDate = computed(() => {
    const d = new Date();
    return d.toISOString().slice(0, 10);
});
</script>

<template>
    <Head title="Call Center" />

    <div class="space-y-3">
        <!-- Due Callbacks Section -->
        <div v-if="dueCallbacks.length > 0" class="bg-surface-card border border-amber-400/20 rounded-[4px] overflow-hidden">
            <div class="flex items-center gap-2 px-3 py-2 border-b border-amber-400/15 bg-amber-400/5">
                <CalendarClock class="w-3.5 h-3.5 text-amber-400" />
                <span class="text-[11px] font-semibold text-amber-400 uppercase tracking-[0.08em]">Due Callbacks</span>
                <span class="text-[10px] font-mono text-amber-400/70 ml-auto">{{ dueCallbacks.length }}</span>
            </div>
            <div class="divide-y divide-border-subtle">
                <div
                    v-for="cb in dueCallbacks"
                    :key="cb.id"
                    class="flex items-center gap-3 px-3 py-2.5 hover:bg-surface-elevated/50 transition-colors min-h-[48px]"
                >
                    <div class="flex-1 min-w-0 cursor-pointer" @click="callbackVoter(cb)">
                        <p class="text-[13px] font-medium text-ink-primary truncate">
                            {{ cb.voter ? displayName(cb.voter.name) : cb.voter_id }}
                        </p>
                        <div class="flex items-center gap-2 mt-0.5">
                            <span v-if="cb.voter?.mobile" class="text-[11px] text-ink-tertiary flex items-center gap-1">
                                <Phone class="w-2.5 h-2.5" />
                                {{ displayPhone(cb.voter.mobile) }}
                            </span>
                            <span class="text-[10px] text-amber-400 font-mono">
                                {{ formatCallbackTime(cb.callback_at!) }}
                            </span>
                        </div>
                    </div>
                    <button
                        @click="callbackVoter(cb)"
                        class="flex items-center gap-1 px-3 py-2 rounded-[4px] bg-accent text-surface-base
                               text-[11px] font-semibold hover:bg-accent-hover transition-colors min-h-[40px]"
                    >
                        <PhoneCall class="w-3 h-3" />
                        Call
                    </button>
                    <button
                        @click="dismissCallback(cb)"
                        class="p-2 rounded-[4px] text-ink-muted hover:text-ink-secondary hover:bg-surface-elevated
                               transition-colors min-h-[40px]"
                        title="Dismiss"
                    >
                        <X class="w-3.5 h-3.5" />
                    </button>
                </div>
            </div>
        </div>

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
                    <div>
                        <label class="text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em] mb-1 block">Party</label>
                        <select v-model="partyFilter" @change="applyFilters"
                            class="w-full bg-surface-input border border-border-default rounded-[4px] px-2.5 py-2
                                   text-[12px] text-ink-primary focus:outline-none focus:border-border-focus min-h-[40px]">
                            <option value="">All Parties</option>
                            <option v-for="party in parties" :key="party.id" :value="party.id">{{ party.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em] mb-1 block">Gender</label>
                        <select v-model="genderFilter" @change="applyFilters"
                            class="w-full bg-surface-input border border-border-default rounded-[4px] px-2.5 py-2
                                   text-[12px] text-ink-primary focus:outline-none focus:border-border-focus min-h-[40px]">
                            <option value="">All</option>
                            <option value="M">Male</option>
                            <option value="F">Female</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em] mb-1 block">Age Range</label>
                        <div class="flex items-center gap-1">
                            <input v-model="ageMinFilter" type="number" placeholder="Min" @change="applyFilters"
                                class="w-full bg-surface-input border border-border-default rounded-[4px] px-2 py-2
                                       text-[12px] text-ink-primary focus:outline-none focus:border-border-focus min-h-[40px]" />
                            <span class="text-ink-muted text-[10px]">–</span>
                            <input v-model="ageMaxFilter" type="number" placeholder="Max" @change="applyFilters"
                                class="w-full bg-surface-input border border-border-default rounded-[4px] px-2 py-2
                                       text-[12px] text-ink-primary focus:outline-none focus:border-border-focus min-h-[40px]" />
                        </div>
                    </div>
                    <div>
                        <label class="text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em] mb-1 block">Voting Box</label>
                        <select v-model="boxFilter" @change="applyFilters"
                            class="w-full bg-surface-input border border-border-default rounded-[4px] px-2.5 py-2
                                   text-[12px] text-ink-primary focus:outline-none focus:border-border-focus min-h-[40px]">
                            <option value="">All Boxes</option>
                            <option v-for="box in voterBoxes" :key="box.id" :value="box.id">{{ box.box_name }} ({{ box.consit }})</option>
                        </select>
                    </div>
                </div>
                <div class="flex justify-end mt-2 pt-2 border-t border-border-subtle">
                    <button @click="clearFilters" class="text-[11px] font-medium text-ink-tertiary hover:text-accent transition-colors px-2 py-1">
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

    <!-- Data Entry Dialog — Wide multi-column on desktop, focused stack on mobile -->
    <TransitionRoot :show="dialogOpen" as="template">
        <Dialog @close="dialogOpen = false" class="relative z-[110]">
            <TransitionChild
                enter="duration-150"
                enter-from="opacity-0"
                enter-to="opacity-100"
                leave="duration-100"
                leave-from="opacity-100"
                leave-to="opacity-0"
            >
                <div class="fixed inset-0 bg-black/70" />
            </TransitionChild>

            <div class="fixed inset-0 flex items-end lg:items-center lg:justify-center p-0 lg:p-4">
                <TransitionChild
                    enter="duration-200"
                    enter-from="opacity-0 translate-y-full lg:translate-y-0 lg:scale-95"
                    enter-to="opacity-100 translate-y-0 lg:scale-100"
                    leave="duration-150"
                    leave-from="opacity-100 translate-y-0 lg:scale-100"
                    leave-to="opacity-0 translate-y-full lg:translate-y-0 lg:scale-95"
                >
                    <DialogPanel class="w-full lg:max-w-4xl max-h-[90vh] bg-surface-card border-t lg:border border-border-default lg:rounded-[6px] overflow-hidden shadow-2xl flex flex-col">
                        <!-- Header -->
                        <div class="flex items-center justify-between px-4 py-3 border-b border-border-default shrink-0">
                            <div v-if="selectedVoter" class="flex items-center gap-3 flex-1 min-w-0">
                                <div class="w-9 h-9 rounded-[4px] bg-surface-elevated flex items-center justify-center shrink-0 overflow-hidden">
                                    <template v-if="selectedVoter.photo && !privacy.isLocked">
                                        <img :src="selectedVoter.photo" class="w-full h-full object-cover" />
                                    </template>
                                    <template v-else-if="selectedVoter.photo && privacy.isLocked">
                                        <img :src="selectedVoter.photo" class="w-full h-full object-cover blur-xl grayscale brightness-50" />
                                    </template>
                                    <span v-else class="text-[11px] font-mono text-ink-tertiary">{{ selectedVoter.name.charAt(0) }}</span>
                                </div>
                                <div class="min-w-0">
                                    <h3 class="text-[14px] font-semibold text-ink-primary truncate">
                                        {{ displayName(selectedVoter.name) }}
                                    </h3>
                                    <div class="flex items-center gap-2 mt-0.5">
                                        <span class="text-[11px] font-mono text-ink-tertiary">{{ displayId(selectedVoter.voter_id) }}</span>
                                        <span v-if="selectedVoter.party" class="text-[10px] text-accent">{{ selectedVoter.party.name }}</span>
                                        <span v-if="selectedVoter.mobile" class="text-[10px] text-ink-muted flex items-center gap-0.5">
                                            <Phone class="w-2.5 h-2.5" />
                                            {{ displayPhone(selectedVoter.mobile) }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <button
                                @click="dialogOpen = false"
                                class="p-2 -mr-1 rounded-[4px] text-ink-muted hover:text-ink-secondary hover:bg-surface-elevated
                                       transition-colors min-h-[44px] min-w-[44px] flex items-center justify-center shrink-0"
                            >
                                <X class="w-4 h-4" />
                            </button>
                        </div>

                        <!-- Body — multi-column on desktop -->
                        <div v-if="loadingData" class="flex items-center justify-center py-16">
                            <Loader2 class="w-5 h-5 text-ink-muted animate-spin" />
                        </div>

                        <div v-else class="flex-1 overflow-y-auto">
                            <div class="grid grid-cols-1 lg:grid-cols-2 divide-y lg:divide-y-0 lg:divide-x divide-border-default">
                                <!-- Left Column: Interaction Data -->
                                <div class="px-4 py-4 space-y-3">
                                    <h4 class="text-[11px] font-semibold text-ink-muted uppercase tracking-[0.08em]">Voter Intelligence</h4>

                                    <div>
                                        <label class="flex items-center gap-1.5 text-[11px] font-medium text-ink-secondary uppercase tracking-[0.06em] mb-1.5">
                                            <MessageSquare class="w-3 h-3 text-accent" />
                                            Voting Preference
                                        </label>
                                        <textarea
                                            v-model="votingPreference"
                                            rows="2"
                                            placeholder="Enter voting preference..."
                                            class="w-full bg-surface-input border border-border-default rounded-[4px] px-3 py-2.5
                                                   text-[13px] text-ink-primary placeholder:text-ink-muted
                                                   focus:outline-none focus:border-border-focus transition-colors resize-none"
                                        />
                                    </div>

                                    <div>
                                        <label class="flex items-center gap-1.5 text-[11px] font-medium text-ink-secondary uppercase tracking-[0.06em] mb-1.5">
                                            <Heart class="w-3 h-3 text-accent" />
                                            Needs
                                        </label>
                                        <textarea
                                            v-model="needs"
                                            rows="2"
                                            placeholder="Enter voter needs..."
                                            class="w-full bg-surface-input border border-border-default rounded-[4px] px-3 py-2.5
                                                   text-[13px] text-ink-primary placeholder:text-ink-muted
                                                   focus:outline-none focus:border-border-focus transition-colors resize-none"
                                        />
                                    </div>

                                    <div>
                                        <label class="flex items-center gap-1.5 text-[11px] font-medium text-ink-secondary uppercase tracking-[0.06em] mb-1.5">
                                            <FileText class="w-3 h-3 text-accent" />
                                            Other Details
                                        </label>
                                        <textarea
                                            v-model="otherDetails"
                                            rows="2"
                                            placeholder="Any other notes..."
                                            class="w-full bg-surface-input border border-border-default rounded-[4px] px-3 py-2.5
                                                   text-[13px] text-ink-primary placeholder:text-ink-muted
                                                   focus:outline-none focus:border-border-focus transition-colors resize-none"
                                        />
                                    </div>

                                    <button
                                        @click="saveInteraction"
                                        :disabled="saving"
                                        class="flex items-center justify-center gap-1.5 w-full px-4 py-2.5 rounded-[4px]
                                               bg-accent text-surface-base text-[12px] font-semibold
                                               hover:bg-accent-hover transition-colors min-h-[44px] disabled:opacity-50"
                                    >
                                        <Loader2 v-if="saving" class="w-3.5 h-3.5 animate-spin" />
                                        <Save v-else class="w-3.5 h-3.5" />
                                        Save Intelligence
                                    </button>
                                </div>

                                <!-- Right Column: Call Outcome + History -->
                                <div class="px-4 py-4 space-y-4">
                                    <!-- Call Outcome Engine -->
                                    <div class="space-y-3">
                                        <h4 class="text-[11px] font-semibold text-ink-muted uppercase tracking-[0.08em]">Log Call Outcome</h4>

                                        <!-- Outcome Selection -->
                                        <RadioGroup v-model="callOutcome">
                                            <div class="grid grid-cols-2 gap-2">
                                                <RadioGroupOption
                                                    v-for="(label, key) in outcomeOptions"
                                                    :key="key"
                                                    :value="key"
                                                    v-slot="{ checked }"
                                                >
                                                    <div
                                                        class="flex items-center gap-2 px-3 py-2.5 rounded-[4px] border cursor-pointer
                                                               transition-all duration-150 min-h-[44px]"
                                                        :class="checked
                                                            ? outcomeColors[key as CallOutcome]
                                                            : 'border-border-default bg-surface-base text-ink-secondary hover:border-border-emphasis'"
                                                    >
                                                        <component :is="outcomeIcons[key as CallOutcome]" class="w-3.5 h-3.5 shrink-0" />
                                                        <span class="text-[11px] font-medium">{{ label }}</span>
                                                    </div>
                                                </RadioGroupOption>
                                            </div>
                                        </RadioGroup>

                                        <!-- Call Notes -->
                                        <textarea
                                            v-model="callNotes"
                                            rows="2"
                                            placeholder="Call notes (optional)..."
                                            class="w-full bg-surface-input border border-border-default rounded-[4px] px-3 py-2.5
                                                   text-[13px] text-ink-primary placeholder:text-ink-muted
                                                   focus:outline-none focus:border-border-focus transition-colors resize-none"
                                        />

                                        <!-- Callback Timer -->
                                        <div>
                                            <label class="flex items-center gap-1.5 text-[11px] font-medium text-ink-secondary uppercase tracking-[0.06em] mb-1.5">
                                                <CalendarClock class="w-3 h-3 text-amber-400" />
                                                Schedule Callback (optional)
                                            </label>
                                            <div class="grid grid-cols-2 gap-2">
                                                <input
                                                    v-model="callbackDate"
                                                    type="date"
                                                    :min="todayDate"
                                                    class="bg-surface-input border border-border-default rounded-[4px] px-2.5 py-2
                                                           text-[12px] text-ink-primary focus:outline-none focus:border-border-focus min-h-[40px]"
                                                />
                                                <input
                                                    v-model="callbackTime"
                                                    type="time"
                                                    class="bg-surface-input border border-border-default rounded-[4px] px-2.5 py-2
                                                           text-[12px] text-ink-primary focus:outline-none focus:border-border-focus min-h-[40px]"
                                                />
                                            </div>
                                        </div>

                                        <button
                                            @click="submitCallLog"
                                            :disabled="!callOutcome || savingCallLog"
                                            class="flex items-center justify-center gap-1.5 w-full px-4 py-2.5 rounded-[4px]
                                                   bg-surface-elevated border border-border-default text-ink-primary text-[12px] font-semibold
                                                   hover:bg-surface-overlay transition-colors min-h-[44px]
                                                   disabled:opacity-40 disabled:cursor-not-allowed"
                                        >
                                            <Loader2 v-if="savingCallLog" class="w-3.5 h-3.5 animate-spin" />
                                            <PhoneCall v-else class="w-3.5 h-3.5" />
                                            Log Call
                                        </button>
                                    </div>

                                    <!-- Call History -->
                                    <div v-if="callHistory.length > 0" class="space-y-2">
                                        <h4 class="text-[11px] font-semibold text-ink-muted uppercase tracking-[0.08em]">Recent Calls</h4>
                                        <div class="space-y-1.5 max-h-40 overflow-y-auto">
                                            <div
                                                v-for="log in callHistory"
                                                :key="log.id"
                                                class="flex items-center gap-2 px-2.5 py-2 rounded-[4px] bg-surface-base border border-border-subtle"
                                            >
                                                <component
                                                    :is="outcomeIcons[log.outcome]"
                                                    class="w-3 h-3 shrink-0"
                                                    :class="{
                                                        'text-emerald-400': log.outcome === 'convinced',
                                                        'text-amber-400': log.outcome === 'needs_convincing',
                                                        'text-sky-400': log.outcome === 'deal_made',
                                                        'text-violet-400': log.outcome === 'already_convinced',
                                                    }"
                                                />
                                                <span class="text-[11px] font-medium text-ink-secondary flex-1">
                                                    {{ CALL_OUTCOME_LABELS[log.outcome] }}
                                                </span>
                                                <span v-if="log.callback_at" class="text-[9px] text-amber-400 flex items-center gap-0.5">
                                                    <Clock class="w-2.5 h-2.5" />
                                                    CB
                                                </span>
                                                <span class="text-[10px] text-ink-muted font-mono">
                                                    {{ formatLogDate(log.created_at) }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </DialogPanel>
                </TransitionChild>
            </div>
        </Dialog>
    </TransitionRoot>
</template>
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
