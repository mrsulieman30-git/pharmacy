<script setup>
import PatientPortalLayout from '@/Layouts/PatientPortalLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    BeakerIcon,
    CheckCircleIcon,
    ExclamationTriangleIcon,
    CalendarIcon,
    DocumentTextIcon,
    ArrowDownTrayIcon
} from '@heroicons/vue/24/outline';

import { computed } from 'vue';

const props = defineProps({
    labOrders: Object,
});

const formatDate = (dateString) => {
    return new Date(dateString).toLocaleDateString(undefined, {
        weekday: 'short',
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
};

const isAbnormal = (result) => {
    return result.flag && result.flag !== 'Normal' && result.verified_at;
};

const getFlagStyle = (flag) => {
    if (!flag || flag === 'Normal') return 'text-slate-900 border-slate-100 bg-slate-50';
    if (flag.includes('Critical')) return 'text-red-600 border-red-200 bg-red-50 font-black';
    return 'text-rose-600 border-rose-200 bg-rose-50 font-bold';
};

// Grouping Logic: Date -> Department -> Results
const groupedOrders = computed(() => {
    if (!props.labOrders?.data) return [];
    
    const dates = {};
    
    props.labOrders.data.forEach(order => {
        const dateKey = new Date(order.created_at).toDateString();
        if (!dates[dateKey]) {
            dates[dateKey] = {
                date: order.created_at,
                departments: {}
            };
        }
        
        order.results.forEach(result => {
            const dept = result.lab_test?.service?.department || 'General';
            if (!dates[dateKey].departments[dept]) {
                dates[dateKey].departments[dept] = {
                    name: dept,
                    results: []
                };
            }
            dates[dateKey].departments[dept].results.push(result);
        });
    });
    
    return Object.values(dates).sort((a, b) => new Date(b.date) - new Date(a.date));
});
</script>

<template>
    <Head :title="$t('My Lab Results')" />

    <PatientPortalLayout>
        <template #header>
            <h2 class="font-black text-3xl text-slate-800 tracking-tight">{{ $t('My Lab Results') }}</h2>
        </template>

        <div class="py-6">
            <!-- Summary Info -->
            <div class="bg-gradient-to-br from-indigo-600 to-blue-700 rounded-3xl p-8 mb-8 text-white shadow-xl shadow-indigo-100 flex flex-col md:flex-row items-center justify-between gap-6 overflow-hidden relative">
                <div class="relative z-10">
                    <h3 class="text-2xl font-black mb-2">{{ $t('Your Health Data, Securely Stored') }}</h3>
                    <p class="text-indigo-100 max-w-xl opacity-90 leading-relaxed font-medium">
                        {{ $t('Below is the history of your laboratory tests. If you have questions about an "Abnormal" result, please schedule a follow-up with your doctor.') }}
                    </p>
                </div>
                <!-- Decor -->
                <BeakerIcon class="absolute right-0 bottom-0 w-48 h-48 text-white opacity-5 -translate-x-4 translate-y-4" />
                <div class="relative z-10 flex gap-4">
                    <Link :href="route('portal.appointments.create')" class="bg-white text-indigo-600 px-6 py-3 rounded-xl font-bold shadow-lg hover:bg-slate-50 transition">
                        {{ $t('Book Consultation') }}
                    </Link>
                </div>
            </div>

            <div v-if="!labOrders.data || labOrders.data.length === 0" class="bg-white rounded-3xl border-2 border-dashed border-slate-100 p-16 text-center">
                <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-6">
                    <BeakerIcon class="w-10 h-10 text-slate-300" />
                </div>
                <h3 class="text-xl font-bold text-slate-700">{{ $t('No Lab Results Found') }}</h3>
                <p class="text-slate-500 mt-2 max-w-xs mx-auto">{{ $t('You don\'t have any laboratory tests in your record yet.') }}</p>
            </div>

            <div v-else class="space-y-12">
                <div v-for="dayGroup in groupedOrders" :key="dayGroup.date" class="space-y-6">
                    <!-- Date Heading -->
                    <div class="flex items-center gap-4">
                        <div class="h-px flex-1 bg-slate-100"></div>
                        <div class="flex items-center gap-2 px-4 py-2 bg-slate-50 rounded-2xl border border-slate-100 text-slate-500 font-black text-xs uppercase tracking-widest shadow-sm">
                            <CalendarIcon class="w-4 h-4" />
                            {{ formatDate(dayGroup.date) }}
                        </div>
                        <div class="h-px flex-1 bg-slate-100"></div>
                    </div>

                    <div v-for="dept in dayGroup.departments" :key="dept.name" class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden hover:shadow-md transition-shadow">
                        <!-- Department Subgroup Header -->
                        <div class="bg-slate-50/50 px-8 py-4 border-b border-slate-100 flex justify-between items-center">
                            <div class="flex items-center gap-3">
                                <div class="p-2 bg-indigo-50 rounded-lg">
                                    <BeakerIcon class="w-4 h-4 text-indigo-600" />
                                </div>
                                <h4 class="font-black text-slate-700 tracking-tight text-sm uppercase">{{ dept.name }}</h4>
                            </div>
                        </div>

                        <!-- Results Table -->
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="text-[10px] text-slate-400 uppercase tracking-[0.2em] border-b border-slate-50 font-black">
                                        <th class="px-8 py-5">{{ $t('Test Name') }}</th>
                                        <th class="px-8 py-5">{{ $t('Result') }}</th>
                                        <th class="px-8 py-5">{{ $t('Units') }}</th>
                                        <th class="px-8 py-5 hidden sm:table-cell">{{ $t('Reference Range') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-50">
                                    <tr v-for="result in dept.results" :key="result.id" class="hover:bg-slate-50/50 transition-colors group">
                                        <td class="px-8 py-5">
                                            <div class="flex flex-col">
                                                <span class="text-sm font-bold text-slate-700 tracking-tight group-hover:text-indigo-600 transition-colors">
                                                    {{ result.lab_test?.name || result.test_name }}
                                                </span>
                                                <span class="text-[10px] text-slate-400 font-medium">Lab ID: #{{ result.id }}</span>
                                            </div>
                                        </td>
                                        <td class="px-8 py-5">
                                            <div class="flex items-center gap-3">
                                                <template v-if="result.verified_at">
                                                    <span class="text-base font-black tracking-tighter" :class="isAbnormal(result) ? 'text-rose-600' : 'text-slate-900'">
                                                        {{ result.result_value }}
                                                    </span>
                                                    <div v-if="isAbnormal(result)" class="flex items-center gap-1.5 px-2 py-0.5 rounded-lg border shadow-sm transition-all" :class="getFlagStyle(result.flag)">
                                                        <ExclamationTriangleIcon class="w-3.5 h-3.5" />
                                                        <span class="text-[9px] uppercase tracking-wider">{{ result.flag }}</span>
                                                    </div>
                                                </template>
                                                <template v-else>
                                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-amber-50 text-amber-600 text-[10px] font-black uppercase rounded-full border border-amber-100 shadow-sm animate-pulse">
                                                        {{ $t('Processing...') }}
                                                    </span>
                                                </template>
                                            </div>
                                        </td>
                                        <td class="px-8 py-5 text-sm text-slate-500 font-bold">
                                            {{ result.lab_test?.unit || result.units || '--' }}
                                        </td>
                                        <td class="px-8 py-5 text-sm text-slate-400 font-medium hidden sm:table-cell">
                                            {{ result.reference_range || '--' }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Footer / Verifier (Only if all in dept verified) -->
                        <div v-if="dept.results.every(r => r.verified_at)" class="bg-slate-50/30 px-8 py-4 border-t border-slate-50 flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center">
                                    <DocumentTextIcon class="w-4 h-4 text-slate-400" />
                                </div>
                                <span class="text-[10px] text-slate-400 font-bold uppercase tracking-widest">
                                    {{ $t('Verified electronically') }}
                                </span>
                            </div>
                            <span v-if="dept.results[0].verified_by" class="text-[9px] text-slate-400 font-black uppercase tracking-tighter">
                                Dr. {{ dept.results[0].verified_by.name }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pagination -->
            <div v-if="labOrders.links && labOrders.links.length > 3" class="mt-12 flex justify-center">
                <div class="flex gap-2 bg-white p-2 rounded-2xl shadow-sm border border-slate-100">
                    <Link v-for="(link, k) in labOrders.links" :key="k"
                          :href="link.url || '#'"
                          class="px-4 py-2 text-sm font-black rounded-xl transition-all"
                          :class="link.active ? 'bg-indigo-600 text-white shadow-lg' : 'text-slate-500 hover:bg-slate-50 hover:text-indigo-600'"
                          v-html="link.label">
                    </Link>
                </div>
            </div>

        </div>
    </PatientPortalLayout>
</template>
