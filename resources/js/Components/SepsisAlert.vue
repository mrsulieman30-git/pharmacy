<script setup>
import { ref, watch, onMounted } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { 
    ExclamationTriangleIcon, 
    XMarkIcon, 
    ShieldExclamationIcon,
    BellAlertIcon
} from '@heroicons/vue/24/outline';

const page = usePage();
const showAlert = ref(false);
const alertData = ref(null);
const timer = ref(null);

const dismiss = () => {
    showAlert.value = false;
    clearTimeout(timer.value);
};

watch(() => page.props.flash?.sepsis_alert, (newVal) => {
    if (newVal) {
        alertData.value = newVal;
        showAlert.value = true;
        
        // Clear existing timer if any
        if (timer.value) clearTimeout(timer.value);
        
        // Auto-dismiss after 20 seconds
        timer.value = setTimeout(() => {
            showAlert.value = false;
        }, 20000);
    }
}, { immediate: true });

</script>

<template>
    <transition
        enter-active-class="transform ease-out duration-500 transition"
        enter-from-class="translate-y-[-100%] opacity-0"
        enter-to-class="translate-y-0 opacity-100"
        leave-active-class="transition ease-in duration-300"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
    >
        <div v-if="showAlert" 
             class="fixed top-24 left-1/2 -translate-x-1/2 z-[100] w-full max-w-xl px-4"
             @click="dismiss">
            <div 
                class="relative overflow-hidden rounded-2xl shadow-2xl border-2 flex items-stretch cursor-pointer group hover:scale-[1.02] transition-transform duration-300"
                :class="alertData.score >= 7 ? 'bg-red-50 border-red-500' : 'bg-amber-50 border-amber-500'"
            >
                <!-- Left Accent & Icon -->
                <div class="w-20 flex items-center justify-center relative overflow-hidden"
                     :class="alertData.score >= 7 ? 'bg-red-600' : 'bg-amber-500'">
                    <div class="absolute inset-0 animate-pulse opacity-20 bg-white"></div>
                    <BellAlertIcon class="w-10 h-10 text-white relative z-10 animate-bounce" />
                </div>

                <!-- Main Content -->
                <div class="flex-1 p-5">
                    <div class="flex justify-between items-start mb-1">
                        <div class="flex items-center gap-2">
                             <span class="text-[10px] font-black uppercase tracking-widest px-2 py-0.5 rounded-full"
                                   :class="alertData.score >= 7 ? 'bg-red-200 text-red-800' : 'bg-amber-200 text-amber-800'">
                                 Clinical Alert
                             </span>
                             <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Think Sepsis!</span>
                        </div>
                        <button @click.stop="dismiss" class="text-slate-400 hover:text-slate-600 transition">
                            <XMarkIcon class="w-5 h-5" />
                        </button>
                    </div>

                    <h3 class="text-xl font-black mb-1 leading-tight"
                        :class="alertData.score >= 7 ? 'text-red-900' : 'text-amber-900'">
                        {{ alertData.patient_name }}
                    </h3>

                    <div class="flex items-center gap-4 mt-3">
                        <div class="flex flex-col">
                            <span class="text-[10px] font-bold text-slate-400 uppercase">NEWS2 Score</span>
                            <span class="text-3xl font-black" :class="alertData.score >= 7 ? 'text-red-600' : 'text-amber-600'">
                                {{ alertData.score }}
                            </span>
                        </div>
                        <div class="h-10 w-px bg-slate-200"></div>
                        <div class="flex-1">
                            <p class="text-sm font-bold leading-tight" :class="alertData.score >= 7 ? 'text-red-800' : 'text-amber-800'">
                                {{ alertData.level }} Risk: {{ alertData.action }}
                            </p>
                        </div>
                    </div>

                    <!-- Breakdown Hint -->
                    <div class="mt-4 pt-4 border-t border-slate-200 flex flex-wrap gap-2">
                        <span v-for="(item, key) in alertData.breakdown" :key="key"
                              class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-white border shadow-sm"
                              :class="item.score > 0 ? 'text-red-600 border-red-100' : 'text-slate-400 border-slate-100'">
                            {{ item.label }}: +{{ item.score }}
                        </span>
                    </div>
                </div>

                <!-- Progress Bar (Timer) -->
                <div class="absolute bottom-0 left-0 h-1.5 bg-black/10 w-full overflow-hidden">
                    <div class="h-full bg-white/40 animate-shrink-width" style="animation-duration: 20000ms;"></div>
                </div>
            </div>
        </div>
    </transition>
</template>

<style scoped>
@keyframes shrink-width {
    from { width: 100%; }
    to { width: 0%; }
}
.animate-shrink-width {
    animation-name: shrink-width;
    animation-timing-function: linear;
    animation-fill-mode: forwards;
}
</style>
