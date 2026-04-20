<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch, computed } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import PrivacyLayer from '@/Components/PrivacyLayer.vue';
import { maskName, maskID, maskPhone } from '@/utils/masker';
import { Search, ChevronLeft, ChevronRight, User, Plus } from 'lucide-vue-next';
import type { Voter, PaginatedData } from '@/types';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    voters: PaginatedData<Voter>;
    filters: { search?: string };
}>();

const search = ref(props.filters.search ?? '');

let debounce: ReturnType<typeof setTimeout>;
watch(search, (val) => {
    clearTimeout(debounce);
    debounce = setTimeout(() => {
        router.get('/voters', val ? { search: val } : {}, {
            preserveState: true,
            replace: true,
        });
    }, 300);
});

const pageInfo = computed(() => {
    const start = (props.voters.current_page - 1) * props.voters.per_page + 1;
    const end = Math.min(start + props.voters.data.length - 1, props.voters.total);
    return `${start}–${end} of ${props.voters.total.toLocaleString()}`;
});
</script>

<template>
    <Head title="Voters" />
    <div class="space-y-3">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <h1 class="text-[14px] font-semibold text-ink-primary">Voters</h1>
                <span class="text-[10px] font-mono text-ink-muted px-1.5 py-0.5 rounded-[3px] bg-surface-elevated border border-border-default">
                    {{ props.voters.total.toLocaleString() }}
                </span>
            </div>
            <div class="flex items-center gap-2">
                <Link
                    href="/voters/create"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-[12px] font-medium text-accent bg-accent-muted hover:bg-accent/20 rounded-[4px] transition-colors min-h-[36px]"
                >
                    <Plus class="w-3 h-3" />
                    Add Voter
                </Link>
                <span v-if="voters.data.length" class="text-[11px] text-ink-muted font-mono">{{ pageInfo }}</span>
            </div>
        </div>

        <!-- Search -->
        <div class="relative">
            <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-ink-muted" />
            <input
                v-model="search"
                type="text"
                placeholder="Search by name, ID, or mobile..."
                class="w-full pl-9 pr-4 py-2.5 rounded-[4px] bg-surface-input border border-border-default
                       text-ink-primary placeholder:text-ink-muted text-[13px]
                       focus:outline-none focus:border-border-focus
                       transition-colors min-h-[44px]"
            />
        </div>

        <!-- Table — Desktop -->
        <div class="hidden lg:block bg-surface-card border border-border-default rounded-[4px] overflow-hidden">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-border-default">
                        <th class="text-left px-3 py-2 text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em]">Name</th>
                        <th class="text-left px-3 py-2 text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em]">Voter ID</th>
                        <th class="text-left px-3 py-2 text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em]">Mobile</th>
                        <th class="text-left px-3 py-2 text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em]">Party</th>
                        <th class="text-left px-3 py-2 text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em]">Location</th>
                        <th class="text-right px-3 py-2 text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em]">Age</th>
                        <th class="text-center px-3 py-2 text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em]">Sex</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="voter in voters.data"
                        :key="voter.voter_id"
                        class="border-b border-border-subtle last:border-b-0 hover:bg-surface-elevated transition-colors cursor-pointer"
                        @click="router.visit(`/voters/${voter.voter_id}`)"
                    >
                        <td class="px-3 py-2.5 text-[13px] font-medium text-ink-primary">
                            <PrivacyLayer :value="voter.name" :masked-value="maskName(voter.name)" />
                        </td>
                        <td class="px-3 py-2.5 text-[12px] text-ink-secondary font-mono">
                            <PrivacyLayer :value="voter.voter_id" :masked-value="maskID(voter.voter_id)" />
                        </td>
                        <td class="px-3 py-2.5 text-[12px] text-ink-secondary font-mono">
                            <template v-if="voter.mobile">
                                <PrivacyLayer :value="voter.mobile" :masked-value="maskPhone(voter.mobile)" />
                            </template>
                            <span v-else class="text-ink-muted">—</span>
                        </td>
                        <td class="px-3 py-2.5">
                            <span v-if="voter.party" class="text-[11px] text-ink-tertiary px-1.5 py-0.5 rounded-[3px] bg-surface-elevated border border-border-subtle">
                                {{ voter.party.name }}
                            </span>
                            <span v-else class="text-ink-muted text-[12px]">—</span>
                        </td>
                        <td class="px-3 py-2.5 text-[12px] text-ink-tertiary">
                            {{ voter.island?.name ?? '—' }}
                        </td>
                        <td class="px-3 py-2.5 text-[12px] text-ink-secondary font-mono text-right">
                            {{ voter.age ?? '—' }}
                        </td>
                        <td class="px-3 py-2.5 text-[11px] text-ink-tertiary text-center font-mono">
                            {{ voter.gender }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Cards — Mobile -->
        <div class="lg:hidden space-y-1.5">
            <Link
                v-for="voter in voters.data"
                :key="voter.voter_id"
                :href="`/voters/${voter.voter_id}`"
                class="flex items-center gap-3 p-3 rounded-[4px] bg-surface-card border border-border-default
                       hover:bg-surface-elevated transition-colors min-h-[44px]"
            >
                <div class="w-8 h-8 rounded-[4px] bg-accent-muted flex items-center justify-center shrink-0">
                    <User class="w-4 h-4 text-accent" />
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="text-[13px] font-medium text-ink-primary truncate">
                            <PrivacyLayer :value="voter.name" :masked-value="maskName(voter.name)" />
                        </span>
                        <span v-if="voter.party" class="shrink-0 text-[10px] text-ink-tertiary px-1.5 py-0.5 rounded-[3px] bg-surface-elevated border border-border-subtle">
                            {{ voter.party.name }}
                        </span>
                    </div>
                    <div class="flex items-center gap-1.5 text-[11px] text-ink-tertiary mt-0.5">
                        <span class="font-mono">
                            <PrivacyLayer :value="voter.voter_id" :masked-value="maskID(voter.voter_id)" />
                        </span>
                        <span v-if="voter.mobile" class="text-ink-muted">·</span>
                        <span v-if="voter.mobile" class="font-mono">
                            <PrivacyLayer :value="voter.mobile" :masked-value="maskPhone(voter.mobile)" />
                        </span>
                    </div>
                </div>
                <div class="text-[11px] text-ink-muted font-mono shrink-0">
                    {{ voter.gender }}<span v-if="voter.age">/{{ voter.age }}</span>
                </div>
            </Link>
        </div>

        <!-- Pagination -->
        <div v-if="voters.last_page > 1" class="flex items-center justify-center gap-1 pt-2">
            <Link
                v-for="link in voters.links"
                :key="link.label"
                :href="link.url ?? '#'"
                :class="[
                    'px-2.5 py-1.5 rounded-[4px] text-[12px] min-h-[32px] flex items-center transition-colors',
                    link.active
                        ? 'bg-accent text-surface-base font-medium'
                        : link.url
                            ? 'text-ink-secondary hover:bg-surface-elevated'
                            : 'text-ink-muted cursor-not-allowed',
                ]"
                v-html="link.label"
                :preserve-state="true"
            />
        </div>
    </div>
</template>
