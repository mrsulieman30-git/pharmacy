<script setup>
// File purpose: Patient-facing view for prescription history | Agent role: frontend_developer | Date: 2026-02-20
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    ClipboardDocumentListIcon,
    CalendarIcon,
    UserIcon,
    InformationCircleIcon
} from '@heroicons/vue/24/outline';

const props = defineProps({
    prescriptions: Object, // Paginated pharmacy orders
});

// Helper to format dates beautifully
const formatDate = (dateString) => {
    return new Date(dateString).toLocaleDateString('en-US', {
        weekday: 'short',
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
};
</script>

<template>
    <Head title="My Prescriptions" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-bold text-2xl text-slate-800 leading-tight">My Prescriptions</h2>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

                <div class="bg-emerald-50 border border-emerald-100 rounded-2xl p-6 mb-8 shadow-sm flex items-start gap-4">
                    <div class="bg-emerald-100 p-3 rounded-full text-emerald-600 mt-1">
                        <ClipboardDocumentListIcon class="w-6 h-6" />
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-emerald-900">Your Medication History</h3>
                        <p class="text-emerald-700 mt-1 text-sm">
                            Below is a record of medications prescribed to you during your visits. Always follow the specific instructions provided by your doctor or pharmacist.
                        </p>
                    </div>
                </div>

                <div v-if="!prescriptions.data || prescriptions.data.length === 0" class="bg-white rounded-3xl shadow-sm border border-slate-200 p-12 text-center">
                    <ClipboardDocumentListIcon class="w-16 h-16 mx-auto text-slate-200 mb-4" />
                    <h3 class="text-xl font-bold text-slate-700">No Prescriptions Found</h3>
                    <p class="text-slate-500 mt-2">You don't have any prescription records in your patient portal yet.</p>
                </div>

                <div v-else class="space-y-6">
                    <div v-for="prescription in prescriptions.data" :key="prescription.id" class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden hover:shadow-md transition-shadow">

                        <div class="bg-slate-50 px-6 py-4 border-b border-slate-200 flex flex-col sm:flex-row justify-between sm:items-center gap-3">
                            <div class="flex items-center gap-4">
                                <div class="bg-white p-2 rounded-xl border border-slate-200 shadow-sm text-slate-400">
                                    <CalendarIcon class="w-6 h-6" />
                                </div>
                                <div>
                                    <h4 class="font-bold text-slate-800 text-lg">{{ formatDate(prescription.created_at) }}</h4>
                                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Order #{{ prescription.id }}</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 text-sm text-slate-600 bg-white px-4 py-2 rounded-full border border-slate-200 shadow-sm w-max">
                                <UserIcon class="w-4 h-4 text-emerald-500" />
                                <span class="font-medium">Dr. {{ prescription.doctor?.name || 'Hospital Staff' }}</span>
                            </div>
                        </div>

                        <div class="p-6">
                            <ul class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <li v-for="item in prescription.items" :key="item.id" class="flex items-start gap-3 p-4 rounded-xl border border-slate-100 bg-slate-50/50">
                                    <div class="mt-0.5 w-2 h-2 rounded-full bg-emerald-400 shadow-[0_0_8px_rgba(52,211,153,0.8)]"></div>
                                    <div class="flex-1">
                                        <h5 class="font-bold text-slate-800 text-base leading-tight">{{ item.service?.name || 'Unknown Medication' }}</h5>

                                        <div class="mt-2 flex flex-wrap gap-2">
                                            <span v-if="item.dose" class="inline-flex items-center px-2 py-1 rounded text-xs font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                                Dose: {{ item.dose }}
                                            </span>
                                            <span v-if="item.frequency" class="inline-flex items-center px-2 py-1 rounded text-xs font-bold bg-blue-50 text-blue-600 border border-blue-100">
                                                {{ item.frequency }}
                                            </span>
                                            <span v-if="item.duration" class="inline-flex items-center px-2 py-1 rounded text-xs font-bold bg-purple-50 text-purple-600 border border-purple-100">
                                                For {{ item.duration }}
                                            </span>
                                            <span v-if="item.quantity" class="inline-flex items-center px-2 py-1 rounded text-xs font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                                Qty: {{ item.quantity }}
                                            </span>
                                        </div>
                                    </div>
                                </li>
                            </ul>
                        </div>

                    </div>
                </div>

                <div v-if="prescriptions.links && prescriptions.links.length > 3" class="mt-8 flex justify-center">
                    <div class="flex gap-1 bg-white p-1 rounded-xl shadow-sm border border-slate-200">
                        <Link v-for="(link, k) in prescriptions.links" :key="k"
                              :href="link.url || '#'"
                              class="px-4 py-2 text-sm font-bold rounded-lg transition-colors"
                              :class="link.active ? 'bg-emerald-600 text-white shadow-md' : 'text-slate-500 hover:bg-slate-100 hover:text-slate-800'"
                              v-html="link.label">
                        </Link>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
