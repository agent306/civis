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
import { Search, User, MapPin, X, CornerDownLeft } from 'lucide-vue-next';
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

const resultCount = computed(() => allResults.value.length);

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
    <!-- Trigger -->
    <button
        @click="isOpen = true"
        class="flex items-center gap-2.5 px-3 py-2 rounded-[4px] bg-surface-card border border-border-default
               text-ink-tertiary hover:text-ink-secondary hover:border-border-emphasis
               text-sm min-h-[44px] w-full lg:w-72 transition-colors duration-150"
    >
        <Search class="w-3.5 h-3.5 shrink-0" />
        <span class="flex-1 text-left text-[13px]">Search...</span>
        <kbd class="hidden lg:inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded-[3px] bg-surface-base border border-border-default text-ink-muted text-[10px] font-mono tracking-wide">
            ⌘K
        </kbd>
    </button>

    <TransitionRoot :show="isOpen" as="template">
        <Dialog @close="isOpen = false" class="relative z-[100]">
            <!-- Backdrop -->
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

            <!-- Panel — mobile: full screen bottom-aligned input, desktop: centered modal -->
            <div class="fixed inset-0 flex items-end lg:items-start lg:justify-center lg:pt-[18vh]">
                <TransitionChild
                    enter="duration-200"
                    enter-from="opacity-0 translate-y-8 lg:translate-y-0 lg:scale-[0.97]"
                    enter-to="opacity-100 translate-y-0 lg:scale-100"
                    leave="duration-150"
                    leave-from="opacity-100 translate-y-0 lg:scale-100"
                    leave-to="opacity-0 translate-y-8 lg:translate-y-0 lg:scale-[0.97]"
                >
                    <DialogPanel class="w-full lg:max-w-[560px] bg-surface-card border-t lg:border border-border-default lg:rounded-[6px] overflow-hidden shadow-2xl max-h-[90vh] lg:max-h-[420px] flex flex-col">
                        <Combobox @update:modelValue="onSelect" nullable>
                            <!-- Input Row -->
                            <div class="flex items-center gap-3 px-4 h-12 border-b border-border-default">
                                <Search class="w-4 h-4 text-ink-muted shrink-0" />
                                <ComboboxInput
                                    :value="query"
                                    @change="query = ($event.target as HTMLInputElement).value"
                                    placeholder="Search voters, addresses, IDs..."
                                    class="flex-1 bg-transparent border-none outline-none text-ink-primary placeholder:text-ink-muted text-[13px] font-sans"
                                    autofocus
                                />
                                <button
                                    v-if="query"
                                    @click="query = ''"
                                    class="p-1 rounded-[3px] hover:bg-surface-elevated transition-colors"
                                >
                                    <X class="w-3.5 h-3.5 text-ink-tertiary" />
                                </button>
                            </div>

                            <!-- Results -->
                            <ComboboxOptions
                                static
                                class="overflow-y-auto flex-1"
                            >
                                <!-- Loading State -->
                                <div v-if="loading" class="flex items-center justify-center py-12">
                                    <div class="w-4 h-4 border-2 border-ink-muted border-t-ink-secondary rounded-full animate-spin" />
                                </div>

                                <!-- No Results -->
                                <div v-else-if="query.length >= 2 && allResults.length === 0" class="px-4 py-12 text-center">
                                    <p class="text-[13px] text-ink-tertiary">No results for "<span class="text-ink-secondary">{{ query }}</span>"</p>
                                </div>

                                <!-- Min Characters -->
                                <div v-else-if="query.length < 2 && query.length > 0" class="px-4 py-12 text-center">
                                    <p class="text-[13px] text-ink-muted">Type at least 2 characters</p>
                                </div>

                                <!-- Idle State -->
                                <div v-else-if="query.length === 0" class="px-4 py-12 text-center">
                                    <p class="text-[13px] text-ink-muted">Start typing to search</p>
                                </div>

                                <!-- Voter Results -->
                                <div v-if="results.voters.length > 0">
                                    <div class="px-3 py-2 text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em]">
                                        Voters
                                    </div>
                                    <ComboboxOption
                                        v-for="voter in results.voters"
                                        :key="voter.voter_id"
                                        :value="{ type: 'voter', data: voter }"
                                        v-slot="{ active }"
                                    >
                                        <div
                                            class="flex items-center gap-3 px-3 py-2.5 cursor-pointer transition-colors min-h-[44px]"
                                            :class="active ? 'bg-surface-elevated' : ''"
                                        >
                                            <div class="w-7 h-7 rounded-[4px] bg-accent-muted flex items-center justify-center shrink-0">
                                                <User class="w-3.5 h-3.5 text-accent" />
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <div class="text-[13px] font-medium text-ink-primary truncate">
                                                    {{ displayVoterName(voter.name) }}
                                                </div>
                                                <div class="text-[11px] text-ink-tertiary flex gap-1.5 mt-0.5">
                                                    <span class="font-mono">{{ displayVoterId(voter.voter_id) }}</span>
                                                    <span v-if="voter.mobile" class="text-ink-muted">·</span>
                                                    <span v-if="voter.mobile" class="font-mono">{{ displayPhone(voter.mobile) }}</span>
                                                </div>
                                            </div>
                                            <CornerDownLeft v-if="active" class="w-3.5 h-3.5 text-ink-muted shrink-0" />
                                        </div>
                                    </ComboboxOption>
                                </div>

                                <!-- Address Results -->
                                <div v-if="results.addresses.length > 0">
                                    <div class="px-3 py-2 text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em]" :class="results.voters.length > 0 ? 'border-t border-border-subtle mt-1 pt-2' : ''">
                                        Addresses
                                    </div>
                                    <ComboboxOption
                                        v-for="address in results.addresses"
                                        :key="address.id"
                                        :value="{ type: 'address', data: address }"
                                        v-slot="{ active }"
                                    >
                                        <div
                                            class="flex items-center gap-3 px-3 py-2.5 cursor-pointer transition-colors min-h-[44px]"
                                            :class="active ? 'bg-surface-elevated' : ''"
                                        >
                                            <div class="w-7 h-7 rounded-[4px] bg-success-muted flex items-center justify-center shrink-0">
                                                <MapPin class="w-3.5 h-3.5 text-success" />
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <div class="text-[13px] font-medium text-ink-primary truncate">{{ address.name }}</div>
                                                <div class="text-[11px] text-ink-tertiary mt-0.5">
                                                    <span dir="rtl" class="font-dv">{{ address.name_dv }}</span>
                                                </div>
                                            </div>
                                            <CornerDownLeft v-if="active" class="w-3.5 h-3.5 text-ink-muted shrink-0" />
                                        </div>
                                    </ComboboxOption>
                                </div>
                            </ComboboxOptions>

                            <!-- Footer -->
                            <div v-if="resultCount > 0" class="flex items-center justify-between px-3 py-2 border-t border-border-default text-[10px] text-ink-muted">
                                <span>{{ resultCount }} result{{ resultCount !== 1 ? 's' : '' }}</span>
                                <div class="flex items-center gap-3">
                                    <span class="flex items-center gap-1"><kbd class="px-1 py-0.5 rounded-[2px] bg-surface-base border border-border-default font-mono">↑↓</kbd> Navigate</span>
                                    <span class="flex items-center gap-1"><kbd class="px-1 py-0.5 rounded-[2px] bg-surface-base border border-border-default font-mono">↵</kbd> Select</span>
                                    <span class="flex items-center gap-1"><kbd class="px-1 py-0.5 rounded-[2px] bg-surface-base border border-border-default font-mono">Esc</kbd> Close</span>
                                </div>
                            </div>
                        </Combobox>
                    </DialogPanel>
                </TransitionChild>
            </div>
        </Dialog>
    </TransitionRoot>
</template>
