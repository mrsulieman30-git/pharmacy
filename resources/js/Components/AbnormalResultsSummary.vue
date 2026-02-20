<script setup>
import { ref, onMounted } from 'vue';
import axios from 'axios';
import { ExclamationTriangleIcon, BeakerIcon, HeartIcon } from '@heroicons/vue/24/solid';

const props = defineProps({
    patientId: Number
});

const loading = ref(true);
const data = ref({ vitals_alert: [], critical_labs: [] });

onMounted(async () => {
    try {
        const response = await axios.get(route('patients.abnormal-summary', props.patientId));
        data.value = response.data;
    } catch (e) {
        console.error(e);
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <div v-if="!loading && (data.vitals_alert.length > 0 || data.critical_labs.length > 0)"
         class="bg-red-50 border border-red-200 rounded-xl p-4 mb-6 shadow-sm animate-pulse-slow">

        <div class="flex items-center mb-3">
            <ExclamationTriangleIcon class="w-6 h-6 text-red-600 mr-2"/>
            <h3 class="text-lg font-bold text-red-800">Clinical Alerts</h3>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div v-if="data.vitals_alert.length > 0">
                <h4 class="text-xs font-bold text-red-500 uppercase mb-1 flex items-center">
                    <HeartIcon class="w-3 h-3 mr-1"/> Vitals
                </h4>
                <div class="flex flex-wrap gap-2">
                    <span v-for="alert in data.vitals_alert" :key="alert" class="bg-red-100 text-red-800 px-2 py-1 rounded text-xs font-bold border border-red-200">
                        {{ alert }}
                    </span>
                </div>
            </div>

            <div v-if="data.critical_labs.length > 0">
                <h4 class="text-xs font-bold text-red-500 uppercase mb-1 flex items-center">
                    <BeakerIcon class="w-3 h-3 mr-1"/> Critical Labs
                </h4>
                <ul class="space-y-1">
                    <li v-for="lab in data.critical_labs" :key="lab.id" class="text-xs text-red-700">
                        <span class="font-bold">{{ lab.test?.name || 'Test' }}:</span> {{ lab.result_value }} ({{ lab.flag }})
                    </li>
                </ul>
            </div>
        </div>
    </div>
</template>

<style scoped>
.animate-pulse-slow {
    animation: pulse 3s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}
@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: .85; }
}
</style>
