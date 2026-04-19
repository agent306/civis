<script setup lang="ts">
import { ref, watch, onMounted, onUnmounted, computed } from 'vue';
import {
    Combobox,
    ComboboxInput,
    ComboboxOptions,
    ComboboxOption,
    Dialog,
    DialogPanel,
    TransitionRoot,
    TransitionChild,
} from '@headlessui/vue';
import { Search, User, MapPin, X } from 'lucide-vue-next';
import { usePrivacyStore } from '@/stores/privacy';
import { maskName, maskID, maskPhone } from '@/utils/masker';
import type { SearchResult, Voter, Address } from '@/types';

const emit = defineEmits<{
    (e: 'select-address', address: Address & { relevance: number }): void;
    (e: 'select-voter', voter: Voter & { relevance: number }): void;
}>();

const isOpen = ref(false);
const query = ref('');
const results = ref<SearchResult>({ voters: [], addresses: [] });
const loading = ref(false);
const privacy = usePrivacyStore();

let debounceTimer: ReturnType<typeof setTimeout>;

watch(query, (val) => {
    clearTimeout(debounceTimer);
    if (val.length < 2) {
        results.value = { voters: [], addresses: [] };
        return;
    }
    loading.value = true;
    debounceTimer = setTimeout(async () => {
        try {
            const response = await fetch(`/search?q=${encodeURIComponent(val)}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (response.ok) {
                results.value = await response.json();
            }
        } finally {
            loading.value = false;
        }
    }, 200);
});

type ResultItem =
    | { type: 'voter'; data: Voter & { relevance: number } }
    | { type: 'address'; data: Address & { relevance: number } };

const allResults = computed<ResultItem[]>(() => {
    const items: ResultItem[] = [];
    results.value.voters.forEach(v => items.push({ type: 'voter', data: v }));
    results.value.addresses.forEach(a => items.push({ type: 'address', data: a }));
    return items;
});

function onSelect(item: ResultItem | null) {
    if (!item) return;
    if (item.type === 'address') {
        emit('select-address', item.data as Address & { relevance: number });
    } else {
        emit('select-voter', item.data as Voter & { relevance: number });
    }
    isOpen.value = false;
    query.value = '';
}

function handleKeydown(e: KeyboardEvent) {
    if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
        e.preventDefault();
        isOpen.value = !isOpen.value;
    }
}

onMounted(() => document.addEventListener('keydown', handleKeydown));
onUnmounted(() => document.removeEventListener('keydown', handleKeydown));

function displayVoterName(name: string): string {
    return privacy.isLocked ? maskName(name) : name;
}

function displayVoterId(id: string): string {
    return privacy.isLocked ? maskID(id) : id;
}

function displayPhone(phone: string): string {
    return privacy.isLocked ? maskPhone(phone) : phone;
}

defineExpose({ open: () => { isOpen.value = true; } });
</script>

<template>
    <!-- Trigger button -->
    <button
        @click="isOpen = true"
        class="flex items-center gap-2 px-3 py-2 rounded-lg bg-surface-elevated border border-border-default
               text-ink-tertiary hover:text-ink-secondary hover:border-border-emphasis transition-all
               text-sm min-h-[44px] w-full lg:w-80"
    >
        <Search class="w-4 h-4 shrink-0" />
        <span class="flex-1 text-left">Search voters, addresses...</span>
        <kbd class="hidden lg:inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded bg-surface-base border border-border-default text-ink-muted text-xs font-mono">
            ⌘K
        </kbd>
    </button>

    <TransitionRoot :show="isOpen" as="template">
        <Dialog @close="isOpen = false" class="relative z-[100]">
            <!-- Backdrop -->
            <TransitionChild
                enter="ease-out duration-200"
                enter-from="opacity-0"
                enter-to="opacity-100"
                leave="ease-in duration-150"
                leave-from="opacity-100"
                leave-to="opacity-0"
            >
                <div class="fixed inset-0 bg-black/60 backdrop-blur-sm" />
            </TransitionChild>

            <!-- Panel -->
            <div class="fixed inset-0 lg:p-4 lg:pt-[15vh] flex items-end lg:items-start justify-center">
                <TransitionChild
                    enter="ease-out duration-200"
                    enter-from="opacity-0 translate-y-4 lg:translate-y-0 lg:scale-95"
                    enter-to="opacity-100 translate-y-0 lg:scale-100"
                    leave="ease-in duration-150"
                    leave-from="opacity-100 translate-y-0 lg:scale-100"
                    leave-to="opacity-0 translate-y-4 lg:translate-y-0 lg:scale-95"
                >
                    <DialogPanel class="w-full lg:max-w-xl bg-surface-card border-t lg:border border-border-default lg:rounded-xl overflow-hidden shadow-2xl max-h-[85vh] lg:max-h-[60vh] flex flex-col rounded-t-2xl lg:rounded-t-xl">
                        <Combobox @update:modelValue="onSelect" nullable>
                            <!-- Input -->
                            <div class="flex items-center gap-3 px-4 border-b border-border-default">
                                <Search class="w-5 h-5 text-ink-tertiary shrink-0" />
                                <ComboboxInput
                                    :value="query"
                                    @change="query = ($event.target as HTMLInputElement).value"
                                    placeholder="Search voters, addresses, IDs..."
                                    class="flex-1 bg-transparent border-none outline-none text-ink-primary placeholder:text-ink-muted py-4 text-base"
                                />
                                <button
                                    v-if="query"
                                    @click="query = ''"
                                    class="p-1 rounded hover:bg-surface-elevated"
                                >
                                    <X class="w-4 h-4 text-ink-tertiary" />
                                </button>
                            </div>

                            <!-- Results -->
                            <ComboboxOptions
                                static
                                class="overflow-y-auto flex-1 py-2"
                            >
                                <div v-if="loading" class="px-4 py-8 text-center text-ink-tertiary text-sm">
                                    Searching...
                                </div>

                                <div v-else-if="query.length >= 2 && allResults.length === 0" class="px-4 py-8 text-center text-ink-tertiary text-sm">
                                    No results found
                                </div>

                                <div v-else-if="query.length < 2 && query.length > 0" class="px-4 py-8 text-center text-ink-tertiary text-sm">
                                    Type at least 2 characters
                                </div>

                                <!-- Voters -->
                                <div v-if="results.voters.length > 0">
                                    <div class="px-4 py-2 text-xs font-medium text-ink-muted uppercase tracking-wider">
                                        Voters
                                    </div>
                                    <ComboboxOption
                                        v-for="voter in results.voters"
                                        :key="voter.voter_id"
                                        :value="{ type: 'voter', data: voter }"
                                        v-slot="{ active }"
                                    >
                                        <div
                                            class="flex items-center gap-3 px-4 py-3 cursor-pointer transition-colors min-h-[44px]"
                                            :class="active ? 'bg-surface-elevated' : ''"
                                        >
                                            <div class="w-8 h-8 rounded-full bg-accent/10 flex items-center justify-center shrink-0">
                                                <User class="w-4 h-4 text-accent" />
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <div class="text-sm font-medium text-ink-primary truncate">
                                                    {{ displayVoterName(voter.name) }}
                                                </div>
                                                <div class="text-xs text-ink-tertiary flex gap-2">
                                                    <span class="font-mono">{{ displayVoterId(voter.voter_id) }}</span>
                                                    <span v-if="voter.mobile">· {{ displayPhone(voter.mobile) }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </ComboboxOption>
                                </div>

                                <!-- Addresses -->
                                <div v-if="results.addresses.length > 0">
                                    <div class="px-4 py-2 text-xs font-medium text-ink-muted uppercase tracking-wider">
                                        Addresses
                                    </div>
                                    <ComboboxOption
                                        v-for="address in results.addresses"
                                        :key="address.id"
                                        :value="{ type: 'address', data: address }"
                                        v-slot="{ active }"
                                    >
                                        <div
                                            class="flex items-center gap-3 px-4 py-3 cursor-pointer transition-colors min-h-[44px]"
                                            :class="active ? 'bg-surface-elevated' : ''"
                                        >
                                            <div class="w-8 h-8 rounded-full bg-success/10 flex items-center justify-center shrink-0">
                                                <MapPin class="w-4 h-4 text-success" />
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <div class="text-sm font-medium text-ink-primary truncate">
                                                    {{ address.name }}
                                                </div>
                                                <div class="text-xs text-ink-tertiary">
                                                    <span dir="rtl" class="inline-block font-dv">{{ address.name_dv }}</span>
                                                    <span v-if="address.road"> · {{ address.road }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </ComboboxOption>
                                </div>
                            </ComboboxOptions>
                        </Combobox>
                    </DialogPanel>
                </TransitionChild>
            </div>
        </Dialog>
    </TransitionRoot>
</template>
