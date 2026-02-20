<script setup>
import { ref, computed, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import debounce from 'lodash/debounce';
import {
    MagnifyingGlassIcon,
    ArrowDownTrayIcon,
    CheckCircleIcon,
    ExclamationCircleIcon,
    FunnelIcon,
    DocumentTextIcon,
    BuildingStorefrontIcon // Added icon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    bills: { type: Object, default: () => ({ data: [], links: [] }) },
});

// State
const search = ref('');
const statusFilter = ref('Unpaid'); // Default to showing worklist
const selected = ref(new Set());
const selectAll = ref(false);
const processingBulk = ref(false);

// Helper: Routes (Safe Ziggy wrapper)
const routeExists = (name) => {
    try { return route().has(name); } catch { return false; }
};

// Helper: Formatter
const formatCurrency = (value) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(value || 0);
const formatDate = (val) => new Date(val).toLocaleDateString();

// Filtering
const doSearch = debounce(() => {
    router.get(route('billing.index'), {
        search: search.value,
        status: statusFilter.value === 'all' ? undefined : statusFilter.value
    }, {
        preserveState: true,
        replace: true
    });
}, 400);

watch([search, statusFilter], doSearch);

// Selection Logic
const toggleRow = (id) => {
    if (selected.value.has(id)) selected.value.delete(id);
    else selected.value.add(id);
};

const toggleSelectAll = () => {
    if (selectAll.value) {
        props.bills.data.forEach(b => selected.value.add(b.id));
    } else {
        selected.value.clear();
    }
};

// Bulk Actions
const markSelectedPaid = () => {
    if (selected.value.size === 0) return;
    if (!confirm(`Mark ${selected.value.size} bills as PAID? This will verify payment receipt.`)) return;

    if (routeExists('billing.bulkPay')) {
        processingBulk.value = true;
        router.post(route('billing.bulkPay'), { ids: Array.from(selected.value) }, {
            onFinish: () => {
                processingBulk.value = false;
                selected.value.clear();
                selectAll.value = false;
            }
        });
    } else {
        alert("Bulk Pay route not configured.");
    }
};

const exportCSV = () => {
    if (!props.bills.data.length) return;

    const headers = ['InvoiceID', 'Patient', 'Partner', 'Date', 'Total', 'Balance', 'Status'];
    const rows = props.bills.data.map(b => [
        b.id,
        `"${b.patient?.first_name} ${b.patient?.last_name}"`,
        b.lab_partner ? `"${b.lab_partner.name}"` : 'Direct',
        formatDate(b.created_at),
        b.total_amount,
        b.balance_due,
        b.status
    ]);

    const csvContent = [headers.join(','), ...rows.map(r => r.join(','))].join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.setAttribute('href', url);
    link.setAttribute('download', `billing_export_${new Date().toISOString().slice(0,10)}.csv`);
    link.click();
};
</script>

<template>
    <Head title="Billing & Invoices" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Billing & Invoices</h2>
                <div class="flex gap-2">
                    <button @click="exportCSV" class="inline-flex items-center px-3 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 transition">
                        <ArrowDownTrayIcon class="h-4 w-4 mr-2"/> CSV
                    </button>

                    <button v-if="selected.size > 0"
                            @click="markSelectedPaid"
                            :disabled="processingBulk"
                            class="inline-flex items-center px-3 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition">
                        <CheckCircleIcon class="h-4 w-4 mr-2"/> Mark Paid ({{ selected.size }})
                    </button>
                </div>
            </div>
        </template>

        <div class="py-6">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

                <div v-if="$page.props.flash?.success" class="mb-6 p-4 bg-green-50 border-l-4 border-green-500 text-green-700 rounded shadow-sm">
                    {{ $page.props.flash.success }}
                </div>

                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 mb-6 flex flex-col md:flex-row gap-4 justify-between items-center">

                    <div class="relative w-full md:w-96">
                        <MagnifyingGlassIcon class="h-5 w-5 absolute left-3 top-2.5 text-gray-400"/>
                        <input v-model="search" type="text" placeholder="Search Invoice #, Patient, Lab..."
                               class="pl-10 w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                    </div>

                    <div class="flex space-x-1 bg-gray-100 p-1 rounded-lg">
                        <button @click="statusFilter = 'Unpaid'"
                                :class="statusFilter === 'Unpaid' ? 'bg-white shadow text-indigo-600' : 'text-gray-600 hover:text-gray-800'"
                                class="px-4 py-2 text-sm font-medium rounded-md transition">
                            Unpaid
                        </button>
                        <button @click="statusFilter = 'Paid'"
                                :class="statusFilter === 'Paid' ? 'bg-white shadow text-green-600' : 'text-gray-600 hover:text-gray-800'"
                                class="px-4 py-2 text-sm font-medium rounded-md transition">
                            Paid
                        </button>
                        <button @click="statusFilter = 'all'"
                                :class="statusFilter === 'all' ? 'bg-white shadow text-gray-800' : 'text-gray-600 hover:text-gray-800'"
                                class="px-4 py-2 text-sm font-medium rounded-md transition">
                            All
                        </button>
                    </div>
                </div>

                <div class="bg-white shadow overflow-hidden sm:rounded-lg border border-gray-200">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left">
                                        <input type="checkbox" v-model="selectAll" @change="toggleSelectAll" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Invoice</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Patient / Source</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Balance</th>
                                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr v-for="bill in bills.data" :key="bill.id" class="hover:bg-gray-50 transition">
                                    <td class="px-6 py-4">
                                        <input type="checkbox" :checked="selected.has(bill.id)" @change="toggleRow(bill.id)" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <Link :href="route('billing.show', bill.id)" class="text-sm font-mono text-indigo-600 hover:underline font-bold">
                                            #{{ String(bill.id).padStart(6, '0') }}
                                        </Link>
                                        <div class="text-xs text-gray-500">{{ formatDate(bill.created_at) }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">{{ bill.patient?.first_name }} {{ bill.patient?.last_name }}</div>
                                        <!-- Lab Partner Label -->
                                        <div v-if="bill.lab_partner" class="inline-flex items-center text-xs text-purple-700 bg-purple-50 px-2 py-0.5 rounded mt-1 font-bold border border-purple-100">
                                            <BuildingStorefrontIcon class="w-3 h-3 mr-1"/>
                                            {{ bill.lab_partner.name }}
                                        </div>
                                        <div v-else class="text-xs text-gray-500">UHID: {{ bill.patient?.uhid }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm text-gray-500">
                                        {{ formatCurrency(bill.total_amount) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-bold" :class="bill.balance_due > 0 ? 'text-red-600' : 'text-green-600'">
                                        {{ formatCurrency(bill.balance_due) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full"
                                              :class="{
                                                'bg-green-100 text-green-800': bill.status === 'Paid',
                                                'bg-red-100 text-red-800': bill.status === 'Unpaid',
                                                'bg-yellow-100 text-yellow-800': bill.status === 'Partial',
                                                'bg-gray-100 text-gray-800': bill.status === 'Void'
                                              }">
                                            {{ bill.status }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <Link :href="route('billing.show', bill.id)" class="text-indigo-600 hover:text-indigo-900 flex items-center justify-end gap-1">
                                            View <DocumentTextIcon class="h-4 w-4"/>
                                        </Link>
                                    </td>
                                </tr>
                                <tr v-if="bills.data.length === 0">
                                    <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                                        <ExclamationCircleIcon class="h-10 w-10 mx-auto mb-2 text-gray-300"/>
                                        No invoices found.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="px-6 py-4 border-t border-gray-200 bg-gray-50">
                         <Pagination :links="bills.links" />
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
