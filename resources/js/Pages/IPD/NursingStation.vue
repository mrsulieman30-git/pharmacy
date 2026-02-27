<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    ClipboardDocumentListIcon, HeartIcon, ClockIcon,
    ChatBubbleLeftRightIcon, ArrowRightOnRectangleIcon,
    ExclamationTriangleIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    admissions: Array, // [{ id, patient: {}, bed: {}, next_med: '14:00', vitals_status: 'Stable' }]
});

// Helper to determine if vitals are abnormal
const isAbnormal = (vital) => {
    if (!vital) return false;
    const sys = parseInt(vital.bp_systolic);
    const hr = parseInt(vital.heart_rate);
    const temp = parseFloat(vital.temperature_celsius);
    const spo2 = parseInt(vital.oxygen_saturation);

    return (sys > 140 || sys < 90) ||
           (hr > 100 || hr < 60) ||
           (temp > 37.5 || temp < 36) ||
           (spo2 < 95);
};

const getVitalsColor = (vital) => {
    if (!vital) return 'bg-slate-50 border-slate-100 text-slate-700';
    return isAbnormal(vital)
        ? 'bg-red-50 border-red-200 text-red-700 ring-2 ring-red-100'
        : 'bg-emerald-50 border-emerald-100 text-emerald-700';
};
</script>

<template>
    <Head title="Nursing Station" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-[#F8FAFC] p-6 lg:p-10">

            <div class="flex justify-between items-center mb-8">
                <div>
                    <h1 class="text-3xl font-black text-slate-800">Nursing Station</h1>
                    <p class="text-slate-500">Active Inpatient Monitoring</p>
                </div>
                <div class="bg-white px-4 py-2 rounded-xl shadow-sm border text-sm font-bold text-slate-600">
                    Shift: {{ new Date().getHours() < 19 ? 'Day Shift' : 'Night Shift' }}
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div v-for="adm in admissions" :key="adm.id"
                     class="bg-white rounded-3xl p-6 shadow-[0_10px_40px_-10px_rgba(0,0,0,0.05)] border border-slate-100 hover:shadow-xl transition-all group relative">

                    <!-- Critical Indicator -->
                    <div v-if="isAbnormal(adm.patient.vitals?.[0])" class="absolute -top-2 -right-2 bg-red-600 text-white px-2 py-1 rounded-full text-xs font-bold shadow-lg animate-pulse z-10 flex items-center">
                        <ExclamationTriangleIcon class="w-3 h-3 mr-1"/> Check Vitals
                    </div>

                    <div class="flex justify-between items-start mb-4">
                        <div class="flex gap-3 items-center">
                            <div class="h-14 w-14 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 text-white flex flex-col items-center justify-center shadow-lg shadow-indigo-500/30">
                                <span class="text-[10px] font-medium opacity-80 uppercase leading-none">{{ adm.bed.ward }}</span>
                                <span class="font-black text-xl leading-none mt-0.5">{{ adm.bed.bed_number }}</span>
                            </div>
                            <div>
                                <h3 class="font-bold text-slate-800 text-lg leading-tight truncate w-40">{{ adm.patient.first_name }} {{ adm.patient.last_name }}</h3>
                                <p class="text-xs text-slate-400 font-mono">{{ adm.patient.uhid }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3 mb-6">
                        <div class="p-3 rounded-xl border transition-colors" :class="getVitalsColor(adm.patient.vitals?.[0])">
                            <div class="flex items-center gap-2 mb-1">
                                <HeartIcon class="w-4 h-4 opacity-70"/>
                                <span class="text-xs font-bold opacity-70 uppercase">BP / HR</span>
                            </div>
                            <div class="text-sm font-black">
                                <span v-if="adm.patient.vitals?.[0]">
                                    {{ adm.patient.vitals[0].bp_systolic }}/{{ adm.patient.vitals[0].bp_diastolic }}
                                    <span class="text-[10px] opacity-60 mx-1">•</span> {{ adm.patient.vitals[0].heart_rate }}
                                </span>
                                <span v-else class="text-xs italic opacity-50">Not Recorded</span>
                            </div>
                        </div>
                        <div class="bg-slate-50 p-3 rounded-xl border border-slate-100">
                            <div class="flex items-center gap-2 mb-1">
                                <ClockIcon class="w-4 h-4 text-blue-500"/>
                                <span class="text-xs font-bold text-slate-400 uppercase">Next Med</span>
                            </div>
                            <div class="text-sm font-bold text-slate-700 truncate" :title="adm.next_medication_time">
                                {{ adm.next_medication_time ? new Date(adm.next_medication_time).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'}) : 'None Due' }}
                            </div>
                        </div>
                    </div>

                    <div class="flex gap-2">
                        <Link :href="route('ipd.patient.dashboard', adm.id)"
                              class="flex-1 py-3 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-sm font-bold shadow-lg flex justify-center items-center transition">
                            Open Cockpit
                        </Link>

                        <Link :href="route('ipd.nursing-notes.create', adm.id)" title="Add Note"
                              class="p-3 bg-purple-50 hover:bg-purple-100 text-purple-600 rounded-xl transition border border-purple-100">
                            <ChatBubbleLeftRightIcon class="w-5 h-5"/>
                        </Link>

                        <!-- Fix: Redirects to Unified Order Modal logic ideally, or direct MAR link -->
                        <Link :href="route('ipd.patient.dashboard', adm.id)" title="Give Meds"
                              class="p-3 bg-emerald-50 hover:bg-emerald-100 text-emerald-600 rounded-xl transition border border-emerald-100">
                            <ClipboardDocumentListIcon class="w-5 h-5"/>
                        </Link>
                    </div>

                </div>
            </div>

            <div v-if="admissions.length === 0" class="text-center py-20 text-slate-400">
                <p>No active patients assigned to this station.</p>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
