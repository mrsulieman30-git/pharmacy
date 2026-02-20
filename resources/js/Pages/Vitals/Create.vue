<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    appointment: Object,
});

const form = useForm({
    bp_systolic: '',
    bp_diastolic: '',
    heart_rate: '',
    respiratory_rate: '',
    temperature_celsius: '',
    oxygen_saturation: '',
    weight_kg: '',
    height_cm: '',
    pain_score: '',
});

const submit = () => {
    form.post(route('appointments.vitals.store', props.appointment.id));
};
</script>

<template>
    <Head title="Record Vitals" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Record Vitals: {{ appointment.patient.first_name }} {{ appointment.patient.last_name }}
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <form @submit.prevent="submit" class="p-6 bg-white border-b border-gray-200">

                        <div class="grid grid-cols-2 gap-4 mb-4">
                            <div>
                                <InputLabel value="BP Systolic (mmHg)" />
                                <TextInput type="number" class="mt-1 block w-full" v-model="form.bp_systolic" placeholder="e.g. 120" />
                                <InputError :message="form.errors.bp_systolic" class="mt-2" />
                            </div>
                            <div>
                                <InputLabel value="BP Diastolic (mmHg)" />
                                <TextInput type="number" class="mt-1 block w-full" v-model="form.bp_diastolic" placeholder="e.g. 80" />
                                <InputError :message="form.errors.bp_diastolic" class="mt-2" />
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-4 mb-4">
                            <div>
                                <InputLabel value="Heart Rate (bpm)" />
                                <TextInput type="number" class="mt-1 block w-full" v-model="form.heart_rate" placeholder="e.g. 72" />
                            </div>
                            <div>
                                <InputLabel value="Resp. Rate (bpm)" />
                                <TextInput type="number" class="mt-1 block w-full" v-model="form.respiratory_rate" placeholder="e.g. 18" />
                            </div>
                            <div>
                                <InputLabel value="SpO2 (%)" />
                                <TextInput type="number" class="mt-1 block w-full" v-model="form.oxygen_saturation" placeholder="e.g. 98" />
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-4 mb-4">
                            <div>
                                <InputLabel value="Temp (°C)" />
                                <TextInput type="number" step="0.1" class="mt-1 block w-full" v-model="form.temperature_celsius" placeholder="e.g. 36.5" />
                            </div>
                            <div>
                                <InputLabel value="Weight (kg)" />
                                <TextInput type="number" step="0.1" class="mt-1 block w-full" v-model="form.weight_kg" placeholder="e.g. 70.5" />
                            </div>
                            <div>
                                <InputLabel value="Height (cm)" />
                                <TextInput type="number" class="mt-1 block w-full" v-model="form.height_cm" placeholder="e.g. 175" />
                            </div>
                        </div>

                        <div class="flex justify-end mt-6">
                            <Link :href="route('appointments.index')" class="text-gray-600 hover:text-gray-900 underline mr-4 flex items-center">
                                Cancel
                            </Link>
                            <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                                Save Vitals
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
