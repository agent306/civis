<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import LeafletMap from '@/Components/LeafletMap.vue';
import { ArrowLeft, MapPin, Navigation, Hash, Route } from 'lucide-vue-next';
import type { Address } from '@/types';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    address: Address;
}>();
</script>

<template>
    <Head :title="address.name" />
    <div class="space-y-3">
        <!-- Back -->
        <Link href="/addresses" class="inline-flex items-center gap-1.5 text-[12px] text-ink-tertiary hover:text-ink-secondary transition-colors min-h-[44px]">
            <ArrowLeft class="w-3.5 h-3.5" />
            Addresses
        </Link>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-2">
            <!-- Details Panel -->
            <div class="lg:col-span-5 space-y-2">
                <!-- Header Card -->
                <div class="bg-surface-card border border-border-default rounded-[4px] p-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-[4px] bg-success-muted flex items-center justify-center shrink-0">
                            <MapPin class="w-5 h-5 text-success" />
                        </div>
                        <div class="flex-1 min-w-0">
                            <h1 class="text-[15px] font-semibold text-ink-primary truncate">{{ address.name }}</h1>
                            <p class="text-[13px] text-ink-tertiary font-dv mt-0.5" dir="rtl">{{ address.name_dv }}</p>
                        </div>
                    </div>
                </div>

                <!-- Fields -->
                <div class="bg-surface-card border border-border-default rounded-[4px] overflow-hidden">
                    <div class="flex items-center gap-2 px-3 py-2 border-b border-border-default">
                        <Route class="w-3 h-3 text-ink-muted" />
                        <span class="text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em]">Details</span>
                    </div>

                    <div class="flex items-center justify-between px-3 py-2.5 border-b border-border-subtle">
                        <span class="text-[11px] text-ink-tertiary">District</span>
                        <span class="text-[12px] text-ink-primary">
                            {{ address.district?.name ?? '—' }}
                            <span v-if="address.district?.name_dv" dir="rtl" class="text-ink-tertiary ml-1.5 font-dv text-[11px]">{{ address.district.name_dv }}</span>
                        </span>
                    </div>
                    <div class="flex items-center justify-between px-3 py-2.5 border-b border-border-subtle">
                        <span class="text-[11px] text-ink-tertiary">Road</span>
                        <span class="text-[12px] text-ink-primary">
                            {{ address.road ?? '—' }}
                            <span v-if="address.road_dv" dir="rtl" class="text-ink-tertiary ml-1.5 font-dv text-[11px]">{{ address.road_dv }}</span>
                        </span>
                    </div>
                    <div class="flex items-center justify-between px-3 py-2.5 border-b border-border-subtle">
                        <span class="text-[11px] text-ink-tertiary">Postal Code</span>
                        <span class="text-[12px] text-ink-primary font-mono">{{ address.postalcode ?? '—' }}</span>
                    </div>
                    <div class="flex items-center justify-between px-3 py-2.5">
                        <span class="text-[11px] text-ink-tertiary">Coordinates</span>
                        <span class="text-[12px] text-ink-primary font-mono">
                            {{ address.lat && address.lng ? `${address.lat}, ${address.lng}` : '—' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Map -->
            <div v-if="address.lat && address.lng" class="lg:col-span-7 bg-surface-card border border-border-default rounded-[4px] overflow-hidden">
                <div class="flex items-center justify-between px-3 py-2 border-b border-border-default">
                    <span class="text-[11px] font-medium text-ink-secondary uppercase tracking-[0.06em]">Location</span>
                    <Navigation class="w-3 h-3 text-ink-muted" />
                </div>
                <div class="h-[300px] lg:h-[380px]">
                    <LeafletMap :selected-address="address" :compact="true" />
                </div>
            </div>
        </div>
    </div>
</template>
