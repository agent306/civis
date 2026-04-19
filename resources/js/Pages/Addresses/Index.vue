<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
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
</script>

<template>
    <Head title="Addresses" />
    <div class="space-y-4">
        <h1 class="text-lg font-semibold text-ink-primary">Addresses</h1>

        <div class="relative">
            <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-ink-tertiary" />
            <input
                v-model="search"
                type="text"
                placeholder="Search addresses..."
                class="w-full pl-10 pr-4 py-3 rounded-xl bg-surface-input border border-border-default
                       text-ink-primary placeholder:text-ink-muted text-sm
                       focus:outline-none focus:border-accent/50 focus:ring-1 focus:ring-accent/20
                       transition-all min-h-[44px]"
            />
        </div>

        <div class="space-y-2">
            <Link
                v-for="address in addresses.data"
                :key="address.id"
                :href="`/addresses/${address.id}`"
                class="flex items-center gap-3 p-4 rounded-xl bg-surface-card border border-border-default
                       hover:bg-surface-elevated hover:border-border-emphasis transition-all min-h-[44px]"
            >
                <div class="w-10 h-10 rounded-full bg-success/10 flex items-center justify-center shrink-0">
                    <MapPin class="w-5 h-5 text-success" />
                </div>
                <div class="flex-1 min-w-0">
                    <div class="text-sm font-medium text-ink-primary truncate">{{ address.name }}</div>
                    <div class="flex items-center gap-2 text-xs text-ink-tertiary mt-0.5">
                        <span dir="rtl" class="font-dv">{{ address.name_dv }}</span>
                        <span v-if="address.road">· {{ address.road }}</span>
                        <span v-if="address.district">· {{ address.district.name }}</span>
                    </div>
                </div>
                <div v-if="address.lat && address.lng" class="shrink-0">
                    <Navigation class="w-4 h-4 text-ink-muted" />
                </div>
            </Link>
        </div>

        <div v-if="addresses.last_page > 1" class="flex items-center justify-center gap-2 pt-4">
            <Link
                v-for="link in addresses.links"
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
