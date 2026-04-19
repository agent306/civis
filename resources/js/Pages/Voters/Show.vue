<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PrivacyLayer from '@/Components/PrivacyLayer.vue';
import { maskName, maskID, maskPhone } from '@/utils/masker';
import { ArrowLeft, User } from 'lucide-vue-next';
import type { Voter } from '@/types';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    voter: Voter;
}>();

const fields = [
    { label: 'Voter ID', key: 'voter_id' as const, mask: maskID, value: props.voter.voter_id },
    { label: 'Name', key: 'name' as const, mask: maskName, value: props.voter.name },
    { label: 'Gender', key: 'gender' as const, mask: null, value: props.voter.gender === 'M' ? 'Male' : 'Female' },
    { label: 'Age', key: 'age' as const, mask: null, value: props.voter.age },
    { label: 'Mobile', key: 'mobile' as const, mask: maskPhone, value: props.voter.mobile },
    { label: 'Party', key: 'party_id' as const, mask: null, value: props.voter.party?.name },
    { label: 'Atoll', key: 'island_id' as const, mask: null, value: props.voter.island?.atoll?.name },
    { label: 'Island', key: 'island_id' as const, mask: null, value: props.voter.island?.name },
    { label: 'House', key: 'house' as const, mask: null, value: props.voter.house },
    { label: 'Constituency', key: 'voter_box_id' as const, mask: null, value: props.voter.voter_box?.consit },
    { label: 'Box', key: 'voter_box_id' as const, mask: null, value: props.voter.voter_box?.box_name },
];
</script>

<template>
    <Head :title="voter.name" />
    <div class="space-y-6">
        <Link href="/voters" class="inline-flex items-center gap-2 text-sm text-ink-tertiary hover:text-ink-primary transition-colors min-h-[44px]">
            <ArrowLeft class="w-4 h-4" />
            Back to Voters
        </Link>

        <div class="bg-surface-card border border-border-default rounded-xl overflow-hidden">
            <!-- Header -->
            <div class="p-6 border-b border-border-default flex items-center gap-4">
                <div v-if="voter.photo" class="w-16 h-16 rounded-xl overflow-hidden shrink-0">
                    <PrivacyLayer :value="voter.photo" masked-value="" :is-image="true" />
                </div>
                <div v-else class="w-16 h-16 rounded-xl bg-accent/10 flex items-center justify-center shrink-0">
                    <User class="w-8 h-8 text-accent" />
                </div>
                <div>
                    <h1 class="text-lg font-semibold text-ink-primary">
                        <PrivacyLayer :value="voter.name" :masked-value="maskName(voter.name)" />
                    </h1>
                    <p class="text-sm text-ink-tertiary font-mono">
                        <PrivacyLayer :value="voter.voter_id" :masked-value="maskID(voter.voter_id)" />
                    </p>
                </div>
            </div>

            <!-- Fields -->
            <div class="divide-y divide-border-subtle">
                <div
                    v-for="field in fields"
                    :key="field.label"
                    class="flex items-center justify-between px-6 py-4"
                >
                    <span class="text-sm text-ink-tertiary">{{ field.label }}</span>
                    <span class="text-sm text-ink-primary font-medium">
                        <template v-if="field.mask && field.value">
                            <PrivacyLayer
                                :value="String(field.value ?? '')"
                                :masked-value="field.mask(String(field.value ?? ''))"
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
</template>
