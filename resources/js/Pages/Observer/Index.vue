<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { ref, computed, onMounted, onUnmounted } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import PrivacyLayer from '@/Components/PrivacyLayer.vue';
import { usePrivacyStore } from '@/stores/privacy';
import { maskName, maskID } from '@/utils/masker';
import {
    CheckCircle2, Circle, Search, BarChart3,
    Users, Clock, RefreshCw, ChevronDown,
} from 'lucide-vue-next';
import type { ObserverVoter, VoterBox, PageProps } from '@/types';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    voterBox: VoterBox | null;
    voters: ObserverVoter[];
    totalAssigned: number;
    totalVoted: number;
    availableBoxes: Array<VoterBox & { voters_count: number }>;
}>();

const privacy = usePrivacyStore();
const page = usePage<PageProps>();

const localVoters = ref<ObserverVoter[]>([...props.voters]);
const localTotalVoted = ref(props.totalVoted);
const searchFilter = ref('');
const sortBy = ref<'name' | 'voter_id'>('name');
const showOnlyPending = ref(false);
const togglingVoter = ref<string | null>(null);
const pollingInterval = ref<ReturnType<typeof setInterval> | null>(null);
const lastSyncTime = ref<string>(new Date().toISOString());

// Derived data
const progressPercent = computed(() => {
    if (props.totalAssigned === 0) return 0;
    return Math.round((localTotalVoted.value / props.totalAssigned) * 100);
});

const filteredVoters = computed(() => {
    let result = [...localVoters.value];

    if (searchFilter.value) {
        const q = searchFilter.value.toLowerCase();
        result = result.filter(v =>
            v.name.toLowerCase().includes(q) ||
            v.voter_id.toLowerCase().includes(q)
        );
    }

    if (showOnlyPending.value) {
        result = result.filter(v => !v.has_voted);
    }

    result.sort((a, b) => {
        if (sortBy.value === 'name') return a.name.localeCompare(b.name);
        return a.voter_id.localeCompare(b.voter_id);
    });

    return result;
});

const pendingCount = computed(() => localVoters.value.filter(v => !v.has_voted).length);

// Real-time polling for multi-observer sync
function startPolling() {
    if (!props.voterBox) return;

    pollingInterval.value = setInterval(async () => {
        try {
            const response = await fetch(`/observer/tally/${props.voterBox!.id}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (response.ok) {
                const data = await response.json();
                localTotalVoted.value = data.total_voted;

                // Sync voted status from recent votes
                const votedIds = new Set(data.recent_votes.map((v: { voter_id: string }) => v.voter_id));
                localVoters.value.forEach(voter => {
                    const recentVote = data.recent_votes.find((v: { voter_id: string }) => v.voter_id === voter.voter_id);
                    if (recentVote && !voter.has_voted) {
                        voter.has_voted = true;
                        voter.voted_at = recentVote.voted_at;
                    }
                });

                lastSyncTime.value = new Date().toISOString();
            }
        } catch {
            // Silent fail — continue polling
        }
    }, 3000);
}

function stopPolling() {
    if (pollingInterval.value) {
        clearInterval(pollingInterval.value);
        pollingInterval.value = null;
    }
}

onMounted(() => startPolling());
onUnmounted(() => stopPolling());

async function toggleVoted(voter: ObserverVoter) {
    if (!props.voterBox || togglingVoter.value) return;
    togglingVoter.value = voter.voter_id;

    try {
        const token = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
        const response = await fetch(`/observer/vote/${voter.voter_id}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': token,
            },
            body: JSON.stringify({ voter_box_id: props.voterBox.id }),
        });

        if (response.ok) {
            const data = await response.json();
            const idx = localVoters.value.findIndex(v => v.voter_id === voter.voter_id);
            if (idx !== -1) {
                if (data.status === 'marked') {
                    localVoters.value[idx].has_voted = true;
                    localVoters.value[idx].voted_at = data.voted_at;
                    localTotalVoted.value++;
                } else {
                    localVoters.value[idx].has_voted = false;
                    localVoters.value[idx].voted_at = null;
                    localTotalVoted.value--;
                }
            }
        }
    } finally {
        togglingVoter.value = null;
    }
}

function selectBox(boxId: number) {
    router.get('/observer', { box_id: boxId }, { preserveState: false });
}

function refreshPage() {
    router.reload({ preserveState: false });
}

function displayName(name: string): string {
    return privacy.isLocked ? maskName(name) : name;
}

function displayId(id: string): string {
    return privacy.isLocked ? maskID(id) : id;
}

function formatTime(isoString: string | null): string {
    if (!isoString) return '';
    return new Date(isoString).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
}
</script>

<template>
    <Head title="Voting Day Observer" />

    <div class="space-y-3">
        <!-- Telemetry Header -->
        <div class="bg-surface-card border border-border-default rounded-[6px] overflow-hidden">
            <!-- Progress Bar -->
            <div class="h-1 bg-surface-base">
                <div
                    class="h-full transition-all duration-500"
                    :class="progressPercent >= 75 ? 'bg-success' : progressPercent >= 50 ? 'bg-warning' : 'bg-accent'"
                    :style="{ width: `${progressPercent}%` }"
                />
            </div>

            <div class="px-4 py-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-4">
                        <!-- Main Tally -->
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-[28px] font-bold text-ink-primary font-mono leading-none">
                                {{ localTotalVoted }}
                            </span>
                            <span class="text-[16px] text-ink-muted font-mono">/</span>
                            <span class="text-[16px] text-ink-tertiary font-mono">
                                {{ totalAssigned }}
                            </span>
                        </div>
                        <div class="flex flex-col">
                            <span class="text-[20px] font-bold font-mono leading-none"
                                :class="progressPercent >= 75 ? 'text-success' : progressPercent >= 50 ? 'text-warning' : 'text-accent'"
                            >
                                {{ progressPercent }}%
                            </span>
                            <span class="text-[9px] text-ink-muted uppercase tracking-[0.1em]">turnout</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <!-- Sync indicator -->
                        <div class="flex items-center gap-1 px-2 py-1 rounded-[4px] bg-surface-elevated">
                            <div class="w-1.5 h-1.5 rounded-full bg-success animate-pulse" />
                            <span class="text-[9px] text-ink-muted font-mono uppercase">Live</span>
                        </div>
                        <button
                            @click="refreshPage"
                            class="p-2 rounded-[4px] text-ink-muted hover:text-ink-secondary hover:bg-surface-elevated
                                   transition-colors min-h-[44px] min-w-[44px] flex items-center justify-center"
                            title="Full refresh"
                        >
                            <RefreshCw class="w-4 h-4" />
                        </button>
                    </div>
                </div>

                <!-- Box Info -->
                <div v-if="voterBox" class="mt-2 pt-2 border-t border-border-subtle flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="text-[11px] font-semibold text-ink-secondary">{{ voterBox.box_name }}</span>
                        <span class="text-[10px] text-ink-muted font-mono">{{ voterBox.consit }}</span>
                    </div>
                    <div class="flex items-center gap-3 text-[10px] text-ink-muted">
                        <span class="flex items-center gap-1">
                            <Users class="w-3 h-3" />
                            {{ pendingCount }} pending
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Box Selector (if no box assigned) -->
        <div v-if="!voterBox" class="bg-surface-card border border-border-default rounded-[4px] p-4">
            <p class="text-[13px] text-ink-secondary mb-3">Select a voting box to observe:</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                <button
                    v-for="box in availableBoxes"
                    :key="box.id"
                    @click="selectBox(box.id)"
                    class="flex items-center justify-between px-3 py-3 rounded-[4px] bg-surface-elevated border border-border-default
                           hover:border-border-emphasis hover:bg-surface-overlay transition-colors min-h-[48px] text-left"
                >
                    <div>
                        <p class="text-[12px] font-medium text-ink-primary">{{ box.box_name }}</p>
                        <p class="text-[10px] text-ink-muted font-mono">{{ box.consit }}</p>
                    </div>
                    <span class="text-[11px] font-mono text-ink-tertiary">{{ box.voters_count }}</span>
                </button>
            </div>
        </div>

        <!-- Controls -->
        <div v-if="voterBox" class="flex items-center gap-2">
            <div class="flex-1 relative">
                <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-ink-muted" />
                <input
                    v-model="searchFilter"
                    type="text"
                    placeholder="Find voter..."
                    class="w-full bg-surface-input border border-border-default rounded-[4px] pl-9 pr-3 py-2.5
                           text-[13px] text-ink-primary placeholder:text-ink-muted
                           focus:outline-none focus:border-border-focus transition-colors min-h-[44px]"
                />
            </div>

            <button
                @click="showOnlyPending = !showOnlyPending"
                class="flex items-center gap-1.5 px-3 py-2.5 rounded-[4px] border transition-colors min-h-[44px] text-[12px] font-medium"
                :class="showOnlyPending
                    ? 'bg-accent-muted border-accent/30 text-accent'
                    : 'bg-surface-card border-border-default text-ink-secondary'"
            >
                <Circle class="w-3.5 h-3.5" />
                <span class="hidden sm:inline">Pending</span>
            </button>

            <div class="relative">
                <select
                    v-model="sortBy"
                    class="appearance-none bg-surface-card border border-border-default rounded-[4px] px-3 pr-7 py-2.5
                           text-[12px] text-ink-secondary font-medium focus:outline-none focus:border-border-focus min-h-[44px]"
                >
                    <option value="name">A–Z</option>
                    <option value="voter_id">ID</option>
                </select>
                <ChevronDown class="absolute right-2 top-1/2 -translate-y-1/2 w-3 h-3 text-ink-muted pointer-events-none" />
            </div>
        </div>

        <!-- Voting List -->
        <div v-if="voterBox" class="space-y-0.5">
            <div
                v-for="voter in filteredVoters"
                :key="voter.voter_id"
                class="group bg-surface-card border rounded-[4px] overflow-hidden transition-all duration-150"
                :class="voter.has_voted
                    ? 'border-success/20 bg-success-muted/30'
                    : 'border-border-default hover:border-border-emphasis'"
            >
                <div class="flex items-center gap-3 px-3 py-2.5 min-h-[56px]">
                    <!-- Toggle Button — high-visibility, large tap target -->
                    <button
                        @click="toggleVoted(voter)"
                        :disabled="togglingVoter === voter.voter_id"
                        class="shrink-0 w-11 h-11 rounded-[4px] flex items-center justify-center transition-all duration-200"
                        :class="voter.has_voted
                            ? 'bg-success text-white'
                            : 'bg-surface-elevated border border-border-default text-ink-muted hover:border-accent hover:text-accent'"
                    >
                        <template v-if="togglingVoter === voter.voter_id">
                            <div class="w-4 h-4 border-2 border-current border-t-transparent rounded-full animate-spin" />
                        </template>
                        <template v-else>
                            <CheckCircle2 v-if="voter.has_voted" class="w-5 h-5" />
                            <Circle v-else class="w-5 h-5" />
                        </template>
                    </button>

                    <!-- Voter Info -->
                    <div class="flex-1 min-w-0">
                        <p class="text-[13px] font-medium truncate"
                           :class="voter.has_voted ? 'text-ink-tertiary line-through' : 'text-ink-primary'"
                        >
                            {{ displayName(voter.name) }}
                        </p>
                        <div class="flex items-center gap-2 mt-0.5">
                            <span class="text-[11px] font-mono"
                                  :class="voter.has_voted ? 'text-ink-muted' : 'text-ink-tertiary'"
                            >
                                {{ displayId(voter.voter_id) }}
                            </span>
                            <span v-if="voter.party" class="text-[10px] text-ink-muted">{{ voter.party.name }}</span>
                        </div>
                    </div>

                    <!-- Voted timestamp -->
                    <div v-if="voter.has_voted" class="shrink-0 text-right">
                        <div class="flex items-center gap-1 text-success">
                            <Clock class="w-3 h-3" />
                            <span class="text-[10px] font-mono">{{ formatTime(voter.voted_at) }}</span>
                        </div>
                    </div>

                    <!-- Gender / Age pill -->
                    <div v-else class="shrink-0 flex items-center gap-1.5">
                        <span class="text-[10px] font-mono text-ink-muted px-1.5 py-0.5 rounded bg-surface-elevated">
                            {{ voter.gender }}{{ voter.age ? `·${voter.age}` : '' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Empty filtered -->
            <div v-if="filteredVoters.length === 0" class="px-4 py-12 text-center">
                <p class="text-[13px] text-ink-muted">
                    {{ searchFilter ? 'No voters match your search' : 'No voters assigned to this box' }}
                </p>
            </div>
        </div>
    </div>
</template>
