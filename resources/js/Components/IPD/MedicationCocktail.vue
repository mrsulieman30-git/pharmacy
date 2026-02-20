<script setup>
import { ref, onMounted } from 'vue';
import axios from 'axios';
import {
    CheckCircleIcon,
    ClockIcon,
    BeakerIcon,
    ArrowPathIcon // Import Refresh Icon
} from '@heroicons/vue/24/solid';

const props = defineProps({ admissionId: Number });
const prescriptions = ref([]);
const activeRx = ref(null);
const isLoading = ref(false); // Add loading state

const loadMar = async () => {
    isLoading.value = true;
    try {
        const { data } = await axios.get(route('ipd.medication.get', props.admissionId));
        prescriptions.value = data;
    } catch (e) {
        console.error("Error loading MAR:", e);
    } finally {
        isLoading.value = false;
    }
};

const getStatusClass = (status) => {
    if (status === 'Given') return 'bg-green-100 text-green-700 border-green-200';
    if (status === 'Missed') return 'bg-red-100 text-red-700 border-red-200';
    return 'bg-yellow-50 text-yellow-700 border-yellow-200';
};

const openChecklist = (rx) => {
    activeRx.value = rx;
};

const administer = async (doseId) => {
    if(!confirm("Confirm giving this dose now?")) return;
    await axios.post(route('ipd.medication.administer', doseId));
    loadMar(); // Reload to see new schedule
    // Keep modal open to show updated status
    if(activeRx.value) {
        const updatedRx = prescriptions.value.find(r => r.id === activeRx.value.id);
        if(updatedRx) activeRx.value = updatedRx;
    }
};

onMounted(loadMar);
</script>

<template>
    <div class="space-y-4">
        <div class="flex justify-between items-center mb-4">
            <h3 class="font-bold text-slate-700 flex items-center">
                <BeakerIcon class="w-5 h-5 mr-2 text-purple-600"/> Medication Cocktail
            </h3>
            <button @click="loadMar" class="text-xs flex items-center bg-white border border-slate-200 px-3 py-1.5 rounded-lg hover:bg-slate-50 transition shadow-sm text-slate-600 font-bold">
                <ArrowPathIcon class="w-4 h-4 mr-1" :class="{'animate-spin': isLoading}"/> Refresh Status
            </button>
        </div>

        <div v-if="prescriptions.length === 0" class="text-center py-8 bg-slate-50 rounded-xl border border-dashed border-slate-200">
            <p class="text-xs text-slate-400">No active prescriptions.</p>
        </div>

        <div v-for="rx in prescriptions" :key="rx.id"
             class="bg-white border border-slate-100 rounded-xl p-4 shadow-sm flex justify-between items-center transition hover:shadow-md cursor-pointer group"
             @click="openChecklist(rx)">

            <div>
                <div class="font-bold text-base text-slate-800 group-hover:text-purple-600 transition">{{ rx.drug_name }}</div>
                <div class="text-xs text-slate-500 mt-1 font-medium">
                    {{ rx.dose }} • {{ rx.frequency }}x Daily • {{ rx.duration_days }} Days
                </div>
            </div>

            <div class="text-right">
                <span v-if="rx.status === 'Pending'" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-600 border border-amber-100">
                    <ClockIcon class="w-3 h-3 mr-1"/> Pharmacy Pending
                </span>
                <span v-else-if="rx.status === 'Active'" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-green-50 text-green-600 border border-green-100">
                    <CheckCircleIcon class="w-3 h-3 mr-1"/> Active
                </span>

                <div v-if="rx.status === 'Active'" class="mt-2 flex justify-end gap-1">
                    <div v-for="(dose, i) in rx.doses.slice(0, 5)" :key="dose.id"
                         class="w-2 h-2 rounded-full"
                         :class="dose.status === 'Given' ? 'bg-green-500' : 'bg-slate-200'"
                         :title="dose.scheduled_time">
                    </div>
                </div>
            </div>
        </div>

        <div v-if="activeRx" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl w-full max-w-lg overflow-hidden shadow-2xl animate-in zoom-in-95 duration-200">
                <div class="p-5 border-b border-slate-100 bg-slate-50 flex justify-between items-center">
                    <div>
                        <h2 class="text-lg font-black text-slate-800">{{ activeRx.drug_name }}</h2>
                        <p class="text-xs font-bold text-slate-500 uppercase tracking-wide">Dose Checklist</p>
                    </div>
                    <button @click="activeRx = null" class="w-8 h-8 flex items-center justify-center rounded-full bg-white text-slate-400 hover:text-red-500 shadow-sm transition">
                        <span class="text-xl leading-none">&times;</span>
                    </button>
                </div>

                <div class="p-6 max-h-[60vh] overflow-y-auto space-y-3 bg-white">
                    <div v-if="activeRx.status === 'Pending'" class="text-center py-12">
                        <ClockIcon class="w-12 h-12 text-amber-200 mx-auto mb-3"/>
                        <p class="text-slate-500 font-bold">Waiting for Pharmacy Dispense</p>
                        <p class="text-xs text-slate-400 mt-1">This schedule will activate once the drug is released.</p>
                    </div>

                    <div v-else v-for="(dose, index) in activeRx.doses" :key="dose.id"
                         class="flex items-center justify-between p-4 rounded-xl border transition"
                         :class="getStatusClass(dose.status)">

                        <div class="flex items-center gap-4">
                            <div class="bg-white p-2 rounded-full shadow-sm">
                                <span class="text-xs font-black text-slate-400">#{{ index + 1 }}</span>
                            </div>
                            <div>
                                <div class="font-bold text-sm text-slate-800">
                                    {{ new Date(dose.scheduled_time).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'}) }}
                                </div>
                                <div class="text-[10px] font-bold uppercase tracking-wider opacity-70">
                                    {{ new Date(dose.scheduled_time).toLocaleDateString() }}
                                </div>
                            </div>
                        </div>

                        <div v-if="dose.status === 'Pending'">
                            <button @click.stop="administer(dose.id)" class="bg-green-600 text-white px-4 py-2 rounded-lg text-xs font-bold hover:bg-green-700 shadow-lg shadow-green-200 transition transform active:scale-95">
                                Give Now
                            </button>
                        </div>
                        <div v-else class="flex items-center text-xs font-black uppercase tracking-widest text-green-700">
                            <CheckCircleIcon class="w-5 h-5 mr-2"/> Given
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
