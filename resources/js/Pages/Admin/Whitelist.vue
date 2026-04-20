<script setup lang="ts">
import { Head, router, usePage, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import {
    Dialog,
    DialogPanel,
    TransitionRoot,
    TransitionChild,
} from '@headlessui/vue';
import {
    Search, X, ShieldCheck, Plus, Trash2,
    Mail, ChevronDown, Loader2,
} from 'lucide-vue-next';
import type { AuthorizedUserEntry, PaginatedData, PageProps } from '@/types';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    entries: PaginatedData<AuthorizedUserEntry>;
    filters: { search?: string };
}>();

const page = usePage<PageProps>();
const searchQuery = ref(props.filters.search ?? '');
const addDialogOpen = ref(false);
const deleteTarget = ref<AuthorizedUserEntry | null>(null);
const editTarget = ref<AuthorizedUserEntry | null>(null);

const addForm = useForm({
    email: '',
    role: 'staff' as 'admin' | 'staff' | 'viewer',
});

let searchDebounce: ReturnType<typeof setTimeout>;

function onSearch() {
    clearTimeout(searchDebounce);
    searchDebounce = setTimeout(() => {
        router.get('/admin/whitelist', searchQuery.value ? { search: searchQuery.value } : {}, {
            preserveState: true,
            preserveScroll: true,
        });
    }, 300);
}

function submitAdd() {
    addForm.post('/admin/whitelist', {
        preserveScroll: true,
        onSuccess: () => {
            addForm.reset();
            addDialogOpen.value = false;
        },
    });
}

function updateRole(entry: AuthorizedUserEntry, newRole: 'admin' | 'staff' | 'viewer') {
    router.put(`/admin/whitelist/${entry.id}`, { role: newRole }, {
        preserveScroll: true,
    });
}

function confirmDelete(entry: AuthorizedUserEntry) {
    deleteTarget.value = entry;
}

function executeDelete() {
    if (!deleteTarget.value) return;
    router.delete(`/admin/whitelist/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onSuccess: () => { deleteTarget.value = null; },
    });
}

function goToPage(url: string | null) {
    if (url) router.get(url, {}, { preserveState: true });
}

const roleBadgeStyle: Record<string, string> = {
    admin: 'text-destructive bg-destructive-muted border-destructive/20',
    staff: 'text-accent bg-accent-muted border-accent/20',
    viewer: 'text-ink-tertiary bg-surface-elevated border-border-defaultrder-default',
};
</script>

<template>
    <Head title="Whitelist Management" />

    <div class="space-y-4">
        <!-- Header -->
        <div class="flex items-center justify-between gap-3">
            <div>
                <h1 class="text-[15px] font-semibold text-ink-primary flex items-center gap-2">
                    <ShieldCheck class="w-4 h-4 text-accent" />
                    Whitelist Control
                </h1>
                <p class="text-[11px] text-ink-tertiary mt-0.5">
                    {{ props.entries.total }} authorized emails
                </p>
            </div>
            <button
                @click="addDialogOpen = true"
                class="flex items-center gap-1.5 px-3 py-2 rounded-[4px] bg-accent text-surface-base
                       text-[12px] font-semibold hover:bg-accent-hover transition-colors min-h-[44px]"
            >
                <Plus class="w-3.5 h-3.5" />
                <span class="hidden sm:inline">Add Email</span>
            </button>
        </div>

        <!-- Search -->
        <div class="relative">
            <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-ink-muted" />
            <input
                v-model="searchQuery"
                @input="onSearch"
                type="text"
                placeholder="Search by email..."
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

        <!-- Entries Grid -->
        <div class="bg-surface-card border border-border-default rounded-[4px] overflow-hidden">
            <!-- Desktop Table -->
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full text-[12px]">
                    <thead>
                        <tr class="border-b border-border-default">
                            <th class="text-left px-3 py-2.5 text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em]">Email</th>
                            <th class="text-left px-3 py-2.5 text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em] w-[120px]">Role</th>
                            <th class="text-left px-3 py-2.5 text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em] w-[140px]">Added</th>
                            <th class="text-right px-3 py-2.5 text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em] w-[60px]">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="entry in entries.data"
                            :key="entry.id"
                            class="border-b border-border-subtle hover:bg-surface-elevated/50 transition-colors"
                        >
                            <td class="px-3 py-3">
                                <div class="flex items-center gap-2">
                                    <Mail class="w-3.5 h-3.5 text-ink-tertiary shrink-0" />
                                    <span class="text-[13px] font-mono text-ink-primary">{{ entry.email }}</span>
                                </div>
                            </td>
                            <td class="px-3 py-3">
                                <select
                                    :value="entry.role"
                                    @change="updateRole(entry, ($event.target as HTMLSelectElement).value as 'admin' | 'staff' | 'viewer')"
                                    class="bg-surface-input border border-border-default rounded-[3px] px-2 py-1
                                           text-[11px] font-medium text-ink-primary
                                           focus:outline-none focus:border-border-focus cursor-pointer"
                                >
                                    <option value="admin">Admin</option>
                                    <option value="staff">Staff</option>
                                    <option value="viewer">Viewer</option>
                                </select>
                            </td>
                            <td class="px-3 py-3 text-[11px] text-ink-tertiary font-mono">
                                {{ new Date(entry.created_at).toLocaleDateString() }}
                            </td>
                            <td class="px-3 py-3 text-right">
                                <button
                                    @click="confirmDelete(entry)"
                                    class="p-1.5 rounded-[4px] text-ink-muted hover:text-destructive hover:bg-destructive/10
                                           transition-colors"
                                    title="Remove from whitelist"
                                >
                                    <Trash2 class="w-3.5 h-3.5" />
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Mobile Cards -->
            <div class="lg:hidden divide-y divide-border-subtle">
                <div
                    v-for="entry in entries.data"
                    :key="entry.id"
                    class="px-4 py-3"
                >
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2 min-w-0 flex-1">
                            <Mail class="w-3.5 h-3.5 text-ink-tertiary shrink-0" />
                            <span class="text-[13px] font-mono text-ink-primary truncate">{{ entry.email }}</span>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <select
                                :value="entry.role"
                                @change="updateRole(entry, ($event.target as HTMLSelectElement).value as 'admin' | 'staff' | 'viewer')"
                                class="bg-surface-input border border-border-default rounded-[3px] px-2 py-1.5
                                       text-[11px] font-medium text-ink-primary
                                       focus:outline-none focus:border-border-focus cursor-pointer min-h-[36px]"
                            >
                                <option value="admin">Admin</option>
                                <option value="staff">Staff</option>
                                <option value="viewer">Viewer</option>
                            </select>
                            <button
                                @click="confirmDelete(entry)"
                                class="p-2 rounded-[4px] text-ink-muted hover:text-destructive hover:bg-destructive/10
                                       transition-colors min-h-[44px] min-w-[44px] flex items-center justify-center"
                            >
                                <Trash2 class="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div v-if="entries.data.length === 0" class="px-4 py-12 text-center">
                <ShieldCheck class="w-8 h-8 text-ink-muted mx-auto mb-2" />
                <p class="text-[13px] text-ink-muted">No whitelist entries found</p>
            </div>
        </div>

        <!-- Pagination -->
        <div v-if="entries.last_page > 1" class="flex items-center justify-center gap-1">
            <button
                v-for="link in entries.links"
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

    <!-- Add Email Dialog -->
    <TransitionRoot :show="addDialogOpen" as="template">
        <Dialog @close="addDialogOpen = false" class="relative z-[110]">
            <TransitionChild
                enter="duration-150"
                enter-from="opacity-0"
                enter-to="opacity-100"
                leave="duration-100"
                leave-from="opacity-100"
                leave-to="opacity-0"
            >
                <div class="fixed inset-0 bg-black/70" />
            </TransitionChild>

            <div class="fixed inset-0 flex items-end lg:items-center lg:justify-center">
                <TransitionChild
                    enter="duration-200"
                    enter-from="opacity-0 translate-y-full lg:translate-y-0 lg:scale-95"
                    enter-to="opacity-100 translate-y-0 lg:scale-100"
                    leave="duration-150"
                    leave-from="opacity-100 translate-y-0 lg:scale-100"
                    leave-to="opacity-0 translate-y-full lg:translate-y-0 lg:scale-95"
                >
                    <DialogPanel class="w-full lg:max-w-md bg-surface-card border-t lg:border border-border-default lg:rounded-[6px] overflow-hidden shadow-2xl">
                        <div class="flex items-center justify-between px-4 py-3 border-b border-border-default">
                            <h3 class="text-[13px] font-semibold text-ink-primary">Add to Whitelist</h3>
                            <button
                                @click="addDialogOpen = false"
                                class="p-2 -mr-1 rounded-[4px] text-ink-muted hover:text-ink-secondary hover:bg-surface-elevated
                                       transition-colors min-h-[44px] min-w-[44px] flex items-center justify-center"
                            >
                                <X class="w-4 h-4" />
                            </button>
                        </div>

                        <form @submit.prevent="submitAdd" class="px-4 py-4 space-y-3">
                            <div>
                                <label class="text-[11px] font-medium text-ink-secondary uppercase tracking-[0.06em] mb-1.5 block">
                                    Email Address
                                </label>
                                <input
                                    v-model="addForm.email"
                                    type="email"
                                    required
                                    placeholder="user@example.com"
                                    class="w-full bg-surface-input border border-border-default rounded-[4px] px-3 py-2.5
                                           text-[13px] text-ink-primary placeholder:text-ink-muted
                                           focus:outline-none focus:border-border-focus transition-colors min-h-[44px]"
                                    :class="addForm.errors.email ? 'border-destructive' : ''"
                                />
                                <p v-if="addForm.errors.email" class="text-[11px] text-destructive mt-1">{{ addForm.errors.email }}</p>
                            </div>

                            <div>
                                <label class="text-[11px] font-medium text-ink-secondary uppercase tracking-[0.06em] mb-1.5 block">
                                    System Role
                                </label>
                                <select
                                    v-model="addForm.role"
                                    class="w-full bg-surface-input border border-border-default rounded-[4px] px-3 py-2.5
                                           text-[13px] text-ink-primary
                                           focus:outline-none focus:border-border-focus transition-colors min-h-[44px]"
                                >
                                    <option value="admin">Admin</option>
                                    <option value="staff">Staff</option>
                                    <option value="viewer">Viewer</option>
                                </select>
                            </div>

                            <div class="flex justify-end gap-2 pt-2">
                                <button
                                    type="button"
                                    @click="addDialogOpen = false"
                                    class="px-3.5 py-2 rounded-[4px] text-[12px] font-medium text-ink-secondary
                                           hover:bg-surface-elevated transition-colors min-h-[44px]"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    :disabled="addForm.processing"
                                    class="flex items-center gap-1.5 px-4 py-2 rounded-[4px] bg-accent text-surface-base
                                           text-[12px] font-semibold hover:bg-accent-hover transition-colors min-h-[44px]
                                           disabled:opacity-50"
                                >
                                    <Loader2 v-if="addForm.processing" class="w-3.5 h-3.5 animate-spin" />
                                    <Plus v-else class="w-3.5 h-3.5" />
                                    Add
                                </button>
                            </div>
                        </form>
                    </DialogPanel>
                </TransitionChild>
            </div>
        </Dialog>
    </TransitionRoot>

    <!-- Delete Confirmation Dialog -->
    <TransitionRoot :show="deleteTarget !== null" as="template">
        <Dialog @close="deleteTarget = null" class="relative z-[120]">
            <TransitionChild
                enter="duration-150"
                enter-from="opacity-0"
                enter-to="opacity-100"
                leave="duration-100"
                leave-from="opacity-100"
                leave-to="opacity-0"
            >
                <div class="fixed inset-0 bg-black/70" />
            </TransitionChild>

            <div class="fixed inset-0 flex items-end lg:items-center lg:justify-center">
                <TransitionChild
                    enter="duration-200"
                    enter-from="opacity-0 translate-y-full lg:translate-y-0 lg:scale-95"
                    enter-to="opacity-100 translate-y-0 lg:scale-100"
                    leave="duration-150"
                    leave-from="opacity-100 translate-y-0 lg:scale-100"
                    leave-to="opacity-0 translate-y-full lg:translate-y-0 lg:scale-95"
                >
                    <DialogPanel class="w-full lg:max-w-sm bg-surface-card border-t lg:border border-border-default lg:rounded-[6px] overflow-hidden shadow-2xl">
                        <div class="px-4 py-4 space-y-3">
                            <div class="flex items-center gap-2">
                                <Trash2 class="w-4 h-4 text-destructive" />
                                <h3 class="text-[13px] font-semibold text-ink-primary">Remove from Whitelist</h3>
                            </div>
                            <p class="text-[12px] text-ink-secondary">
                                Remove <span class="font-mono text-ink-primary">{{ deleteTarget?.email }}</span> from the whitelist?
                                They will lose access on next login.
                            </p>
                            <div class="flex justify-end gap-2 pt-1">
                                <button
                                    @click="deleteTarget = null"
                                    class="px-3.5 py-2 rounded-[4px] text-[12px] font-medium text-ink-secondary
                                           hover:bg-surface-elevated transition-colors min-h-[44px]"
                                >
                                    Cancel
                                </button>
                                <button
                                    @click="executeDelete"
                                    class="px-4 py-2 rounded-[4px] bg-destructive text-white
                                           text-[12px] font-semibold hover:bg-destructive/90 transition-colors min-h-[44px]"
                                >
                                    Remove
                                </button>
                            </div>
                        </div>
                    </DialogPanel>
                </TransitionChild>
            </div>
        </Dialog>
    </TransitionRoot>
</template>
