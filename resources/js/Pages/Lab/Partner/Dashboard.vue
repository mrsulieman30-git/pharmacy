<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import {
    BeakerIcon, BanknotesIcon, ExclamationTriangleIcon,
    ArrowRightOnRectangleIcon, PrinterIcon, PlusIcon,
    DocumentTextIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    partner: Object,
    bills: Object,
    alert: String
});

const formatCurrency = (val) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(val);
const formatDate = (val) => new Date(val).toLocaleDateString();

const printReport = (patientId) => {
    window.open(route('lab.review', patientId), '_blank');
};

// Fix #15: Use Inertia router for logout
const logout = () => {
    router.post('/logout');
};

// Fix #10: Safe percentage calculation
const creditUsedPercent = () => {
    if (!props.partner.credit_limit || props.partner.credit_limit <= 0) return 0;
    return ((props.partner.current_due / props.partner.credit_limit) * 100).toFixed(1);
};
</script>

<template>
    <Head title="Lab Portal" />

    <div class="min-h-screen bg-gray-50 font-sans">
        <!-- Top Bar -->
        <div class="bg-white shadow-sm border-b px-6 py-4 flex justify-between items-center sticky top-0 z-10">
            <div class="flex items-center gap-3">
                <div class="bg-indigo-600 p-2 rounded-lg text-white"><BeakerIcon class="w-6 h-6"/></div>
                <div>
                    <h1 class="text-xl font-black text-gray-900 tracking-tight">{{ partner.name }}</h1>
                    <p class="text-xs text-gray-500 font-bold uppercase">Partner Portal</p>
                </div>
            </div>
            <div class="flex items-center gap-4">
                 <Link :href="route('lab-partner.createOrder')" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg font-bold text-sm shadow-sm transition flex items-center">
                    <PlusIcon class="w-4 h-4 mr-2"/> New Request
                </Link>
                <div class="h-6 w-px bg-gray-200"></div>
                <!-- Fix #15: Proper Inertia logout -->
                <button @click="logout" class="text-sm text-red-600 hover:text-red-800 flex items-center font-bold">
                    <ArrowRightOnRectangleIcon class="w-5 h-5 mr-1"/> Logout
                </button>
            </div>
        </div>

        <div class="max-w-7xl mx-auto p-6 space-y-6">
            <!-- Alert Banner -->
            <div v-if="alert" class="bg-red-50 border-l-4 border-red-500 p-4 flex items-center text-red-700 shadow-sm rounded-r-lg">
                <ExclamationTriangleIcon class="w-6 h-6 mr-3"/>
                <span class="font-bold">{{ alert }}</span>
            </div>

            <!-- Stats -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200 relative overflow-hidden">
                    <div class="absolute top-0 right-0 p-4 opacity-10"><BanknotesIcon class="w-16 h-16"/></div>
                    <div class="text-xs text-gray-500 uppercase font-bold tracking-wider">Current Due</div>
                    <div class="text-3xl font-black text-gray-900 mt-1">{{ formatCurrency(partner.current_due) }}</div>
                </div>
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200 relative overflow-hidden">
                    <div class="text-xs text-gray-500 uppercase font-bold tracking-wider">Credit Limit</div>
                    <div class="text-3xl font-black text-gray-400 mt-1">{{ formatCurrency(partner.credit_limit) }}</div>
                    <!-- Fix #10: Safe division -->
                    <div class="text-xs mt-2 font-bold" :class="partner.current_due > partner.credit_limit ? 'text-red-600' : 'text-green-600'">
                        {{ creditUsedPercent() }}% Used
                    </div>
                </div>
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200 relative overflow-hidden">
                    <div class="text-xs text-gray-500 uppercase font-bold tracking-wider">Discount Level</div>
                    <div class="text-3xl font-black text-indigo-600 mt-1">{{ partner.discount_percentage }}%</div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 bg-gray-50 flex justify-between items-center">
                    <h3 class="font-bold text-gray-800">Recent Requests & Reports</h3>
                </div>
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50/50 text-gray-500 uppercase text-xs">
                        <tr>
                            <th class="px-6 py-3 font-bold">Date</th>
                            <th class="px-6 py-3 font-bold">Patient</th>
                            <th class="px-6 py-3 font-bold">Test(s)</th>
                            <th class="px-6 py-3 text-right font-bold">Cost</th>
                            <th class="px-6 py-3 text-center font-bold">Status</th>
                            <th class="px-6 py-3 text-right font-bold">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="bill in bills.data" :key="bill.id" class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4 text-gray-500">{{ formatDate(bill.created_at) }}</td>
                            <td class="px-6 py-4">
                                <div class="font-bold text-gray-900">{{ bill.patient?.first_name }} {{ bill.patient?.last_name }}</div>
                                <div class="text-xs text-gray-400 font-mono">{{ bill.patient?.uhid }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <div v-for="item in bill.items" :key="item.id" class="text-xs text-gray-600 mb-1">
                                    • {{ item.service?.name }}
                                </div>
                            </td>
                            <td class="px-6 py-4 text-right font-mono font-medium text-gray-700">{{ formatCurrency(bill.balance_due) }}</td>
                            <td class="px-6 py-4 text-center">
                                <!-- Status Badge -->
                                <span v-if="bill.is_ready" class="bg-green-100 text-green-700 px-2 py-1 rounded text-xs font-bold">Ready</span>
                                <span v-else class="bg-yellow-100 text-yellow-800 px-2 py-1 rounded text-xs font-bold">Processing</span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <button v-if="bill.is_ready" @click="printReport(bill.patient_id)"
                                        class="text-indigo-600 hover:text-indigo-800 font-bold text-xs flex items-center justify-end bg-indigo-50 px-3 py-1.5 rounded hover:bg-indigo-100 transition">
                                    <PrinterIcon class="w-4 h-4 mr-1"/> Download Report
                                </button>
                                <span v-else class="text-gray-400 text-xs italic">Waiting Results...</span>
                            </td>
                        </tr>
                        <tr v-if="bills.data.length === 0">
                            <td colspan="6" class="px-6 py-12 text-center text-gray-400 italic">
                                <DocumentTextIcon class="w-12 h-12 mx-auto mb-2 opacity-20"/>
                                No requests found.
                            </td>
                        </tr>
                    </tbody>
                </table>

                 <!-- Pagination -->
                 <div class="p-4 border-t border-gray-100 flex justify-center" v-if="bills.links.length > 3">
                    <div class="flex gap-1">
                         <Link v-for="(link, i) in bills.links" :key="i" :href="link.url" v-html="link.label"
                               class="px-3 py-1 rounded border text-xs"
                               :class="link.active ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-gray-600 hover:bg-gray-50'"
                               :disabled="!link.url" />
                    </div>
                 </div>
            </div>
        </div>
    </div>
</template>
