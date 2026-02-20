<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    orderItem: Object,
    surgeons: Array,
    nurses: Array,
});

// Assuming anesthetists are also users with clinician role, passing surgeons list again or filter if needed.
// Ideally, controller should pass 'anesthetists' specific list.
const form = useForm({
    scheduled_start_time: '',
    scheduled_end_time: '',
    theater_room: '',
    surgeon_id: '',
    anesthetist_id: '',
    scrub_nurse_id: '',
    notes: '',
});

const submit = () => {
    form.post(route('ot.schedule.store', props.orderItem.id));
};
</script>

<template>
    <Head title="Schedule Surgery" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Schedule Surgery</h2>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white shadow rounded-lg overflow-hidden">
                    <div class="p-6 border-b border-gray-200 bg-gray-50">
                        <h3 class="text-lg font-bold text-gray-900">Procedure Details</h3>
                        <div class="mt-2 grid grid-cols-1 md:grid-cols-2 gap-4 text-sm text-gray-600">
                            <p><strong>Patient:</strong> {{ orderItem.order.patient.first_name }} {{ orderItem.order.patient.last_name }}</p>
                            <p><strong>Procedure:</strong> {{ orderItem.service.name }}</p>
                        </div>
                    </div>

                    <form @submit.prevent="submit" class="p-6 space-y-6">

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div>
                                <InputLabel value="Start Time" />
                                <TextInput type="datetime-local" class="mt-1 block w-full" v-model="form.scheduled_start_time" required />
                                <InputError :message="form.errors.scheduled_start_time" class="mt-2"/>
                            </div>
                            <div>
                                <InputLabel value="End Time (Est.)" />
                                <TextInput type="datetime-local" class="mt-1 block w-full" v-model="form.scheduled_end_time" required />
                                <InputError :message="form.errors.scheduled_end_time" class="mt-2"/>
                            </div>
                            <div>
                                <InputLabel value="Theater Room" />
                                <select v-model="form.theater_room" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                                    <option value="">Select Room</option>
                                    <option value="OT-1 (General)">OT-1 (General)</option>
                                    <option value="OT-2 (Ortho)">OT-2 (Ortho)</option>
                                    <option value="OT-3 (Emergency)">OT-3 (Emergency)</option>
                                </select>
                                <InputError :message="form.errors.theater_room" class="mt-2"/>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 border-t pt-6">
                            <div>
                                <InputLabel value="Lead Surgeon" />
                                <select v-model="form.surgeon_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                                    <option value="">Select Surgeon...</option>
                                    <option v-for="doc in surgeons" :key="doc.id" :value="doc.id">Dr. {{ doc.name }}</option>
                                </select>
                                <InputError :message="form.errors.surgeon_id" class="mt-2"/>
                            </div>
                            <div>
                                <InputLabel value="Anesthetist" />
                                <select v-model="form.anesthetist_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                                    <option value="">Select Anesthetist...</option>
                                    <option v-for="doc in surgeons" :key="doc.id" :value="doc.id">Dr. {{ doc.name }}</option>
                                </select>
                                <InputError :message="form.errors.anesthetist_id" class="mt-2"/>
                            </div>
                            <div>
                                <InputLabel value="Scrub Nurse" />
                                <select v-model="form.scrub_nurse_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                                    <option value="">Select Nurse...</option>
                                    <option v-for="nurse in nurses" :key="nurse.id" :value="nurse.id">{{ nurse.name }}</option>
                                </select>
                                <InputError :message="form.errors.scrub_nurse_id" class="mt-2"/>
                            </div>
                        </div>

                        <div>
                            <InputLabel value="Pre-op Notes / Requirements" />
                            <textarea v-model="form.notes" rows="3" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" placeholder="e.g. Specific instruments required, blood on standby..."></textarea>
                        </div>

                        <div class="flex justify-end gap-3 border-t pt-4">
                            <Link :href="route('ot.index')" class="px-4 py-2 bg-white border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">Cancel</Link>
                            <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                                Confirm Booking
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
