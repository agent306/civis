<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue';
import { useThemeStore } from '@/stores/theme';
import type { Address } from '@/types';

const props = defineProps<{
    selectedAddress?: Address | null;
    addresses?: Address[];
    compact?: boolean;
    lazyLoad?: boolean;
}>();

const emit = defineEmits<{
    (e: 'marker-click', address: Address): void;
    (e: 'map-tap', latlng: { lat: number; lng: number }): void;
}>();

const theme = useThemeStore();

const isDark = computed(() => {
    if (theme.mode === 'system') {
        return window.matchMedia('(prefers-color-scheme: dark)').matches;
    }
    return theme.mode === 'dark';
});

const TILE_URLS = {
    dark: 'https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png',
    light: 'https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png',
} as const;

const mapContainer = ref<HTMLDivElement>();
let map: L.Map | null = null;
let markerGroup: L.LayerGroup | null = null;
let tapMarker: L.CircleMarker | null = null;
let tileLayer: L.TileLayer | null = null;

declare const L: typeof import('leaflet');

onMounted(async () => {
    if (!mapContainer.value) return;

    const link = document.createElement('link');
    link.rel = 'stylesheet';
    link.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
    document.head.appendChild(link);

    await new Promise<void>((resolve) => {
        const script = document.createElement('script');
        script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
        script.onload = () => resolve();
        document.head.appendChild(script);
    });

    const isMobile = window.innerWidth < 1024;

    map = L.map(mapContainer.value, {
        zoomControl: false,
        attributionControl: false,
        scrollWheelZoom: !isMobile,
        dragging: !isMobile || !props.compact,
    }).setView([4.1755, 73.5093], 16);

    if (!isMobile) {
        L.control.zoom({ position: 'topright' }).addTo(map);
    }

    tileLayer = L.tileLayer(isDark.value ? TILE_URLS.dark : TILE_URLS.light, {
        attribution: '&copy; OpenStreetMap &copy; CARTO',
        maxZoom: 20,
    }).addTo(map);

    markerGroup = L.layerGroup().addTo(map);

    // If lazyLoad mode, listen for map clicks to emit tap events
    if (props.lazyLoad) {
        map.on('click', (e: L.LeafletMouseEvent) => {
            emit('map-tap', { lat: e.latlng.lat, lng: e.latlng.lng });
        });
    }

    // If addresses are provided directly (non-lazy mode), render them
    if (!props.lazyLoad && props.addresses?.length) {
        renderMarkers(props.addresses);
    }

    // If a selectedAddress was already passed on mount (e.g. Show page), render it now
    if (!props.lazyLoad && props.selectedAddress?.lat && props.selectedAddress?.lng) {
        const addr = props.selectedAddress;
        map.setView([Number(addr.lat), Number(addr.lng)], 18);
        const marker = L.marker([Number(addr.lat), Number(addr.lng)]);
        marker.bindTooltip(
            `<div style="direction: rtl; font-family: 'AK Rasmee', 'Noto Sans Thaana', sans-serif; margin-bottom: 2px;">${addr.name_dv}</div><div style="font-family: 'Inter', sans-serif; font-size: 11px; color: #999;">${addr.name}</div>`,
            { direction: 'top', className: 'civis-tooltip' }
        ).openTooltip();
        markerGroup!.addLayer(marker);
    }
});

function renderMarkers(addresses: Address[]) {
    if (!map || !markerGroup) return;
    // Clear all existing markers before rendering new ones
    markerGroup.clearLayers();

    // Remove previous tap indicator
    if (tapMarker) {
        map.removeLayer(tapMarker);
        tapMarker = null;
    }

    addresses.forEach((addr) => {
        if (addr.lat && addr.lng) {
            const marker = L.marker([Number(addr.lat), Number(addr.lng)]);
            marker.bindTooltip(
                `<div style="direction: rtl; font-family: 'AK Rasmee', 'Noto Sans Thaana', sans-serif; margin-bottom: 2px;">${addr.name_dv}</div><div style="font-family: 'Inter', sans-serif; font-size: 11px; color: #999;">${addr.name}</div>`,
                { direction: 'top', className: 'civis-tooltip' }
            );
            marker.on('click', (e: L.LeafletMouseEvent) => {
                L.DomEvent.stopPropagation(e);
                emit('marker-click', addr);
            });
            markerGroup!.addLayer(marker);
        }
    });
}

function showTapIndicator(lat: number, lng: number, radius: number) {
    if (!map) return;
    // Remove previous tap indicator
    if (tapMarker) {
        map.removeLayer(tapMarker);
    }
    tapMarker = L.circle([lat, lng], {
        radius,
        color: '#D4A574',
        fillColor: '#D4A574',
        fillOpacity: 0.08,
        weight: 1,
        opacity: 0.3,
    }).addTo(map);
}

watch(isDark, (dark) => {
    if (!map || !tileLayer) return;
    tileLayer.setUrl(dark ? TILE_URLS.dark : TILE_URLS.light);
});

watch(() => props.selectedAddress, (addr) => {
    if (!map || !addr?.lat || !addr?.lng) return;

    map.flyTo([Number(addr.lat), Number(addr.lng)], 18, {
        animate: true,
        duration: 1.5,
        easeLinearity: 0.15,
    });

    if (markerGroup) {
        markerGroup.clearLayers();
        const marker = L.marker([Number(addr.lat), Number(addr.lng)]);
        marker.bindTooltip(
            `<div style="direction: rtl; font-family: 'AK Rasmee', 'Noto Sans Thaana', sans-serif; margin-bottom: 2px;">${addr.name_dv}</div><div style="font-family: 'Inter', sans-serif; font-size: 11px; color: #999;">${addr.name}</div>`,
            { direction: 'top', className: 'civis-tooltip' }
        ).openTooltip();
        markerGroup.addLayer(marker);
    }
});

watch(() => props.addresses, (addrs) => {
    if (addrs?.length) {
        renderMarkers(addrs);
    }
});

defineExpose({
    flyTo(lat: number, lng: number, zoom?: number) {
        map?.flyTo([lat, lng], zoom ?? 18, { animate: true, duration: 1.5, easeLinearity: 0.15 });
    },
    setMarkers(addresses: Address[]) {
        renderMarkers(addresses);
    },
    clearMarkers() {
        markerGroup?.clearLayers();
        if (tapMarker && map) {
            map.removeLayer(tapMarker);
            tapMarker = null;
        }
    },
    showRadius(lat: number, lng: number, radius: number) {
        showTapIndicator(lat, lng, radius);
    },
});
</script>

<template>
    <div
        ref="mapContainer"
        class="w-full h-full overflow-hidden border border-border-default"
        :class="compact ? 'rounded-[4px]' : 'rounded-[6px]'"
    />
</template>
