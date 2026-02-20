<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    orderItem: Object,
    technologists: Array,
});

const form = useForm({
    scheduled_time: '',
    room: '',
    machine: '',
    technologist_id: '',
    preparation_instructions: '', // e.g. "Fasting required"
});

const submit = () => {
    form.post(route('radiology.schedule.store', props.orderItem.id));
};
</script>

<template>
    <Head title="Schedule Exam" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Schedule Imaging Exam</h2>
        </template>

        <div class="py-12">
            <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white shadow overflow-hidden sm:rounded-lg">
                    <div class="p-6 border-b border-gray-200 bg-gray-50">
                        <h3 class="text-lg font-medium text-gray-900">Order Details</h3>
                        <div class="mt-2 text-sm text-gray-600">
                            <p><strong>Test:</strong> {{ orderItem.service.name }}</p>
                            <p><strong>Patient:</strong> {{ orderItem.order.patient.first_name }} {{ orderItem.order.patient.last_name }}</p>
                        </div>
                    </div>

                    <form @submit.prevent="submit" class="p-6 space-y-6">

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <InputLabel value="Exam Date & Time" />
                                <TextInput type="datetime-local" class="mt-1 block w-full" v-model="form.scheduled_time" required />
                                <InputError :message="form.errors.scheduled_time" class="mt-2"/>
                            </div>

                            <div>
                                <InputLabel value="Technologist" />
                                <select v-model="form.technologist_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    <option value="">Select Tech...</option>
                                    <option v-for="tech in technologists" :key="tech.id" :value="tech.id">{{ tech.name }}</option>
                                </select>
                                <InputError :message="form.errors.technologist_id" class="mt-2"/>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <InputLabel value="Room / Suite" />
                                <TextInput type="text" class="mt-1 block w-full" v-model="form.room" placeholder="e.g. X-Ray Room 1" />
                            </div>
                            <div>
                                <InputLabel value="Machine ID" />
                                <TextInput type="text" class="mt-1 block w-full" v-model="form.machine" placeholder="e.g. MRI-02" />
                            </div>
                        </div>

                        <div>
                            <InputLabel value="Patient Prep Instructions" />
                            <textarea v-model="form.preparation_instructions" rows="3" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" placeholder="e.g. Do not drink water 2 hours before..."></textarea>
                        </div>

                        <div class="flex justify-end gap-3">
                            <Link :href="route('radiology.index')" class="px-4 py-2 bg-white border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">Cancel</Link>
                            <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                                Confirm Schedule
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
