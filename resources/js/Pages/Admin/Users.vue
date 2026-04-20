<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import {
    Search, X, Shield, UserCog, Check,
    Footprints, Headphones, ClipboardCheck, Loader2,
} from 'lucide-vue-next';
import type { AdminUser, PaginatedData, PageProps, OperationalRole } from '@/types';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    users: PaginatedData<AdminUser>;
    availableRoles: string[];
    roleLabels: Record<string, string>;
    filters: { search?: string };
}>();

const page = usePage<PageProps>();
const searchQuery = ref(props.filters.search ?? '');
const savingUserId = ref<number | null>(null);

const roleIcons: Record<string, typeof Footprints> = {
    door_to_door: Footprints,
    call_center: Headphones,
    voting_day_observer: ClipboardCheck,
};

const roleColors: Record<string, string> = {
    door_to_door: 'text-emerald-400 bg-emerald-400/10 border-emerald-400/20',
    call_center: 'text-sky-400 bg-sky-400/10 border-sky-400/20',
    voting_day_observer: 'text-amber-400 bg-amber-400/10 border-amber-400/20',
};

const roleActiveColors: Record<string, string> = {
    door_to_door: 'text-emerald-300 bg-emerald-400/25 border-emerald-400/40 ring-1 ring-emerald-400/30',
    call_center: 'text-sky-300 bg-sky-400/25 border-sky-400/40 ring-1 ring-sky-400/30',
    voting_day_observer: 'text-amber-300 bg-amber-400/25 border-amber-400/40 ring-1 ring-amber-400/30',
};

let searchDebounce: ReturnType<typeof setTimeout>;

function onSearch() {
    clearTimeout(searchDebounce);
    searchDebounce = setTimeout(() => {
        router.get('/admin/users', searchQuery.value ? { search: searchQuery.value } : {}, {
            preserveState: true,
            preserveScroll: true,
        });
    }, 300);
}

function getUserRoles(user: AdminUser): string[] {
    return user.operational_roles.map(r => r.role);
}

function hasRole(user: AdminUser, role: string): boolean {
    return user.operational_roles.some(r => r.role === role);
}

async function toggleRole(user: AdminUser, role: string) {
    if (savingUserId.value === user.id) return;
    savingUserId.value = user.id;

    const currentRoles = getUserRoles(user);
    const newRoles = hasRole(user, role)
        ? currentRoles.filter(r => r !== role)
        : [...currentRoles, role];

    try {
        const token = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
        const response = await fetch(`/admin/users/${user.id}/roles`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': token,
            },
            body: JSON.stringify({ roles: newRoles }),
        });

        if (response.ok) {
            const data = await response.json();
            // Update the user in-place
            const idx = props.users.data.findIndex(u => u.id === user.id);
            if (idx !== -1) {
                props.users.data[idx].operational_roles = data.user.operational_roles;
            }
        }
    } finally {
        savingUserId.value = null;
    }
}

function goToPage(url: string | null) {
    if (url) router.get(url, {}, { preserveState: true });
}

const systemRoleBadge: Record<string, string> = {
    admin: 'text-destructive bg-destructive-muted border-destructive/20',
    staff: 'text-accent bg-accent-muted border-accent/20',
    viewer: 'text-ink-tertiary bg-surface-elevated border-border-defaultrder-default',
};
</script>

<template>
    <Head title="User Management" />

    <div class="space-y-4">
        <!-- Header -->
        <div class="flex items-center justify-between gap-3">
            <div>
                <h1 class="text-[15px] font-semibold text-ink-primary flex items-center gap-2">
                    <UserCog class="w-4 h-4 text-accent" />
                    User & Role Management
                </h1>
                <p class="text-[11px] text-ink-tertiary mt-0.5">
                    {{ props.users.total }} registered users
                </p>
            </div>
        </div>

        <!-- Search -->
        <div class="relative">
            <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-ink-muted" />
            <input
                v-model="searchQuery"
                @input="onSearch"
                type="text"
                placeholder="Search by name or email..."
                class="w-full bg-surface-input border border-border-default rounded-[4px] pl-9 pr-3 py-2.5
                       text-[13px] text-ink-primary placeholder:text-ink-muted
                       focus:outline-none focus:border-border-focus transition-colors min-h-[44px]"
            />
            <button
                v-if="searchQuery"
                @click="searchQuery = ''; onSearch()"
                class="absolute right-2 top-1/2 -translate-y-1/2 p-1 rounded-[3px] hover:bg-surface-elevated transition-colors"
            >
                <X class="w-3.5 h-3.5 text-ink-tertiary" />
            </button>
        </div>

        <!-- User Grid -->
        <div class="bg-surface-card border border-border-default rounded-[4px] overflow-hidden">
            <!-- Desktop Table -->
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full text-[12px]">
                    <thead>
                        <tr class="border-b border-border-default">
                            <th class="text-left px-3 py-2.5 text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em] w-[280px]">User</th>
                            <th class="text-left px-3 py-2.5 text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em] w-[80px]">System</th>
                            <th class="text-left px-3 py-2.5 text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em]">Operational Roles</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="user in users.data"
                            :key="user.id"
                            class="border-b border-border-subtle hover:bg-surface-elevated/50 transition-colors"
                        >
                            <!-- User Info -->
                            <td class="px-3 py-3">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-[4px] bg-surface-elevated flex items-center justify-center shrink-0 overflow-hidden">
                                        <img v-if="user.avatar" :src="user.avatar" class="w-full h-full object-cover" />
                                        <span v-else class="text-[11px] font-mono text-ink-tertiary">{{ user.name.charAt(0).toUpperCase() }}</span>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-[13px] font-medium text-ink-primary truncate">{{ user.name }}</p>
                                        <p class="text-[11px] text-ink-tertiary truncate">{{ user.email }}</p>
                                    </div>
                                </div>
                            </td>

                            <!-- System Role Badge -->
                            <td class="px-3 py-3">
                                <span
                                    class="inline-flex items-center px-2 py-0.5 rounded-[3px] text-[10px] font-semibold uppercase tracking-wider border"
                                    :class="systemRoleBadge[user.role] || systemRoleBadge.viewer"
                                >
                                    {{ user.role }}
                                </span>
                            </td>

                            <!-- Operational Role Toggles -->
                            <td class="px-3 py-3">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <button
                                        v-for="role in availableRoles"
                                        :key="role"
                                        @click="toggleRole(user, role)"
                                        :disabled="savingUserId === user.id"
                                        class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-[4px] text-[11px] font-medium
                                               border transition-all duration-150 min-h-[32px] cursor-pointer
                                               disabled:opacity-50 disabled:cursor-wait"
                                        :class="hasRole(user, role) ? roleActiveColors[role] : 'text-ink-muted bg-surface-base border-border-subtle hover:border-border-default'"
                                    >
                                        <component :is="roleIcons[role]" class="w-3.5 h-3.5" />
                                        <span class="hidden xl:inline">{{ roleLabels[role] }}</span>
                                        <Check v-if="hasRole(user, role)" class="w-3 h-3 ml-0.5" />
                                    </button>
                                    <Loader2 v-if="savingUserId === user.id" class="w-3.5 h-3.5 text-accent animate-spin ml-1" />
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Mobile Cards -->
            <div class="lg:hidden divide-y divide-border-subtle">
                <div
                    v-for="user in users.data"
                    :key="user.id"
                    class="px-4 py-3 space-y-2.5"
                >
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-[4px] bg-surface-elevated flex items-center justify-center shrink-0 overflow-hidden">
                            <img v-if="user.avatar" :src="user.avatar" class="w-full h-full object-cover" />
                            <span v-else class="text-[11px] font-mono text-ink-tertiary">{{ user.name.charAt(0).toUpperCase() }}</span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-[13px] font-medium text-ink-primary truncate">{{ user.name }}</p>
                            <p class="text-[11px] text-ink-tertiary truncate">{{ user.email }}</p>
                        </div>
                        <span
                            class="inline-flex items-center px-2 py-0.5 rounded-[3px] text-[9px] font-semibold uppercase tracking-wider border shrink-0"
                            :class="systemRoleBadge[user.role] || systemRoleBadge.viewer"
                        >
                            {{ user.role }}
                        </span>
                    </div>

                    <div class="flex items-center gap-2 flex-wrap">
                        <button
                            v-for="role in availableRoles"
                            :key="role"
                            @click="toggleRole(user, role)"
                            :disabled="savingUserId === user.id"
                            class="flex items-center gap-1.5 px-3 py-2 rounded-[4px] text-[11px] font-medium
                                   border transition-all duration-150 min-h-[44px] cursor-pointer
                                   disabled:opacity-50 disabled:cursor-wait"
                            :class="hasRole(user, role) ? roleActiveColors[role] : 'text-ink-muted bg-surface-base border-border-subtle hover:border-border-default'"
                        >
                            <component :is="roleIcons[role]" class="w-3.5 h-3.5" />
                            {{ roleLabels[role] }}
                            <Check v-if="hasRole(user, role)" class="w-3 h-3" />
                        </button>
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div v-if="users.data.length === 0" class="px-4 py-12 text-center">
                <UserCog class="w-8 h-8 text-ink-muted mx-auto mb-2" />
                <p class="text-[13px] text-ink-muted">No users found</p>
            </div>
        </div>

        <!-- Pagination -->
        <div v-if="users.last_page > 1" class="flex items-center justify-center gap-1">
            <button
                v-for="link in users.links"
                :key="link.label"
                @click="goToPage(link.url)"
                :disabled="!link.url"
                class="px-2.5 py-1.5 rounded-[4px] text-[11px] font-medium transition-colors min-h-[32px]"
                :class="link.active
                    ? 'bg-accent text-surface-base'
                    : link.url
                        ? 'text-ink-secondary hover:bg-surface-elevated'
                        : 'text-ink-muted cursor-not-allowed'"
                v-html="link.label"
            />
        </div>
    </div>
</template>
