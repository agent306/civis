<script setup lang="ts">
import { computed, type VNode } from 'vue';
import { usePrivacyStore } from '@/stores/privacy';

const props = defineProps<{
    value: string;
    maskedValue: string;
    isImage?: boolean;
}>();

const privacy = usePrivacyStore();

const display = computed(() => {
    if (privacy.isLocked) {
        return props.maskedValue;
    }
    return props.value;
});
</script>

<template>
    <span v-if="!isImage">{{ display }}</span>
    <div v-else class="relative inline-block">
        <img
            :src="display"
            :class="privacy.isLocked ? 'blur-2xl' : ''"
            class="transition-all duration-300"
        />
    </div>
</template>
