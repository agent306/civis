<script setup lang="ts">
import { ref, computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import {
    Listbox,
    ListboxButton,
    ListboxOptions,
    ListboxOption,
} from '@headlessui/vue';
import {
    Footprints, Headphones, ClipboardCheck, ShieldCheck,
    ChevronDown, Check,
} from 'lucide-vue-next';
import type { PageProps, OperationalRole } from '@/types';
import { OPERATIONAL_ROLE_LABELS } from '@/types';

const page = usePage<PageProps>();

const user = computed(() => page.props.auth.user);
const roles = computed(() => user.value?.operational_roles ?? []);
const activeRole = computed(() => user.value?.active_operational_role ?? null);

const iconMap: Record<OperationalRole, typeof Footprints> = {
    door_to_door: Footprints,
    call_center: Headphones,
    voting_day_observer: ClipboardCheck,
    admin: ShieldCheck,
};

const switching = ref(false);

function switchRole(role: OperationalRole) {
    if (role === activeRole.value || switching.value) return;
    switching.value = true;
    router.post('/role/switch', { role }, {
        preserveState: false,
        onFinish: () => { switching.value = false; },
    });
}

const hasMultipleRoles = computed(() => roles.value.length > 1);
</script>

<template>
    <div v-if="roles.length > 0">
        <!-- Single role: static display -->
        <div
            v-if="!hasMultipleRoles"
            class="flex items-center gap-1.5 px-2 py-1.5 rounded-[4px] bg-surface-elevated text-[11px] font-medium text-ink-secondary tracking-wide"
        >
            <component :is="iconMap[roles[0]]" class="w-3.5 h-3.5 text-accent" />
            <span class="hidden sm:inline">{{ OPERATIONAL_ROLE_LABELS[roles[0]] }}</span>
        </div>

        <!-- Multiple roles: switcher dropdown -->
        <Listbox v-else :model-value="activeRole" @update:model-value="switchRole">
            <div class="relative">
                <ListboxButton
                    class="flex items-center gap-1.5 px-2 py-1.5 rounded-[4px] bg-surface-elevated hover:bg-surface-overlay
                           text-[11px] font-medium text-ink-secondary tracking-wide transition-colors duration-150 min-h-[32px]
                           border border-border-default hover:border-border-emphasis cursor-pointer"
                    :class="{ 'opacity-60 pointer-events-none': switching }"
                >
                    <component
                        v-if="activeRole"
                        :is="iconMap[activeRole]"
                        class="w-3.5 h-3.5 text-accent"
                    />
                    <span class="hidden sm:inline">
                        {{ activeRole ? OPERATIONAL_ROLE_LABELS[activeRole] : 'Select Role' }}
                    </span>
                    <ChevronDown class="w-3 h-3 text-ink-muted ml-0.5" />
                </ListboxButton>

                <Transition
                    enter-active-class="transition duration-150"
                    enter-from-class="opacity-0 -translate-y-1"
                    enter-to-class="opacity-100 translate-y-0"
                    leave-active-class="transition duration-100"
                    leave-from-class="opacity-100 translate-y-0"
                    leave-to-class="opacity-0 -translate-y-1"
                >
                    <ListboxOptions
                        class="absolute right-0 mt-1 w-52 bg-surface-card border border-border-default rounded-[4px]
                               shadow-xl z-50 py-1 overflow-hidden"
                    >
                        <div class="px-2.5 py-1.5 text-[9px] font-medium text-ink-muted uppercase tracking-[0.1em] border-b border-border-subtle mb-1">
                            Switch Role
                        </div>
                        <ListboxOption
                            v-for="role in roles"
                            :key="role"
                            :value="role"
                            v-slot="{ active, selected }"
                        >
                            <div
                                class="flex items-center gap-2.5 px-2.5 py-2 cursor-pointer transition-colors min-h-[40px]"
                                :class="active ? 'bg-surface-elevated' : ''"
                            >
                                <component
                                    :is="iconMap[role]"
                                    class="w-4 h-4"
                                    :class="selected ? 'text-accent' : 'text-ink-tertiary'"
                                />
                                <span
                                    class="text-[12px] font-medium flex-1"
                                    :class="selected ? 'text-ink-primary' : 'text-ink-secondary'"
                                >
                                    {{ OPERATIONAL_ROLE_LABELS[role] }}
                                </span>
                                <Check v-if="selected" class="w-3.5 h-3.5 text-accent" />
                            </div>
                        </ListboxOption>
                    </ListboxOptions>
                </Transition>
            </div>
        </Listbox>
    </div>
</template>
