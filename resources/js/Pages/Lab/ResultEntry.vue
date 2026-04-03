<script setup>
import { ref, computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import AiStaffSidebar from '@/Components/AiStaffSidebar.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';

const props = defineProps({
    orderItem: Object,
    labTests: Array, 
});

const patientName = computed(() => {
    const p = props.orderItem.order.patient;
    return `${p.first_name} ${p.last_name}`;
});

const patientId = computed(() => props.orderItem.order.patient.id);

// Form structure handles dynamic results based on the service/test type
// In a simple setup, we map result to the generic 'result_value' or 'result_numeric'
const form = useForm({
    result_value: '',
    result_numeric: '',
    notes: '',
});

const submit = () => {
    form.post(route('lab.storeResult', props.orderItem.id));
};
</script>

<template>
    <Head title="Enter Lab Results" />

    <AuthenticatedLayout>
        <!-- AI Staff Sidebar Integration -->
        <AiStaffSidebar :patientId="patientId" :patientName="patientName" />

        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Result Entry: {{ orderItem.service.name }}
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white shadow overflow-hidden sm:rounded-lg">
                    <div class="px-4 py-5 sm:px-6 bg-gray-50 border-b">
                        <h3 class="text-lg leading-6 font-medium text-gray-900">
                            Patient: {{ orderItem.order.patient.first_name }} {{ orderItem.order.patient.last_name }}
                        </h3>
                        <p class="mt-1 max-w-2xl text-sm text-gray-500">
                            UHID: {{ orderItem.order.patient.uhid }} | Age: {{ orderItem.order.patient.age_display }}
                        </p>
                    </div>

                    <form @submit.prevent="submit" class="p-6 space-y-6">

                        <div v-if="orderItem.service.units || orderItem.service.specimen_type" class="bg-blue-50 p-4 rounded text-sm text-blue-700 mb-4">
                            <span v-if="orderItem.service.specimen_type">Specimen: <strong>{{ orderItem.service.specimen_type }}</strong></span>
                            <span v-if="orderItem.service.units" class="ml-4">Units: <strong>{{ orderItem.service.units }}</strong></span>
                        </div>

                        <div>
                            <InputLabel for="result_numeric" value="Numeric Result" />
                            <TextInput id="result_numeric" type="number" step="0.01" class="mt-1 block w-full" v-model="form.result_numeric" />
                            <InputError :message="form.errors.result_numeric" class="mt-2" />
                        </div>

                        <div>
                            <InputLabel for="result_value" value="Text Result / Observation" />
                            <TextInput id="result_value" type="text" class="mt-1 block w-full" v-model="form.result_value" placeholder="e.g., Positive, Negative, Clear" />
                            <p class="text-xs text-gray-500 mt-1">Use this for non-numeric results or summary.</p>
                            <InputError :message="form.errors.result_value" class="mt-2" />
                        </div>

                        <div>
                            <InputLabel for="notes" value="Technician Notes" />
                            <textarea id="notes" v-model="form.notes" rows="3" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"></textarea>
                        </div>

                        <div class="flex justify-end">
                            <Link :href="route('lab.index')" class="mr-4 flex items-center text-gray-600 hover:underline">Cancel</Link>
                            <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                                Submit & Finalize
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
