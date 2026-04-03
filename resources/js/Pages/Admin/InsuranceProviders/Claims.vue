<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { debounce } from 'lodash';
import {
    ArrowLeftIcon, MagnifyingGlassIcon, DocumentTextIcon, BanknotesIcon,
    CalendarDaysIcon, PrinterIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    provider: Object,
    claims: Object,
    filters: Object,
    total_due: [Number, String]
});

const search = ref(props.filters.search || '');
const range = ref(props.filters.range || 'all');
const startDate = ref(props.filters.start || '');
const endDate = ref(props.filters.end || '');

const applyFilters = () => {
    router.get(route('insurance-providers.claims', props.provider.id), {
        search: search.value,
        range: range.value,
        start: startDate.value,
        end: endDate.value
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true
    });
};

watch(search, debounce(applyFilters, 500));

const printReport = () => {
    const url = route('insurance-providers.printReport', {
        provider: props.provider.id,
        range: range.value,
        start: startDate.value,
        end: endDate.value
    });
    window.open(url, '_blank');
};

const formatCurrency = (val) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(val);
const formatDate = (val) => new Date(val).toLocaleDateString();
</script>

<template>
    <Head :title="`${provider.name} Claims`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-4">
                <Link :href="route('insurance-providers.index')" class="p-2 rounded-full hover:bg-gray-200 text-gray-500 transition">
                    <ArrowLeftIcon class="h-5 w-5"/>
                </Link>
                <div>
                    <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ provider.name }} Claims</h2>
                    <p class="text-sm text-gray-500">Manage pending insurance claims and history.</p>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

                <!-- Summary & Filters -->
                <div class="flex flex-col md:flex-row gap-4">
                    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200 flex justify-between items-center flex-1">
                        <div>
                            <span class="text-sm font-medium text-gray-500 uppercase tracking-wider">Total Insurance Payable</span>
                            <div class="text-3xl font-bold text-indigo-600">{{ formatCurrency(total_due) }}</div>
                        </div>
                        <div class="h-12 w-12 bg-indigo-50 rounded-full flex items-center justify-center text-indigo-600">
                            <BanknotesIcon class="w-6 h-6"/>
                        </div>
                    </div>

                    <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-200 flex flex-col justify-center gap-3 flex-1">
                        <div class="flex items-center gap-2">
                            <CalendarDaysIcon class="w-5 h-5 text-gray-400"/>
                            <span class="text-sm font-bold text-gray-700">Filter Range</span>
                        </div>
                        <div class="flex gap-2">
                            <button @click="range='week'; applyFilters()" :class="range==='week'?'bg-indigo-100 text-indigo-700 border-indigo-200':'bg-white text-gray-600 hover:bg-gray-50'" class="px-3 py-1 rounded text-xs font-bold border transition">Week</button>
                            <button @click="range='month'; applyFilters()" :class="range==='month'?'bg-indigo-100 text-indigo-700 border-indigo-200':'bg-white text-gray-600 hover:bg-gray-50'" class="px-3 py-1 rounded text-xs font-bold border transition">Month</button>
                            <button @click="range='all'; applyFilters()" :class="range==='all'?'bg-indigo-100 text-indigo-700 border-indigo-200':'bg-white text-gray-600 hover:bg-gray-50'" class="px-3 py-1 rounded text-xs font-bold border transition">All</button>
                        </div>
                    </div>
                </div>

                <!-- Toolbar -->
                <div class="bg-white shadow-sm rounded-lg overflow-hidden border border-gray-200">
                    <div class="p-4 border-b border-gray-200 flex flex-col md:flex-row justify-between items-center bg-gray-50 gap-4">
                        <div class="relative w-full md:w-64">
                            <MagnifyingGlassIcon class="w-5 h-5 absolute left-3 top-2.5 text-gray-400"/>
                            <input v-model="search" type="text" placeholder="Search Patient..."
                                   class="pl-10 w-full border-gray-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                        </div>
                        <div class="flex gap-2">
                             <!-- Custom Range Inputs -->
                            <div v-if="range === 'custom'" class="flex gap-2 items-center">
                                <input type="date" v-model="startDate" class="text-xs border-gray-300 rounded">
                                <span class="text-gray-400">-</span>
                                <input type="date" v-model="endDate" class="text-xs border-gray-300 rounded">
                                <button @click="applyFilters" class="bg-indigo-600 text-white px-3 py-1 rounded text-xs">Go</button>
                            </div>
                            <button @click="printReport" class="flex items-center px-4 py-2 bg-gray-800 text-white text-sm font-bold rounded-lg hover:bg-gray-700 shadow-sm transition">
                                <PrinterIcon class="w-4 h-4 mr-2"/> Print Report
                            </button>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Invoice #</th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Date</th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Patient</th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Policy No</th>
                                    <th class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase">Total Bill</th>
                                    <th class="px-6 py-3 text-right text-xs font-bold text-indigo-600 uppercase">Insurance Due</th>
                                    <th class="px-6 py-3 text-center text-xs font-bold text-gray-500 uppercase">Status</th>
                                    <th class="relative px-6 py-3"><span class="sr-only">View</span></th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr v-for="claim in claims.data" :key="claim.id" class="hover:bg-gray-50 transition">
                                    <td class="px-6 py-4 whitespace-nowrap font-mono text-sm font-bold text-gray-700">#{{ String(claim.id).padStart(6, '0') }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ formatDate(claim.created_at) }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ claim.patient.first_name }} {{ claim.patient.last_name }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-mono text-gray-600">{{ claim.policy_number || '-' }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-right">{{ formatCurrency(claim.total_amount) }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-indigo-600 text-right">{{ formatCurrency(claim.insurance_amount) }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        <span class="px-2 py-1 text-xs font-bold rounded-full"
                                            :class="claim.status === 'Paid' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'">
                                            {{ claim.status }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <Link :href="route('billing.show', claim.id)" class="text-indigo-600 hover:text-indigo-900 flex items-center justify-end">
                                            View <DocumentTextIcon class="w-4 h-4 ml-1"/>
                                        </Link>
                                    </td>
                                </tr>
                                <tr v-if="claims.data.length === 0">
                                    <td colspan="8" class="px-6 py-10 text-center text-gray-500 italic">No insurance claims found.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="p-4 border-t border-gray-200">
                        <Pagination :links="claims.links" />
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
