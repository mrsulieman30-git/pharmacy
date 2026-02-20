<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import { Head, useForm, router, Link } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import axios from 'axios';
import { TabGroup, TabList, Tab, TabPanels, TabPanel } from '@headlessui/vue';
import {
    BanknotesIcon, CalendarDaysIcon, UserIcon,
    CurrencyDollarIcon, ArrowPathIcon, PrinterIcon,
    ExclamationTriangleIcon, CheckCircleIcon,
    BriefcaseIcon, UserGroupIcon
} from '@heroicons/vue/24/solid';

// FIX: Added default values to prevent "undefined" errors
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

const form = useForm({
    user_id: '',
    period_start: '',
    period_end: '',
    base_salary: 0,
    commission_amount: 0,
    shifts_worked: 0,
    shift_pay: 0,
    bonus: 0,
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
            salaryWarning.value = "Monthly salary already paid for this period.";
        } else {
            form.base_salary = parseFloat(data.base_salary || 0);
        }

        form.commission_amount = parseFloat(data.commission_amount || 0);

        const shiftRate = parseFloat(data.shift_rate || 0);
        form.shift_pay = form.shifts_worked * shiftRate;

        form.revenue_generated = parseFloat(data.total_revenue || 0);

        if (selectedEmployee.value) {
            selectedEmployee.value.shift_rate = shiftRate;
        }

        updateNetTotal();
    } catch (e) {
        console.error(e);
    } finally {
        isLoadingCalc.value = false;
    }
};

const updateNetTotal = () => {
    if (selectedEmployee.value?.shift_rate) {
        form.shift_pay = form.shifts_worked * selectedEmployee.value.shift_rate;
    }
    form.net_total = (parseFloat(form.base_salary) + parseFloat(form.commission_amount) + parseFloat(form.shift_pay) + parseFloat(form.bonus)) - parseFloat(form.deductions);
};

watch(() => [form.shifts_worked, form.bonus, form.deductions], updateNetTotal);

const selectUser = (user) => {
    form.reset();
    form.period_start = firstDay;
    form.period_end = lastDay;
    form.user_id = user.id;
    selectedEmployee.value = user;
    showGenerateModal.value = true;
    calculatePay();
};

const submitPayroll = () => {
    form.post(route('payroll.store'), {
        onSuccess: () => showGenerateModal.value = false
    });
};

const formatCurrency = (val) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(val);
</script>

<template>
    <Head title="Payroll Management" />
    <AuthenticatedLayout>
        <div class="py-8 max-w-[98%] mx-auto">

            <!-- Header -->
            <div class="flex flex-col md:flex-row justify-between items-center mb-8 bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
                <div class="flex items-center gap-4">
                    <div class="p-3 bg-green-50 rounded-xl text-green-600">
                        <BanknotesIcon class="w-8 h-8"/>
                    </div>
                    <div>
                        <h2 class="text-2xl font-black text-gray-900">Payroll Center</h2>
                        <p class="text-gray-500">Manage staff compensation.</p>
                    </div>
                </div>
                <div class="flex items-center gap-4 mt-4 md:mt-0">
                    <div class="text-right hidden md:block px-4 py-2 bg-gray-50 rounded-lg border border-gray-200">
                        <div class="text-xs text-gray-500 uppercase font-bold">Available Funds</div>
                        <div class="text-xl font-black" :class="hospitalBalance > 0 ? 'text-green-700' : 'text-red-600'">
                            {{ formatCurrency(hospitalBalance) }}
                        </div>
                    </div>
                    <Link :href="route('payroll.report')" class="bg-white border border-gray-300 text-gray-700 px-4 py-2.5 rounded-xl font-bold hover:bg-gray-50 transition flex items-center">
                        <PrinterIcon class="w-5 h-5 mr-2"/> Reports
                    </Link>
                </div>
            </div>

            <!-- TABS -->
            <TabGroup>
                <TabList class="flex space-x-1 rounded-xl bg-blue-900/5 p-1 mb-6 max-w-md">
                    <Tab as="template" v-slot="{ selected }">
                        <button :class="['w-full rounded-lg py-2.5 text-sm font-bold leading-5 transition', selected ? 'bg-white text-blue-700 shadow' : 'text-blue-600 hover:bg-white/[0.12] hover:text-blue-800']">
                            <BriefcaseIcon class="w-4 h-4 inline mr-2"/> Monthly Salaries
                        </button>
                    </Tab>
                    <Tab as="template" v-slot="{ selected }">
                        <button :class="['w-full rounded-lg py-2.5 text-sm font-bold leading-5 transition', selected ? 'bg-white text-purple-700 shadow' : 'text-purple-600 hover:bg-white/[0.12] hover:text-purple-800']">
                            <UserGroupIcon class="w-4 h-4 inline mr-2"/> Contractors & Part-Time
                        </button>
                    </Tab>
                </TabList>

                <TabPanels>
                    <!-- TAB 1: FULL TIME (SALARIES) -->
                    <TabPanel>
                        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                            <div class="p-6 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center">
                                <h3 class="font-bold text-gray-800">Full-Time Employees</h3>
                                <!-- SAFE ACCESS FIX -->
                                <span class="text-xs bg-blue-100 text-blue-700 px-2 py-1 rounded-full font-bold">{{ fullTimeEmployees?.length || 0 }} Staff</span>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 p-6">
                                <div v-for="emp in fullTimeEmployees" :key="emp.id" class="p-4 border rounded-xl hover:shadow-md transition cursor-pointer group relative bg-white" @click="selectUser(emp)">
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <div class="font-bold text-gray-900">{{ emp.name }}</div>
                                            <div class="text-xs text-gray-500">{{ emp.role }}</div>
                                        </div>
                                        <div class="h-8 w-8 bg-blue-50 text-blue-600 rounded-full flex items-center justify-center group-hover:bg-blue-600 group-hover:text-white transition">
                                            <CurrencyDollarIcon class="w-5 h-5"/>
                                        </div>
                                    </div>
                                    <div class="mt-3 text-sm font-mono text-gray-600">Base: {{ formatCurrency(emp.fixed_salary) }}</div>
                                </div>
                                <div v-if="fullTimeEmployees.length === 0" class="col-span-3 text-center py-8 text-gray-400 italic">
                                    No full-time employees found.
                                </div>
                            </div>
                        </div>
                    </TabPanel>

                    <!-- TAB 2: CONTRACTORS (COMMISSION/SHIFT) -->
                    <TabPanel>
                        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                            <div class="p-6 border-b border-gray-100 bg-purple-50/50 flex justify-between items-center">
                                <h3 class="font-bold text-gray-800">Contractors & Consultants</h3>
                                <!-- SAFE ACCESS FIX -->
                                <span class="text-xs bg-purple-100 text-purple-700 px-2 py-1 rounded-full font-bold">{{ contractors?.length || 0 }} Staff</span>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 p-6">
                                <div v-for="emp in contractors" :key="emp.id" class="p-4 border rounded-xl hover:shadow-md transition cursor-pointer group bg-white" @click="selectUser(emp)">
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <div class="font-bold text-gray-900">{{ emp.name }}</div>
                                            <div class="text-xs text-gray-500">{{ emp.compensation_type }}</div>
                                        </div>
                                        <div class="h-8 w-8 bg-purple-50 text-purple-600 rounded-full flex items-center justify-center group-hover:bg-purple-600 group-hover:text-white transition">
                                            <CurrencyDollarIcon class="w-5 h-5"/>
                                        </div>
                                    </div>
                                    <div class="mt-3 flex gap-2 text-xs">
                                        <span v-if="emp.commission_percentage > 0" class="bg-green-50 text-green-700 px-2 py-1 rounded font-bold">{{ emp.commission_percentage }}% Comm.</span>
                                        <span v-if="emp.shift_rate > 0" class="bg-yellow-50 text-yellow-700 px-2 py-1 rounded font-bold">${{ emp.shift_rate }}/Shift</span>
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

            <!-- Recent History -->
            <div class="mt-8">
                <h3 class="text-lg font-bold text-gray-800 mb-4">Payment History</h3>
                <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                    <table class="w-full text-sm text-left">
                        <thead class="text-xs text-gray-500 uppercase bg-gray-50 border-b">
                            <tr>
                                <th class="px-6 py-3">Employee</th>
                                <th class="px-6 py-3">Period</th>
                                <th class="px-6 py-3 text-right">Base</th>
                                <th class="px-6 py-3 text-right">Comm.</th>
                                <th class="px-6 py-3 text-right">Net Total</th>
                                <th class="px-6 py-3 text-center">Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="pay in recentPayrolls.data" :key="pay.id" class="hover:bg-gray-50">
                                <td class="px-6 py-4 font-bold text-gray-900">{{ pay.user.name }}</td>
                                <td class="px-6 py-4 text-gray-500">{{ new Date(pay.period_start).toLocaleDateString() }} - {{ new Date(pay.period_end).toLocaleDateString() }}</td>
                                <td class="px-6 py-4 text-right font-mono text-gray-600">{{ formatCurrency(pay.base_salary) }}</td>
                                <td class="px-6 py-4 text-right font-mono text-green-600">{{ formatCurrency(pay.commission_amount) }}</td>
                                <td class="px-6 py-4 text-right font-black text-gray-900">{{ formatCurrency(pay.net_total) }}</td>
                                <td class="px-6 py-4 text-center text-gray-500">{{ new Date(pay.created_at).toLocaleDateString() }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        <!-- PROCESS PAYMENT MODAL -->
        <Modal :show="showGenerateModal" @close="showGenerateModal = false" maxWidth="2xl">
            <div class="p-8">
                <div class="flex justify-between items-start mb-6">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-900">Process Payment</h2>
                        <p class="text-sm text-gray-500" v-if="selectedEmployee">For: {{ selectedEmployee.name }} ({{ selectedEmployee.compensation_type }})</p>
                    </div>
                    <div class="text-right">
                        <p class="text-xs font-bold text-gray-400 uppercase">Hospital Balance</p>
                        <p class="text-lg font-mono font-bold" :class="hospitalBalance > 0 ? 'text-green-600' : 'text-red-600'">{{ formatCurrency(hospitalBalance) }}</p>
                    </div>
                </div>

                <form @submit.prevent="submitPayroll" class="space-y-6">
                    <div class="grid grid-cols-2 gap-4 p-4 bg-gray-50 rounded-xl border border-gray-200">
                        <div>
                            <label class="block text-xs font-bold text-gray-500 mb-1">Start Date</label>
                            <input type="date" v-model="form.period_start" class="w-full rounded-lg border-gray-300 text-sm" @change="calculatePay">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 mb-1">End Date</label>
                            <input type="date" v-model="form.period_end" class="w-full rounded-lg border-gray-300 text-sm" @change="calculatePay">
                        </div>
                    </div>

                    <div v-if="salaryWarning" class="bg-yellow-50 border-l-4 border-yellow-400 p-3 text-sm text-yellow-700">
                        <span class="font-bold">Notice:</span> {{ salaryWarning }}
                    </div>

                    <div v-if="form.net_total > hospitalBalance" class="bg-red-50 border-l-4 border-red-500 p-3 text-sm text-red-700 flex items-center animate-pulse">
                        <ExclamationTriangleIcon class="w-5 h-5 mr-2"/>
                        <span>Insufficient Funds. Cannot process this payment.</span>
                    </div>

                    <div class="grid grid-cols-2 gap-6">
                        <div>
                            <label class="text-xs font-bold text-gray-500 uppercase">Base Salary</label>
                            <input type="number" v-model="form.base_salary" class="w-full rounded-lg border-gray-300 text-sm font-bold" :readonly="selectedEmployee?.compensation_type === 'Commission'">
                        </div>
                        <div>
                            <label class="text-xs font-bold text-green-600 uppercase flex justify-between">
                                Commission <span>(Generated: {{ formatCurrency(form.revenue_generated) }})</span>
                            </label>
                            <input type="number" v-model="form.commission_amount" class="w-full rounded-lg border-green-200 bg-green-50 text-sm font-bold text-green-700">
                        </div>
                        <div class="col-span-2 grid grid-cols-2 gap-4 p-3 border rounded-lg border-gray-200">
                            <div>
                                <label class="text-xs font-bold text-gray-500 uppercase">Shifts Worked</label>
                                <input type="number" v-model="form.shifts_worked" class="w-full rounded-lg border-gray-300 text-sm" placeholder="0">
                            </div>
                            <div>
                                <label class="text-xs font-bold text-gray-500 uppercase">Shift Pay (Rate: {{ formatCurrency(selectedEmployee?.shift_rate || 0) }})</label>
                                <input type="number" v-model="form.shift_pay" class="w-full rounded-lg border-gray-300 text-sm bg-gray-50" readonly>
                            </div>
                        </div>
                        <div>
                            <label class="text-xs font-bold text-blue-500 uppercase">Bonus (+)</label>
                            <input type="number" v-model="form.bonus" class="w-full rounded-lg border-blue-200 bg-blue-50 text-sm">
                        </div>
                        <div>
                            <label class="text-xs font-bold text-red-500 uppercase">Deductions (-)</label>
                            <input type="number" v-model="form.deductions" class="w-full rounded-lg border-red-200 bg-red-50 text-sm">
                        </div>
                    </div>

                    <div class="pt-4 border-t border-gray-200 flex justify-between items-center">
                        <div class="text-right w-full">
                            <span class="block text-xs text-gray-500 uppercase font-bold">Net Payable</span>
                            <span class="text-3xl font-black text-gray-900">{{ formatCurrency(form.net_total) }}</span>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3">
                        <button type="button" @click="showGenerateModal = false" class="px-6 py-3 bg-gray-100 text-gray-700 font-bold rounded-xl hover:bg-gray-200 transition">Cancel</button>
                        <button type="submit" :disabled="form.processing || form.net_total <= 0 || form.net_total > hospitalBalance"
                                class="bg-green-600 text-white px-8 py-3 rounded-xl font-bold hover:bg-green-700 shadow-lg disabled:opacity-50 disabled:cursor-not-allowed transition flex items-center">
                            <CheckCircleIcon class="w-5 h-5 mr-2"/> Confirm Payment
                        </button>
                    </div>
                </form>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
