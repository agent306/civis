<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { ref, watch, onMounted, onUnmounted } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import LeafletMap from '@/Components/LeafletMap.vue';
import VoterInteractionModal from '@/Components/VoterInteractionModal.vue';
import { usePrivacyStore } from '@/stores/privacy';
import { maskName, maskID, maskPhone } from '@/utils/masker';
import {
    Building2, Users, ChevronRight, MapPin,
    Loader2, X, Navigation, Crosshair, Search,
} from 'lucide-vue-next';
import type { Address, Voter, PageProps, BuildingData } from '@/types';

defineOptions({ layout: AppLayout });

const privacy = usePrivacyStore();
const page = usePage<PageProps>();

const mapRef = ref<InstanceType<typeof LeafletMap>>();
const nearbyAddresses = ref<Address[]>([]);
const selectedBuilding = ref<BuildingData | null>(null);
const loadingBuilding = ref(false);
const loadingNearby = ref(false);
const sidePanel = ref(false);
const selectedVoter = ref<Voter | null>(null);
const interactionOpen = ref(false);
const userPosition = ref<{ lat: number; lng: number } | null>(null);
const gpsTracking = ref(false);
const addressCount = ref(0);

const searchQuery = ref('');
const searchResults = ref<Address[]>([]);
const searchLoading = ref(false);
const showSearch = ref(false);

let searchTimeout: ReturnType<typeof setTimeout> | null = null;

watch(searchQuery, (q) => {
    if (searchTimeout) clearTimeout(searchTimeout);
    if (!q || q.length < 2) {
        searchResults.value = [];
        return;
    }
    searchLoading.value = true;
    searchTimeout = setTimeout(() => performAddressSearch(q), 300);
});

async function performAddressSearch(q: string) {
    try {
        const response = await fetch(
            `/field/search-addresses?q=${encodeURIComponent(q)}`,
            { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } }
        );
        if (response.ok) {
            const data = await response.json();
            searchResults.value = data.addresses;
        }
    } finally {
        searchLoading.value = false;
    }
}

async function onSearchSelect(address: Address) {
    showSearch.value = false;
    searchQuery.value = address.name;
    searchResults.value = [];

    mapRef.value?.clearMarkers();
    mapRef.value?.setMarkers([address]);
    addressCount.value = 1;

    if (address.lat && address.lng) {
        mapRef.value?.flyTo(Number(address.lat), Number(address.lng), 18);
    }

    await onBuildingTap(address);
}

let watchId: number | null = null;

function startGPS() {
    if (!navigator.geolocation) return;
    gpsTracking.value = true;
    watchId = navigator.geolocation.watchPosition(
        (pos) => {
            userPosition.value = { lat: pos.coords.latitude, lng: pos.coords.longitude };
        },
        () => { gpsTracking.value = false; },
        { enableHighAccuracy: true, maximumAge: 5000 }
    );
}

function stopGPS() {
    if (watchId !== null) {
        navigator.geolocation.clearWatch(watchId);
        watchId = null;
    }
    gpsTracking.value = false;
    userPosition.value = null;
}

onMounted(() => {
    startGPS();
});

onUnmounted(() => {
    stopGPS();
});

async function onMapTap(latlng: { lat: number; lng: number }) {
    loadingNearby.value = true;
    selectedBuilding.value = null;
    sidePanel.value = false;

    try {
        const response = await fetch(
            `/field/nearby?lat=${latlng.lat}&lng=${latlng.lng}&radius=500`,
            {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            }
        );

        if (response.ok) {
            const data = await response.json();
            nearbyAddresses.value = data.addresses;
            addressCount.value = data.addresses.length;

            // Clear existing markers and render new ones
            mapRef.value?.clearMarkers();
            mapRef.value?.setMarkers(data.addresses);
            mapRef.value?.showRadius(latlng.lat, latlng.lng, data.radius / 6);
        }
    } finally {
        loadingNearby.value = false;
    }
}

async function onBuildingTap(address: Address) {
    loadingBuilding.value = true;
    sidePanel.value = false;

    try {
        const response = await fetch(`/field/building/${address.id}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (response.ok) {
            const payload = await response.json();
            console.log(payload);
            selectedBuilding.value = payload;
            openResidents();
        }
    } finally {
        loadingBuilding.value = false;
    }
}

function openResidents() {
    sidePanel.value = true;
}

function openVoterInteraction(voter: Voter) {
    selectedVoter.value = voter;
    interactionOpen.value = true;
}

function closeSidePanel() {
    sidePanel.value = false;
}

function displayName(name: string): string {
    return privacy.isLocked ? maskName(name) : name;
}

function displayId(id: string): string {
    return privacy.isLocked ? maskID(id) : id;
}

function goToMyLocation() {
    if (userPosition.value) {
        mapRef.value?.flyTo(userPosition.value.lat, userPosition.value.lng);
    }
}

function scanMyArea() {
    if (userPosition.value) {
        onMapTap(userPosition.value);
    }
}
</script>

<template>
    <Head title="Field Operations" />

    <div class="relative h-[calc(100vh-44px-32px)] -mx-4 -my-4 flex flex-col lg:flex-row">
        <!-- Map — takes full space, no markers loaded on mount -->
        <div class="flex-1 relative isolate">
            <LeafletMap
                ref="mapRef"
                :lazy-load="true"
                @marker-click="onBuildingTap"
                @map-tap="onMapTap"
            />

            <!-- Search bar -->
            <div class="absolute inset-x-3 top-3 z-[1000]">
                <div class="relative">
                    <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-ink-tertiary pointer-events-none" />
                    <Loader2
                        v-if="searchLoading"
                        class="absolute right-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-ink-tertiary animate-spin"
                    />
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Search addresses..."
                        autocomplete="off"
                        class="w-full bg-surface-card/95 border border-border-default backdrop-blur-sm
                               rounded-[4px] pl-9 pr-9 py-2.5 text-[13px] text-ink-primary
                               placeholder:text-ink-muted focus:outline-none focus:border-border-focus
                               transition-colors shadow-lg"
                        @focus="showSearch = true"
                        @blur="showSearch = false"
                    />
                    <!-- Dropdown -->
                    <div
                        v-if="showSearch && searchResults.length > 0"
                        class="absolute top-full left-0 right-0 mt-1 bg-surface-card border border-border-default
                               rounded-[4px] shadow-2xl overflow-hidden"
                    >
                        <div
                            v-for="addr in searchResults"
                            :key="addr.id"
                            @mousedown.prevent="onSearchSelect(addr)"
                            class="flex items-center gap-3 px-3 py-2.5 border-b border-border-subtle last:border-0
                                   hover:bg-surface-elevated transition-colors cursor-pointer min-h-[44px]"
                        >
                            <MapPin class="w-3.5 h-3.5 text-accent shrink-0" />
                            <div class="flex-1 min-w-0">
                                <p class="text-[13px] text-ink-primary truncate">{{ addr.name }}</p>
                                <p class="text-[11px] text-ink-tertiary truncate">
                                    {{ addr.road ?? addr.name_dv }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- GPS + Scan controls -->
            <div class="absolute top-[60px] left-3 z-[1000] flex flex-col gap-2">
                <button
                    @click="goToMyLocation"
                    :disabled="!userPosition"
                    class="flex items-center justify-center w-10 h-10 rounded-[4px] bg-surface-card/90 border border-border-default
                           text-ink-secondary hover:text-accent transition-colors backdrop-blur-sm
                           disabled:opacity-40 disabled:cursor-not-allowed"
                    title="Go to my location"
                >
                    <Navigation class="w-4 h-4" :class="gpsTracking ? 'text-success' : ''" />
                </button>

                <button
                    @click="scanMyArea"
                    :disabled="!userPosition || loadingNearby"
                    class="flex items-center justify-center w-10 h-10 rounded-[4px] bg-accent/90 border border-accent/30
                           text-surface-base hover:bg-accent transition-colors backdrop-blur-sm
                           disabled:opacity-40 disabled:cursor-not-allowed"
                    title="Scan nearby buildings"
                >
                    <Loader2 v-if="loadingNearby" class="w-4 h-4 animate-spin" />
                    <Crosshair v-else class="w-4 h-4" />
                </button>
            </div>

            <!-- Address count indicator -->
            <div
                v-if="addressCount > 0"
                class="absolute top-[60px] right-3 z-[1000] flex items-center gap-1.5 px-2.5 py-1.5 rounded-[4px]
                       bg-surface-card/90 border border-border-default backdrop-blur-sm"
            >
                <Building2 class="w-3 h-3 text-accent" />
                <span class="text-[11px] font-mono font-semibold text-ink-primary">{{ addressCount }}</span>
                <span class="text-[10px] text-ink-tertiary">buildings</span>
            </div>

            <!-- Tap hint (when no addresses loaded) -->
            <div
                v-if="addressCount === 0 && !loadingNearby"
                class="absolute bottom-4 left-1/2 -translate-x-1/2 z-[1000] flex items-center gap-2
                       px-4 py-2.5 rounded-[4px] bg-surface-card/90 border border-border-default backdrop-blur-sm"
            >
                <MapPin class="w-3.5 h-3.5 text-accent" />
                <span class="text-[12px] text-ink-secondary">Tap any area to scan for buildings</span>
            </div>

            <!-- Building info window -->
            <Transition
                enter-active-class="transition duration-200"
                enter-from-class="opacity-0 translate-y-2"
                enter-to-class="opacity-100 translate-y-0"
                leave-active-class="transition duration-150"
                leave-from-class="opacity-100 translate-y-0"
                leave-to-class="opacity-0 translate-y-2"
            >
                <div
                    v-if="selectedBuilding && !sidePanel"
                    class="absolute bottom-4 left-3 right-3 lg:left-auto lg:right-auto lg:bottom-6 lg:left-1/2 lg:-translate-x-1/2
                           bg-surface-card/95 backdrop-blur-md border border-border-default rounded-[6px] shadow-2xl
                           max-w-sm w-full overflow-hidden z-20"
                >
                    <div class="px-4 py-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2">
                                    <Building2 class="w-4 h-4 text-accent shrink-0" />
                                    <h3 class="text-[13px] font-semibold text-ink-primary truncate">
                                        {{ selectedBuilding.address.name }}
                                    </h3>
                                </div>
                                <p
                                    v-if="selectedBuilding.address.name_dv"
                                    class="text-[12px] text-ink-secondary mt-0.5 font-dv"
                                    style="direction: rtl"
                                >
                                    {{ selectedBuilding.address.name_dv }}
                                </p>
                            </div>
                            <button
                                @click="selectedBuilding = null"
                                class="p-1.5 rounded-[4px] text-ink-muted hover:text-ink-secondary hover:bg-surface-elevated transition-colors"
                            >
                                <X class="w-3.5 h-3.5" />
                            </button>
                        </div>

                        <div class="flex items-center justify-between mt-3 pt-3 border-t border-border-subtle">
                            <div class="flex items-center gap-2">
                                <Users class="w-4 h-4 text-ink-tertiary" />
                                <span class="text-[20px] font-semibold text-ink-primary font-mono">
                                    {{ selectedBuilding.total_count }}
                                </span>
                                <span class="text-[11px] text-ink-tertiary uppercase tracking-wide">residents</span>
                            </div>
                            <button
                                @click="openResidents"
                                class="flex items-center gap-1 px-3 py-2 rounded-[4px] bg-accent text-surface-base
                                       text-[12px] font-semibold hover:bg-accent-hover transition-colors min-h-[44px]"
                            >
                                View All
                                <ChevronRight class="w-3.5 h-3.5" />
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>

            <!-- Loading overlay -->
            <div v-if="loadingBuilding" class="absolute inset-0 flex items-center justify-center z-30 bg-black/30">
                <div class="bg-surface-card rounded-[6px] p-4 shadow-xl border border-border-default">
                    <Loader2 class="w-5 h-5 text-accent animate-spin" />
                </div>
            </div>
        </div>

        <!-- Resident Ledger — Side Panel / Bottom Sheet -->
        <Transition
            enter-active-class="transition duration-250"
            enter-from-class="translate-x-full lg:translate-x-0 lg:translate-y-full opacity-0"
            enter-to-class="translate-x-0 lg:translate-y-0 opacity-100"
            leave-active-class="transition duration-200"
            leave-from-class="translate-x-0 lg:translate-y-0 opacity-100"
            leave-to-class="translate-x-full lg:translate-x-0 lg:translate-y-full opacity-0"
        >
            <div
                v-if="sidePanel && selectedBuilding"
                class="fixed inset-y-0 right-0 w-full sm:w-80 lg:relative lg:w-96 lg:inset-auto
                       bg-surface-card border-l lg:border-l border-border-default z-40 flex flex-col
                       shadow-2xl lg:shadow-none"
            >
                <div class="flex items-center justify-between px-4 py-3 border-b border-border-default">
                    <div class="flex items-center gap-2 flex-1 min-w-0">
                        <Building2 class="w-4 h-4 text-accent shrink-0" />
                        <div class="min-w-0">
                            <h3 class="text-[13px] font-semibold text-ink-primary truncate">
                                {{ selectedBuilding.address.name }}
                            </h3>
                            <p class="text-[10px] text-ink-muted font-mono">
                                {{ selectedBuilding.total_count }} residents
                            </p>
                        </div>
                    </div>
                    <button
                        @click="closeSidePanel"
                        class="p-2 rounded-[4px] text-ink-muted hover:text-ink-secondary hover:bg-surface-elevated
                               transition-colors min-h-[44px] min-w-[44px] flex items-center justify-center"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto">
                    <div v-if="selectedBuilding.voters.length === 0" class="px-4 py-12 text-center">
                        <p class="text-[13px] text-ink-muted">No residents found</p>
                    </div>

                    <div
                        v-for="voter in selectedBuilding.voters"
                        :key="voter.voter_id"
                        @click="openVoterInteraction(voter)"
                        class="flex items-center gap-3 px-4 py-3 border-b border-border-subtle
                               hover:bg-surface-elevated transition-colors cursor-pointer min-h-[56px]"
                    >
                        <div class="w-9 h-9 rounded-[4px] bg-surface-elevated flex items-center justify-center shrink-0 overflow-hidden">
                            <template v-if="voter.photo && !privacy.isLocked">
                                <img :src="voter.photo" class="w-full h-full object-cover" />
                            </template>
                            <template v-else-if="voter.photo && privacy.isLocked">
                                <img :src="voter.photo" class="w-full h-full object-cover blur-xl grayscale brightness-50" />
                            </template>
                            <span v-else class="text-[11px] font-mono text-ink-tertiary">
                                {{ voter.name.charAt(0) }}
                            </span>
                        </div>

                        <div class="flex-1 min-w-0">
                            <p class="text-[13px] font-medium text-ink-primary truncate">
                                {{ displayName(voter.name) }}
                            </p>
                            <p class="text-[11px] text-ink-tertiary font-mono">
                                {{ displayId(voter.voter_id) }}
                                <span v-if="voter.party" class="ml-1.5 text-ink-muted">· {{ voter.party.name }}</span>
                            </p>
                        </div>

                        <ChevronRight class="w-3.5 h-3.5 text-ink-muted shrink-0" />
                    </div>
                </div>
            </div>
        </Transition>
    </div>

    <!-- Voter Interaction Modal -->
    <VoterInteractionModal
        :voter="selectedVoter"
        :open="interactionOpen"
        save-url="/field/interaction"
        @close="interactionOpen = false"
        @saved="() => {}"
    />
</template>
