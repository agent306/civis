<script setup lang="ts">
import { Head, usePage, router } from '@inertiajs/vue3';
import { ref, computed, onMounted } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import SearchPalette from '@/Components/SearchPalette.vue';
import LeafletMap from '@/Components/LeafletMap.vue';
import {
    Users, MapPin, BarChart3, AlertTriangle,
    TrendingUp, Activity,
} from 'lucide-vue-next';
import type { Address, Voter, PageProps, DashboardStats } from '@/types';

defineOptions({ layout: AppLayout });

const page = usePage<PageProps & { stats: DashboardStats }>();
const stats = computed(() => page.props.stats);

const selectedAddress = ref<Address | null>(null);
const mapRef = ref<InstanceType<typeof LeafletMap>>();
const searchRef = ref<InstanceType<typeof SearchPalette>>();

let apexReady = ref(false);
let VueApexCharts: ReturnType<typeof ref> = ref(null);

onMounted(async () => {
    try {
        const mod = await import('vue3-apexcharts');
        VueApexCharts.value = mod.default;
        apexReady.value = true;
    } catch {
        // ApexCharts not available
    }
});

function getThemeColor(varName: string, fallback: string): string {
    const val = getComputedStyle(document.documentElement).getPropertyValue(varName).trim();
    return val || fallback;
}

function onSelectAddress(address: Address & { relevance: number }) {
    selectedAddress.value = address;
}

function onSelectVoter(voter: Voter & { relevance: number }) {
    router.visit(`/voters/${voter.voter_id}`);
}

function formatNumber(n: number): string {
    if (n >= 1000000) return `${(n / 1000000).toFixed(1)}M`;
    if (n >= 1000) return `${(n / 1000).toFixed(1)}K`;
    return n.toLocaleString();
}

// Chart configurations — use theme-aware colors
const partyChartOptions = computed(() => {
    const accent = getThemeColor('--color-accent', '#D4A574');
    const inkTertiary = getThemeColor('--color-ink-tertiary', '#666666');
    const inkSecondary = getThemeColor('--color-ink-secondary', '#999999');
    const borderDefault = getThemeColor('--color-border-default', '#222222');
    const borderSubtle = getThemeColor('--color-border-subtle', '#1A1A1A');
    const isDark = document.documentElement.classList.contains('dark');

    return {
        chart: {
            type: 'bar' as const,
            background: 'transparent',
            toolbar: { show: false },
            fontFamily: 'Inter, sans-serif',
        },
        plotOptions: {
            bar: { horizontal: true, barHeight: '60%', borderRadius: 2 },
        },
        colors: [accent],
        dataLabels: { enabled: false },
        xaxis: {
            categories: stats.value.party_distribution.map(p => p.name),
            labels: { style: { colors: inkTertiary, fontSize: '10px', fontFamily: 'Inter' } },
            axisBorder: { color: borderDefault },
            axisTicks: { color: borderDefault },
        },
        yaxis: {
            labels: { style: { colors: inkSecondary, fontSize: '11px', fontFamily: 'Inter' } },
        },
        grid: {
            borderColor: borderSubtle,
            xaxis: { lines: { show: true } },
            yaxis: { lines: { show: false } },
        },
        tooltip: {
            theme: isDark ? 'dark' : 'light',
            style: { fontSize: '11px', fontFamily: 'Inter' },
        },
    };
});

const partySeries = computed(() => [{
    name: 'Voters',
    data: stats.value.party_distribution.map(p => p.count),
}]);

const genderChartOptions = computed(() => {
    const accent = getThemeColor('--color-accent', '#D4A574');
    const inkTertiary = getThemeColor('--color-ink-tertiary', '#666666');
    const inkSecondary = getThemeColor('--color-ink-secondary', '#999999');
    const inkPrimary = getThemeColor('--color-ink-primary', '#E8E8E8');
    const surfaceCard = getThemeColor('--color-surface-card', '#121212');
    const isDark = document.documentElement.classList.contains('dark');

    return {
        chart: {
            type: 'donut' as const,
            background: 'transparent',
            fontFamily: 'Inter, sans-serif',
        },
        colors: [accent, inkTertiary],
        labels: stats.value.gender_distribution.map(g => g.gender === 'M' ? 'Male' : 'Female'),
        dataLabels: { enabled: false },
        legend: {
            position: 'bottom' as const,
            labels: { colors: inkSecondary },
            fontSize: '11px',
            fontFamily: 'Inter',
            itemMargin: { horizontal: 8 },
        },
        stroke: { colors: [surfaceCard], width: 2 },
        plotOptions: {
            pie: {
                donut: {
                    size: '70%',
                    labels: {
                        show: true,
                        name: { color: inkSecondary, fontSize: '11px', fontFamily: 'Inter' },
                        value: { color: inkPrimary, fontSize: '18px', fontWeight: '600', fontFamily: 'JetBrains Mono' },
                        total: {
                            show: true,
                            label: 'Total',
                            color: inkTertiary,
                            fontSize: '10px',
                            fontFamily: 'Inter',
                            formatter: () => formatNumber(stats.value.total_voters),
                        },
                    },
                },
            },
        },
        tooltip: { theme: isDark ? 'dark' : 'light', style: { fontSize: '11px', fontFamily: 'Inter' } },
    };
});

const genderSeries = computed(() =>
    stats.value.gender_distribution.map(g => g.count)
);

const ageChartOptions = computed(() => {
    const accent = getThemeColor('--color-accent', '#D4A574');
    const inkTertiary = getThemeColor('--color-ink-tertiary', '#666666');
    const borderDefault = getThemeColor('--color-border-default', '#222222');
    const borderSubtle = getThemeColor('--color-border-subtle', '#1A1A1A');
    const isDark = document.documentElement.classList.contains('dark');

    return {
        chart: {
            type: 'bar' as const,
            background: 'transparent',
            toolbar: { show: false },
            fontFamily: 'Inter, sans-serif',
        },
        colors: [accent],
        plotOptions: { bar: { borderRadius: 2, columnWidth: '50%' } },
        dataLabels: { enabled: false },
        xaxis: {
            categories: stats.value.age_distribution.map(a => a.bracket),
            labels: { style: { colors: inkTertiary, fontSize: '10px', fontFamily: 'JetBrains Mono' } },
            axisBorder: { color: borderDefault },
            axisTicks: { color: borderDefault },
        },
        yaxis: {
            labels: { style: { colors: inkTertiary, fontSize: '10px', fontFamily: 'JetBrains Mono' } },
        },
        grid: { borderColor: borderSubtle, yaxis: { lines: { show: true } }, xaxis: { lines: { show: false } } },
        tooltip: { theme: isDark ? 'dark' : 'light', style: { fontSize: '11px', fontFamily: 'Inter' } },
    };
});

const ageSeries = computed(() => [{
    name: 'Voters',
    data: stats.value.age_distribution.map(a => a.count),
}]);
</script>

<template>
    <Head title="Dashboard" />

    <div class="space-y-3">
        <!-- Header Row: Search + Stats -->
        <div class="flex items-center gap-3">
            <SearchPalette
                ref="searchRef"
                @select-address="onSelectAddress"
                @select-voter="onSelectVoter"
            />
        </div>

        <!-- KPI Row -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-2">
            <!-- Total Voters -->
            <div class="bg-surface-card border border-border-default rounded-[4px] p-3">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em]">Total Voters</span>
                    <Users class="w-3.5 h-3.5 text-ink-muted" />
                </div>
                <div class="text-xl font-semibold text-ink-primary font-mono tracking-tight leading-none">
                    {{ formatNumber(stats.total_voters) }}
                </div>
            </div>

            <!-- Total Addresses -->
            <div class="bg-surface-card border border-border-default rounded-[4px] p-3">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em]">Addresses</span>
                    <MapPin class="w-3.5 h-3.5 text-ink-muted" />
                </div>
                <div class="text-xl font-semibold text-ink-primary font-mono tracking-tight leading-none">
                    {{ formatNumber(stats.total_addresses) }}
                </div>
            </div>

            <!-- Gender Split -->
            <div class="bg-surface-card border border-border-default rounded-[4px] p-3">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em]">Gender Split</span>
                    <Activity class="w-3.5 h-3.5 text-ink-muted" />
                </div>
                <div class="flex items-baseline gap-2">
                    <template v-for="g in stats.gender_distribution" :key="g.gender">
                        <div class="flex items-baseline gap-1">
                            <span class="text-lg font-semibold font-mono text-ink-primary leading-none">{{ formatNumber(g.count) }}</span>
                            <span class="text-[10px] text-ink-tertiary">{{ g.gender === 'M' ? 'M' : 'F' }}</span>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Pending Conflicts -->
            <div class="bg-surface-card border border-border-default rounded-[4px] p-3">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[10px] font-medium text-ink-muted uppercase tracking-[0.08em]">Conflicts</span>
                    <AlertTriangle class="w-3.5 h-3.5 text-ink-muted" />
                </div>
                <div class="flex items-baseline gap-2">
                    <span class="text-xl font-semibold font-mono leading-none" :class="stats.recent_imports > 0 ? 'text-warning' : 'text-ink-primary'">
                        {{ stats.recent_imports }}
                    </span>
                    <span class="text-[10px] text-ink-tertiary">pending</span>
                </div>
            </div>
        </div>

        <!-- Main Grid: Map + Charts -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-2">
            <!-- Map Panel -->
            <div class="lg:col-span-5 bg-surface-card border border-border-default rounded-[4px] overflow-hidden">
                <div class="flex items-center justify-between px-3 py-2 border-b border-border-default">
                    <span class="text-[11px] font-medium text-ink-secondary uppercase tracking-[0.06em]">Geographic View</span>
                    <MapPin class="w-3 h-3 text-ink-muted" />
                </div>
                <div class="h-[280px] lg:h-[340px]">
                    <LeafletMap
                        ref="mapRef"
                        :selected-address="selectedAddress"
                        :compact="true"
                    />
                </div>
            </div>

            <!-- Party Distribution -->
            <div class="lg:col-span-4 bg-surface-card border border-border-default rounded-[4px] overflow-hidden">
                <div class="flex items-center justify-between px-3 py-2 border-b border-border-default">
                    <span class="text-[11px] font-medium text-ink-secondary uppercase tracking-[0.06em]">Party Distribution</span>
                    <BarChart3 class="w-3 h-3 text-ink-muted" />
                </div>
                <div class="p-2 h-[260px] lg:h-[320px]">
                    <component
                        v-if="apexReady && VueApexCharts && stats.party_distribution.length > 0"
                        :is="VueApexCharts"
                        type="bar"
                        height="100%"
                        :options="partyChartOptions"
                        :series="partySeries"
                    />
                    <div v-else class="flex items-center justify-center h-full text-[12px] text-ink-muted">
                        No party data
                    </div>
                </div>
            </div>

            <!-- Gender Donut -->
            <div class="lg:col-span-3 bg-surface-card border border-border-default rounded-[4px] overflow-hidden">
                <div class="flex items-center justify-between px-3 py-2 border-b border-border-default">
                    <span class="text-[11px] font-medium text-ink-secondary uppercase tracking-[0.06em]">Gender</span>
                    <TrendingUp class="w-3 h-3 text-ink-muted" />
                </div>
                <div class="p-2 h-[260px] lg:h-[320px]">
                    <component
                        v-if="apexReady && VueApexCharts && stats.gender_distribution.length > 0"
                        :is="VueApexCharts"
                        type="donut"
                        height="100%"
                        :options="genderChartOptions"
                        :series="genderSeries"
                    />
                    <div v-else class="flex items-center justify-center h-full text-[12px] text-ink-muted">
                        No gender data
                    </div>
                </div>
            </div>
        </div>

        <!-- Age Distribution — Full Width -->
        <div class="bg-surface-card border border-border-default rounded-[4px] overflow-hidden">
            <div class="flex items-center justify-between px-3 py-2 border-b border-border-default">
                <span class="text-[11px] font-medium text-ink-secondary uppercase tracking-[0.06em]">Age Distribution</span>
                <BarChart3 class="w-3 h-3 text-ink-muted" />
            </div>
            <div class="p-2 h-[200px] lg:h-[220px]">
                <component
                    v-if="apexReady && VueApexCharts && stats.age_distribution.length > 0"
                    :is="VueApexCharts"
                    type="bar"
                    height="100%"
                    :options="ageChartOptions"
                    :series="ageSeries"
                />
                <div v-else class="flex items-center justify-center h-full text-[12px] text-ink-muted">
                    No age data
                </div>
            </div>
        </div>
    </div>
</template>
