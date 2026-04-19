<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ShieldX } from 'lucide-vue-next';

defineOptions({ layout: undefined });
</script>

<template>
    <Head title="Unauthorized" />
    <div class="min-h-screen bg-surface-base flex items-center justify-center px-4">
        <div class="w-full max-w-xs text-center space-y-4">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-[4px] bg-destructive-muted border border-border-default">
                <ShieldX class="w-6 h-6 text-destructive" />
            </div>
            <div class="space-y-1.5">
                <h1 class="text-[15px] font-semibold text-ink-primary">Access Denied</h1>
                <p class="text-[12px] text-ink-tertiary leading-relaxed">
                    Your email is not authorized to access Civis. Contact an administrator.
                </p>
            </div>
            <a
                href="/login"
                class="inline-flex items-center justify-center px-4 py-2.5 rounded-[4px]
                       bg-surface-card border border-border-default
                       text-ink-secondary text-[12px] font-medium
                       hover:bg-surface-elevated transition-colors min-h-[44px]"
            >
                Back to Login
            </a>
        </div>
    </div>
</template>
