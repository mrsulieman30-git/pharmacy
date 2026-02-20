<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import { HeartIcon, ArrowLeftIcon, CheckCircleIcon, ExclamationTriangleIcon } from '@heroicons/vue/24/solid';

const props = defineProps({
    patient: Object,
    appointment: Object,
    history: Array
});

const form = useForm({
    bp_systolic: '',
    bp_diastolic: '',
    heart_rate: '',
    temperature_celsius: '',
    oxygen_saturation: '',
    respiratory_rate: '',
    weight: '', // Must match Controller validation 'weight'
    height: '', // Must match Controller validation 'height'
    notes: ''
});

// Calculate BMI dynamically
const bmi = (weight, height) => {
    if (!weight || !height) return '--';
    const hM = height / 100;
    return (weight / (hM * hM)).toFixed(1);
};

const submit = () => {
    const routeName = props.appointment
        ? route('appointments.vitals.store', props.appointment.id)
        : route('patients.vitals.store', props.patient.id);

    form.post(routeName, {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: (errors) => {
            console.error("Validation Errors:", errors);
            // Optional: Scroll to top if error
        }
    });
};

// Dynamic Back Button Logic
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

                <div v-if="Object.keys(form.errors).length > 0" class="mb-6 bg-red-50 border border-red-200 rounded-xl p-4 flex items-center gap-3 text-red-700 animate-pulse">
                    <ExclamationTriangleIcon class="w-6 h-6 flex-shrink-0"/>
                    <div>
                        <span class="font-bold block">Submission Failed</span>
                        <span class="text-sm">Please correct the highlighted errors below.</span>
                    </div>
                </div>

                <div class="flex items-center justify-between mb-8">
                    <div class="flex items-center gap-4">
                        <Link :href="backRoute" class="p-2 bg-white rounded-xl shadow-sm border border-slate-200 hover:bg-slate-50 transition text-slate-500">
                            <ArrowLeftIcon class="w-5 h-5"/>
                        </Link>
                        <div>
                            <h1 class="text-3xl font-black text-slate-800 tracking-tight">Record Vitals</h1>
                            <p class="text-slate-500 font-medium">
                                {{ patient.first_name }} {{ patient.last_name }}
                                <span class="text-slate-300 mx-2">|</span>
                                <span class="text-slate-400 text-sm">{{ patient.age_display || patient.age }} / {{ patient.gender }}</span>
                            </p>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

                    <div class="lg:col-span-2">
                        <form @submit.prevent="submit" class="bg-white rounded-3xl shadow-[0_20px_50px_rgba(8,_112,_184,_0.07)] border border-slate-100 p-8 space-y-8 relative overflow-hidden">

                            <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-indigo-500 via-purple-500 to-pink-500"></div>

                            <div>
                                <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest mb-4 flex items-center gap-2">
                                    <div class="w-2 h-2 rounded-full bg-rose-500"></div> Cardiovascular
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                    <div class="col-span-2">
                                        <label class="label">BP (Sys/Dia)</label>
                                        <div class="flex items-start gap-2">
                                            <div class="w-full relative">
                                                <input v-model="form.bp_systolic" type="number" placeholder="120"
                                                       class="input-field text-center font-bold text-lg pr-8"
                                                       :class="{'border-red-500 bg-red-50': form.errors.bp_systolic}">
                                                <span class="unit hidden sm:block">mmHg</span>
                                                <p v-if="form.errors.bp_systolic" class="text-red-500 text-[10px] font-bold mt-1">{{ form.errors.bp_systolic }}</p>
                                            </div>
                                            <span class="text-slate-300 text-2xl font-light mt-2">/</span>
                                            <div class="w-full relative">
                                                <input v-model="form.bp_diastolic" type="number" placeholder="80"
                                                       class="input-field text-center font-bold text-lg pr-8"
                                                       :class="{'border-red-500 bg-red-50': form.errors.bp_diastolic}">
                                                <span class="unit hidden sm:block">mmHg</span>
                                                <p v-if="form.errors.bp_diastolic" class="text-red-500 text-[10px] font-bold mt-1">{{ form.errors.bp_diastolic }}</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="relative">
                                        <label class="label">Heart Rate</label>
                                        <input v-model="form.heart_rate" type="number"
                                               class="input-field font-bold text-lg pr-10"
                                               :class="{'border-red-500 bg-red-50': form.errors.heart_rate}">
                                        <span class="unit">bpm</span>
                                        <p v-if="form.errors.heart_rate" class="text-red-500 text-[10px] font-bold mt-1">{{ form.errors.heart_rate }}</p>
                                    </div>
                                </div>
                            </div>

                            <hr class="border-slate-100">

                            <div>
                                <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest mb-4 flex items-center gap-2">
                                    <div class="w-2 h-2 rounded-full bg-blue-500"></div> General
                                </h3>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
                                    <div class="relative">
                                        <label class="label">Temp</label>
                                        <input v-model="form.temperature_celsius" type="number" step="0.1"
                                               class="input-field font-bold text-lg pr-8"
                                               :class="{'border-red-500 bg-red-50': form.errors.temperature_celsius}">
                                        <span class="unit">°C</span>
                                        <p v-if="form.errors.temperature_celsius" class="text-red-500 text-[10px] font-bold mt-1">{{ form.errors.temperature_celsius }}</p>
                                    </div>
                                    <div class="relative">
                                        <label class="label">SpO2</label>
                                        <input v-model="form.oxygen_saturation" type="number"
                                               class="input-field font-bold text-lg pr-8"
                                               :class="{'border-red-500 bg-red-50': form.errors.oxygen_saturation}">
                                        <span class="unit">%</span>
                                        <p v-if="form.errors.oxygen_saturation" class="text-red-500 text-[10px] font-bold mt-1">{{ form.errors.oxygen_saturation }}</p>
                                    </div>
                                    <div class="relative">
                                        <label class="label">Resp. Rate</label>
                                        <input v-model="form.respiratory_rate" type="number"
                                               class="input-field font-bold text-lg pr-12"
                                               :class="{'border-red-500 bg-red-50': form.errors.respiratory_rate}">
                                        <span class="unit text-[10px]">/min</span>
                                        <p v-if="form.errors.respiratory_rate" class="text-red-500 text-[10px] font-bold mt-1">{{ form.errors.respiratory_rate }}</p>
                                    </div>
                                </div>
                            </div>

                            <hr class="border-slate-100">

                            <div>
                                <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest mb-4 flex items-center gap-2">
                                    <div class="w-2 h-2 rounded-full bg-emerald-500"></div> Anthropometry
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-start">
                                    <div class="relative">
                                        <label class="label">Weight</label>
                                        <input v-model="form.weight" type="number" step="0.1"
                                               class="input-field font-bold text-lg pr-8"
                                               :class="{'border-red-500 bg-red-50': form.errors.weight}">
                                        <span class="unit">kg</span>
                                        <p v-if="form.errors.weight" class="text-red-500 text-[10px] font-bold mt-1">{{ form.errors.weight }}</p>
                                    </div>
                                    <div class="relative">
                                        <label class="label">Height</label>
                                        <input v-model="form.height" type="number"
                                               class="input-field font-bold text-lg pr-8"
                                               :class="{'border-red-500 bg-red-50': form.errors.height}">
                                        <span class="unit">cm</span>
                                        <p v-if="form.errors.height" class="text-red-500 text-[10px] font-bold mt-1">{{ form.errors.height }}</p>
                                    </div>
                                    <div class="pt-7 text-center">
                                        <div class="bg-slate-50 rounded-xl border border-slate-100 py-3 px-4 shadow-inner">
                                            <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest block mb-1">BMI</span>
                                            <span class="text-2xl font-black text-slate-700 font-mono">{{ bmi(form.weight, form.height) }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="label">Clinical Notes</label>
                                <textarea v-model="form.notes" rows="2"
                                          class="input-field text-sm font-normal py-3 min-h-[80px]"
                                          placeholder="Any additional observations, patient complaints, etc..."></textarea>
                                <p v-if="form.errors.notes" class="text-red-500 text-xs mt-1">{{ form.errors.notes }}</p>
                            </div>

                            <div class="pt-6 flex flex-col sm:flex-row justify-end gap-4 border-t border-slate-100">
                                <Link :href="backRoute" class="px-6 py-4 text-slate-500 font-bold hover:bg-slate-50 rounded-xl transition text-center border border-transparent hover:border-slate-200">
                                    Cancel
                                </Link>
                                <button :disabled="form.processing" class="px-8 py-4 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl font-bold shadow-lg shadow-indigo-500/30 flex items-center justify-center transition-all transform active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed">
                                    <span v-if="form.processing" class="flex items-center">
                                        <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                        Saving...
                                    </span>
                                    <span v-else class="flex items-center">
                                        <CheckCircleIcon class="w-6 h-6 mr-2"/> Save Vitals
                                    </span>
                                </button>
                            </div>

                        </form>
                    </div>

                    <div class="space-y-6">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-black text-slate-800">Recent History</h3>
                            <span class="text-xs font-bold bg-slate-100 text-slate-500 px-2 py-1 rounded-lg">Last 5</span>
                        </div>

                        <div v-if="history.length" class="space-y-4 max-h-[600px] overflow-y-auto pr-2 custom-scrollbar">
                            <div v-for="rec in history" :key="rec.id" class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm hover:shadow-md transition group">
                                <div class="flex justify-between items-center mb-3">
                                    <span class="text-xs font-bold text-slate-400 flex items-center gap-1">
                                        <div class="w-1.5 h-1.5 rounded-full bg-slate-300 group-hover:bg-indigo-500 transition"></div>
                                        {{ new Date(rec.created_at).toLocaleString() }}
                                    </span>
                                </div>
                                <div class="grid grid-cols-2 gap-y-2 gap-x-4 text-sm">
                                    <div class="flex justify-between border-b border-slate-50 pb-1">
                                        <span class="text-slate-400 text-xs uppercase tracking-wide font-bold">BP</span>
                                        <span class="font-bold text-slate-700">{{ rec.bp_systolic || '--' }}/{{ rec.bp_diastolic || '--' }}</span>
                                    </div>
                                    <div class="flex justify-between border-b border-slate-50 pb-1">
                                        <span class="text-slate-400 text-xs uppercase tracking-wide font-bold">HR</span>
                                        <span class="font-bold text-slate-700">{{ rec.heart_rate || '--' }}</span>
                                    </div>
                                    <div class="flex justify-between border-b border-slate-50 pb-1">
                                        <span class="text-slate-400 text-xs uppercase tracking-wide font-bold">Temp</span>
                                        <span class="font-bold text-slate-700">{{ rec.temperature_celsius || '--' }}°</span>
                                    </div>
                                    <div class="flex justify-between border-b border-slate-50 pb-1">
                                        <span class="text-slate-400 text-xs uppercase tracking-wide font-bold">SpO2</span>
                                        <span class="font-bold text-slate-700">{{ rec.oxygen_saturation || '--' }}%</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div v-else class="text-center py-16 bg-white rounded-3xl border-2 border-dashed border-slate-100">
                            <HeartIcon class="w-12 h-12 text-slate-200 mx-auto mb-3"/>
                            <p class="text-slate-400 font-medium text-sm">No prior history found.</p>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.label { @apply block text-xs font-bold text-slate-500 uppercase mb-2 ml-1; }
.input-field { @apply w-full rounded-xl border-slate-200 focus:border-indigo-500 focus:ring-indigo-500 bg-slate-50 focus:bg-white transition-all py-3 shadow-sm placeholder:text-slate-300; }
.unit { @apply absolute right-3 top-3.5 text-xs font-bold text-slate-400 pointer-events-none select-none; }
.custom-scrollbar::-webkit-scrollbar { width: 4px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background-color: #cbd5e1; border-radius: 20px; }
</style>
