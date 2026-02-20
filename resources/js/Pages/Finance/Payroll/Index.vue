<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import { Head, useForm, router, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import axios from 'axios';
import { TabGroup, TabList, Tab, TabPanels, TabPanel } from '@headlessui/vue';
import {
    BanknotesIcon, CalendarDaysIcon, UserIcon,
    CurrencyDollarIcon, ArrowPathIcon, PrinterIcon,
    ExclamationTriangleIcon, CheckCircleIcon,
    BriefcaseIcon, UserGroupIcon, ChartBarIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    fullTimeEmployees: { type: Array, default: () => [] },
    contractors: { type: Array, default: () => [] },
    recentPayrolls: { type: Object, default: () => ({ data: [] }) },
    hospitalBalance: { type: Number, default: 0 }
});

const showGenerateModal = ref(false);
const selectedEmployee = ref(null);
const isLoadingCalc = ref(false);
const salaryWarning = ref(null);

// Real-time rates from the backend
const apiRates = ref({
    hourlyRate: 0,
    overtimeRate: 0,
    appointmentRevenue: 0,
    orderRevenue: 0
});

// Using Inertia Form
const form = useForm({
    user_id: '',
    period_start: '',
    period_end: '',
    base_salary: 0,
    commission_amount: 0,
    shifts_worked: 0,
    shift_pay: 0,
    overtime_hours: 0,
    manual_bonus: 0,
    bonus: 0, // This is what is sent to the backend (manual_bonus + OT pay)
    deductions: 0,
    net_total: 0,
    revenue_generated: 0
});

// Set default dates
const now = new Date();
const firstDay = new Date(now.getFullYear(), now.getMonth(), 1).toISOString().split('T')[0];
const lastDay = new Date(now.getFullYear(), now.getMonth() + 1, 0).toISOString().split('T')[0];

form.period_start = firstDay;
form.period_end = lastDay;

// --- Calculation Logic ---
const calculatePay = async () => {
    if (!form.user_id) return;

    isLoadingCalc.value = true;
    salaryWarning.value = null;

    try {
        const response = await axios.get(route('payroll.calculate', form.user_id), {
            params: { start_date: form.period_start, end_date: form.period_end }
        });

        const data = response.data;

        if (data.salary_already_paid) {
            form.base_salary = 0;
            salaryWarning.value = "Monthly base salary already paid for this period.";
        } else {
            form.base_salary = parseFloat(data.base_salary || 0);
        }

        form.commission_amount = parseFloat(data.commission_amount || 0);
        form.revenue_generated = parseFloat(data.total_revenue || 0);

        // Store dynamic API data
        apiRates.value.hourlyRate = parseFloat(data.hourly_rate || 0);
        apiRates.value.overtimeRate = parseFloat(data.overtime_rate || 0);
        apiRates.value.appointmentRevenue = parseFloat(data.appointment_revenue || 0);
        apiRates.value.orderRevenue = parseFloat(data.order_revenue || 0);

        if (selectedEmployee.value) {
            selectedEmployee.value.shift_rate = parseFloat(data.shift_rate || 0);
        }

    } catch (e) {
        console.error(e);
    } finally {
        isLoadingCalc.value = false;
    }
};

// --- Reactive UI Computed Properties ---
const computedShiftPay = computed(() => {
    const rate = selectedEmployee.value?.shift_rate || 0;
    return parseFloat(form.shifts_worked || 0) * rate;
});

const computedOvertimePay = computed(() => {
    return parseFloat(form.overtime_hours || 0) * apiRates.value.overtimeRate;
});

const computedNetTotal = computed(() => {
    const base = parseFloat(form.base_salary || 0);
    const comm = parseFloat(form.commission_amount || 0);
    const shift = computedShiftPay.value;
    const bonus = parseFloat(form.manual_bonus || 0);
    const otPay = computedOvertimePay.value;
    const ded = parseFloat(form.deductions || 0);

    return (base + comm + shift + bonus + otPay) - ded;
});

// Open Modal Action
const selectUser = (user) => {
    form.reset();
    apiRates.value = { hourlyRate: 0, overtimeRate: 0, appointmentRevenue: 0, orderRevenue: 0 };

    form.period_start = firstDay;
    form.period_end = lastDay;
    form.user_id = user.id;
    selectedEmployee.value = user;
    showGenerateModal.value = true;
    calculatePay();
};

const submitPayroll = () => {
    // Sync the computed values to the form object before sending to backend
    form.shift_pay = computedShiftPay.value;
    form.bonus = parseFloat(form.manual_bonus || 0) + computedOvertimePay.value; // Combine OT with manual bonus
    form.net_total = computedNetTotal.value;

    form.post(route('payroll.store'), {
        onSuccess: () => showGenerateModal.value = false
    });
};

const formatCurrency = (val) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(val || 0);
</script>

<template>
    <Head title="Payroll Management" />
    <AuthenticatedLayout>
        <div class="py-8 max-w-[98%] mx-auto">

            <div class="flex flex-col md:flex-row justify-between items-center mb-8 bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
                <div class="flex items-center gap-4">
                    <div class="p-3 bg-green-50 rounded-xl text-green-600">
                        <BanknotesIcon class="w-8 h-8"/>
                    </div>
                    <div>
                        <h2 class="text-2xl font-black text-gray-900">Advanced Payroll Engine</h2>
                        <p class="text-gray-500">Omni-channel commissions & automated shift tracking.</p>
                    </div>
                </div>
                <div class="flex items-center gap-4 mt-4 md:mt-0">
                    <div class="text-right hidden md:block px-4 py-2 bg-gray-50 rounded-lg border border-gray-200">
                        <div class="text-xs text-gray-500 uppercase font-bold">Liquid Funds</div>
                        <div class="text-xl font-black" :class="hospitalBalance > 0 ? 'text-green-700' : 'text-red-600'">
                            {{ formatCurrency(hospitalBalance) }}
                        </div>
                    </div>
                    <Link :href="route('payroll.report')" class="bg-white border border-gray-300 text-gray-700 px-4 py-2.5 rounded-xl font-bold hover:bg-gray-50 transition flex items-center shadow-sm">
                        <ChartBarIcon class="w-5 h-5 mr-2 text-blue-600"/> Revenue Reports
                    </Link>
                </div>
            </div>

            <TabGroup>
                <TabList class="flex space-x-1 rounded-xl bg-slate-900/5 p-1 mb-6 max-w-md">
                    <Tab as="template" v-slot="{ selected }">
                        <button :class="['w-full rounded-lg py-2.5 text-sm font-bold leading-5 transition', selected ? 'bg-white text-blue-700 shadow' : 'text-slate-600 hover:bg-white/[0.12] hover:text-blue-800']">
                            <BriefcaseIcon class="w-4 h-4 inline mr-2"/> Salaried Staff
                        </button>
                    </Tab>
                    <Tab as="template" v-slot="{ selected }">
                        <button :class="['w-full rounded-lg py-2.5 text-sm font-bold leading-5 transition', selected ? 'bg-white text-purple-700 shadow' : 'text-slate-600 hover:bg-white/[0.12] hover:text-purple-800']">
                            <UserGroupIcon class="w-4 h-4 inline mr-2"/> Contractors & Consultants
                        </button>
                    </Tab>
                </TabList>

                <TabPanels>
                    <TabPanel>
                        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                            <div class="p-6 border-b border-gray-100 bg-blue-50/30 flex justify-between items-center">
                                <h3 class="font-bold text-gray-800">Full-Time Employees</h3>
                                <span class="text-xs bg-blue-100 text-blue-700 px-2 py-1 rounded-full font-bold">{{ fullTimeEmployees.length }} Staff</span>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 p-6 bg-slate-50/50">
                                <div v-for="emp in fullTimeEmployees" :key="emp.id" class="p-4 border rounded-xl hover:shadow-lg transition cursor-pointer group bg-white hover:border-blue-300" @click="selectUser(emp)">
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <div class="font-bold text-gray-900">{{ emp.name }}</div>
                                            <div class="text-xs text-blue-600 font-bold uppercase tracking-wider">{{ emp.role }}</div>
                                        </div>
                                        <div class="h-8 w-8 bg-blue-50 text-blue-600 rounded-full flex items-center justify-center group-hover:bg-blue-600 group-hover:text-white transition">
                                            <CurrencyDollarIcon class="w-5 h-5"/>
                                        </div>
                                    </div>
                                    <div class="mt-4 text-sm font-mono text-gray-600 bg-slate-50 p-2 rounded-lg text-center font-bold">
                                        Base: {{ formatCurrency(emp.fixed_salary) }}
                                    </div>
                                </div>
                                <div v-if="fullTimeEmployees.length === 0" class="col-span-3 text-center py-8 text-gray-400 italic">
                                    No full-time employees found.
                                </div>
                            </div>
                        </div>
                    </TabPanel>

                    <TabPanel>
                        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                            <div class="p-6 border-b border-gray-100 bg-purple-50/30 flex justify-between items-center">
                                <h3 class="font-bold text-gray-800">Contractors & Consultants</h3>
                                <span class="text-xs bg-purple-100 text-purple-700 px-2 py-1 rounded-full font-bold">{{ contractors.length }} Staff</span>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 p-6 bg-slate-50/50">
                                <div v-for="emp in contractors" :key="emp.id" class="p-4 border rounded-xl hover:shadow-lg transition cursor-pointer group bg-white hover:border-purple-300" @click="selectUser(emp)">
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <div class="font-bold text-gray-900">{{ emp.name }}</div>
                                            <div class="text-xs text-purple-600 font-bold uppercase tracking-wider">{{ emp.role }}</div>
                                        </div>
                                        <div class="h-8 w-8 bg-purple-50 text-purple-600 rounded-full flex items-center justify-center group-hover:bg-purple-600 group-hover:text-white transition">
                                            <CurrencyDollarIcon class="w-5 h-5"/>
                                        </div>
                                    </div>
                                    <div class="mt-4 flex gap-2 text-xs justify-center">
                                        <span v-if="emp.commission_percentage > 0" class="bg-green-50 text-green-700 px-3 py-1.5 rounded-lg border border-green-100 font-bold">{{ emp.commission_percentage }}% Comm.</span>
                                        <span v-if="emp.shift_rate > 0" class="bg-yellow-50 text-yellow-700 px-3 py-1.5 rounded-lg border border-yellow-100 font-bold">${{ emp.shift_rate }}/Shift</span>
                                    </div>
                                </div>
                                <div v-if="contractors.length === 0" class="col-span-3 text-center py-8 text-gray-400 italic">
                                    No contractors found.
                                </div>
                            </div>
                        </div>
                    </TabPanel>
                </TabPanels>
            </TabGroup>

            <div class="mt-10">
                <h3 class="text-lg font-bold text-gray-800 mb-4">Recent Disbursements</h3>
                <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                    <table class="w-full text-sm text-left">
                        <thead class="text-xs text-gray-500 uppercase bg-gray-50 border-b">
                            <tr>
                                <th class="px-6 py-4 font-bold">Employee</th>
                                <th class="px-6 py-4 font-bold">Period</th>
                                <th class="px-6 py-4 font-bold text-right">Base</th>
                                <th class="px-6 py-4 font-bold text-right">Commission</th>
                                <th class="px-6 py-4 font-bold text-right">Net Paid</th>
                                <th class="px-6 py-4 font-bold text-center">Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="pay in recentPayrolls.data" :key="pay.id" class="hover:bg-slate-50 transition">
                                <td class="px-6 py-4 font-bold text-gray-900">{{ pay.user.name }}</td>
                                <td class="px-6 py-4 text-xs text-gray-500 font-medium">{{ new Date(pay.period_start).toLocaleDateString() }} - {{ new Date(pay.period_end).toLocaleDateString() }}</td>
                                <td class="px-6 py-4 text-right font-mono text-gray-600">{{ formatCurrency(pay.base_salary) }}</td>
                                <td class="px-6 py-4 text-right font-mono text-green-600">{{ formatCurrency(pay.commission_amount) }}</td>
                                <td class="px-6 py-4 text-right font-black text-gray-900">{{ formatCurrency(pay.net_total) }}</td>
                                <td class="px-6 py-4 text-center text-xs text-gray-500 font-medium">{{ new Date(pay.created_at).toLocaleDateString() }}</td>
                            </tr>
                            <tr v-if="recentPayrolls.data.length === 0">
                                <td colspan="6" class="px-6 py-8 text-center text-gray-400">No payment history found.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        <Modal :show="showGenerateModal" @close="showGenerateModal = false" maxWidth="3xl">
            <div class="p-8">
                <div class="flex justify-between items-start mb-6">
                    <div>
                        <h2 class="text-2xl font-black text-gray-900">Process Pay Run</h2>
                        <p class="text-sm text-blue-600 font-bold" v-if="selectedEmployee">{{ selectedEmployee.name }} &bull; {{ selectedEmployee.role }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Hospital Ledger</p>
                        <p class="text-lg font-mono font-black" :class="hospitalBalance > 0 ? 'text-green-600' : 'text-red-600'">{{ formatCurrency(hospitalBalance) }}</p>
                    </div>
                </div>

                <form @submit.prevent="submitPayroll" class="space-y-6">

                    <div class="grid grid-cols-2 gap-4 p-4 bg-slate-50 rounded-xl border border-slate-200">
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1">Period Start</label>
                            <input type="date" v-model="form.period_start" class="w-full rounded-lg border-slate-300 text-sm font-medium focus:ring-blue-500 focus:border-blue-500" @change="calculatePay">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1">Period End</label>
                            <input type="date" v-model="form.period_end" class="w-full rounded-lg border-slate-300 text-sm font-medium focus:ring-blue-500 focus:border-blue-500" @change="calculatePay">
                        </div>
                    </div>

                    <div v-if="form.revenue_generated > 0" class="bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-100 p-4 rounded-xl shadow-sm">
                        <div class="flex justify-between items-center mb-2">
                            <span class="text-xs font-black text-blue-800 uppercase tracking-wider">Omni-Channel Revenue Generated</span>
                            <span class="text-lg font-black text-blue-900">{{ formatCurrency(form.revenue_generated) }}</span>
                        </div>
                        <div class="flex gap-4 text-xs font-medium text-blue-700">
                            <span class="bg-white/60 px-2 py-1 rounded border border-blue-100">Appointments: {{ formatCurrency(apiRates.appointmentRevenue) }}</span>
                            <span class="bg-white/60 px-2 py-1 rounded border border-blue-100">Clinical Orders/IPD: {{ formatCurrency(apiRates.orderRevenue) }}</span>
                        </div>
                    </div>

                    <div v-if="salaryWarning" class="bg-yellow-50 border-l-4 border-yellow-400 p-3 text-sm text-yellow-800 font-medium">
                        <span class="font-black">Notice:</span> {{ salaryWarning }}
                    </div>

                    <div v-if="computedNetTotal > hospitalBalance" class="bg-red-50 border border-red-200 p-3 rounded-lg text-sm text-red-700 flex items-center font-bold">
                        <ExclamationTriangleIcon class="w-5 h-5 mr-2"/>
                        Insufficient Funds in Hospital Ledger.
                    </div>

                    <div class="grid grid-cols-2 gap-6 bg-white">
                        <div>
                            <label class="text-xs font-bold text-slate-500 uppercase tracking-wider">Base Salary</label>
                            <input type="number" v-model="form.base_salary" class="mt-1 w-full rounded-lg border-slate-300 text-sm font-bold bg-slate-50" :readonly="selectedEmployee?.compensation_type === 'Commission'">
                        </div>
                        <div>
                            <label class="text-xs font-bold text-green-600 uppercase tracking-wider flex justify-between">
                                Commission
                                <span v-if="selectedEmployee?.commission_percentage > 0" class="text-green-500 font-normal">({{ selectedEmployee.commission_percentage }}%)</span>
                            </label>
                            <input type="number" v-model="form.commission_amount" class="mt-1 w-full rounded-lg border-green-300 bg-green-50 text-sm font-black text-green-800 focus:ring-green-500 focus:border-green-500">
                        </div>

                        <div class="col-span-2 grid grid-cols-2 md:grid-cols-4 gap-4 p-4 border rounded-xl border-slate-200 bg-slate-50/50">
                            <div>
                                <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Reg. Shifts</label>
                                <input type="number" v-model="form.shifts_worked" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:ring-blue-500 focus:border-blue-500" placeholder="0">
                            </div>
                            <div>
                                <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Shift Pay</label>
                                <div class="mt-1 w-full p-2.5 rounded-lg border border-slate-200 bg-slate-100 text-sm font-mono text-slate-700">
                                    {{ formatCurrency(computedShiftPay) }}
                                </div>
                            </div>
                            <div>
                                <label class="text-[10px] font-bold text-orange-500 uppercase tracking-wider flex justify-between">
                                    OT Hours <span class="text-orange-400">@ {{ formatCurrency(apiRates.overtimeRate) }}</span>
                                </label>
                                <input type="number" v-model="form.overtime_hours" class="mt-1 w-full rounded-lg border-orange-200 focus:ring-orange-500 focus:border-orange-500 text-sm bg-orange-50/30" placeholder="0">
                            </div>
                            <div>
                                <label class="text-[10px] font-bold text-orange-500 uppercase tracking-wider">OT Pay</label>
                                <div class="mt-1 w-full p-2.5 rounded-lg border border-orange-200 bg-orange-50 text-sm font-mono font-bold text-orange-700">
                                    {{ formatCurrency(computedOvertimePay) }}
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="text-xs font-bold text-blue-500 uppercase tracking-wider">Manual Bonus (+)</label>
                            <input type="number" v-model="form.manual_bonus" class="mt-1 w-full rounded-lg border-blue-200 focus:ring-blue-500 focus:border-blue-500 text-sm">
                        </div>
                        <div>
                            <label class="text-xs font-bold text-red-500 uppercase tracking-wider">Deductions (-)</label>
                            <input type="number" v-model="form.deductions" class="mt-1 w-full rounded-lg border-red-200 focus:ring-red-500 focus:border-red-500 text-sm">
                        </div>
                    </div>

                    <div class="pt-6 border-t border-slate-200 flex justify-between items-center bg-slate-50 -mx-8 -mb-8 p-8 rounded-b-xl">
                        <div>
                            <span class="block text-xs text-slate-500 uppercase font-black tracking-widest">Total Net Payable</span>
                            <span class="text-4xl font-black text-slate-900 tracking-tight">{{ formatCurrency(computedNetTotal) }}</span>
                        </div>

                        <div class="flex gap-3">
                            <button type="button" @click="showGenerateModal = false" class="px-5 py-3 text-slate-600 font-bold hover:bg-slate-200 rounded-xl transition">Cancel</button>
                            <button type="submit" :disabled="form.processing || computedNetTotal <= 0 || computedNetTotal > hospitalBalance"
                                    class="bg-green-600 text-white px-8 py-3 rounded-xl font-bold hover:bg-green-700 shadow-md shadow-green-500/30 disabled:opacity-50 disabled:cursor-not-allowed disabled:shadow-none transition flex items-center">
                                <CheckCircleIcon class="w-6 h-6 mr-2"/> Confirm Pay Run
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
