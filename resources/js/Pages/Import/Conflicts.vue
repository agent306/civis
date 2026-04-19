<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { ArrowLeft, AlertTriangle, Check, ChevronDown } from 'lucide-vue-next';
import type { StagedConflict } from '@/types';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    batch: string;
    conflicts: Record<string, StagedConflict[]>;
}>();

const resolutions = ref<Record<number, string>>({});
const expandedVoter = ref<string | null>(null);
const resolving = ref(false);

function toggleVoter(voterId: string) {
    expandedVoter.value = expandedVoter.value === voterId ? null : voterId;
}

function selectValue(conflictId: number, value: string) {
    resolutions.value[conflictId] = value;
}

async function resolveAll() {
    const entries = Object.entries(resolutions.value);
    if (entries.length === 0) return;

    resolving.value = true;
    try {
        const response = await fetch('/import/conflicts/resolve', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': decodeURIComponent(
                    document.cookie
                        .split('; ')
                        .find(row => row.startsWith('XSRF-TOKEN='))
                        ?.split('=')[1] ?? ''
                ),
            },
            body: JSON.stringify({
                resolutions: entries.map(([id, chosen_value]) => ({
                    id: Number(id),
                    chosen_value,
                })),
            }),
        });

        if (response.ok) {
            window.location.reload();
        }
    } finally {
        resolving.value = false;
    }
}

const voterIds = Object.keys(props.conflicts);
const totalConflicts = Object.values(props.conflicts).reduce((sum, arr) => sum + arr.length, 0);

const resolvedCount = computed(() => Object.keys(resolutions.value).length);
</script>

<template>
    <Head title="Resolve Conflicts" />
    <div class="space-y-3">
        <!-- Back -->
        <Link href="/import" class="inline-flex items-center gap-1.5 text-[12px] text-ink-tertiary hover:text-ink-secondary transition-colors min-h-[44px]">
            <ArrowLeft class="w-3.5 h-3.5" />
            Import
        </Link>

        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-[14px] font-semibold text-ink-primary">Resolve Conflicts</h1>
                <p class="text-[11px] text-ink-tertiary mt-0.5">
                    <span class="font-mono">{{ voterIds.length }}</span> voter{{ voterIds.length !== 1 ? 's' : '' }} ·
                    <span class="font-mono">{{ totalConflicts }}</span> conflict{{ totalConflicts !== 1 ? 's' : '' }}
                </p>
            </div>
            <button
                @click="resolveAll"
                :disabled="resolvedCount === 0 || resolving"
                :class="[
                    'px-3 py-2 rounded-[4px] text-[12px] font-medium transition-colors min-h-[44px]',
                    resolvedCount > 0 && !resolving
                        ? 'bg-accent text-surface-base hover:bg-accent-hover'
                        : 'bg-surface-elevated text-ink-muted cursor-not-allowed',
                ]"
            >
                {{ resolving ? 'Resolving...' : `Resolve (${resolvedCount})` }}
            </button>
        </div>

        <!-- Empty State -->
        <div v-if="voterIds.length === 0" class="bg-surface-card border border-border-default rounded-[4px] py-12 text-center">
            <Check class="w-8 h-8 text-success mx-auto mb-2" />
            <p class="text-[12px] text-ink-secondary">All conflicts resolved</p>
        </div>

        <!-- Conflict Cards -->
        <div v-else class="space-y-1.5">
            <div
                v-for="voterId in voterIds"
                :key="voterId"
                class="bg-surface-card border border-border-default rounded-[4px] overflow-hidden"
            >
                <!-- Voter Header -->
                <button
                    @click="toggleVoter(voterId)"
                    class="w-full flex items-center justify-between px-3 py-3 hover:bg-surface-elevated transition-colors min-h-[44px]"
                >
                    <div class="flex items-center gap-2.5">
                        <div class="w-7 h-7 rounded-[4px] bg-warning-muted flex items-center justify-center">
                            <AlertTriangle class="w-3.5 h-3.5 text-warning" />
                        </div>
                        <div class="text-left">
                            <div class="text-[12px] font-medium text-ink-primary font-mono">{{ voterId }}</div>
                            <div class="text-[10px] text-ink-muted">{{ conflicts[voterId].length }} field{{ conflicts[voterId].length !== 1 ? 's' : '' }}</div>
                        </div>
                    </div>
                    <ChevronDown
                        :class="['w-4 h-4 text-ink-muted transition-transform duration-200', expandedVoter === voterId ? 'rotate-180' : '']"
                    />
                </button>

                <!-- Conflict Fields -->
                <Transition
                    enter-active-class="transition-all duration-200"
                    enter-from-class="max-h-0 opacity-0"
                    enter-to-class="max-h-[1000px] opacity-100"
                    leave-active-class="transition-all duration-150"
                    leave-from-class="max-h-[1000px] opacity-100"
                    leave-to-class="max-h-0 opacity-0"
                >
                    <div v-if="expandedVoter === voterId" class="border-t border-border-default">
                        <div
                            v-for="conflict in conflicts[voterId]"
                            :key="conflict.id"
                            class="px-3 py-3 border-b border-border-subtle last:border-b-0"
                        >
                            <div class="text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em] mb-2">
                                {{ conflict.field === 'address_id' ? 'address' : conflict.field }}
                            </div>

                            <!-- Address candidates from meta (ambiguous lookup) -->
                            <template v-if="conflict.field === 'address_id' && conflict.meta && conflict.meta.length > 1">
                                <div class="text-[11px] text-ink-secondary mb-2">
                                    Imported "<span class="font-mono font-medium text-ink-primary">{{ conflict.imported_value }}</span>" matched multiple addresses. Select the correct one:
                                </div>
                                <div class="grid grid-cols-1 gap-1.5">
                                    <button
                                        v-for="candidate in conflict.meta"
                                        :key="candidate.id"
                                        @click="selectValue(conflict.id, candidate.id)"
                                        :class="[
                                            'p-2.5 rounded-[4px] border text-left text-[12px] transition-colors min-h-[44px]',
                                            resolutions[conflict.id] === candidate.id
                                                ? 'border-accent bg-accent-muted text-ink-primary'
                                                : 'border-border-default hover:border-border-emphasis text-ink-secondary',
                                        ]"
                                    >
                                        <div class="font-medium">{{ candidate.name }}</div>
                                        <div v-if="candidate.name_dv" class="text-[10px] text-ink-muted mt-0.5" dir="rtl">{{ candidate.name_dv }}</div>
                                    </button>
                                </div>
                            </template>

                            <!-- Standard two-value conflict (including single-match address changes) -->
                            <div v-else class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                                <!-- Current Value -->
                                <button
                                    @click="selectValue(conflict.id, conflict.current_value ?? '')"
                                    :class="[
                                        'p-2.5 rounded-[4px] border text-left text-[12px] transition-colors min-h-[44px]',
                                        resolutions[conflict.id] === (conflict.current_value ?? '')
                                            ? 'border-accent bg-accent-muted text-ink-primary'
                                            : 'border-border-default hover:border-border-emphasis text-ink-secondary',
                                    ]"
                                >
                                    <div class="text-[10px] text-ink-muted mb-1 uppercase tracking-wide">Current</div>
                                    <div class="font-medium font-mono">{{ conflict.current_value || '(empty)' }}</div>
                                </button>

                                <!-- Imported Value -->
                                <button
                                    @click="selectValue(conflict.id, conflict.imported_value ?? '')"
                                    :class="[
                                        'p-2.5 rounded-[4px] border text-left text-[12px] transition-colors min-h-[44px]',
                                        resolutions[conflict.id] === (conflict.imported_value ?? '')
                                            ? 'border-accent bg-accent-muted text-ink-primary'
                                            : 'border-border-default hover:border-border-emphasis text-ink-secondary',
                                    ]"
                                >
                                    <div class="text-[10px] text-ink-muted mb-1 uppercase tracking-wide">Imported</div>
                                    <div class="font-medium font-mono">{{ conflict.imported_value || '(empty)' }}</div>
                                </button>
                            </div>
                        </div>
                    </div>
                </Transition>
            </div>
        </div>
    </div>
</template>
