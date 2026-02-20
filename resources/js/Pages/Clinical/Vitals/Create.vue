<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import {
    HeartIcon, ArrowLeftIcon, CheckCircleIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    patient: Object,
    appointment: Object, // Optional (null for IPD)
    history: Array
});

const form = useForm({
    bp_systolic: '',
    bp_diastolic: '',
    heart_rate: '',
    temperature_celsius: '',
    oxygen_saturation: '',
    respiratory_rate: '',
    weight: '',
    height: '',
    notes: ''
});

// Calculate BMI dynamically
const bmi = (weight, height) => {
    if (!weight || !height) return '--';
    const hM = height / 100;
    return (weight / (hM * hM)).toFixed(1);
};

const submit = () => {
    if (props.appointment) {
        form.post(route('appointments.vitals.store', props.appointment.id));
    } else {
        form.post(route('patients.vitals.store', props.patient.id));
    }
};

const backRoute = props.appointment
    ? route('appointments.index')
    : (props.patient.current_admission
        ? route('ipd.patient.dashboard', props.patient.current_admission.id)
        : route('patients.show', props.patient.id));
</script>

<template>
    <Head title="Record Vitals" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-[#F8FAFC] p-6 lg:p-10 flex justify-center">
            <div class="w-full max-w-4xl">

                <div class="flex items-center justify-between mb-8">
                    <div class="flex items-center gap-4">
                        <Link :href="backRoute" class="p-2 bg-white rounded-xl shadow-sm border border-slate-200 hover:bg-slate-50 transition text-slate-500">
                            <ArrowLeftIcon class="w-5 h-5"/>
                        </Link>
                        <div>
                            <h1 class="text-3xl font-black text-slate-800 tracking-tight">Record Vitals</h1>
                            <p class="text-slate-500 font-medium">
                                {{ patient.first_name }} {{ patient.last_name }}
                                <span class="text-slate-400 mx-2">|</span>
                                {{ patient.age_display || patient.age }} / {{ patient.gender }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

                    <div class="lg:col-span-2">
                        <form @submit.prevent="submit" class="bg-white rounded-3xl shadow-[0_20px_50px_rgba(8,_112,_184,_0.07)] border border-slate-100 p-8 space-y-8">

                            <div>
                                <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest mb-4 flex items-center gap-2">
                                    <div class="w-2 h-2 rounded-full bg-rose-500"></div> Cardiovascular
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                    <div class="col-span-2">
                                        <label class="label">Blood Pressure</label>
                                        <div class="flex items-center gap-2">
                                            <div class="relative w-full">
                                                <input v-model="form.bp_systolic" type="number" placeholder="120" class="input-field text-center font-bold text-lg" autofocus>
                                                <span class="unit">SYS</span>
                                            </div>
                                            <span class="text-2xl text-slate-300">/</span>
                                            <div class="relative w-full">
                                                <input v-model="form.bp_diastolic" type="number" placeholder="80" class="input-field text-center font-bold text-lg">
                                                <span class="unit">DIA</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="label">Heart Rate</label>
                                        <div class="relative">
                                            <input v-model="form.heart_rate" type="number" class="input-field pr-12 font-bold text-lg">
                                            <span class="unit-right">bpm</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <hr class="border-slate-100">

                            <div>
                                <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest mb-4 flex items-center gap-2">
                                    <div class="w-2 h-2 rounded-full bg-blue-500"></div> General
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                    <div>
                                        <label class="label">Temperature</label>
                                        <div class="relative">
                                            <input v-model="form.temperature_celsius" type="number" step="0.1" class="input-field pr-10 font-bold text-lg">
                                            <span class="unit-right">°C</span>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="label">SpO2</label>
                                        <div class="relative">
                                            <input v-model="form.oxygen_saturation" type="number" class="input-field pr-10 font-bold text-lg">
                                            <span class="unit-right">%</span>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="label">Resp. Rate</label>
                                        <div class="relative">
                                            <input v-model="form.respiratory_rate" type="number" class="input-field pr-16 font-bold text-lg">
                                            <span class="unit-right">/min</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <hr class="border-slate-100">

                            <div>
                                <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest mb-4 flex items-center gap-2">
                                    <div class="w-2 h-2 rounded-full bg-emerald-500"></div> Anthropometry
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-end">
                                    <div>
                                        <label class="label">Weight</label>
                                        <div class="relative">
                                            <input v-model="form.weight" type="number" step="0.1" class="input-field pr-10 font-bold text-lg">
                                            <span class="unit-right">kg</span>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="label">Height</label>
                                        <div class="relative">
                                            <input v-model="form.height" type="number" class="input-field pr-10 font-bold text-lg">
                                            <span class="unit-right">cm</span>
                                        </div>
                                    </div>
                                    <div class="pb-3 text-center bg-slate-50 rounded-xl border border-slate-100 pt-3">
                                        <span class="text-xs font-bold text-slate-400 uppercase block mb-1">BMI</span>
                                        <span class="text-xl font-black text-slate-800">{{ bmi(form.weight, form.height) }}</span>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="label">Clinical Notes</label>
                                <textarea v-model="form.notes" rows="2" class="input-field text-sm font-normal py-3" placeholder="Any additional observations..."></textarea>
                            </div>

                            <div class="pt-4 flex justify-end">
                                <button :disabled="form.processing" class="px-8 py-4 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl font-bold shadow-lg shadow-indigo-500/30 flex items-center transition-all transform active:scale-95 disabled:opacity-50">
                                    <CheckCircleIcon class="w-6 h-6 mr-2"/> Save Vitals
                                </button>
                            </div>

                        </form>
                    </div>

                    <div class="space-y-6">
                        <h3 class="text-lg font-black text-slate-800">Recent History</h3>
                        <div v-if="history.length" class="space-y-4">
                            <div v-for="rec in history" :key="rec.id" class="bg-white p-5 rounded-2xl shadow-sm border border-slate-100">
                                <div class="flex justify-between items-center mb-3">
                                    <span class="text-xs font-bold text-slate-400">{{ new Date(rec.created_at).toLocaleString() }}</span>
                                    <span class="px-2 py-1 bg-slate-100 text-slate-500 rounded-lg text-[10px] font-bold uppercase">Recorded</span>
                                </div>
                                <div class="grid grid-cols-2 gap-y-2 text-sm">
                                    <div v-if="rec.bp_systolic" class="flex justify-between">
                                        <span class="text-slate-500">BP:</span>
                                        <span class="font-bold text-slate-800">{{ rec.bp_systolic }}/{{ rec.bp_diastolic }}</span>
                                    </div>
                                    <div v-if="rec.heart_rate" class="flex justify-between">
                                        <span class="text-slate-500">HR:</span>
                                        <span class="font-bold text-slate-800">{{ rec.heart_rate }}</span>
                                    </div>
                                    <div v-if="rec.temperature_celsius" class="flex justify-between">
                                        <span class="text-slate-500">Temp:</span>
                                        <span class="font-bold text-slate-800">{{ rec.temperature_celsius }}°</span>
                                    </div>
                                    <div v-if="rec.oxygen_saturation" class="flex justify-between">
                                        <span class="text-slate-500">SpO2:</span>
                                        <span class="font-bold text-slate-800">{{ rec.oxygen_saturation }}%</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div v-else class="text-center py-10 text-slate-400 bg-white rounded-2xl border border-dashed">
                            No recent records.
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.label { @apply block text-xs font-bold text-slate-500 uppercase mb-2; }
.input-field { @apply w-full rounded-xl border-slate-200 focus:border-indigo-500 focus:ring-indigo-500 bg-slate-50 focus:bg-white transition-all py-3 shadow-sm; }
.unit { @apply absolute right-0 top-0 bottom-0 flex items-center px-3 text-xs font-bold text-slate-400 pointer-events-none; }
.unit-right { @apply absolute right-4 top-3.5 text-xs font-bold text-slate-400 pointer-events-none; }
</style>
