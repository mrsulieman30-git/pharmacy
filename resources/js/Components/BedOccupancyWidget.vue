<script setup>
/**
 * BedOccupancyWidget.vue
 *
 * Professional AI-powered dashboard widget showing current bed occupancy
 * and a predictive availability forecast with high interactivity.
 */
import { computed, ref } from 'vue';
import { 
    HomeModernIcon, ArrowTrendingUpIcon, ClockIcon, 
    ChevronDownIcon, SparklesIcon, InformationCircleIcon,
    CheckCircleIcon, CalendarDaysIcon, ChartBarIcon
} from '@heroicons/vue/24/outline';
import { ExclamationCircleIcon } from '@heroicons/vue/24/solid';

const props = defineProps({
    /** The bedPrediction object from DashboardController */
    prediction: { type: Object, default: null },
});

const isExpanded = ref(false);
const summary = computed(() => props.prediction?.summary ?? null);
const wards   = computed(() => props.prediction?.wards ?? []);

const statusColor = (status) => ({
    critical: { bar: 'bg-red-500',    text: 'text-red-700',    bg: 'bg-red-50 border-red-100', glow: 'shadow-red-200' },
    warning:  { bar: 'bg-amber-400',  text: 'text-amber-700',  bg: 'bg-amber-50 border-amber-100', glow: 'shadow-amber-200' },
    normal:   { bar: 'bg-emerald-500',text: 'text-emerald-700',bg: 'bg-emerald-50 border-emerald-100', glow: 'shadow-emerald-200' },
}[status] ?? { bar: 'bg-slate-300', text: 'text-slate-600', bg: 'bg-slate-50 border-slate-100', glow: 'shadow-slate-200' });
</script>

<template>
    <div 
        v-if="prediction" 
        class="bg-white rounded-[2.5rem] shadow-sm border border-slate-100 flex flex-col h-fit transition-all duration-700 ease-[cubic-bezier(0.175,0.885,0.32,1.275)] group overflow-hidden"
        :class="[
            isExpanded ? 'p-7 shadow-2xl shadow-indigo-100/40 ring-4 ring-indigo-50 translate-y-[-4px]' : 'p-0 hover:shadow-md hover:translate-y-[-2px]'
        ]"
    >
        <!-- Header / HUD -->
        <div 
            @click="isExpanded = !isExpanded"
            class="flex items-center justify-between cursor-pointer select-none group/header transition-all duration-500"
            :class="isExpanded ? 'p-0 mb-8' : 'p-4 px-7'"
        >
            <div class="flex items-center gap-4">
                <div 
                    class="p-3 bg-indigo-50 text-indigo-600 rounded-[1.25rem] transition-transform duration-500 group-hover:scale-110 shadow-sm relative overflow-hidden"
                    :class="{ 'scale-110 !bg-indigo-600 !text-white': isExpanded }"
                >
                    <!-- Background Glow -->
                    <div v-if="isExpanded" class="absolute inset-0 bg-white/20 animate-pulse"></div>
                    <SparklesIcon class="w-6 h-6 transition-transform duration-700 relative z-10" :class="{ 'animate-pulse-slow': !isExpanded, 'rotate-45': isExpanded }" />
                </div>
                <div>
                    <h3 class="font-black text-slate-800 text-lg leading-tight uppercase tracking-tight flex items-center gap-2">
                        {{ $t('Bed Occupancy Forecast') }}
                        <span v-if="!isExpanded" class="px-2 py-0.5 bg-indigo-100 text-indigo-700 text-[9px] rounded-md animate-pulse">AI ACTIVE</span>
                    </h3>
                    <p class="text-[11px] text-slate-400 font-bold uppercase tracking-widest mt-0.5">{{ $t('AI-powered based on avg LOS of 3.5d') }}</p>
                </div>
            </div>
            
            <div class="flex items-center gap-6">
                <!-- Compact HUD Stats -->
                <div v-if="!isExpanded" class="hidden lg:flex items-center gap-6 animate-fadeIn">
                    <div class="flex flex-col items-end">
                        <span class="text-xs font-black text-slate-400 uppercase tracking-widest">Occupied</span>
                        <span class="text-xl font-black text-slate-900 tracking-tighter">{{ prediction.occupancy_rate }}%</span>
                    </div>
                    <div class="w-px h-8 bg-slate-100"></div>
                    <div class="flex flex-col items-end">
                        <span class="text-xs font-black text-slate-400 uppercase tracking-widest">Available</span>
                        <span class="text-xl font-black text-emerald-600 tracking-tighter">{{ prediction.available_now }}</span>
                    </div>
                </div>

                <div class="p-2 transition-all duration-500 rounded-full" :class="isExpanded ? 'bg-indigo-50 rotate-180' : 'group-hover/header:bg-slate-50'">
                    <ChevronDownIcon class="w-5 h-5 text-slate-400 transition-colors duration-300" :class="{ 'text-indigo-600': isExpanded }" />
                </div>
            </div>
        </div>

        <!-- Expandable AI Intelligence Deck Wrapper -->
        <div 
            class="transition-all duration-700 ease-[cubic-bezier(0.175,0.885,0.32,1.275)] overflow-hidden"
            :class="isExpanded ? 'max-h-[1000px] opacity-100 scale-100' : 'max-h-0 opacity-0 scale-[0.98] pointer-events-none invisible p-0 m-0'"
        >
            <div class="min-h-0 pt-2 pb-6 px-7">
                <!-- AI Forecast Cards Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <!-- 24h Prediction -->
                    <div class="p-6 rounded-3xl border border-indigo-100 bg-indigo-50/30 flex flex-col items-center justify-center text-center group/card transition-all duration-500 hover:shadow-xl hover:shadow-indigo-100/30 hover:bg-white relative overflow-hidden">
                        <div class="absolute top-0 right-0 p-2">
                             <ClockIcon class="w-12 h-12 text-indigo-100 opacity-50 transform rotate-12" />
                        </div>
                        <div class="p-3 rounded-2xl mb-3 text-indigo-600 bg-white shadow-sm ring-1 ring-indigo-50 group-hover/card:scale-110 transition-transform">
                            <p class="text-3xl font-black">+{{ summary?.predicted_24h_free }}</p>
                        </div>
                        <p class="text-[11px] font-black text-indigo-600 uppercase tracking-widest">{{ $t('Free in 24h') }}</p>
                        <p class="text-[10px] font-bold text-indigo-400 mt-1">Expected Discharges</p>
                    </div>

                    <!-- 48h Prediction -->
                    <div class="p-6 rounded-3xl border border-violet-100 bg-violet-50/30 flex flex-col items-center justify-center text-center group/card transition-all duration-500 hover:shadow-xl hover:shadow-violet-100/30 hover:bg-white relative overflow-hidden">
                        <div class="absolute top-0 right-0 p-2">
                             <ArrowTrendingUpIcon class="w-12 h-12 text-violet-100 opacity-50 transform -rotate-12" />
                        </div>
                        <div class="p-3 rounded-2xl mb-3 text-violet-600 bg-white shadow-sm ring-1 ring-violet-50 group-hover/card:scale-110 transition-transform">
                            <p class="text-3xl font-black">+{{ summary?.predicted_48h_free }}</p>
                        </div>
                        <p class="text-[11px] font-black text-violet-600 uppercase tracking-widest">{{ $t('Free in 48h') }}</p>
                        <p class="text-[10px] font-bold text-violet-400 mt-1">Flow Optimization</p>
                    </div>
                </div>

                <!-- Ward Breakdown -->
                <div class="space-y-4">
                    <div class="flex items-center justify-between mb-2">
                        <p class="text-xs font-black text-slate-800 uppercase tracking-[0.2em]">{{ $t('Per Ward Status') }}</p>
                        <div class="h-px flex-1 mx-4 bg-slate-100"></div>
                        <InformationCircleIcon class="w-4 h-4 text-slate-300" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div v-for="ward in wards" :key="ward.ward_id" 
                             class="p-4 rounded-2xl border border-slate-50 bg-slate-50/30 group/ward transition-all duration-300 hover:bg-white hover:shadow-md">
                            <div class="flex flex-col gap-2">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <ExclamationCircleIcon v-if="ward.status === 'critical'" class="w-4 h-4 text-rose-500 animate-pulse" />
                                        <span class="text-[13px] font-black text-slate-700 tracking-tight">{{ ward.ward_name }}</span>
                                    </div>
                                    <span class="text-[11px] font-black text-slate-500 uppercase tracking-tighter">
                                        <span :class="statusColor(ward.status).text">{{ ward.occupied }}</span>
                                        <span class="mx-1 text-slate-300">/</span>
                                        <span>{{ ward.total }}</span>
                                    </span>
                                </div>
                                
                                <!-- Progress -->
                                <div class="w-full bg-slate-100 rounded-full h-2.5 overflow-hidden shadow-inner p-0.5">
                                    <div
                                        class="h-full rounded-full transition-all duration-1000 ease-[cubic-bezier(0.175,0.885,0.32,1.275)] shadow-sm"
                                        :class="statusColor(ward.status).bar"
                                        :style="{ width: ward.pct + '%' }"
                                    ></div>
                                </div>
                                
                                <div class="flex justify-between items-center">
                                    <span class="text-[9px] font-black uppercase tracking-widest" :class="statusColor(ward.status).text">
                                        {{ ward.status }}
                                    </span>
                                    <span class="text-[10px] font-black text-slate-400">
                                        {{ ward.pct }}% {{ $t('Occupied') }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.animate-pulse-slow {
    animation: pulse 3s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}

@keyframes pulse {
    0%, 100% { opacity: 1; transform: scale(1); }
    50% { opacity: 0.8; transform: scale(1.05); }
}

.animate-fadeIn {
    animation: fadeIn 0.4s ease-out forwards;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(4px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>
