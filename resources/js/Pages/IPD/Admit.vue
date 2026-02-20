<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SearchPatient from '@/Components/SearchPatient.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    bed: Object,
    clinicians: Array,
});

const form = useForm({
    patient_id: '',
    bed_id: props.bed.id,
    admitting_doctor_id: '',
    reason_for_admission: '',
});

const selectedPatient = ref(null);

const onPatientSelected = (patient) => {
    selectedPatient.value = patient;
    form.patient_id = patient.id;
};

const submit = () => {
    form.post(route('ipd.admissions.store'));
};
</script>

<template>
    <Head title="Admit Patient" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Admit Patient</h2>
        </template>

        <div class="py-12">
            <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white shadow sm:rounded-lg overflow-hidden">
                    <div class="p-6 border-b border-gray-200 bg-blue-50">
                        <h3 class="text-lg font-bold text-blue-900">Bed Selection: {{ bed.bed_number }}</h3>
                        <p class="text-sm text-blue-700">Ward: {{ bed.ward }}</p>
                    </div>

                    <form @submit.prevent="submit" class="p-6 space-y-6">

                        <div>
                            <InputLabel value="Select Patient" class="mb-1" />
                            <SearchPatient @selected="onPatientSelected" />

                            <div v-if="selectedPatient" class="mt-3 p-3 bg-green-50 border border-green-200 rounded-md">
                                <p class="font-bold text-green-800">{{ selectedPatient.first_name }} {{ selectedPatient.last_name }}</p>
                                <p class="text-xs text-green-600">UHID: {{ selectedPatient.uhid }} | DOB: {{ selectedPatient.date_of_birth }}</p>
                            </div>
                            <InputError :message="form.errors.patient_id" class="mt-2" />
                        </div>

                        <div>
                            <InputLabel for="doctor" value="Admitting Doctor" />
                            <select id="doctor" v-model="form.admitting_doctor_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                <option value="">Select Physician...</option>
                                <option v-for="doc in clinicians" :key="doc.id" :value="doc.id">Dr. {{ doc.name }}</option>
                            </select>
                            <InputError :message="form.errors.admitting_doctor_id" class="mt-2" />
                        </div>

                        <div>
                            <InputLabel for="reason" value="Reason for Admission (Diagnosis/Complaint)" />
                            <textarea id="reason" v-model="form.reason_for_admission" rows="4" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"></textarea>
                            <InputError :message="form.errors.reason_for_admission" class="mt-2" />
                        </div>

                        <div class="flex items-center justify-end gap-4">
                            <Link :href="route('ipd.index')" class="text-sm text-gray-600 hover:underline">Cancel</Link>
                            <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                                Confirm Admission
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
