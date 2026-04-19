<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { ArrowLeft, AlertTriangle, Check, ChevronDown, ChevronUp } from 'lucide-vue-next';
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
</script>

<template>
    <Head title="Resolve Conflicts" />
    <div class="space-y-6">
        <Link href="/import" class="inline-flex items-center gap-2 text-sm text-ink-tertiary hover:text-ink-primary transition-colors min-h-[44px]">
            <ArrowLeft class="w-4 h-4" />
            Back to Import
        </Link>

        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-lg font-semibold text-ink-primary">Resolve Conflicts</h1>
                <p class="text-sm text-ink-tertiary mt-1">
                    {{ voterIds.length }} voter(s) with {{ totalConflicts }} conflict(s)
                </p>
            </div>
            <button
                @click="resolveAll"
                :disabled="Object.keys(resolutions).length === 0 || resolving"
                :class="[
                    'px-4 py-2.5 rounded-xl text-sm font-medium transition-all min-h-[44px]',
                    Object.keys(resolutions).length > 0 && !resolving
                        ? 'bg-accent text-surface-base hover:bg-accent-hover'
                        : 'bg-surface-elevated text-ink-muted cursor-not-allowed',
                ]"
            >
                {{ resolving ? 'Resolving...' : `Resolve (${Object.keys(resolutions).length})` }}
            </button>
        </div>

        <!-- Conflict Cards -->
        <div v-if="voterIds.length === 0" class="text-center py-12">
            <Check class="w-12 h-12 text-success mx-auto mb-3" />
            <p class="text-sm text-ink-secondary">All conflicts resolved</p>
        </div>

        <div v-else class="space-y-3">
            <div
                v-for="voterId in voterIds"
                :key="voterId"
                class="bg-surface-card border border-border-default rounded-xl overflow-hidden"
            >
                <!-- Voter Header -->
                <button
                    @click="toggleVoter(voterId)"
                    class="w-full flex items-center justify-between px-4 py-4 hover:bg-surface-elevated transition-colors min-h-[44px]"
                >
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full bg-warning/10 flex items-center justify-center">
                            <AlertTriangle class="w-4 h-4 text-warning" />
                        </div>
                        <div class="text-left">
                            <div class="text-sm font-medium text-ink-primary font-mono">{{ voterId }}</div>
                            <div class="text-xs text-ink-tertiary">{{ conflicts[voterId].length }} field(s)</div>
                        </div>
                    </div>
                    <ChevronDown
                        :class="['w-5 h-5 text-ink-tertiary transition-transform', expandedVoter === voterId ? 'rotate-180' : '']"
                    />
                </button>

                <!-- Conflict Fields -->
                <Transition
                    enter-active-class="transition-all duration-200 ease-out"
                    enter-from-class="max-h-0 opacity-0"
                    enter-to-class="max-h-[1000px] opacity-100"
                    leave-active-class="transition-all duration-150 ease-in"
                    leave-from-class="max-h-[1000px] opacity-100"
                    leave-to-class="max-h-0 opacity-0"
                >
                    <div v-if="expandedVoter === voterId" class="border-t border-border-default">
                        <div
                            v-for="conflict in conflicts[voterId]"
                            :key="conflict.id"
                            class="px-4 py-4 border-b border-border-subtle last:border-b-0"
                        >
                            <div class="text-xs font-medium text-ink-muted uppercase tracking-wider mb-3">
                                {{ conflict.field }}
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <!-- Current Value -->
                                <button
                                    @click="selectValue(conflict.id, conflict.current_value ?? '')"
                                    :class="[
                                        'p-3 rounded-lg border text-left text-sm transition-all min-h-[44px]',
                                        resolutions[conflict.id] === (conflict.current_value ?? '')
                                            ? 'border-accent bg-accent/5 text-ink-primary'
                                            : 'border-border-default hover:border-border-emphasis text-ink-secondary',
                                    ]"
                                >
                                    <div class="text-xs text-ink-muted mb-1">Current</div>
                                    <div class="font-medium">{{ conflict.current_value || '(empty)' }}</div>
                                </button>

                                <!-- Imported Value -->
                                <button
                                    @click="selectValue(conflict.id, conflict.imported_value ?? '')"
                                    :class="[
                                        'p-3 rounded-lg border text-left text-sm transition-all min-h-[44px]',
                                        resolutions[conflict.id] === (conflict.imported_value ?? '')
                                            ? 'border-accent bg-accent/5 text-ink-primary'
                                            : 'border-border-default hover:border-border-emphasis text-ink-secondary',
                                    ]"
                                >
                                    <div class="text-xs text-ink-muted mb-1">Imported</div>
                                    <div class="font-medium">{{ conflict.imported_value || '(empty)' }}</div>
                                </button>
                            </div>
                        </div>
                    </div>
                </Transition>
            </div>
        </div>
    </div>
</template>
