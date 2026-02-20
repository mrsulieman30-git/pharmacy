<script setup>
import { ref, watch, computed } from 'vue';
import axios from 'axios';
import Modal from '@/Components/Modal.vue'; // Ensure Modal is imported
import {
    XMarkIcon,
    DocumentTextIcon,
    ExclamationCircleIcon,
    PrinterIcon,
    FunnelIcon,
    CheckCircleIcon,
    CalendarDaysIcon
} from '@heroicons/vue/24/outline';

const props = defineProps({
    show: Boolean,
    patient: Object,
});

const emit = defineEmits(['close']);

const allInvoices = ref([]);
const selectedInvoices = ref([]);
const filter = ref('all');
const startDate = ref('');
const endDate = ref('');
const loading = ref(false);
const errorMsg = ref(null);

// Fetch Data
const fetchInvoices = async () => {
    if (props.patient && props.patient.id) {
        loading.value = true;
        errorMsg.value = null;
        try {
            const response = await axios.get(route('patients.invoiceHistory', props.patient.id));
            allInvoices.value = response.data;
        } catch (error) {
            console.error('Error fetching invoices:', error);
            errorMsg.value = "Unable to load invoice history.";
            allInvoices.value = []; // Clear on error
        } finally {
            loading.value = false;
        }
    }
};

// Watch for open
watch(() => props.show, (newVal) => {
    if (newVal) {
        fetchInvoices();
        filter.value = 'all';
        startDate.value = '';
        endDate.value = '';
        selectedInvoices.value = [];
    }
});

// Filter Logic
const filteredInvoices = computed(() => {
    const now = new Date();
    const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());

    return allInvoices.value.filter(invoice => {
        const invoiceDate = new Date(invoice.created_at);
        const invoiceDateOnly = new Date(invoiceDate.getFullYear(), invoiceDate.getMonth(), invoiceDate.getDate());

        // Date Range Filter
        if (startDate.value && endDate.value) {
            const start = new Date(startDate.value);
            const end = new Date(endDate.value);
            // Reset time for comparison
            start.setHours(0,0,0,0);
            end.setHours(23,59,59,999);
            return invoiceDate >= start && invoiceDate <= end;
        }

        // Preset Filters
        switch (filter.value) {
            case 'today': return invoiceDateOnly.getTime() === today.getTime();
            case 'last_week':
                const lastWeek = new Date(today);
                lastWeek.setDate(today.getDate() - 7);
                return invoiceDate >= lastWeek;
            case 'this_month':
                const thisMonth = new Date(now.getFullYear(), now.getMonth(), 1);
                return invoiceDate >= thisMonth;
            case 'unpaid':
                return invoice.status === 'Unpaid' || invoice.status === 'Partial';
            case 'all': default: return true;
        }
    });
});

// Actions
const printSelectedInvoices = () => {
    if (selectedInvoices.value.length === 0) {
        alert('Please select at least one invoice to print.');
        return;
    }
    selectedInvoices.value.forEach(id => {
            window.open(route('print.billInvoice', { bill: id }), '_blank');
    });
};

const formatDate = (val) => new Date(val).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
const formatCurrency = (val) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(val);

const toggleSelection = (id) => {
    if (selectedInvoices.value.includes(id)) {
        selectedInvoices.value = selectedInvoices.value.filter(item => item !== id);
    } else {
        selectedInvoices.value.push(id);
    }
};

const close = () => emit('close');
</script>

<template>
    <Modal :show="show" @close="close" maxWidth="4xl">
        <div class="flex flex-col max-h-[90vh]">

            <!-- Header -->
            <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-white sticky top-0 z-10">
                <div>
                    <h3 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                        <DocumentTextIcon class="w-5 h-5 text-indigo-600"/> Invoice History
                    </h3>
                    <p class="text-xs text-gray-500" v-if="patient">
                        {{ patient.first_name }} {{ patient.last_name }} <span class="font-mono bg-gray-200 px-1 rounded ml-1">{{ patient.uhid }}</span>
                    </p>
                </div>
                <button @click="close" class="text-gray-400 hover:text-gray-600 p-1 rounded-full hover:bg-gray-200 transition">
                    <XMarkIcon class="w-6 h-6"/>
                </button>
            </div>

            <!-- Filter Toolbar -->
            <div class="px-6 py-3 border-b border-gray-100 bg-gray-50 flex flex-col md:flex-row gap-3 items-center justify-between">
                <div class="flex items-center gap-3 w-full md:w-auto overflow-x-auto">
                    <div class="flex items-center gap-2 px-3 py-1.5 bg-white rounded-lg border border-gray-200">
                        <FunnelIcon class="w-4 h-4 text-gray-400"/>
                        <select v-model="filter" class="text-sm border-none bg-transparent p-0 focus:ring-0 text-gray-700 font-medium cursor-pointer">
                            <option value="all">All Time</option>
                            <option value="today">Today</option>
                            <option value="last_week">Last 7 Days</option>
                            <option value="this_month">This Month</option>
                            <option value="unpaid">Unpaid / Partial</option>
                        </select>
                    </div>

                    <!-- Date Range -->
                    <div class="flex items-center gap-2">
                        <input type="date" v-model="startDate" class="py-1.5 px-2 text-xs border border-gray-200 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
                        <span class="text-gray-400">-</span>
                        <input type="date" v-model="endDate" class="py-1.5 px-2 text-xs border border-gray-200 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
                    </div>
                </div>

                <button @click="printSelectedInvoices" :disabled="selectedInvoices.length === 0"
                    class="flex items-center gap-2 px-4 py-2 bg-gray-800 text-white text-xs font-bold rounded-lg hover:bg-gray-700 disabled:opacity-50 disabled:cursor-not-allowed transition shadow-sm whitespace-nowrap">
                    <PrinterIcon class="w-4 h-4"/> Print Selected ({{ selectedInvoices.length }})
                </button>
            </div>

            <!-- List -->
            <div class="flex-1 overflow-y-auto p-6 bg-gray-50 min-h-[300px]">
                <div v-if="loading" class="flex flex-col items-center justify-center h-40">
                     <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600 mb-2"></div>
                     <span class="text-sm text-gray-500">Loading records...</span>
                </div>

                <div v-else-if="errorMsg" class="text-center py-10 text-red-500">
                    <ExclamationCircleIcon class="w-10 h-10 mx-auto mb-2"/>
                    {{ errorMsg }}
                </div>

                <div v-else-if="filteredInvoices.length > 0" class="space-y-3">
                    <div v-for="invoice in filteredInvoices" :key="invoice.id"
                         @click="toggleSelection(invoice.id)"
                         class="flex items-center p-4 bg-white rounded-xl border border-gray-200 shadow-sm hover:border-indigo-300 transition cursor-pointer group select-none relative overflow-hidden">

                        <div class="mr-4 flex items-center pl-2">
                            <div class="h-5 w-5 rounded border flex items-center justify-center transition"
                                 :class="selectedInvoices.includes(invoice.id) ? 'bg-indigo-600 border-indigo-600' : 'border-gray-300 bg-white group-hover:border-indigo-400'">
                                <CheckCircleIcon v-if="selectedInvoices.includes(invoice.id)" class="w-4 h-4 text-white"/>
                            </div>
                        </div>

                        <div class="flex-1 grid grid-cols-12 gap-4 items-center">
                            <div class="col-span-3">
                                <div class="font-mono font-bold text-indigo-600 text-sm">#{{ String(invoice.id).padStart(6, '0') }}</div>
                                <div class="text-xs text-gray-400">{{ formatDate(invoice.created_at) }}</div>
                            </div>

                            <div class="col-span-3">
                                <div class="text-xs text-gray-500 uppercase tracking-wide">Amount</div>
                                <div class="font-bold text-gray-900">{{ formatCurrency(invoice.total_amount) }}</div>
                            </div>

                            <div class="col-span-3">
                                <div class="text-xs text-gray-500 uppercase tracking-wide">Balance</div>
                                <div class="font-bold" :class="Number(invoice.balance_due) > 0 ? 'text-red-600' : 'text-green-600'">
                                    {{ formatCurrency(invoice.balance_due) }}
                                </div>
                            </div>

                            <div class="col-span-3 flex justify-end items-center gap-3">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase border"
                                      :class="{
                                          'bg-green-50 text-green-700 border-green-200': invoice.status === 'Paid',
                                          'bg-red-50 text-red-700 border-red-200': invoice.status === 'Unpaid',
                                          'bg-yellow-50 text-yellow-700 border-yellow-200': invoice.status === 'Partial',
                                          'bg-gray-100 text-gray-600 border-gray-200': invoice.status === 'Void'
                                      }">
                                    {{ invoice.status }}
                                </span>
                                <a :href="route('billing.show', invoice.id)" @click.stop target="_blank" class="p-2 text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition">
                                    <DocumentTextIcon class="w-5 h-5"/>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-else class="text-center py-16 text-gray-400 flex flex-col items-center">
                    <ExclamationCircleIcon class="w-16 h-16 mb-4 opacity-20"/>
                    <p class="text-lg font-medium text-gray-500">No invoices found.</p>
                </div>
            </div>

            <div class="bg-white border-t border-gray-100 p-4 flex justify-end">
                <button @click="close" class="px-6 py-2 bg-gray-100 text-gray-700 font-bold text-sm rounded-lg hover:bg-gray-200 transition">Close</button>
            </div>
        </div>
    </Modal>
</template>
