<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    ClipboardDocumentListIcon, HeartIcon, ClockIcon,
    ChatBubbleLeftRightIcon, ArrowRightOnRectangleIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    admissions: Array, // [{ id, patient: {}, bed: {}, next_med: '14:00', vitals_status: 'Stable' }]
});

const getVitalsColor = (status) => {
    return status === 'Critical' ? 'bg-red-100 text-red-600' : 'bg-emerald-100 text-emerald-600';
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
                     class="bg-white rounded-3xl p-6 shadow-[0_10px_40px_-10px_rgba(0,0,0,0.05)] border border-slate-100 hover:shadow-xl transition-all group">

                    <div class="flex justify-between items-start mb-4">
                        <div class="flex gap-3 items-center">
                            <div class="h-12 w-12 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 text-white flex items-center justify-center font-bold text-lg shadow-lg shadow-indigo-500/30">
                                {{ adm.bed.bed_number }}
                            </div>
                            <div>
                                <h3 class="font-bold text-slate-800 text-lg leading-tight">{{ adm.patient.first_name }} {{ adm.patient.last_name }}</h3>
                                <p class="text-xs text-slate-400 font-mono">{{ adm.patient.uhid }}</p>
                            </div>
                        </div>
                        <span class="px-3 py-1 bg-slate-100 text-slate-500 rounded-lg text-xs font-bold uppercase">{{ adm.bed.ward }}</span>
                    </div>

                    <div class="grid grid-cols-2 gap-3 mb-6">
                        <div class="bg-slate-50 p-3 rounded-xl border border-slate-100">
                            <div class="flex items-center gap-2 mb-1">
                                <HeartIcon class="w-4 h-4 text-rose-500"/>
                                <span class="text-xs font-bold text-slate-400 uppercase">Vitals</span>
                            </div>
                            <div class="text-sm font-bold text-slate-700">
                                {{ adm.patient.vitals?.[0]?.bp_systolic || '--' }}/{{ adm.patient.vitals?.[0]?.bp_diastolic || '--' }}
                            </div>
                        </div>
                        <div class="bg-slate-50 p-3 rounded-xl border border-slate-100">
                            <div class="flex items-center gap-2 mb-1">
                                <ClockIcon class="w-4 h-4 text-blue-500"/>
                                <span class="text-xs font-bold text-slate-400 uppercase">Next Med</span>
                            </div>
                            <div class="text-sm font-bold text-slate-700 truncate">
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
                              class="p-3 bg-purple-50 hover:bg-purple-100 text-purple-600 rounded-xl transition">
                            <ChatBubbleLeftRightIcon class="w-5 h-5"/>
                        </Link>

                        <Link :href="route('ipd.mar.show', adm.id)" title="Give Meds"
                              class="p-3 bg-emerald-50 hover:bg-emerald-100 text-emerald-600 rounded-xl transition">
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
