<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import SearchPalette from '@/Components/SearchPalette.vue';
import LeafletMap from '@/Components/LeafletMap.vue';
import { Users, MapPin, Search } from 'lucide-vue-next';
import type { Address, Voter, PageProps } from '@/types';

defineOptions({ layout: AppLayout });

const page = usePage<PageProps>();
const selectedAddress = ref<Address | null>(null);
const mapRef = ref<InstanceType<typeof LeafletMap>>();

function onSelectAddress(address: Address & { relevance: number }) {
    selectedAddress.value = address;
}

function onSelectVoter(voter: Voter & { relevance: number }) {
    // Navigate to voter detail or show info
}
</script>

<template>
    <Head title="Dashboard" />
    <div class="space-y-6">
        <!-- Search -->
        <SearchPalette
            @select-address="onSelectAddress"
            @select-voter="onSelectVoter"
        />

        <!-- Map -->
        <div class="h-[50vh] lg:h-[65vh] isolate">
            <LeafletMap
                ref="mapRef"
                :selected-address="selectedAddress"
            />
        </div>

        <!-- Quick Stats -->
        <div class="grid grid-cols-2 lg:grid-cols-3 gap-3">
            <div class="bg-surface-card border border-border-default rounded-xl p-4 space-y-2">
                <div class="flex items-center gap-2 text-ink-tertiary">
                    <Users class="w-4 h-4" />
                    <span class="text-xs font-medium uppercase tracking-wider">Voters</span>
                </div>
                <div class="text-2xl font-semibold text-ink-primary tracking-tight">—</div>
            </div>
            <div class="bg-surface-card border border-border-default rounded-xl p-4 space-y-2">
                <div class="flex items-center gap-2 text-ink-tertiary">
                    <MapPin class="w-4 h-4" />
                    <span class="text-xs font-medium uppercase tracking-wider">Addresses</span>
                </div>
                <div class="text-2xl font-semibold text-ink-primary tracking-tight">—</div>
            </div>
            <div class="hidden lg:block bg-surface-card border border-border-default rounded-xl p-4 space-y-2">
                <div class="flex items-center gap-2 text-ink-tertiary">
                    <Search class="w-4 h-4" />
                    <span class="text-xs font-medium uppercase tracking-wider">Search</span>
                </div>
                <div class="text-sm text-ink-secondary">Cmd+K or tap above</div>
            </div>
        </div>
    </div>
</template>
