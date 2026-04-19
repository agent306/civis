<script setup lang="ts">
import { ref, onMounted, watch } from 'vue';
import type { Address } from '@/types';

const props = defineProps<{
    selectedAddress?: Address | null;
    addresses?: Address[];
    compact?: boolean;
}>();

const emit = defineEmits<{
    (e: 'marker-click', address: Address): void;
}>();

const mapContainer = ref<HTMLDivElement>();
let map: L.Map | null = null;
let markerGroup: L.LayerGroup | null = null;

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
    }).setView([4.1755, 73.5093], 6);

    if (!isMobile) {
        L.control.zoom({ position: 'topright' }).addTo(map);
    }

    L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', {
        attribution: '&copy; OpenStreetMap &copy; CARTO',
        maxZoom: 20,
    }).addTo(map);

    markerGroup = L.layerGroup().addTo(map);

    if (props.addresses?.length) {
        renderMarkers(props.addresses);
    }
});

function renderMarkers(addresses: Address[]) {
    if (!map || !markerGroup) return;
    markerGroup.clearLayers();

    addresses.forEach((addr) => {
        if (addr.lat && addr.lng) {
            const marker = L.marker([Number(addr.lat), Number(addr.lng)]);
            marker.bindTooltip(
                `<div style="direction: rtl; font-family: 'AK Rasmee', 'Noto Sans Thaana', sans-serif; margin-bottom: 2px;">${addr.name_dv}</div><div style="font-family: 'Inter', sans-serif; font-size: 11px; color: #999;">${addr.name}</div>`,
                { direction: 'top', className: 'civis-tooltip' }
            );
            marker.on('click', () => emit('marker-click', addr));
            markerGroup!.addLayer(marker);
        }
    });
}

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
    flyTo(lat: number, lng: number) {
        map?.flyTo([lat, lng], 18, { animate: true, duration: 1.5, easeLinearity: 0.15 });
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
