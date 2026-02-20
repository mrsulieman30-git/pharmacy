<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    orderItem: Object,
});

const form = useForm({
    preoperative_diagnosis: '',
    postoperative_diagnosis: '',
    procedure_description: '',
    findings: '',
    procedure_start_time: '',
    procedure_end_time: '',
});

const submit = () => {
    form.post(route('ot.operative-notes.store', props.orderItem.id));
};
</script>

<template>
    <Head title="Operative Note" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Operative Note</h2>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white shadow rounded-lg overflow-hidden">
                    <div class="p-6 bg-blue-50 border-b border-gray-200">
                         <h3 class="font-bold text-blue-900">{{ orderItem.service.name }}</h3>
                         <p class="text-sm text-blue-700">Patient: {{ orderItem.order.patient.first_name }} {{ orderItem.order.patient.last_name }}</p>
                    </div>

                    <form @submit.prevent="submit" class="p-6 space-y-6">

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <InputLabel value="Pre-operative Diagnosis" />
                                <TextInput type="text" class="mt-1 block w-full" v-model="form.preoperative_diagnosis" required />
                            </div>
                            <div>
                                <InputLabel value="Post-operative Diagnosis" />
                                <TextInput type="text" class="mt-1 block w-full" v-model="form.postoperative_diagnosis" required />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <InputLabel value="Knife To Skin (Start Time)" />
                                <TextInput type="datetime-local" class="mt-1 block w-full" v-model="form.procedure_start_time" required />
                            </div>
                            <div>
                                <InputLabel value="Closure (End Time)" />
                                <TextInput type="datetime-local" class="mt-1 block w-full" v-model="form.procedure_end_time" required />
                            </div>
                        </div>

                        <div>
                            <InputLabel value="Intra-operative Findings" />
                            <textarea v-model="form.findings" rows="4" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" placeholder="Describe findings..."></textarea>
                        </div>

                        <div>
                            <InputLabel value="Procedure Description" />
                            <textarea v-model="form.procedure_description" rows="6" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" placeholder="Step-by-step details of the surgery..."></textarea>
                        </div>

                        <div class="flex justify-end border-t pt-4">
                             <Link :href="route('ot.index')" class="mr-4 px-4 py-2 bg-white border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">Cancel</Link>
                            <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                                Save & Complete
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
