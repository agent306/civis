<script setup lang="ts">
import { ref, watch } from 'vue';
import {
    Dialog,
    DialogPanel,
    TransitionRoot,
    TransitionChild,
} from '@headlessui/vue';
import { X, Save, MessageSquare, Heart, FileText, Loader2, Clock } from 'lucide-vue-next';
import { usePrivacyStore } from '@/stores/privacy';
import { maskName, maskID } from '@/utils/masker';
import type { Voter, VoterInteraction } from '@/types';

const props = defineProps<{
    voter: Voter | null;
    open: boolean;
    saveUrl: string;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'saved', interaction: VoterInteraction): void;
}>();

const privacy = usePrivacyStore();
const saving = ref(false);
const loadingLatest = ref(false);
const latestInteraction = ref<VoterInteraction | null>(null);

const votingPreference = ref('');
const needs = ref('');
const otherDetails = ref('');

watch(() => props.voter, (voter) => {
    if (!voter) return;
    votingPreference.value = '';
    needs.value = '';
    otherDetails.value = '';
    latestInteraction.value = null;
});

watch(() => props.open, async (isOpen) => {
    if (isOpen && props.voter) {
        await fetchLatestInteraction(props.voter.voter_id);
    }
});

async function fetchLatestInteraction(voterId: string) {
    loadingLatest.value = true;
    try {
        const response = await fetch(`${props.saveUrl}/${voterId}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (response.ok) {
            const data = await response.json();
            latestInteraction.value = data.interactions.length > 0 ? data.interactions[0] : null;
        }
    } finally {
        loadingLatest.value = false;
    }
}

function formatDate(dateStr: string): string {
    const date = new Date(dateStr);
    return date.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' })
        + ' · ' + date.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' });
}

async function save() {
    if (!props.voter || saving.value) return;
    saving.value = true;

    try {
        const token = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
        const response = await fetch(`${props.saveUrl}/${props.voter.voter_id}`, {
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
                visit_type: 'door_to_door',
            }),
        });

        if (response.ok) {
            const data = await response.json();
            emit('saved', data.interaction);
            emit('close');
        }
    } finally {
        saving.value = false;
    }
}

function displayName(name: string): string {
    return privacy.isLocked ? maskName(name) : name;
}

function displayId(id: string): string {
    return privacy.isLocked ? maskID(id) : id;
}
</script>

<template>
    <TransitionRoot :show="open" as="template">
        <Dialog @close="emit('close')" class="relative z-[110]">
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

            <div class="fixed inset-0 overflow-y-auto">
                <div class="flex min-h-full items-end lg:items-center lg:justify-center">
                <TransitionChild
                    as="div"
                    class="w-full lg:max-w-md"
                    enter="duration-200"
                    enter-from="opacity-0 translate-y-full lg:translate-y-0 lg:scale-95"
                    enter-to="opacity-100 translate-y-0 lg:scale-100"
                    leave="duration-150"
                    leave-from="opacity-100 translate-y-0 lg:scale-100"
                    leave-to="opacity-0 translate-y-full lg:translate-y-0 lg:scale-95"
                >
                    <DialogPanel class="w-full bg-surface-card border-t lg:border border-border-default lg:rounded-[6px] overflow-hidden shadow-2xl">
                        <!-- Header -->
                        <div class="flex items-center justify-between px-4 py-3 border-b border-border-default">
                            <div v-if="voter" class="flex-1 min-w-0">
                                <h3 class="text-[13px] font-semibold text-ink-primary truncate">
                                    {{ displayName(voter.name) }}
                                </h3>
                                <p class="text-[11px] font-mono text-ink-tertiary mt-0.5">
                                    {{ displayId(voter.voter_id) }}
                                    <span v-if="voter.party" class="ml-2 text-accent">{{ voter.party.name }}</span>
                                </p>
                            </div>
                            <button
                                @click="emit('close')"
                                class="p-2 -mr-1 rounded-[4px] text-ink-muted hover:text-ink-secondary hover:bg-surface-elevated transition-colors min-h-[44px] min-w-[44px] flex items-center justify-center"
                            >
                                <X class="w-4 h-4" />
                            </button>
                        </div>

                        <!-- Body -->
                        <div class="px-4 py-3 space-y-3">
                            <!-- Voting Preference -->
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

                            <!-- Needs -->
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

                            <!-- Other Details -->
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
                        </div>

                        <!-- Latest Interaction -->
                        <div v-if="loadingLatest" class="px-4 py-3 border-t border-border-subtle">
                            <div class="flex items-center gap-2 text-ink-muted">
                                <Loader2 class="w-3 h-3 animate-spin" />
                                <span class="text-[11px]">Loading previous interaction...</span>
                            </div>
                        </div>
                        <div v-else-if="latestInteraction" class="px-4 py-3 border-t border-border-subtle">
                            <div class="flex items-center gap-1.5 mb-2">
                                <Clock class="w-3 h-3 text-ink-tertiary" />
                                <span class="text-[11px] font-medium text-ink-tertiary uppercase tracking-[0.06em]">Latest Interaction</span>
                                <span class="ml-auto text-[10px] text-ink-muted font-mono">{{ formatDate(latestInteraction.created_at) }}</span>
                            </div>
                            <div class="space-y-1.5 rounded-[4px] bg-surface-elevated/50 px-3 py-2">
                                <p v-if="latestInteraction.voting_preference" class="text-[12px] text-ink-secondary">
                                    <span class="text-ink-muted">Preference:</span> {{ latestInteraction.voting_preference }}
                                </p>
                                <p v-if="latestInteraction.needs" class="text-[12px] text-ink-secondary">
                                    <span class="text-ink-muted">Needs:</span> {{ latestInteraction.needs }}
                                </p>
                                <p v-if="latestInteraction.other_details" class="text-[12px] text-ink-secondary">
                                    <span class="text-ink-muted">Details:</span> {{ latestInteraction.other_details }}
                                </p>
                                <p v-if="!latestInteraction.voting_preference && !latestInteraction.needs && !latestInteraction.other_details" class="text-[11px] text-ink-muted italic">
                                    No details recorded
                                </p>
                            </div>
                        </div>

                        <!-- Footer -->
                        <div class="px-4 py-3 border-t border-border-default flex justify-end gap-2">
                            <button
                                @click="emit('close')"
                                class="px-3.5 py-2 rounded-[4px] text-[12px] font-medium text-ink-secondary
                                       hover:bg-surface-elevated transition-colors min-h-[44px]"
                            >
                                Cancel
                            </button>
                            <button
                                @click="save"
                                :disabled="saving"
                                class="flex items-center gap-1.5 px-4 py-2 rounded-[4px] text-[12px] font-semibold
                                       bg-accent text-surface-base hover:bg-accent-hover transition-colors min-h-[44px]
                                       disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                <Loader2 v-if="saving" class="w-3.5 h-3.5 animate-spin" />
                                <Save v-else class="w-3.5 h-3.5" />
                                Save
                            </button>
                        </div>
                    </DialogPanel>
                </TransitionChild>
                </div>
            </div>
        </Dialog>
    </TransitionRoot>
</template>
