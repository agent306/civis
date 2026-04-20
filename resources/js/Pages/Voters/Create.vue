<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { ArrowLeft, Save, Search } from 'lucide-vue-next';
import type { Party, Island, VoterBox } from '@/types';
import { ref, watch } from 'vue';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    parties: Party[];
    islands: Island[];
    voterBoxes: VoterBox[];
}>();

const form = useForm({
    voter_id: '',
    name: '',
    gender: 'M' as 'M' | 'F',
    mobile: '',
    age: null as number | null,
    party_id: null as number | null,
    island_id: null as number | null,
    address_id: null as string | null,
    voter_box_id: null as number | null,
    notes: '',
    photo: null as File | null,
});

// Address search
const addressQuery = ref('');
const addressResults = ref<Array<{ id: string; name: string; name_dv: string | null; island: string | null; island_dv: string | null; atoll: string | null; atoll_code: string | null }>>([]); 
const addressSearching = ref(false);
const selectedAddressLabel = ref('');
let searchTimeout: ReturnType<typeof setTimeout> | null = null;

watch(addressQuery, (val) => {
    if (searchTimeout) clearTimeout(searchTimeout);
    if (val.length < 2) {
        addressResults.value = [];
        return;
    }
    addressSearching.value = true;
    searchTimeout = setTimeout(() => {
        fetch(`/voters/search-addresses?q=${encodeURIComponent(val)}`, {
            headers: { 'Accept': 'application/json' },
        })
            .then(r => r.json())
            .then(data => {
                addressResults.value = data;
            })
            .finally(() => {
                addressSearching.value = false;
            });
    }, 300);
});

function selectAddress(addr: { id: string; name: string; name_dv: string | null; island: string | null; atoll: string | null; atoll_code: string | null }) {
    form.address_id = addr.id;
    selectedAddressLabel.value = addr.name;
    addressQuery.value = addr.name;
    addressResults.value = [];
}

function clearAddress() {
    form.address_id = null;
    addressQuery.value = '';
    selectedAddressLabel.value = '';
}

function handlePhoto(event: Event) {
    const target = event.target as HTMLInputElement;
    if (target.files?.[0]) {
        form.photo = target.files[0];
    }
}

function submit() {
    form.post('/voters', {
        forceFormData: true,
    });
}
</script>

<template>
    <Head title="Add Voter" />
    <div class="space-y-3">
        <Link href="/voters" class="inline-flex items-center gap-1.5 text-[12px] text-ink-tertiary hover:text-ink-secondary transition-colors min-h-[44px]">
            <ArrowLeft class="w-3.5 h-3.5" />
            Voters
        </Link>

        <div class="bg-surface-card border border-border-default rounded-[4px] overflow-hidden">
            <div class="px-4 py-3 border-b border-border-default">
                <h1 class="text-[15px] font-semibold text-ink-primary">Add Voter</h1>
                <p class="text-[11px] text-ink-tertiary mt-0.5">Manually register a new voter record.</p>
            </div>

            <form @submit.prevent="submit" class="p-4 space-y-4">
                <!-- Row: Voter ID + Name -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] text-ink-tertiary mb-1">Voter ID <span class="text-destructive">*</span></label>
                        <input
                            v-model="form.voter_id"
                            type="text"
                            required
                            placeholder="e.g. A040360"
                            class="w-full bg-surface-input border border-border-default rounded-[4px] px-3 py-2 text-[12px] text-ink-primary placeholder-ink-muted focus:border-border-focus focus:outline-none min-h-[44px] font-mono"
                        />
                        <p v-if="form.errors.voter_id" class="text-[10px] text-destructive mt-1">{{ form.errors.voter_id }}</p>
                    </div>
                    <div>
                        <label class="block text-[11px] text-ink-tertiary mb-1">Full Name <span class="text-destructive">*</span></label>
                        <input
                            v-model="form.name"
                            type="text"
                            required
                            placeholder="Full name"
                            class="w-full bg-surface-input border border-border-default rounded-[4px] px-3 py-2 text-[12px] text-ink-primary placeholder-ink-muted focus:border-border-focus focus:outline-none min-h-[44px]"
                        />
                        <p v-if="form.errors.name" class="text-[10px] text-destructive mt-1">{{ form.errors.name }}</p>
                    </div>
                </div>

                <!-- Row: Gender + Age + Mobile -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] text-ink-tertiary mb-1">Gender <span class="text-destructive">*</span></label>
                        <select
                            v-model="form.gender"
                            class="w-full bg-surface-input border border-border-default rounded-[4px] px-3 py-2 text-[12px] text-ink-primary focus:border-border-focus focus:outline-none min-h-[44px]"
                        >
                            <option value="M">Male</option>
                            <option value="F">Female</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] text-ink-tertiary mb-1">Age</label>
                        <input
                            v-model.number="form.age"
                            type="number"
                            min="0"
                            max="150"
                            placeholder="Age"
                            class="w-full bg-surface-input border border-border-default rounded-[4px] px-3 py-2 text-[12px] text-ink-primary placeholder-ink-muted focus:border-border-focus focus:outline-none min-h-[44px] font-mono"
                        />
                    </div>
                    <div>
                        <label class="block text-[11px] text-ink-tertiary mb-1">Mobile</label>
                        <input
                            v-model="form.mobile"
                            type="text"
                            placeholder="Phone number"
                            class="w-full bg-surface-input border border-border-default rounded-[4px] px-3 py-2 text-[12px] text-ink-primary placeholder-ink-muted focus:border-border-focus focus:outline-none min-h-[44px] font-mono"
                        />
                    </div>
                </div>

                <!-- Row: Party + Island + Voter Box -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] text-ink-tertiary mb-1">Party</label>
                        <select
                            v-model="form.party_id"
                            class="w-full bg-surface-input border border-border-default rounded-[4px] px-3 py-2 text-[12px] text-ink-primary focus:border-border-focus focus:outline-none min-h-[44px]"
                        >
                            <option :value="null">— None —</option>
                            <option v-for="p in parties" :key="p.id" :value="p.id">{{ p.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] text-ink-tertiary mb-1">Island</label>
                        <select
                            v-model="form.island_id"
                            class="w-full bg-surface-input border border-border-default rounded-[4px] px-3 py-2 text-[12px] text-ink-primary focus:border-border-focus focus:outline-none min-h-[44px]"
                        >
                            <option :value="null">— None —</option>
                            <option v-for="i in islands" :key="i.id" :value="i.id">
                                {{ i.atoll ? `${i.atoll.code}. ${i.name}` : i.name }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] text-ink-tertiary mb-1">Ballot Box</label>
                        <select
                            v-model="form.voter_box_id"
                            class="w-full bg-surface-input border border-border-default rounded-[4px] px-3 py-2 text-[12px] text-ink-primary focus:border-border-focus focus:outline-none min-h-[44px]"
                        >
                            <option :value="null">— None —</option>
                            <option v-for="b in voterBoxes" :key="b.id" :value="b.id">{{ b.box_name }} ({{ b.consit }})</option>
                        </select>
                    </div>
                </div>

                <!-- Address search -->
                <div>
                    <label class="block text-[11px] text-ink-tertiary mb-1">Address / House</label>
                    <div class="relative">
                        <div class="absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">
                            <Search class="w-3.5 h-3.5 text-ink-muted" />
                        </div>
                        <input
                            v-model="addressQuery"
                            type="text"
                            placeholder="Search address by name..."
                            class="w-full bg-surface-input border border-border-default rounded-[4px] pl-9 pr-3 py-2 text-[12px] text-ink-primary placeholder-ink-muted focus:border-border-focus focus:outline-none min-h-[44px]"
                        />
                        <button
                            v-if="form.address_id"
                            type="button"
                            @click="clearAddress"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-[10px] text-destructive hover:text-destructive/80"
                        >Clear</button>
                    </div>
                    <div v-if="addressResults.length > 0" class="mt-1 bg-surface-elevated border border-border-default rounded-[4px] overflow-hidden max-h-48 overflow-y-auto">
                        <button
                            v-for="addr in addressResults"
                            :key="addr.id"
                            type="button"
                            @click="selectAddress(addr)"
                            class="w-full text-left px-3 py-2.5 text-[12px] text-ink-primary hover:bg-surface-card transition-colors border-b border-border-subtle last:border-b-0 min-h-[44px] flex flex-col justify-center gap-0.5"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-medium">{{ addr.name }}</span>
                                <span v-if="addr.name_dv" class="text-[11px] text-ink-tertiary font-dv shrink-0" dir="rtl">{{ addr.name_dv }}</span>
                            </div>
                            <div v-if="addr.island || addr.atoll" class="flex items-center gap-1 text-[10px] text-ink-muted">
                                <span v-if="addr.atoll_code" class="font-semibold">{{ addr.atoll_code }}</span>
                                <span v-if="addr.atoll_code && addr.island">&middot;</span>
                                <span v-if="addr.island">{{ addr.island }}</span>
                            </div>
                        </button>
                    </div>
                    <p v-if="addressSearching" class="text-[10px] text-ink-muted mt-1">Searching...</p>
                    <p v-if="form.errors.address_id" class="text-[10px] text-destructive mt-1">{{ form.errors.address_id }}</p>
                </div>

                <!-- Notes -->
                <div>
                    <label class="block text-[11px] text-ink-tertiary mb-1">Notes</label>
                    <textarea
                        v-model="form.notes"
                        rows="3"
                        placeholder="Any notes about this voter..."
                        class="w-full bg-surface-input border border-border-default rounded-[4px] px-3 py-2 text-[12px] text-ink-primary placeholder-ink-muted focus:border-border-focus focus:outline-none resize-none"
                    />
                    <p v-if="form.errors.notes" class="text-[10px] text-destructive mt-1">{{ form.errors.notes }}</p>
                </div>

                <!-- Photo -->
                <div>
                    <label class="block text-[11px] text-ink-tertiary mb-1">Photo</label>
                    <input
                        type="file"
                        accept="image/*"
                        @change="handlePhoto"
                        class="w-full text-[12px] text-ink-primary file:mr-3 file:py-1.5 file:px-3 file:rounded-[4px] file:border file:border-border-default file:bg-surface-elevated file:text-ink-secondary file:text-[11px] file:font-medium hover:file:bg-surface-card file:transition-colors min-h-[44px]"
                    />
                    <p v-if="form.errors.photo" class="text-[10px] text-destructive mt-1">{{ form.errors.photo }}</p>
                </div>

                <!-- Submit -->
                <div class="flex justify-end gap-2 pt-2 border-t border-border-subtle">
                    <Link
                        href="/voters"
                        class="px-4 py-2 text-[12px] text-ink-tertiary hover:text-ink-secondary transition-colors min-h-[44px] inline-flex items-center"
                    >Cancel</Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex items-center gap-1.5 px-5 py-2 text-[12px] font-medium text-surface-base bg-accent hover:bg-accent-hover rounded-[4px] transition-colors disabled:opacity-50 min-h-[44px]"
                    >
                        <Save class="w-3.5 h-3.5" />
                        {{ form.processing ? 'Saving...' : 'Create Voter' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
