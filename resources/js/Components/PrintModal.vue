<script setup>
import { ref, computed, watch } from 'vue';
import { XMarkIcon, PrinterIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
    show: Boolean,
    patientId: Number, // Pass patient ID instead of direct PDF URL to allow filtering
    availableTests: { // List of completed tests to filter by
        type: Array,
        default: () => []
    }
});

const emit = defineEmits(['close']);

const filters = ref({
    start_date: '',
    end_date: '',
    test_ids: []
});

// Construct the URL dynamically based on filters
const printUrl = computed(() => {
    if (!props.patientId) return '';

    const params = new URLSearchParams();
    if (filters.value.start_date) params.append('start_date', filters.value.start_date);
    if (filters.value.end_date) params.append('end_date', filters.value.end_date);
    if (filters.value.test_ids.length) params.append('selected_ids', filters.value.test_ids.join(','));

    return route('lab.review', { patientId: props.patientId }) + '?' + params.toString();
});

const printIframe = () => {
    const iframe = document.getElementById('report-iframe');
    if (iframe) iframe.contentWindow.print();
};
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/80 backdrop-blur-sm" @click.self="$emit('close')">
        <div class="bg-white w-full max-w-6xl h-[90vh] rounded-2xl shadow-2xl flex overflow-hidden">

            <!-- Left Sidebar: Filters -->
            <div class="w-80 bg-slate-50 border-r border-slate-200 p-6 flex flex-col">
                <h3 class="font-bold text-lg text-slate-800 mb-6 flex items-center">
                    <PrinterIcon class="w-5 h-5 mr-2 text-indigo-600"/> Report Options
                </h3>

                <div class="space-y-5 flex-1 overflow-y-auto">
                    <div>
                        <label class="text-xs font-bold text-slate-500 uppercase mb-1 block">Date Range</label>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="date" v-model="filters.start_date" class="w-full text-xs rounded border-slate-300">
                            <input type="date" v-model="filters.end_date" class="w-full text-xs rounded border-slate-300">
                        </div>
                    </div>

                    <div v-if="availableTests.length">
                        <label class="text-xs font-bold text-slate-500 uppercase mb-2 block">Select Tests</label>
                        <div class="space-y-2 max-h-60 overflow-y-auto pr-2">
                            <label v-for="test in availableTests" :key="test.id" class="flex items-start text-sm cursor-pointer hover:bg-slate-100 p-2 rounded">
                                <input type="checkbox" :value="test.id" v-model="filters.test_ids" class="mt-1 rounded text-indigo-600 border-slate-300 focus:ring-indigo-500">
                                <span class="ml-2">
                                    <span class="block font-medium text-slate-700">{{ test.name }}</span>
                                    <span class="block text-[10px] text-slate-400">{{ test.date }}</span>
                                </span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="pt-6 border-t border-slate-200">
                    <button @click="printIframe" class="w-full bg-indigo-600 text-white font-bold py-3 rounded-xl shadow-lg hover:bg-indigo-700 transition flex justify-center items-center">
                        <PrinterIcon class="w-5 h-5 mr-2"/> Print Now
                    </button>
                </div>
            </div>

            <!-- Right: Preview -->
            <div class="flex-1 flex flex-col relative bg-gray-200">
                <div class="absolute top-4 right-4 z-10">
                    <button @click="$emit('close')" class="bg-white/90 p-2 rounded-full hover:bg-white shadow-sm text-slate-500 hover:text-red-500 transition">
                        <XMarkIcon class="w-6 h-6"/>
                    </button>
                </div>
                <iframe id="report-iframe" :src="printUrl" class="w-full h-full border-0"></iframe>
            </div>

        </div>
    </div>
</template>
