<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    operativeNote: Object, // Passed from Controller, contains surgeon/patient info
});

const form = useForm({
    anesthesia_type: '',
    notes: '',
    // In a real app, you'd have arrays for vitals/meds log, simplified here for brevity
});

const submit = () => {
    form.post(route('ot.anesthesia-record.store', props.operativeNote.id));
};
</script>

<template>
    <Head title="Anesthesia Record" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Anesthesia Record</h2>
        </template>

        <div class="py-12">
            <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white shadow rounded-lg overflow-hidden">
                    <div class="p-6 border-b bg-purple-50 text-purple-900">
                        <h3 class="font-bold">Linking to Op Note #{{ operativeNote.id }}</h3>
                    </div>

                    <form @submit.prevent="submit" class="p-6 space-y-6">

                        <div>
                            <InputLabel value="Type of Anesthesia" />
                            <select v-model="form.anesthesia_type" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                                <option value="">Select Type...</option>
                                <option value="General">General Anesthesia (GA)</option>
                                <option value="Spinal">Spinal</option>
                                <option value="Epidural">Epidural</option>
                                <option value="Local/Regional">Local / Regional Block</option>
                                <option value="Sedation">Sedation / MAC</option>
                            </select>
                        </div>

                        <div>
                            <InputLabel value="Anesthesia Notes & Complications" />
                            <textarea v-model="form.notes" rows="5" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm"></textarea>
                        </div>

                        <div class="flex justify-end">
                             <Link :href="route('ot.index')" class="mr-4 px-4 py-2 bg-white border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">Cancel</Link>
                            <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                                Save Record
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
