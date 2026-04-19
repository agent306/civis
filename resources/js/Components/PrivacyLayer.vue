<script setup lang="ts">
import { computed } from 'vue';
import { usePrivacyStore } from '@/stores/privacy';

const props = defineProps<{
    value: string;
    maskedValue: string;
    isImage?: boolean;
}>();

const privacy = usePrivacyStore();

const display = computed(() => {
    return privacy.isLocked ? props.maskedValue : props.value;
});
</script>

<template>
    <span v-if="!isImage" class="transition-all duration-200">{{ display }}</span>
    <div v-else class="relative inline-block overflow-hidden" :class="privacy.isLocked ? 'rounded-[4px]' : 'rounded-[4px]'">
        <img
            :src="value"
            :class="[
                'transition-all duration-300',
                privacy.isLocked ? 'blur-xl grayscale brightness-50 scale-105' : '',
            ]"
        />
        <div
            v-if="privacy.isLocked"
            class="absolute inset-0 flex items-center justify-center bg-surface-card/40"
        >
            <span class="text-[10px] font-mono text-ink-muted uppercase tracking-widest">Redacted</span>
        </div>
    </div>
</template>
