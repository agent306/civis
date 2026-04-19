<script setup lang="ts">
import { ref, watch } from 'vue';
import {
    Dialog,
    DialogPanel,
    TransitionRoot,
    TransitionChild,
} from '@headlessui/vue';
import { X, Save, MessageSquare, Heart, FileText, Loader2 } from 'lucide-vue-next';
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
const loadingData = ref(false);

const votingPreference = ref('');
const needs = ref('');
const otherDetails = ref('');

watch(() => props.voter, async (voter) => {
    if (!voter) return;
    votingPreference.value = '';
    needs.value = '';
    otherDetails.value = '';

    loadingData.value = true;
    try {
        const response = await fetch(`${props.saveUrl}/${voter.voter_id}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (response.ok) {
            const data = await response.json();
            if (data.interaction) {
                votingPreference.value = data.interaction.voting_preference ?? '';
                needs.value = data.interaction.needs ?? '';
                otherDetails.value = data.interaction.other_details ?? '';
            }
        }
    } finally {
        loadingData.value = false;
    }
});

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

            <div class="fixed inset-0 flex items-end lg:items-center lg:justify-center">
                <TransitionChild
                    enter="duration-200"
                    enter-from="opacity-0 translate-y-full lg:translate-y-0 lg:scale-95"
                    enter-to="opacity-100 translate-y-0 lg:scale-100"
                    leave="duration-150"
                    leave-from="opacity-100 translate-y-0 lg:scale-100"
                    leave-to="opacity-0 translate-y-full lg:translate-y-0 lg:scale-95"
                >
                    <DialogPanel class="w-full lg:max-w-md bg-surface-card border-t lg:border border-border-default lg:rounded-[6px] overflow-hidden shadow-2xl">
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
                        <div v-if="loadingData" class="flex items-center justify-center py-12">
                            <Loader2 class="w-5 h-5 text-ink-muted animate-spin" />
                        </div>

                        <div v-else class="px-4 py-3 space-y-3">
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
        </Dialog>
    </TransitionRoot>
</template>
