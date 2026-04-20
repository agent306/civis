<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PrivacyLayer from '@/Components/PrivacyLayer.vue';
import { maskName, maskID, maskPhone } from '@/utils/masker';
import {
    ArrowLeft, User, Fingerprint, MapPin, Vote,
    Pencil, Phone, Footprints, Plus, Clock,
} from 'lucide-vue-next';
import type { Voter, VoterInteraction, CallLog, CallOutcome } from '@/types';
import { CALL_OUTCOME_LABELS } from '@/types';
import { ref } from 'vue';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    voter: Voter;
    interactions: VoterInteraction[];
    callLogs: CallLog[];
}>();

const activeTab = ref<'basic' | 'interactions' | 'calls'>('basic');

// Interaction form (for visit-type interactions)
const showVisitForm = ref(false);
const visitForm = ref({
    visit_type: 'door_to_door',
    notes: '',
    visited_at: new Date().toISOString().slice(0, 16),
});
const visitSubmitting = ref(false);

const localInteractions = ref<VoterInteraction[]>([...props.interactions]);

function submitVisit() {
    visitSubmitting.value = true;
    fetch(`/voters/${props.voter.voter_id}/visits`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? ''),
            'Accept': 'application/json',
        },
        body: JSON.stringify(visitForm.value),
    })
        .then(r => r.json())
        .then(data => {
            localInteractions.value.unshift(data.interaction);
            showVisitForm.value = false;
            visitForm.value = {
                visit_type: 'door_to_door',
                notes: '',
                visited_at: new Date().toISOString().slice(0, 16),
            };
        })
        .finally(() => {
            visitSubmitting.value = false;
        });
}

interface LedgerField {
    label: string;
    value: string | number | null | undefined;
    mono?: boolean;
    mask?: ((val: string) => string) | null;
}

interface LedgerSection {
    title: string;
    icon: typeof Fingerprint;
    fields: LedgerField[];
}

const sections: LedgerSection[] = [
    {
        title: 'Core Identity',
        icon: Fingerprint,
        fields: [
            { label: 'Voter ID', value: props.voter.voter_id, mono: true, mask: maskID },
            { label: 'Full Name', value: props.voter.name, mask: maskName },
            { label: 'Gender', value: props.voter.gender === 'M' ? 'Male' : 'Female' },
            { label: 'Age', value: props.voter.age, mono: true },
            { label: 'Mobile', value: props.voter.mobile, mono: true, mask: maskPhone },
            { label: 'Notes', value: props.voter.notes },
        ],
    },
    {
        title: 'Location',
        icon: MapPin,
        fields: [
            { label: 'Atoll', value: props.voter.island?.atoll?.name },
            { label: 'Island', value: props.voter.island?.name },
            { label: 'House', value: props.voter.address?.name },
        ],
    },
    {
        title: 'Political Data',
        icon: Vote,
        fields: [
            { label: 'Party', value: props.voter.party?.name },
            { label: 'Constituency', value: props.voter.voter_box?.consit },
            { label: 'Ballot Box', value: props.voter.voter_box?.box_name },
        ],
    },
];

function formatDate(dateStr: string): string {
    const d = new Date(dateStr);
    return d.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

function outcomeLabel(outcome: CallOutcome): string {
    return CALL_OUTCOME_LABELS[outcome] ?? outcome;
}

function outcomeColor(outcome: CallOutcome): string {
    switch (outcome) {
        case 'convinced':
        case 'already_convinced':
            return 'bg-success-muted text-success';
        case 'deal_made':
            return 'bg-accent-muted text-accent';
        case 'needs_convincing':
            return 'bg-warning-muted text-warning';
        default:
            return 'bg-surface-elevated text-ink-secondary';
    }
}

const visitTypeLabels: Record<string, string> = {
    door_to_door: 'Door to Door',
    follow_up: 'Follow Up',
    community_event: 'Community Event',
    other: 'Other',
};
</script>

<template>
    <Head :title="voter.name" />
    <div class="space-y-3">
        <!-- Back + Actions -->
        <div class="flex items-center justify-between">
            <Link href="/voters" class="inline-flex items-center gap-1.5 text-[12px] text-ink-tertiary hover:text-ink-secondary transition-colors min-h-[44px]">
                <ArrowLeft class="w-3.5 h-3.5" />
                Voters
            </Link>
            <Link
                :href="`/voters/${voter.voter_id}/edit`"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-[12px] font-medium text-ink-secondary hover:text-ink-primary bg-surface-card hover:bg-surface-elevated border border-border-default rounded-[4px] transition-colors min-h-[36px]"
            >
                <Pencil class="w-3 h-3" />
                Edit
            </Link>
        </div>

        <!-- Profile Header -->
        <div class="bg-surface-card border border-border-default rounded-[4px] p-4 flex items-center gap-4">
            <div v-if="voter.photo" class="w-14 h-14 rounded-[4px] overflow-hidden shrink-0 border border-border-default">
                <PrivacyLayer :value="voter.photo" masked-value="" :is-image="true" />
            </div>
            <div v-else class="w-14 h-14 rounded-[4px] bg-accent-muted flex items-center justify-center shrink-0 border border-border-default">
                <User class="w-6 h-6 text-accent" />
            </div>
            <div class="flex-1 min-w-0">
                <h1 class="text-[16px] font-semibold text-ink-primary truncate">
                    <PrivacyLayer :value="voter.name" :masked-value="maskName(voter.name)" />
                </h1>
                <div class="flex items-center gap-2 mt-1">
                    <span class="text-[12px] text-ink-tertiary font-mono">
                        <PrivacyLayer :value="voter.voter_id" :masked-value="maskID(voter.voter_id)" />
                    </span>
                    <span v-if="voter.party" class="text-[10px] text-ink-tertiary px-1.5 py-0.5 rounded-[3px] bg-surface-elevated border border-border-subtle">
                        {{ voter.party.name }}
                    </span>
                </div>
            </div>
            <div class="hidden sm:flex flex-col items-end gap-0.5">
                <span class="text-[11px] text-ink-muted">{{ voter.gender === 'M' ? 'Male' : 'Female' }}</span>
                <span v-if="voter.age" class="text-[13px] font-mono text-ink-secondary">{{ voter.age }}y</span>
            </div>
        </div>

        <!-- Tab Switcher -->
        <div class="flex border-b border-border-default">
            <button
                v-for="tab in ([
                    { key: 'basic', label: 'Basic Info', icon: Fingerprint },
                    { key: 'interactions', label: 'Interactions', icon: Footprints },
                    { key: 'calls', label: 'Calls', icon: Phone },
                ] as const)"
                :key="tab.key"
                @click="activeTab = tab.key"
                class="flex items-center gap-1.5 px-4 py-2.5 text-[12px] font-medium transition-colors border-b-2 -mb-px min-h-[44px]"
                :class="activeTab === tab.key
                    ? 'border-accent text-ink-primary'
                    : 'border-transparent text-ink-tertiary hover:text-ink-secondary'"
            >
                <component :is="tab.icon" class="w-3.5 h-3.5" />
                {{ tab.label }}
                <span
                    v-if="tab.key === 'interactions' && localInteractions.length > 0"
                    class="ml-1 text-[10px] px-1.5 py-0.5 rounded-full bg-surface-elevated text-ink-muted"
                >{{ localInteractions.length }}</span>
                <span
                    v-if="tab.key === 'calls' && callLogs.length > 0"
                    class="ml-1 text-[10px] px-1.5 py-0.5 rounded-full bg-surface-elevated text-ink-muted"
                >{{ callLogs.length }}</span>
            </button>
        </div>

        <!-- Tab: Basic Info -->
        <div v-if="activeTab === 'basic'" class="grid grid-cols-1 lg:grid-cols-3 gap-2">
            <div
                v-for="section in sections"
                :key="section.title"
                class="bg-surface-card border border-border-default rounded-[4px] overflow-hidden"
            >
                <div class="flex items-center gap-2 px-3 py-2 border-b border-border-default">
                    <component :is="section.icon" class="w-3 h-3 text-ink-muted" />
                    <span class="text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em]">{{ section.title }}</span>
                </div>
                <div>
                    <div
                        v-for="(field, idx) in section.fields"
                        :key="field.label"
                        class="flex items-center justify-between px-3 py-2.5"
                        :class="idx < section.fields.length - 1 ? 'border-b border-border-subtle' : ''"
                    >
                        <span class="text-[11px] text-ink-tertiary">{{ field.label }}</span>
                        <span
                            class="text-[12px] text-ink-primary"
                            :class="field.mono ? 'font-mono' : 'font-medium'"
                        >
                            <template v-if="field.mask && field.value">
                                <PrivacyLayer
                                    :value="String(field.value)"
                                    :masked-value="field.mask(String(field.value))"
                                />
                            </template>
                            <template v-else>
                                {{ field.value ?? '—' }}
                            </template>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab: Interactions -->
        <div v-if="activeTab === 'interactions'" class="space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-[13px] font-medium text-ink-secondary">Interaction Records</h2>
                <button
                    @click="showVisitForm = !showVisitForm"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-[12px] font-medium text-accent bg-accent-muted hover:bg-accent/20 rounded-[4px] transition-colors min-h-[36px]"
                >
                    <Plus class="w-3 h-3" />
                    Log Visit
                </button>
            </div>

            <!-- Visit Form -->
            <Transition
                enter-active-class="transition-all duration-200"
                enter-from-class="opacity-0 -translate-y-1"
                enter-to-class="opacity-100 translate-y-0"
                leave-active-class="transition-all duration-150"
                leave-from-class="opacity-100 translate-y-0"
                leave-to-class="opacity-0 -translate-y-1"
            >
                <div v-if="showVisitForm" class="bg-surface-card border border-border-default rounded-[4px] p-4 space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] text-ink-tertiary mb-1">Visit Type</label>
                            <select
                                v-model="visitForm.visit_type"
                                class="w-full bg-surface-input border border-border-default rounded-[4px] px-3 py-2 text-[12px] text-ink-primary focus:border-border-focus focus:outline-none min-h-[44px]"
                            >
                                <option value="door_to_door">Door to Door</option>
                                <option value="follow_up">Follow Up</option>
                                <option value="community_event">Community Event</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] text-ink-tertiary mb-1">Date & Time</label>
                            <input
                                v-model="visitForm.visited_at"
                                type="datetime-local"
                                class="w-full bg-surface-input border border-border-default rounded-[4px] px-3 py-2 text-[12px] text-ink-primary focus:border-border-focus focus:outline-none min-h-[44px]"
                            />
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] text-ink-tertiary mb-1">Notes</label>
                        <textarea
                            v-model="visitForm.notes"
                            rows="3"
                            placeholder="Visit notes..."
                            class="w-full bg-surface-input border border-border-default rounded-[4px] px-3 py-2 text-[12px] text-ink-primary placeholder-ink-muted focus:border-border-focus focus:outline-none resize-none"
                        />
                    </div>
                    <div class="flex justify-end gap-2">
                        <button
                            @click="showVisitForm = false"
                            class="px-3 py-1.5 text-[12px] text-ink-tertiary hover:text-ink-secondary transition-colors min-h-[36px]"
                        >Cancel</button>
                        <button
                            @click="submitVisit"
                            :disabled="visitSubmitting"
                            class="px-4 py-1.5 text-[12px] font-medium text-surface-base bg-accent hover:bg-accent-hover rounded-[4px] transition-colors disabled:opacity-50 min-h-[36px]"
                        >{{ visitSubmitting ? 'Saving...' : 'Save Visit' }}</button>
                    </div>
                </div>
            </Transition>

            <!-- Interactions List -->
            <div v-if="localInteractions.length === 0" class="bg-surface-card border border-border-default rounded-[4px] p-8 text-center">
                <Footprints class="w-8 h-8 text-ink-muted mx-auto mb-2" />
                <p class="text-[13px] text-ink-tertiary">No interactions recorded yet.</p>
            </div>

            <div v-else class="space-y-1.5">
                <div
                    v-for="interaction in localInteractions"
                    :key="interaction.id"
                    class="bg-surface-card border border-border-default rounded-[4px] p-3"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2">
                                <span v-if="interaction.visit_type" class="text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em] px-1.5 py-0.5 rounded-[3px] bg-surface-elevated">
                                    {{ visitTypeLabels[interaction.visit_type] ?? interaction.visit_type }}
                                </span>
                                <span v-else class="text-[10px] font-medium text-accent uppercase tracking-[0.08em] px-1.5 py-0.5 rounded-[3px] bg-accent-muted">
                                    Note
                                </span>
                                <span v-if="interaction.user" class="text-[10px] text-ink-muted">
                                    by {{ interaction.user.name }}
                                </span>
                            </div>
                            <div v-if="interaction.voting_preference" class="mt-1.5">
                                <span class="text-[10px] text-ink-muted uppercase tracking-wide">Preference:</span>
                                <span class="text-[12px] text-ink-secondary ml-1">{{ interaction.voting_preference }}</span>
                            </div>
                            <div v-if="interaction.needs" class="mt-1">
                                <span class="text-[10px] text-ink-muted uppercase tracking-wide">Needs:</span>
                                <span class="text-[12px] text-ink-secondary ml-1">{{ interaction.needs }}</span>
                            </div>
                            <p v-if="interaction.other_details" class="text-[12px] text-ink-secondary mt-1 leading-relaxed">{{ interaction.other_details }}</p>
                        </div>
                        <div class="flex items-center gap-1 text-ink-muted shrink-0">
                            <Clock class="w-3 h-3" />
                            <span class="text-[10px]">{{ formatDate(interaction.visited_at ?? interaction.created_at) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab: Calls -->
        <div v-if="activeTab === 'calls'" class="space-y-3">
            <h2 class="text-[13px] font-medium text-ink-secondary">Call History</h2>

            <div v-if="callLogs.length === 0" class="bg-surface-card border border-border-default rounded-[4px] p-8 text-center">
                <Phone class="w-8 h-8 text-ink-muted mx-auto mb-2" />
                <p class="text-[13px] text-ink-tertiary">No calls recorded yet.</p>
            </div>

            <div v-else class="space-y-1.5">
                <div
                    v-for="log in callLogs"
                    :key="log.id"
                    class="bg-surface-card border border-border-default rounded-[4px] p-3"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span
                                    class="text-[10px] font-medium px-1.5 py-0.5 rounded-[3px]"
                                    :class="outcomeColor(log.outcome)"
                                >{{ outcomeLabel(log.outcome) }}</span>
                                <span v-if="log.user" class="text-[10px] text-ink-muted">
                                    by {{ log.user.name }}
                                </span>
                            </div>
                            <p v-if="log.notes" class="text-[12px] text-ink-secondary mt-1.5 leading-relaxed">{{ log.notes }}</p>
                            <div v-if="log.callback_at" class="flex items-center gap-1 mt-1.5 text-warning">
                                <Clock class="w-3 h-3" />
                                <span class="text-[10px] font-medium">Callback: {{ formatDate(log.callback_at) }}</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-1 text-ink-muted shrink-0">
                            <Clock class="w-3 h-3" />
                            <span class="text-[10px]">{{ formatDate(log.created_at) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
