<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import { DocumentCheckIcon } from '@heroicons/vue/24/solid';

const props = defineProps({
    orderItem: Object,
});

const form = useForm({
    report_text: '',
    study_instance_uid: '', // Link to PACS image ID
});

const submit = () => {
    form.post(route('radiology.report.store', props.orderItem.id));
};
</script>

<template>
    <Head title="Radiology Report" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Write Report</h2>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white shadow overflow-hidden sm:rounded-lg flex flex-col md:flex-row">

                    <div class="md:w-1/3 bg-gray-50 p-6 border-r border-gray-200">
                        <h3 class="font-bold text-gray-900 mb-4">Exam Details</h3>
                        <div class="space-y-3 text-sm">
                            <div>
                                <span class="block text-gray-500">Patient</span>
                                <span class="font-medium">{{ orderItem.order.patient.first_name }} {{ orderItem.order.patient.last_name }}</span>
                            </div>
                            <div>
                                <span class="block text-gray-500">Study</span>
                                <span class="font-medium">{{ orderItem.service.name }}</span>
                            </div>
                            <div>
                                <span class="block text-gray-500">Order ID</span>
                                <span class="font-mono text-xs bg-gray-200 px-1 rounded">{{ orderItem.placer_order_number || orderItem.id }}</span>
                            </div>
                        </div>

                        <div class="mt-8 p-4 bg-blue-50 border border-blue-100 rounded text-blue-800 text-xs">
                            <strong>PACS Integration:</strong><br>
                            Images would be linked here using the Study Instance UID.
                        </div>
                    </div>

                    <div class="md:w-2/3 p-6">
                        <form @submit.prevent="submit">
                            <div class="mb-4">
                                <label class="block font-medium text-sm text-gray-700 mb-1">Study Instance UID (DICOM)</label>
                                <input type="text" v-model="form.study_instance_uid" class="w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500" placeholder="Optional: Enter PACS ID">
                            </div>

                            <div class="mb-6">
                                <label class="block font-medium text-sm text-gray-700 mb-1">Findings & Impression</label>
                                <textarea v-model="form.report_text" rows="15" class="w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 font-mono text-sm" placeholder="Type detailed report here..."></textarea>
                            </div>

                            <div class="flex justify-end gap-3">
                                <Link :href="route('radiology.index')" class="px-4 py-2 text-gray-600 hover:underline">Cancel</Link>
                                <button type="submit" :disabled="form.processing" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 disabled:opacity-50 transition">
                                    <DocumentCheckIcon class="w-4 h-4 mr-2"/> Finalize Report
                                </button>
                            </div>
                        </form>
                    </div>

                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
