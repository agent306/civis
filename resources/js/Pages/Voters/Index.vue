<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import PrivacyLayer from '@/Components/PrivacyLayer.vue';
import { maskName, maskID, maskPhone } from '@/utils/masker';
import { Search, ChevronLeft, ChevronRight, User } from 'lucide-vue-next';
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
</script>

<template>
    <Head title="Voters" />
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <h1 class="text-lg font-semibold text-ink-primary">Voters</h1>
        </div>

        <!-- Search Bar -->
        <div class="relative">
            <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-ink-tertiary" />
            <input
                v-model="search"
                type="text"
                placeholder="Search voters..."
                class="w-full pl-10 pr-4 py-3 rounded-xl bg-surface-input border border-border-default
                       text-ink-primary placeholder:text-ink-muted text-sm
                       focus:outline-none focus:border-accent/50 focus:ring-1 focus:ring-accent/20
                       transition-all min-h-[44px]"
            />
        </div>

        <!-- Table / Cards -->
        <div class="space-y-2">
            <Link
                v-for="voter in voters.data"
                :key="voter.voter_id"
                :href="`/voters/${voter.voter_id}`"
                class="flex items-center gap-3 p-4 rounded-xl bg-surface-card border border-border-default
                       hover:bg-surface-elevated hover:border-border-emphasis transition-all min-h-[44px]"
            >
                <div class="w-10 h-10 rounded-full bg-accent/10 flex items-center justify-center shrink-0">
                    <User class="w-5 h-5 text-accent" />
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-medium text-ink-primary truncate">
                            <PrivacyLayer :value="voter.name" :masked-value="maskName(voter.name)" />
                        </span>
                        <span v-if="voter.party" class="shrink-0 px-2 py-0.5 rounded-full bg-surface-elevated text-xs text-ink-tertiary border border-border-subtle">
                            {{ voter.party.name }}
                        </span>
                    </div>
                    <div class="flex items-center gap-2 text-xs text-ink-tertiary mt-0.5">
                        <span class="font-mono">
                            <PrivacyLayer :value="voter.voter_id" :masked-value="maskID(voter.voter_id)" />
                        </span>
                        <span v-if="voter.mobile">·
                            <PrivacyLayer :value="voter.mobile" :masked-value="maskPhone(voter.mobile)" />
                        </span>
                        <span v-if="voter.island">· {{ voter.island.name }}</span>
                    </div>
                </div>
                <div class="text-xs text-ink-muted shrink-0">
                    {{ voter.gender === 'M' ? 'Male' : 'Female' }}
                    <span v-if="voter.age"> · {{ voter.age }}</span>
                </div>
            </Link>
        </div>

        <!-- Pagination -->
        <div v-if="voters.last_page > 1" class="flex items-center justify-center gap-2 pt-4">
            <Link
                v-for="link in voters.links"
                :key="link.label"
                :href="link.url ?? '#'"
                :class="[
                    'px-3 py-2 rounded-lg text-sm min-h-[44px] flex items-center transition-all',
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
