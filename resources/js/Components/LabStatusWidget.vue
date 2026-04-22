<script setup>
import { 
    BeakerIcon, CheckCircleIcon, ClipboardDocumentCheckIcon, ArrowPathIcon,
    ChevronDownIcon, ChevronUpIcon 
} from '@heroicons/vue/24/outline';
import { ref } from 'vue';

const props = defineProps({
    stats: {
        type: Object,
        required: true
    }
});

const isExpanded = ref(false);

const stages = [
    { label: 'Pending', key: 'pending_lab_orders', icon: ArrowPathIcon, color: 'text-amber-500', bg: 'bg-amber-50' },
    { label: 'Samples Collected', key: 'collected_samples', icon: BeakerIcon, color: 'text-indigo-500', bg: 'bg-indigo-50' },
    { label: 'Result Ready', key: 'pending_verification', icon: ClipboardDocumentCheckIcon, color: 'text-blue-500', bg: 'bg-blue-50' },
    { label: 'Completed', key: 'completed_tests', icon: CheckCircleIcon, color: 'text-emerald-500', bg: 'bg-emerald-50' },
];

const total = stages.reduce((acc, stage) => acc + (props.stats[stage.key] || 0), 0);
</script>

<template>
    <div 
        class="bg-white rounded-[2.5rem] shadow-sm border border-slate-100 flex flex-col h-fit transition-all duration-700 ease-[cubic-bezier(0.175,0.885,0.32,1.275)] group overflow-hidden"
        :class="[
            isExpanded ? 'p-7 shadow-2xl shadow-indigo-100/40 ring-4 ring-indigo-50 translate-y-[-4px]' : 'p-0 hover:shadow-md hover:translate-y-[-2px]'
        ]"
    >
        <!-- Header / Toggle -->
        <div 
            @click="isExpanded = !isExpanded"
            class="flex items-center justify-between cursor-pointer select-none group/header transition-all duration-500"
            :class="isExpanded ? 'p-0 mb-8' : 'p-4 px-7'"
        >
            <div class="flex items-center gap-4">
                <div 
                    class="p-3 bg-indigo-50 text-indigo-600 rounded-[1.25rem] transition-transform duration-500 group-hover:scale-110 shadow-sm"
                    :class="{ 'scale-110 !bg-indigo-600 !text-white rotate-[360deg]': isExpanded }"
                >
                    <BeakerIcon class="w-6 h-6 transition-transform duration-700" :class="{ 'rotate-12': isExpanded }" />
                </div>
                <div>
                    <h3 class="font-black text-slate-800 text-lg leading-tight uppercase tracking-tight">{{ $t('Laboratory Pipeline') }}</h3>
                    <p class="text-[11px] text-slate-400 font-bold uppercase tracking-widest mt-0.5">{{ $t('Track test progression in real-time') }}</p>
                </div>
            </div>
            
            <div class="flex items-center gap-4">
                <!-- Compact Preview Status -->
                <div v-if="!isExpanded" class="hidden md:flex items-center gap-1.5 animate-fadeIn">
                     <div v-for="stage in stages" :key="stage.key" 
                          class="w-2.5 h-2.5 rounded-full ring-2 ring-white" 
                          :class="stage.color.replace('text', 'bg')"></div>
                </div>

                <div class="flex items-center gap-3">
                    <div class="px-4 py-1.5 bg-slate-50 border border-slate-100 rounded-full text-[11px] font-black text-slate-500 uppercase tracking-widest shadow-inner">
                        {{ total }} {{ $t('Total Tests') }}
                    </div>
                    <div class="p-2 transition-all duration-500 rounded-full" :class="isExpanded ? 'bg-indigo-50 rotate-180' : 'group-hover/header:bg-slate-50'">
                        <ChevronDownIcon class="w-5 h-5 text-slate-400 transition-colors duration-300" :class="{ 'text-indigo-600': isExpanded }" />
                    </div>
                </div>
            </div>
        </div>

        <!-- Expandable Content Wrapper -->
        <div 
            class="transition-all duration-700 ease-[cubic-bezier(0.175,0.885,0.32,1.275)] overflow-hidden"
            :class="isExpanded ? 'max-h-[1000px] opacity-100 scale-100' : 'max-h-0 opacity-0 scale-[0.98] pointer-events-none invisible p-0 m-0'"
        >
            <div class="min-h-0">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 pt-2">
                    <div v-for="stage in stages" :key="stage.key" 
                         class="relative p-6 rounded-3xl border border-slate-50 hover:border-indigo-100 transition-all duration-500 group/stage hover:shadow-xl hover:shadow-indigo-50/50 overflow-hidden"
                         :class="stage.bg">
                        
                        <!-- Interactive Background Ripple -->
                        <div class="absolute -right-4 -bottom-4 w-24 h-24 opacity-[0.03] group-hover/stage:scale-150 transition-transform duration-700">
                             <component :is="stage.icon" class="w-full h-full text-slate-900" />
                        </div>

                        <div class="relative flex items-start justify-between mb-4">
                            <div class="p-2.5 bg-white rounded-2xl shadow-sm text-indigo-600 group-hover/stage:scale-110 transition-transform duration-500">
                                <component :is="stage.icon" class="w-6 h-6" :class="stage.color" />
                            </div>
                            <div class="flex flex-col items-end">
                                <span class="text-3xl font-black text-slate-900 tracking-tighter leading-none">
                                    {{ stats[stage.key] || 0 }}
                                </span>
                                <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest mt-1">TESTS</span>
                            </div>
                        </div>

                        <div class="text-[13px] font-black text-slate-600 group-hover/stage:text-indigo-600 transition-colors uppercase tracking-tight mb-4">
                            {{ $t(stage.label) }}
                        </div>

                        <div class="w-full bg-white/60 h-2 rounded-full overflow-hidden shadow-inner">
                            <div 
                                class="h-full rounded-full transition-all duration-1000 ease-out shadow-sm" 
                                :class="stage.color.replace('text', 'bg')"
                                :style="{ width: total > 0 ? ((stats[stage.key] || 0) / total * 100) + '%' : '0%' }"
                            ></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.animate-fadeIn {
    animation: fadeIn 0.4s ease-out forwards;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(4px); }
    to { opacity: 1; transform: translateY(0); }
}

.animate-pulse-slow {
    animation: pulseSlow 3s infinite ease-in-out;
}

@keyframes pulseSlow {
    0%, 100% { transform: scale(1); opacity: 1; }
    50% { transform: scale(1.05); opacity: 0.8; }
}

.bg-size-200 {
    background-size: 200% 200%;
}

.animate-gradient-x {
    animation: gradientX 5s ease infinite;
}

@keyframes gradientX {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
}
</style>
