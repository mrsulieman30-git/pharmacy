<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import { ArrowLeftIcon, CheckCircleIcon } from '@heroicons/vue/24/solid';

const props = defineProps({
    admission: Object
});

const form = useForm({
    note: '',
    note_type: 'Routine', // Routine, Incident, Transfer, etc.
});

const submit = () => {
    form.post(route('ipd.nursing-notes.store', props.admission.id));
};
</script>

<template>
    <Head title="Add Nursing Note" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-[#F8FAFC] p-6 lg:p-10 flex justify-center items-start">
            <div class="w-full max-w-2xl bg-white rounded-3xl shadow-xl border border-slate-100 p-8">

                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-2xl font-black text-slate-800">New Nursing Note</h2>
                    <Link :href="route('ipd.nursing.index')" class="p-2 hover:bg-slate-100 rounded-full transition">
                        <ArrowLeftIcon class="w-6 h-6 text-slate-400"/>
                    </Link>
                </div>

                <div class="bg-blue-50 p-4 rounded-xl border border-blue-100 mb-6">
                    <p class="text-sm font-bold text-blue-800">
                        Patient: {{ admission.patient.first_name }} {{ admission.patient.last_name }}
                    </p>
                    <p class="text-xs text-blue-600 mt-1 uppercase tracking-wide">
                        {{ admission.bed.ward }} - Bed {{ admission.bed.bed_number }}
                    </p>
                </div>

                <form @submit.prevent="submit" class="space-y-6">
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Note Type</label>
                        <select v-model="form.note_type" class="w-full rounded-xl border-slate-200 bg-slate-50 focus:ring-blue-500 focus:border-blue-500 font-medium">
                            <option>Routine</option>
                            <option>Change of Shift</option>
                            <option>Incident</option>
                            <option>Doctor Visit</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Observation / Note</label>
                        <textarea v-model="form.note" rows="6" class="w-full rounded-xl border-slate-200 bg-slate-50 focus:ring-blue-500 focus:border-blue-500" placeholder="Enter patient observations..."></textarea>
                    </div>

                    <div class="flex justify-end pt-4">
                        <button :disabled="form.processing" class="px-6 py-3 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl font-bold shadow-lg flex items-center transition disabled:opacity-50">
                            <CheckCircleIcon class="w-5 h-5 mr-2"/> Save Note
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
