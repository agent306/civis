<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch, computed } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { Search, MapPin, Navigation } from 'lucide-vue-next';
import type { Address, PaginatedData } from '@/types';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    addresses: PaginatedData<Address>;
    filters: { search?: string };
}>();

const search = ref(props.filters.search ?? '');

let debounce: ReturnType<typeof setTimeout>;
watch(search, (val) => {
    clearTimeout(debounce);
    debounce = setTimeout(() => {
        router.get('/addresses', val ? { search: val } : {}, {
            preserveState: true,
            replace: true,
        });
    }, 300);
});

const pageInfo = computed(() => {
    const start = (props.addresses.current_page - 1) * props.addresses.per_page + 1;
    const end = Math.min(start + props.addresses.data.length - 1, props.addresses.total);
    return `${start}–${end} of ${props.addresses.total.toLocaleString()}`;
});
</script>

<template>
    <Head title="Addresses" />
    <div class="space-y-3">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <h1 class="text-[14px] font-semibold text-ink-primary">Addresses</h1>
                <span class="text-[10px] font-mono text-ink-muted px-1.5 py-0.5 rounded-[3px] bg-surface-elevated border border-border-default">
                    {{ props.addresses.total.toLocaleString() }}
                </span>
            </div>
            <span v-if="addresses.data.length" class="text-[11px] text-ink-muted font-mono">{{ pageInfo }}</span>
        </div>

        <!-- Search -->
        <div class="relative">
            <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-ink-muted" />
            <input
                v-model="search"
                type="text"
                placeholder="Search addresses..."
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
                        <th class="text-left px-3 py-2 text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em]">Name (DV)</th>
                        <th class="text-left px-3 py-2 text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em]">Road</th>
                        <th class="text-left px-3 py-2 text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em]">District</th>
                        <th class="text-right px-3 py-2 text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em]">Postal</th>
                        <th class="text-center px-3 py-2 text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em] w-8">Geo</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="address in addresses.data"
                        :key="address.id"
                        class="border-b border-border-subtle last:border-b-0 hover:bg-surface-elevated transition-colors cursor-pointer"
                        @click="router.visit(`/addresses/${address.id}`)"
                    >
                        <td class="px-3 py-2.5 text-[13px] font-medium text-ink-primary">{{ address.name }}</td>
                        <td class="px-3 py-2.5 text-[13px] text-ink-secondary font-dv" dir="rtl">{{ address.name_dv }}</td>
                        <td class="px-3 py-2.5 text-[12px] text-ink-tertiary">{{ address.road ?? '—' }}</td>
                        <td class="px-3 py-2.5 text-[12px] text-ink-tertiary">{{ address.district?.name ?? '—' }}</td>
                        <td class="px-3 py-2.5 text-[12px] text-ink-secondary font-mono text-right">{{ address.postalcode ?? '—' }}</td>
                        <td class="px-3 py-2.5 text-center">
                            <Navigation v-if="address.lat && address.lng" class="w-3 h-3 text-success mx-auto" />
                            <span v-else class="text-ink-muted text-[12px]">—</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Cards — Mobile -->
        <div class="lg:hidden space-y-1.5">
            <Link
                v-for="address in addresses.data"
                :key="address.id"
                :href="`/addresses/${address.id}`"
                class="flex items-center gap-3 p-3 rounded-[4px] bg-surface-card border border-border-default
                       hover:bg-surface-elevated transition-colors min-h-[44px]"
            >
                <div class="w-8 h-8 rounded-[4px] bg-success-muted flex items-center justify-center shrink-0">
                    <MapPin class="w-4 h-4 text-success" />
                </div>
                <div class="flex-1 min-w-0">
                    <div class="text-[13px] font-medium text-ink-primary truncate">{{ address.name }}</div>
                    <div class="flex items-center gap-2 text-[11px] text-ink-tertiary mt-0.5">
                        <span dir="rtl" class="font-dv">{{ address.name_dv }}</span>
                        <span v-if="address.road" class="text-ink-muted">·</span>
                        <span v-if="address.road">{{ address.road }}</span>
                    </div>
                </div>
                <Navigation v-if="address.lat && address.lng" class="w-3.5 h-3.5 text-ink-muted shrink-0" />
            </Link>
        </div>

        <!-- Pagination -->
        <div v-if="addresses.last_page > 1" class="flex items-center justify-center gap-1 pt-2">
            <Link
                v-for="link in addresses.links"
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
