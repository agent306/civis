<script setup lang="ts">
import { usePage, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { usePrivacyStore } from '@/stores/privacy';
import {
    Shield, ShieldOff, LogOut, Search, Users, MapPin,
    Upload, Menu, X, Home,
} from 'lucide-vue-next';
import type { PageProps } from '@/types';

const page = usePage<PageProps>();
const privacy = usePrivacyStore();
const mobileMenuOpen = ref(false);

const user = computed(() => page.props.auth.user);

function togglePrivacy() {
    privacy.toggle(user.value);
}

function logout() {
    router.post('/logout');
}

const navItems = [
    { name: 'Dashboard', href: '/', icon: Home },
    { name: 'Voters', href: '/voters', icon: Users },
    { name: 'Addresses', href: '/addresses', icon: MapPin },
    { name: 'Import', href: '/import', icon: Upload },
];
</script>

<template>
    <div class="min-h-screen bg-surface-base flex flex-col">
        <!-- Top Bar -->
        <header class="sticky top-0 z-50 bg-surface-card/80 backdrop-blur-xl border-b border-border-default">
            <div class="flex items-center justify-between px-4 h-14 max-w-screen-2xl mx-auto">
                <div class="flex items-center gap-3">
                    <button
                        @click="mobileMenuOpen = !mobileMenuOpen"
                        class="lg:hidden p-2 -ml-2 rounded-lg hover:bg-surface-elevated active:bg-surface-elevated transition-colors"
                    >
                        <Menu v-if="!mobileMenuOpen" class="w-5 h-5 text-ink-secondary" />
                        <X v-else class="w-5 h-5 text-ink-secondary" />
                    </button>
                    <Link href="/" class="flex items-center gap-2">
                        <span class="text-lg font-semibold tracking-tight text-ink-primary">Civis</span>
                    </Link>
                </div>

                <!-- Desktop Nav -->
                <nav class="hidden lg:flex items-center gap-1">
                    <Link
                        v-for="item in navItems"
                        :key="item.name"
                        :href="item.href"
                        class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium text-ink-secondary hover:text-ink-primary hover:bg-surface-elevated transition-all"
                    >
                        <component :is="item.icon" class="w-4 h-4" />
                        {{ item.name }}
                    </Link>
                </nav>

                <div class="flex items-center gap-2">
                    <button
                        @click="togglePrivacy"
                        class="relative p-2 rounded-lg transition-all"
                        :class="privacy.isLocked
                            ? 'bg-accent/10 text-accent hover:bg-accent/20'
                            : 'bg-destructive/10 text-destructive hover:bg-destructive/20'"
                        :title="privacy.isLocked ? 'Privacy Shield Active' : 'Privacy Shield Off'"
                    >
                        <Shield v-if="privacy.isLocked" class="w-5 h-5" />
                        <ShieldOff v-else class="w-5 h-5" />
                    </button>

                    <div v-if="user" class="flex items-center gap-2 ml-2">
                        <img
                            v-if="user.avatar"
                            :src="user.avatar"
                            :alt="user.name"
                            class="w-8 h-8 rounded-full ring-1 ring-border-default"
                        />
                        <button
                            @click="logout"
                            class="p-2 rounded-lg text-ink-tertiary hover:text-ink-primary hover:bg-surface-elevated transition-all"
                            title="Logout"
                        >
                            <LogOut class="w-4 h-4" />
                        </button>
                    </div>
                </div>
            </div>
        </header>

        <!-- Mobile Menu -->
        <Transition
            enter-active-class="transition-all duration-200 ease-out"
            enter-from-class="opacity-0 -translate-y-2"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition-all duration-150 ease-in"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 -translate-y-2"
        >
            <nav
                v-if="mobileMenuOpen"
                class="lg:hidden fixed inset-x-0 top-14 z-40 bg-surface-card border-b border-border-default px-4 py-3 space-y-1"
            >
                <Link
                    v-for="item in navItems"
                    :key="item.name"
                    :href="item.href"
                    @click="mobileMenuOpen = false"
                    class="flex items-center gap-3 px-3 py-3 rounded-lg text-sm font-medium text-ink-secondary hover:text-ink-primary hover:bg-surface-elevated transition-all"
                >
                    <component :is="item.icon" class="w-5 h-5" />
                    {{ item.name }}
                </Link>
            </nav>
        </Transition>

        <!-- Flash Messages -->
        <div v-if="page.props.flash.success || page.props.flash.error" class="px-4 pt-4 max-w-screen-2xl mx-auto w-full">
            <div
                v-if="page.props.flash.success"
                class="px-4 py-3 rounded-lg bg-success/10 border border-success/20 text-success text-sm"
            >
                {{ page.props.flash.success }}
            </div>
            <div
                v-if="page.props.flash.error"
                class="px-4 py-3 rounded-lg bg-destructive/10 border border-destructive/20 text-destructive text-sm"
            >
                {{ page.props.flash.error }}
            </div>
        </div>

        <!-- Main Content -->
        <main class="flex-1 px-4 py-6 max-w-screen-2xl mx-auto w-full">
            <slot />
        </main>
    </div>
</template>
