<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({
    first_name: '', last_name: '', date_of_birth: '', gender: 'Male', primary_phone: '',
    chief_complaint: '', triage_level: '3',
    bp_systolic: '', bp_diastolic: '', heart_rate: '', temperature: '', spo2: ''
});

const submit = () => form.post(route('emergency.store'));
</script>

<template>
    <Head title="Triage" />
    <AuthenticatedLayout>
        <div class="max-w-4xl mx-auto py-10 px-4">
            <h2 class="text-2xl font-black text-gray-800 mb-6">ER Triage & Registration</h2>

            <form @submit.prevent="submit" class="bg-white rounded-xl shadow-lg p-8 grid grid-cols-1 md:grid-cols-2 gap-8">

                <div class="space-y-4">
                    <h3 class="font-bold text-gray-400 uppercase text-xs tracking-wider border-b pb-2">Patient Details</h3>
                    <div class="grid grid-cols-2 gap-4">
                        <input v-model="form.first_name" placeholder="First Name" class="input-field" required />
                        <input v-model="form.last_name" placeholder="Last Name" class="input-field" required />
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <input v-model="form.date_of_birth" type="date" class="input-field" required />
                        <select v-model="form.gender" class="input-field">
                            <option>Male</option><option>Female</option>
                        </select>
                    </div>
                    <input v-model="form.primary_phone" placeholder="Primary Phone" class="input-field" required />
                </div>

                <div class="space-y-4">
                    <h3 class="font-bold text-gray-400 uppercase text-xs tracking-wider border-b pb-2">Clinical Triage</h3>

                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">Chief Complaint</label>
                        <textarea v-model="form.chief_complaint" rows="2" class="input-field" required></textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">ESI Triage Level</label>
                        <div class="flex gap-2">
                            <button type="button" v-for="i in 5" :key="i"
                                @click="form.triage_level = String(i)"
                                class="flex-1 py-2 rounded font-bold border transition"
                                :class="form.triage_level == i ? 'bg-gray-800 text-white border-gray-800' : 'bg-white text-gray-500 border-gray-200 hover:border-gray-400'">
                                {{ i }}
                            </button>
                        </div>
                        <p class="text-xs text-right mt-1 text-gray-400" v-if="form.triage_level == 1">Immediate Life Saving Intervention Required</p>
                        <p class="text-xs text-right mt-1 text-gray-400" v-if="form.triage_level == 5">Non-Urgent</p>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <input v-model="form.bp_systolic" placeholder="Sys BP" class="input-field" />
                        <input v-model="form.bp_diastolic" placeholder="Dia BP" class="input-field" />
                        <input v-model="form.heart_rate" placeholder="HR (bpm)" class="input-field" />
                        <input v-model="form.temperature" placeholder="Temp (°C)" class="input-field" />
                        <input v-model="form.spo2" placeholder="SpO2 (%)" class="input-field" />
                    </div>
                </div>

                <div class="col-span-full border-t pt-6 flex justify-end">
                    <button type="submit" :disabled="form.processing" class="bg-red-600 hover:bg-red-700 text-white font-bold py-3 px-8 rounded-lg shadow-lg transition transform active:scale-95">
                        Register & Admit to ER
                    </button>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.input-field {
    @apply w-full border-gray-300 rounded-lg shadow-sm focus:border-red-500 focus:ring-red-500;
}
</style>
