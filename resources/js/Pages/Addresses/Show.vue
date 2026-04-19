<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import LeafletMap from '@/Components/LeafletMap.vue';
import { ArrowLeft, MapPin } from 'lucide-vue-next';
import type { Address } from '@/types';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    address: Address;
}>();
</script>

<template>
    <Head :title="address.name" />
    <div class="space-y-6">
        <Link href="/addresses" class="inline-flex items-center gap-2 text-sm text-ink-tertiary hover:text-ink-primary transition-colors min-h-[44px]">
            <ArrowLeft class="w-4 h-4" />
            Back to Addresses
        </Link>

        <div class="bg-surface-card border border-border-default rounded-xl overflow-hidden">
            <div class="p-6 border-b border-border-default flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-success/10 flex items-center justify-center shrink-0">
                    <MapPin class="w-6 h-6 text-success" />
                </div>
                <div>
                    <h1 class="text-lg font-semibold text-ink-primary">{{ address.name }}</h1>
                    <p class="text-sm text-ink-tertiary font-dv" dir="rtl">{{ address.name_dv }}</p>
                </div>
            </div>

            <div class="divide-y divide-border-subtle">
                <div class="flex items-center justify-between px-6 py-4">
                    <span class="text-sm text-ink-tertiary">District</span>
                    <span class="text-sm text-ink-primary">{{ address.district?.name ?? '—' }}
                        <span v-if="address.district?.name_dv" dir="rtl" class="text-ink-tertiary ml-2 font-dv">{{ address.district.name_dv }}</span>
                    </span>
                </div>
                <div class="flex items-center justify-between px-6 py-4">
                    <span class="text-sm text-ink-tertiary">Road</span>
                    <span class="text-sm text-ink-primary">{{ address.road ?? '—' }}
                        <span v-if="address.road_dv" dir="rtl" class="text-ink-tertiary ml-2 font-dv">{{ address.road_dv }}</span>
                    </span>
                </div>
                <div class="flex items-center justify-between px-6 py-4">
                    <span class="text-sm text-ink-tertiary">Postal Code</span>
                    <span class="text-sm text-ink-primary font-mono">{{ address.postalcode ?? '—' }}</span>
                </div>
                <div class="flex items-center justify-between px-6 py-4">
                    <span class="text-sm text-ink-tertiary">Coordinates</span>
                    <span class="text-sm text-ink-primary font-mono">
                        {{ address.lat && address.lng ? `${address.lat}, ${address.lng}` : '—' }}
                    </span>
                </div>
            </div>
        </div>

        <div v-if="address.lat && address.lng" class="h-[40vh] lg:h-[50vh]">
            <LeafletMap :selected-address="address" />
        </div>
    </div>
</template>
