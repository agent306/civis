<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ShieldX } from 'lucide-vue-next';

defineOptions({ layout: undefined });
</script>

<template>
    <Head title="Unauthorized" />
    <div class="min-h-screen bg-surface-base flex items-center justify-center px-4">
        <div class="w-full max-w-sm text-center space-y-6">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-destructive/10">
                <ShieldX class="w-8 h-8 text-destructive" />
            </div>
            <div class="space-y-2">
                <h1 class="text-xl font-semibold text-ink-primary">Access Denied</h1>
                <p class="text-sm text-ink-tertiary leading-relaxed">
                    Your email is not authorized to access Civis. Contact an administrator if you believe this is an error.
                </p>
            </div>
            <a
                href="/login"
                class="inline-flex items-center justify-center px-6 py-3 rounded-xl
                       bg-surface-card border border-border-default
                       text-ink-secondary text-sm font-medium
                       hover:bg-surface-elevated transition-all min-h-[44px]"
            >
                Back to Login
            </a>
        </div>
    </div>
</template>
