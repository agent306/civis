<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PrivacyLayer from '@/Components/PrivacyLayer.vue';
import { maskName, maskID, maskPhone } from '@/utils/masker';
import { ArrowLeft, User, Fingerprint, MapPin, Vote } from 'lucide-vue-next';
import type { Voter } from '@/types';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    voter: Voter;
}>();

interface LedgerField {
    label: string;
    value: string | number | null | undefined;
    mono?: boolean;
    mask?: ((val: string) => string) | null;
}

interface LedgerSection {
    title: string;
    icon: typeof Fingerprint;
    fields: LedgerField[];
}

const sections: LedgerSection[] = [
    {
        title: 'Core Identity',
        icon: Fingerprint,
        fields: [
            { label: 'Voter ID', value: props.voter.voter_id, mono: true, mask: maskID },
            { label: 'Full Name', value: props.voter.name, mask: maskName },
            { label: 'Gender', value: props.voter.gender === 'M' ? 'Male' : 'Female' },
            { label: 'Age', value: props.voter.age, mono: true },
            { label: 'Mobile', value: props.voter.mobile, mono: true, mask: maskPhone },
        ],
    },
    {
        title: 'Location',
        icon: MapPin,
        fields: [
            { label: 'Atoll', value: props.voter.island?.atoll?.name },
            { label: 'Island', value: props.voter.island?.name },
            { label: 'House', value: props.voter.address?.name },
        ],
    },
    {
        title: 'Political Data',
        icon: Vote,
        fields: [
            { label: 'Party', value: props.voter.party?.name },
            { label: 'Constituency', value: props.voter.voter_box?.consit },
            { label: 'Ballot Box', value: props.voter.voter_box?.box_name },
        ],
    },
];
</script>

<template>
    <Head :title="voter.name" />
    <div class="space-y-3">
        <!-- Back -->
        <Link href="/voters" class="inline-flex items-center gap-1.5 text-[12px] text-ink-tertiary hover:text-ink-secondary transition-colors min-h-[44px]">
            <ArrowLeft class="w-3.5 h-3.5" />
            Voters
        </Link>

        <!-- Profile Header -->
        <div class="bg-surface-card border border-border-default rounded-[4px] p-4 flex items-center gap-4">
            <div v-if="voter.photo" class="w-14 h-14 rounded-[4px] overflow-hidden shrink-0 border border-border-default">
                <PrivacyLayer :value="voter.photo" masked-value="" :is-image="true" />
            </div>
            <div v-else class="w-14 h-14 rounded-[4px] bg-accent-muted flex items-center justify-center shrink-0 border border-border-default">
                <User class="w-6 h-6 text-accent" />
            </div>
            <div class="flex-1 min-w-0">
                <h1 class="text-[16px] font-semibold text-ink-primary truncate">
                    <PrivacyLayer :value="voter.name" :masked-value="maskName(voter.name)" />
                </h1>
                <div class="flex items-center gap-2 mt-1">
                    <span class="text-[12px] text-ink-tertiary font-mono">
                        <PrivacyLayer :value="voter.voter_id" :masked-value="maskID(voter.voter_id)" />
                    </span>
                    <span v-if="voter.party" class="text-[10px] text-ink-tertiary px-1.5 py-0.5 rounded-[3px] bg-surface-elevated border border-border-subtle">
                        {{ voter.party.name }}
                    </span>
                </div>
            </div>
            <div class="hidden sm:flex flex-col items-end gap-0.5">
                <span class="text-[11px] text-ink-muted">{{ voter.gender === 'M' ? 'Male' : 'Female' }}</span>
                <span v-if="voter.age" class="text-[13px] font-mono text-ink-secondary">{{ voter.age }}y</span>
            </div>
        </div>

        <!-- Ledger Sections -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-2">
            <div
                v-for="section in sections"
                :key="section.title"
                class="bg-surface-card border border-border-default rounded-[4px] overflow-hidden"
            >
                <!-- Section Header -->
                <div class="flex items-center gap-2 px-3 py-2 border-b border-border-default">
                    <component :is="section.icon" class="w-3 h-3 text-ink-muted" />
                    <span class="text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em]">{{ section.title }}</span>
                </div>

                <!-- Fields -->
                <div>
                    <div
                        v-for="(field, idx) in section.fields"
                        :key="field.label"
                        class="flex items-center justify-between px-3 py-2.5"
                        :class="idx < section.fields.length - 1 ? 'border-b border-border-subtle' : ''"
                    >
                        <span class="text-[11px] text-ink-tertiary">{{ field.label }}</span>
                        <span
                            class="text-[12px] text-ink-primary"
                            :class="field.mono ? 'font-mono' : 'font-medium'"
                        >
                            <template v-if="field.mask && field.value">
                                <PrivacyLayer
                                    :value="String(field.value)"
                                    :masked-value="field.mask(String(field.value))"
                                />
                            </template>
                            <template v-else>
                                {{ field.value ?? '—' }}
                            </template>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
