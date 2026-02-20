<script setup>
// File purpose: Patient-facing view for laboratory results | Agent role: frontend_developer | Date: 2026-02-20
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    BeakerIcon,
    CheckCircleIcon,
    ExclamationTriangleIcon,
    CalendarIcon
} from '@heroicons/vue/24/outline';

const props = defineProps({
    labOrders: Object, // Paginated lab orders
});

// Helper to format dates beautifully
const formatDate = (dateString) => {
    return new Date(dateString).toLocaleDateString('en-US', {
        weekday: 'short',
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};

// Helper to determine if a result looks abnormal (basic logic, can be expanded)
const isAbnormal = (resultValue, referenceRange) => {
    if (!resultValue || !referenceRange) return false;

    // If it's a simple High/Low text flag
    if (['high', 'low', 'positive', 'abnormal'].includes(resultValue.toLowerCase())) return true;

    // For numeric ranges like "4.5 - 10.0" (Optional advanced parsing could go here)
    return false;
};
</script>

<template>
    <Head title="My Lab Results" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-bold text-2xl text-slate-800 leading-tight">My Lab Results</h2>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

                <div class="bg-indigo-50 border border-indigo-100 rounded-2xl p-6 mb-8 shadow-sm flex items-start gap-4">
                    <div class="bg-indigo-100 p-3 rounded-full text-indigo-600 mt-1">
                        <BeakerIcon class="w-6 h-6" />
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-indigo-900">Your Health Data, Securely Stored</h3>
                        <p class="text-indigo-700 mt-1 text-sm">
                            Below is the history of your laboratory tests. If you have questions about an "Abnormal" result, please use the appointment request tab to schedule a follow-up with your doctor.
                        </p>
                    </div>
                </div>

                <div v-if="!labOrders.data || labOrders.data.length === 0" class="bg-white rounded-3xl shadow-sm border border-slate-200 p-12 text-center">
                    <BeakerIcon class="w-16 h-16 mx-auto text-slate-200 mb-4" />
                    <h3 class="text-xl font-bold text-slate-700">No Lab Results Found</h3>
                    <p class="text-slate-500 mt-2">You don't have any finalized laboratory tests in your record yet.</p>
                </div>

                <div v-else class="space-y-8">
                    <div v-for="order in labOrders.data" :key="order.id" class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">

                        <div class="bg-slate-50 px-6 py-4 border-b border-slate-200 flex flex-col md:flex-row md:justify-between md:items-center gap-4">
                            <div>
                                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Accession #{{ order.lab_ref }}</span>
                                <div class="flex items-center gap-2 mt-1 text-slate-800 font-bold">
                                    <CalendarIcon class="w-5 h-5 text-indigo-500" />
                                    {{ formatDate(order.created_at) }}
                                </div>
                            </div>
                            <span class="px-3 py-1 bg-emerald-100 text-emerald-700 font-bold text-xs rounded-full border border-emerald-200 shadow-sm flex items-center gap-1 w-max">
                                <CheckCircleIcon class="w-4 h-4" /> Finalized
                            </span>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-white text-xs text-slate-400 uppercase tracking-widest border-b border-slate-100">
                                        <th class="px-6 py-4 font-bold">Test Name</th>
                                        <th class="px-6 py-4 font-bold">Result</th>
                                        <th class="px-6 py-4 font-bold">Units</th>
                                        <th class="px-6 py-4 font-bold hidden sm:table-cell">Reference Range</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="result in order.results" :key="result.id" class="hover:bg-slate-50 transition-colors">

                                        <td class="px-6 py-4 text-sm font-bold text-slate-700">
                                            {{ result.lab_test?.name || 'Unknown Test' }}
                                        </td>

                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-2">
                                                <span class="text-sm font-black" :class="isAbnormal(result.result_value, result.lab_test?.reference_range) ? 'text-rose-600' : 'text-slate-800'">
                                                    {{ result.result_value || 'Pending' }}
                                                </span>
                                                <ExclamationTriangleIcon v-if="isAbnormal(result.result_value, result.lab_test?.reference_range)" class="w-4 h-4 text-rose-500" title="Outside normal range" />
                                            </div>
                                        </td>

                                        <td class="px-6 py-4 text-sm text-slate-500">
                                            {{ result.lab_test?.unit || '--' }}
                                        </td>

                                        <td class="px-6 py-4 text-sm text-slate-500 hidden sm:table-cell">
                                            {{ result.lab_test?.reference_range || '--' }}
                                        </td>
                                    </tr>

                                    <tr v-if="!order.results || order.results.length === 0">
                                        <td colspan="4" class="px-6 py-8 text-center text-sm text-slate-400 font-medium border-t border-slate-100">
                                            Results are still being processed by the laboratory.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div v-if="order.results && order.results.length > 0 && order.results[0].verified_by" class="bg-slate-50 px-6 py-3 border-t border-slate-100 text-xs text-slate-500 text-right">
                            Verified electronically by: <span class="font-bold text-slate-700">Dr. {{ order.results[0].verified_by.name }}</span>
                        </div>
                    </div>
                </div>

                <div v-if="labOrders.links && labOrders.links.length > 3" class="mt-8 flex justify-center">
                    <div class="flex gap-1 bg-white p-1 rounded-xl shadow-sm border border-slate-200">
                        <Link v-for="(link, k) in labOrders.links" :key="k"
                              :href="link.url || '#'"
                              class="px-4 py-2 text-sm font-bold rounded-lg transition-colors"
                              :class="link.active ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-500 hover:bg-slate-100 hover:text-slate-800'"
                              v-html="link.label">
                        </Link>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
