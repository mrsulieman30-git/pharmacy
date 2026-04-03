<script setup>
/**
 * BedOccupancyWidget.vue
 *
 * Dashboard widget showing current bed occupancy per ward
 * and a 24h/48h bed availability forecast.
 */
import { computed } from 'vue';
import { HomeModernIcon, ArrowTrendingUpIcon, ClockIcon } from '@heroicons/vue/24/outline';
import { ExclamationCircleIcon } from '@heroicons/vue/24/solid';

const props = defineProps({
    /** The bedPrediction object from DashboardController */
    prediction: { type: Object, default: null },
});

const summary = computed(() => props.prediction?.summary ?? null);
const wards   = computed(() => props.prediction?.wards ?? []);

const statusColor = (status) => ({
    critical: { bar: 'bg-red-500',    text: 'text-red-700',    bg: 'bg-red-50 border-red-200' },
    warning:  { bar: 'bg-amber-400',  text: 'text-amber-700',  bg: 'bg-amber-50 border-amber-200' },
    normal:   { bar: 'bg-emerald-500',text: 'text-emerald-700',bg: 'bg-emerald-50 border-emerald-200' },
}[status] ?? { bar: 'bg-slate-300', text: 'text-slate-600', bg: 'bg-slate-50 border-slate-200' });
</script>

<template>
    <div v-if="prediction" class="bg-white rounded-3xl shadow-sm border border-slate-100 p-6 space-y-5">
        <!-- Header -->
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-indigo-100 rounded-xl flex items-center justify-center">
                <HomeModernIcon class="w-5 h-5 text-indigo-600" />
            </div>
            <div>
                <h3 class="font-black text-slate-800 text-base">Bed Occupancy Forecast</h3>
                <p class="text-xs text-slate-400 font-medium">AI-powered based on avg LOS of {{ summary?.avg_los_days }}d</p>
            </div>
        </div>

        <!-- Overall summary strip -->
        <div :class="['flex items-center justify-between rounded-2xl border px-5 py-3', statusColor(summary?.status).bg]">
            <div class="text-center">
                <p class="text-2xl font-black" :class="statusColor(summary?.status).text">{{ summary?.occupancy_pct }}%</p>
                <p class="text-xs text-slate-500 font-medium">Occupied</p>
            </div>
            <div class="h-10 w-px bg-slate-200"></div>
            <div class="text-center">
                <p class="text-2xl font-black text-slate-700">{{ summary?.available_now }}</p>
                <p class="text-xs text-slate-500 font-medium">Available Now</p>
            </div>
            <div class="h-10 w-px bg-slate-200"></div>
            <div class="text-center">
                <div class="flex items-center gap-1 justify-center">
                    <ClockIcon class="w-4 h-4 text-indigo-400" />
                    <p class="text-2xl font-black text-indigo-600">+{{ summary?.predicted_24h_free }}</p>
                </div>
                <p class="text-xs text-slate-500 font-medium">Free in 24h</p>
            </div>
            <div class="h-10 w-px bg-slate-200"></div>
            <div class="text-center">
                <div class="flex items-center gap-1 justify-center">
                    <ArrowTrendingUpIcon class="w-4 h-4 text-violet-400" />
                    <p class="text-2xl font-black text-violet-600">+{{ summary?.predicted_48h_free }}</p>
                </div>
                <p class="text-xs text-slate-500 font-medium">Free in 48h</p>
            </div>
        </div>

        <!-- Per-ward breakdown -->
        <div v-if="wards.length > 0" class="space-y-3">
            <p class="text-xs font-bold text-slate-400 uppercase tracking-wide">Per Ward</p>
            <div v-for="ward in wards" :key="ward.ward_id" class="space-y-1">
                <div class="flex items-center justify-between text-sm">
                    <span class="font-semibold text-slate-700 flex items-center gap-1.5">
                        <ExclamationCircleIcon v-if="ward.status === 'critical'" class="w-4 h-4 text-red-500" />
                        {{ ward.ward_name }}
                    </span>
                    <span class="text-xs font-bold" :class="statusColor(ward.status).text">
                        {{ ward.occupied }}/{{ ward.total }} ({{ ward.pct }}%)
                    </span>
                </div>
                <!-- Progress bar -->
                <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                    <div
                        :class="['h-2 rounded-full transition-all duration-500', statusColor(ward.status).bar]"
                        :style="{ width: ward.pct + '%' }"
                    ></div>
                </div>
            </div>
        </div>
    </div>
</template>
