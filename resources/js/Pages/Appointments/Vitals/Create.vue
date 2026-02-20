<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import { HeartIcon, ArrowLeftIcon } from '@heroicons/vue/24/solid';

const props = defineProps({
    appointment: Object,
    patient: Object,
});

const form = useForm({
    weight_kg: '',
    height_cm: '',
    bp_systolic: '',
    bp_diastolic: '',
    heart_rate: '',
    temperature_celsius: '',
    oxygen_saturation: '',
    respiratory_rate: '',
    notes: '',
});

const submit = () => {
    form.post(route('appointments.vitals.store', props.appointment.id));
};
</script>

<template>
    <Head title="Record Vitals" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight flex items-center">
                    <HeartIcon class="w-6 h-6 mr-2 text-red-500"/> Record Vitals
                </h2>
                <Link :href="route('consultation.create', appointment.id)" class="flex items-center text-sm text-indigo-600 hover:text-indigo-800 font-bold">
                    <ArrowLeftIcon class="w-4 h-4 mr-1"/> Back to Consultation
                </Link>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-200">
                    <div class="p-6 bg-white border-b border-gray-200">
                        
                        <!-- Patient Banner -->
                        <div class="mb-8 p-4 bg-blue-50 rounded-lg border border-blue-100 flex items-center justify-between">
                            <div>
                                <div class="text-lg font-bold text-blue-900">{{ patient.first_name }} {{ patient.last_name }}</div>
                                <div class="text-sm text-blue-700 font-mono">UHID: {{ patient.uhid }}</div>
                            </div>
                            <div class="text-right text-sm text-blue-600">
                                <div>{{ patient.gender }}</div>
                                <div>{{ patient.age_display }}</div>
                            </div>
                        </div>

                        <form @submit.prevent="submit">
                            <h3 class="text-md font-bold text-gray-700 mb-4 uppercase tracking-wide border-b pb-2">Measurements</h3>
                            
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                                <!-- Blood Pressure -->
                                <div class="col-span-1 md:col-span-1">
                                    <InputLabel value="Blood Pressure (mmHg)" />
                                    <div class="flex items-center gap-2 mt-1">
                                        <div class="flex-1">
                                            <TextInput v-model="form.bp_systolic" type="number" placeholder="Sys" class="w-full"/>
                                        </div>
                                        <span class="text-gray-400">/</span>
                                        <div class="flex-1">
                                            <TextInput v-model="form.bp_diastolic" type="number" placeholder="Dia" class="w-full"/>
                                        </div>
                                    </div>
                                    <InputError :message="form.errors.bp_systolic || form.errors.bp_diastolic" class="mt-1" />
                                </div>

                                <!-- Heart Rate -->
                                <div>
                                    <InputLabel for="heart_rate" value="Heart Rate (bpm)" />
                                    <TextInput id="heart_rate" v-model="form.heart_rate" type="number" class="mt-1 block w-full"/>
                                    <InputError :message="form.errors.heart_rate" class="mt-1" />
                                </div>

                                <!-- Temp -->
                                <div>
                                    <InputLabel for="temperature" value="Temperature (°C)" />
                                    <TextInput id="temperature" v-model="form.temperature_celsius" type="number" step="0.1" class="mt-1 block w-full"/>
                                    <InputError :message="form.errors.temperature_celsius" class="mt-1" />
                                </div>

                                <!-- SpO2 -->
                                <div>
                                    <InputLabel for="spo2" value="SpO2 (%)" />
                                    <TextInput id="spo2" v-model="form.oxygen_saturation" type="number" class="mt-1 block w-full"/>
                                    <InputError :message="form.errors.oxygen_saturation" class="mt-1" />
                                </div>

                                <!-- Resp Rate -->
                                <div>
                                    <InputLabel for="resp_rate" value="Respiratory Rate (bpm)" />
                                    <TextInput id="resp_rate" v-model="form.respiratory_rate" type="number" class="mt-1 block w-full"/>
                                    <InputError :message="form.errors.respiratory_rate" class="mt-1" />
                                </div>
                            </div>

                            <h3 class="text-md font-bold text-gray-700 mb-4 uppercase tracking-wide border-b pb-2">Anthropometry</h3>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                                <div>
                                    <InputLabel for="weight" value="Weight (kg)" />
                                    <TextInput id="weight" v-model="form.weight_kg" type="number" step="0.1" class="mt-1 block w-full"/>
                                    <InputError :message="form.errors.weight_kg" class="mt-1" />
                                </div>
                                <div>
                                    <InputLabel for="height" value="Height (cm)" />
                                    <TextInput id="height" v-model="form.height_cm" type="number" step="0.1" class="mt-1 block w-full"/>
                                    <InputError :message="form.errors.height_cm" class="mt-1" />
                                </div>
                            </div>

                            <div class="mb-6">
                                <InputLabel for="notes" value="Notes / Observations" />
                                <textarea id="notes" v-model="form.notes" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" rows="3"></textarea>
                                <InputError :message="form.errors.notes" class="mt-1" />
                            </div>

                            <div class="flex justify-end">
                                <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                                    Save Vitals
                                </PrimaryButton>
                            </div>
                        </form>

                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>