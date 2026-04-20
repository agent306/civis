<script setup lang="ts">
import { usePage, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { usePrivacyStore } from '@/stores/privacy';
import { useThemeStore } from '@/stores/theme';
import RoleSwitcher from '@/Components/RoleSwitcher.vue';
import {
    Shield, ShieldOff, LogOut, Users, MapPin,
    Upload, Menu, X, LayoutDashboard,
    Footprints, Headphones, ClipboardCheck, ShieldCheck,
    Sun, Moon, Monitor,
} from 'lucide-vue-next';
import type { PageProps, OperationalRole } from '@/types';

const page = usePage<PageProps>();
const privacy = usePrivacyStore();
const theme = useThemeStore();
const mobileMenuOpen = ref(false);

const user = computed(() => page.props.auth.user);
const activeRole = computed(() => user.value?.active_operational_role ?? null);

function togglePrivacy() {
    privacy.toggle(user.value);
}

function logout() {
    router.post('/logout');
}

const baseNavItems = [
    { name: 'Dashboard', href: '/', icon: LayoutDashboard },
    { name: 'Voters', href: '/voters', icon: Users },
    { name: 'Addresses', href: '/addresses', icon: MapPin },
    { name: 'Import', href: '/import', icon: Upload },
];

const adminNavItems = [
    { name: 'Users', href: '/admin/users', icon: Users },
    { name: 'Whitelist', href: '/admin/whitelist', icon: ShieldCheck },
];

const roleNavItems: Record<OperationalRole, Array<{ name: string; href: string; icon: typeof Footprints }>> = {
    door_to_door: [{ name: 'Field Ops', href: '/field', icon: Footprints }],
    call_center: [{ name: 'Call Center', href: '/callcenter', icon: Headphones }],
    voting_day_observer: [{ name: 'Observer', href: '/observer', icon: ClipboardCheck }],
    admin: [],
};

const navItems = computed(() => {
    const items = [...baseNavItems];
    if (activeRole.value && roleNavItems[activeRole.value]) {
        items.push(...roleNavItems[activeRole.value]);
    }
    // Admin users always see admin nav
    if (user.value?.role === 'admin') {
        items.push(...adminNavItems);
    }
    return items;
});

const currentPath = computed(() => {
    const url = page.url;
    return typeof url === 'string' ? url.split('?')[0] : '/';
});

function isActive(href: string): boolean {
    if (href === '/') return currentPath.value === '/';
    return currentPath.value.startsWith(href);
}
</script>

<template>
    <div class="min-h-screen bg-surface-base flex flex-col">
        <!-- Top Bar — thin, precise, no blur -->
        <header class="sticky top-0 z-50 bg-surface-base border-b border-border-default">
            <div class="flex items-center justify-between px-4 h-11 max-w-[1600px] mx-auto">
                <!-- Left: Logo + Nav -->
                <div class="flex items-center gap-6">
                    <button
                        @click="mobileMenuOpen = !mobileMenuOpen"
                        class="lg:hidden p-2 -ml-2 rounded-[4px] hover:bg-surface-elevated transition-colors"
                    >
                        <Menu v-if="!mobileMenuOpen" class="w-4 h-4 text-ink-secondary" />
                        <X v-else class="w-4 h-4 text-ink-secondary" />
                    </button>

                    <Link href="/" class="flex items-center gap-2">
                        <span class="text-[13px] font-semibold tracking-tight text-ink-primary">CIVIS</span>
                        <span class="text-[10px] font-mono text-ink-muted tracking-wider">v1.0</span>
                    </Link>

                    <!-- Desktop Nav -->
                    <nav class="hidden lg:flex items-center gap-0.5">
                        <Link
                            v-for="item in navItems"
                            :key="item.name"
                            :href="item.href"
                            class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-[4px] text-[12px] font-medium transition-colors duration-150"
                            :class="isActive(item.href)
                                ? 'text-ink-primary bg-surface-elevated'
                                : 'text-ink-tertiary hover:text-ink-secondary hover:bg-surface-card'"
                        >
                            <component :is="item.icon" class="w-3.5 h-3.5" />
                            {{ item.name }}
                        </Link>
                    </nav>
                </div>

                <!-- Right: Role Switcher + Theme + Privacy + User -->
                <div class="flex items-center gap-1.5">
                    <RoleSwitcher />

                    <button
                        @click="theme.cycle()"
                        class="flex items-center justify-center p-1.5 rounded-[4px] text-ink-tertiary hover:text-ink-secondary hover:bg-surface-elevated transition-colors min-h-[32px] min-w-[32px]"
                        :title="`Theme: ${theme.mode}`"
                    >
                        <Sun v-if="theme.mode === 'light'" class="w-3.5 h-3.5" />
                        <Moon v-else-if="theme.mode === 'dark'" class="w-3.5 h-3.5" />
                        <Monitor v-else class="w-3.5 h-3.5" />
                    </button>

                    <button
                        @click="togglePrivacy"
                        class="flex items-center gap-1.5 px-2 py-1.5 rounded-[4px] text-[11px] font-medium tracking-wide transition-colors duration-150 min-h-[32px]"
                        :class="privacy.isLocked
                            ? 'bg-accent-muted text-accent hover:bg-accent/20'
                            : 'bg-destructive-muted text-destructive hover:bg-destructive/20'"
                        :title="privacy.isLocked ? 'Privacy Shield Active' : 'Privacy Shield Off'"
                    >
                        <Shield v-if="privacy.isLocked" class="w-3.5 h-3.5" />
                        <ShieldOff v-else class="w-3.5 h-3.5" />
                        <span class="hidden sm:inline uppercase">{{ privacy.isLocked ? 'Locked' : 'Unlocked' }}</span>
                    </button>

                    <div v-if="user" class="flex items-center gap-1 ml-1 pl-2 border-l border-border-default">
                        <img
                            v-if="user.avatar"
                            :src="user.avatar"
                            :alt="user.name"
                            class="w-6 h-6 rounded-[4px] ring-1 ring-border-default"
                        />
                        <span v-else class="w-6 h-6 rounded-[4px] bg-surface-elevated flex items-center justify-center text-[10px] font-mono text-ink-tertiary">
                            {{ user.name.charAt(0).toUpperCase() }}
                        </span>
                        <button
                            @click="logout"
                            class="p-1.5 rounded-[4px] text-ink-muted hover:text-ink-secondary hover:bg-surface-elevated transition-colors"
                            title="Logout"
                        >
                            <LogOut class="w-3.5 h-3.5" />
                        </button>
                    </div>
                </div>
            </div>
        </header>

        <!-- Mobile Menu -->
        <Transition
            enter-active-class="transition-all duration-200"
            enter-from-class="opacity-0 -translate-y-1"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition-all duration-150"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 -translate-y-1"
        >
            <nav
                v-if="mobileMenuOpen"
                class="lg:hidden fixed inset-x-0 top-11 z-40 bg-surface-card border-b border-border-default px-3 py-2 space-y-0.5"
            >
                <Link
                    v-for="item in navItems"
                    :key="item.name"
                    :href="item.href"
                    @click="mobileMenuOpen = false"
                    class="flex items-center gap-3 px-3 py-3 rounded-[4px] text-[13px] font-medium transition-colors min-h-[44px]"
                    :class="isActive(item.href)
                        ? 'text-ink-primary bg-surface-elevated'
                        : 'text-ink-secondary hover:text-ink-primary hover:bg-surface-elevated'"
                >
                    <component :is="item.icon" class="w-4 h-4" />
                    {{ item.name }}
                </Link>
            </nav>
        </Transition>

        <!-- Flash Messages -->
        <div v-if="page.props.flash.success || page.props.flash.error" class="px-4 pt-3 max-w-[1600px] mx-auto w-full">
            <div
                v-if="page.props.flash.success"
                class="px-3 py-2.5 rounded-[4px] bg-success-muted border border-success/20 text-success text-[12px] font-medium"
            >
                {{ page.props.flash.success }}
            </div>
            <div
                v-if="page.props.flash.error"
                class="px-3 py-2.5 rounded-[4px] bg-destructive-muted border border-destructive/20 text-destructive text-[12px] font-medium"
            >
                {{ page.props.flash.error }}
            </div>
        </div>

        <!-- Main Content -->
        <main class="flex-1 px-4 py-4 max-w-[1600px] mx-auto w-full">
            <slot />
        </main>
    </div>
</template>
