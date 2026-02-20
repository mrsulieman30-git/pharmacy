<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

// These props come from your AppointmentsController::create method
const props = defineProps({
    patients: { type: Array, default: () => [] },
    clinicians: { type: Array, default: () => [] }, // List of doctors/nurses
});

const form = useForm({
    patient_id: '',
    clinician_id: '', // CRITICAL: This must match the database column name
    appointment_time: '',
    reason: '',
    type: 'Consultation', // Default value
});

const submit = () => {
    form.post(route('appointments.store'), {
        onFinish: () => form.reset('reason'),
    });
};
</script>

<template>
    <Head title="Book Appointment" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Book New Appointment</h2>
        </template>

        <div class="py-12">
            <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 bg-white border-b border-gray-200">

                        <form @submit.prevent="submit">

                            <!-- Patient Selection -->
                            <div class="mb-4">
                                <label class="block text-gray-700 text-sm font-bold mb-2" for="patient">
                                    Select Patient
                                </label>
                                <select
                                    id="patient"
                                    v-model="form.patient_id"
                                    class="shadow border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                                >
                                    <option value="" disabled>-- Choose a Patient --</option>
                                    <option v-for="patient in patients" :key="patient.id" :value="patient.id">
                                        {{ patient.first_name }} {{ patient.last_name }} ({{ patient.uhid }})
                                    </option>
                                </select>
                                <div v-if="form.errors.patient_id" class="text-red-500 text-xs mt-1">{{ form.errors.patient_id }}</div>
                            </div>

                            <!-- Clinician Selection (THE FIX IS HERE) -->
                            <div class="mb-4">
                                <label class="block text-gray-700 text-sm font-bold mb-2" for="clinician">
                                    Select Clinician
                                </label>
                                <!--
                                    ERROR PREVENTION:
                                    1. v-model MUST be "form.clinician_id" (not just "clinician")
                                    2. :value inside option MUST be "doctor.id"
                                -->
                                <select
                                    id="clinician"
                                    v-model="form.clinician_id"
                                    class="shadow border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                                >
                                    <option value="" disabled>-- Choose a Clinician --</option>
                                    <option v-for="doctor in clinicians" :key="doctor.id" :value="doctor.id">
                                        {{ doctor.name }} ({{ doctor.speciality || 'General' }})
                                    </option>
                                </select>
                                <!-- This displays the error "Please select a clinician" if it fails -->
                                <div v-if="form.errors.clinician_id" class="text-red-500 text-xs mt-1">{{ form.errors.clinician_id }}</div>
                            </div>

                            <!-- Date & Time -->
                            <div class="mb-4">
                                <label class="block text-gray-700 text-sm font-bold mb-2" for="time">
                                    Date & Time
                                </label>
                                <input
                                    id="time"
                                    type="datetime-local"
                                    v-model="form.appointment_time"
                                    class="shadow border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                                >
                                <div v-if="form.errors.appointment_time" class="text-red-500 text-xs mt-1">{{ form.errors.appointment_time }}</div>
                            </div>

                            <!-- Reason -->
                            <div class="mb-6">
                                <label class="block text-gray-700 text-sm font-bold mb-2" for="reason">
                                    Reason for Visit
                                </label>
                                <textarea
                                    id="reason"
                                    v-model="form.reason"
                                    class="shadow border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                                    rows="3"
                                ></textarea>
                                <div v-if="form.errors.reason" class="text-red-500 text-xs mt-1">{{ form.errors.reason }}</div>
                            </div>

                            <!-- Submit Button -->
                            <div class="flex items-center justify-end">
                                <button
                                    class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline"
                                    type="submit"
                                    :disabled="form.processing"
                                >
                                    Schedule Appointment
                                </button>
                            </div>

                        </form>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
