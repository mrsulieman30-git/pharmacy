<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import {
    BanknotesIcon,
    ArrowTrendingUpIcon,
    ArrowTrendingDownIcon,
    CalendarDaysIcon,
    PresentationChartLineIcon,
    ScaleIcon,
    CheckCircleIcon,
    CurrencyDollarIcon,
    ExclamationCircleIcon,
    UserGroupIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    stats: Object,
    charts: Object,
    filters: Object
});

const startDate = ref(props.filters.start);
const endDate = ref(props.filters.end);

const applyFilter = () => {
    router.get(route('finance.index'), { start: startDate.value, end: endDate.value }, { preserveState: true });
};

import { usePage } from '@inertiajs/vue3';
const page = usePage();
const currencySymbol = computed(() => page.props.settings?.currency_symbol || '$');

const formatCurrency = (val) => {
    const formatted = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(val || 0);
    return `${currencySymbol.value}${formatted}`;
};

// Simple CSS-based Bar Chart for Departments
// Safety check: charts.departments might be undefined on first load or error
const maxDeptVal = props.charts?.departments?.length
    ? Math.max(...props.charts.departments.map(d => d.total), 1)
    : 1;
</script>

<template>
    <Head title="Financial Dashboard" />
    <AuthenticatedLayout>
        <div class="py-8 max-w-[98%] mx-auto">

            <!-- Header & Filters -->
            <div class="flex flex-col md:flex-row justify-between items-center mb-8">
                <div>
                    <h2 class="text-3xl font-black text-gray-900">Financial Overview</h2>
                    <p class="text-gray-500">Performance metrics and cash flow analysis.</p>
                </div>
                <div class="flex flex-wrap items-center gap-3 mt-4 md:mt-0">

                    <!-- Payroll Button -->
                    <Link :href="route('payroll.index')" class="bg-white border border-gray-200 text-gray-700 px-4 py-2 rounded-xl font-bold hover:bg-gray-50 transition flex items-center shadow-sm">
                        <UserGroupIcon class="w-5 h-5 mr-2 text-indigo-600"/>
                        Manage Payroll
                    </Link>

                    <div class="flex items-center gap-3 bg-white p-2 rounded-xl shadow-sm border border-gray-200">
                        <CalendarDaysIcon class="w-5 h-5 text-gray-400"/>
                        <input type="date" v-model="startDate" class="border-none text-sm focus:ring-0 bg-transparent text-gray-700">
                        <span class="text-gray-400">-</span>
                        <input type="date" v-model="endDate" class="border-none text-sm focus:ring-0 bg-transparent text-gray-700">
                        <button @click="applyFilter" class="bg-indigo-600 text-white px-4 py-1.5 rounded-lg text-sm font-bold hover:bg-indigo-700 transition">Update</button>
                    </div>
                </div>
            </div>

            <!-- KPI Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-6 mb-8">
                <!-- Total Revenue -->
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 relative overflow-hidden">
                    <div class="absolute right-[-10px] top-[-10px] w-24 h-24 bg-indigo-50 rounded-full opacity-50"></div>
                    <div class="flex items-center gap-4 mb-2">
                        <div class="p-3 bg-indigo-100 rounded-xl text-indigo-600"><BanknotesIcon class="w-6 h-6"/></div>
                        <span class="text-sm font-bold text-gray-500 uppercase">Total Revenue</span>
                    </div>
                    <div class="text-3xl font-black text-gray-900">{{ formatCurrency(stats.revenue) }}</div>
                    <div class="text-xs text-gray-400 mt-1">Gross billings generated</div>
                </div>

                <!-- Collected -->
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 relative overflow-hidden">
                    <div class="absolute right-[-10px] top-[-10px] w-24 h-24 bg-green-50 rounded-full opacity-50"></div>
                    <div class="flex items-center gap-4 mb-2">
                        <div class="p-3 bg-green-100 rounded-xl text-green-600"><CheckCircleIcon class="w-6 h-6"/></div>
                        <span class="text-sm font-bold text-gray-500 uppercase">Collected</span>
                    </div>
                    <div class="text-3xl font-black text-green-600">{{ formatCurrency(stats.collected) }}</div>
                    <div class="text-xs text-gray-400 mt-1">Cash & Card Payments</div>
                </div>

                <!-- Uncollected -->
                <Link :href="route('billing.index')" class="block bg-white p-6 rounded-2xl shadow-sm border border-gray-100 relative overflow-hidden hover:shadow-md transition cursor-pointer group">
                    <div class="absolute right-[-10px] top-[-10px] w-24 h-24 bg-orange-50 rounded-full opacity-50 group-hover:bg-orange-100 transition-colors"></div>
                    <div class="flex items-center gap-4 mb-2">
                        <div class="p-3 bg-orange-100 rounded-xl text-orange-600"><ExclamationCircleIcon class="w-6 h-6"/></div>
                        <span class="text-sm font-bold text-gray-500 uppercase group-hover:text-orange-600 transition-colors">Not Collected</span>
                    </div>
                    <div class="text-3xl font-black text-orange-600">{{ formatCurrency(stats.uncollected || 0) }}</div>
                    <div class="text-xs text-indigo-500 font-bold mt-1 uppercase tracking-wider group-hover:underline">Click to view unpaid bills →</div>
                </Link>

                <!-- Expenses -->
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 relative overflow-hidden">
                    <div class="absolute right-[-10px] top-[-10px] w-24 h-24 bg-red-50 rounded-full opacity-50"></div>
                    <div class="flex items-center gap-4 mb-2">
                        <div class="p-3 bg-red-100 rounded-xl text-red-600"><ArrowTrendingDownIcon class="w-6 h-6"/></div>
                        <span class="text-sm font-bold text-gray-500 uppercase">Expenses</span>
                    </div>
                    <div class="text-3xl font-black text-red-600">{{ formatCurrency(stats.expenses) }}</div>
                    <div class="text-xs text-gray-400 mt-1">Operational costs</div>
                </div>

                <!-- Net Profit -->
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 relative overflow-hidden bg-gradient-to-br from-gray-900 to-gray-800 text-white">
                    <div class="flex items-center gap-4 mb-2">
                        <div class="p-3 bg-white/10 rounded-xl"><ScaleIcon class="w-6 h-6 text-white"/></div>
                        <span class="text-sm font-bold text-gray-300 uppercase">Net Profit</span>
                    </div>
                    <div class="text-3xl font-black">{{ formatCurrency(stats.net_profit) }}</div>
                    <div class="text-xs text-gray-400 mt-1">Revenue - Expenses</div>
                </div>
            </div>

            <!-- Analysis Section -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

                <!-- Department Breakdown -->
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
                    <h3 class="text-lg font-bold text-gray-800 mb-6 flex items-center">
                        <PresentationChartLineIcon class="w-5 h-5 mr-2 text-gray-400"/> Revenue by Department
                    </h3>
                    <div class="space-y-4">
                        <div v-for="dept in charts.departments" :key="dept.department">
                            <div class="flex justify-between text-sm font-medium mb-1">
                                <span>{{ dept.department }}</span>
                                <span>{{ formatCurrency(dept.total) }}</span>
                            </div>
                            <div class="w-full bg-gray-100 rounded-full h-3">
                                <div class="bg-indigo-600 h-3 rounded-full transition-all duration-1000" :style="`width: ${(dept.total / maxDeptVal) * 100}%`"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Insurance Pending -->
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
                    <h3 class="text-lg font-bold text-gray-800 mb-4">Outstanding Claims</h3>
                    <div class="p-6 bg-orange-50 border border-orange-100 rounded-xl text-center mb-6">
                        <div class="text-sm text-orange-600 font-bold uppercase mb-1">Pending Insurance Payments</div>
                        <div class="text-4xl font-black text-orange-700">{{ formatCurrency(stats.insurance_pending) }}</div>
                    </div>
                    <div class="text-sm text-gray-500 mb-6">
                        <p>This represents the total amount billed to insurance providers but not yet reconciled as 'Paid'.</p>
                        <Link :href="route('insurance-providers.index')" class="text-indigo-600 font-bold hover:underline mt-2 block">Manage Providers & Claims →</Link>
                    </div>

                    <div class="border-t pt-6">
                        <h4 class="font-bold text-gray-800 mb-4 flex items-center">
                            <ScaleIcon class="w-4 h-4 mr-2 text-indigo-500"/> Collections by Method
                        </h4>
                        <div class="space-y-3">
                            <div v-for="method in charts.methods" :key="method.method" class="flex justify-between items-center bg-gray-50 p-3 rounded-xl border border-gray-100">
                                <span class="text-sm font-bold text-gray-600">{{ method.method }}</span>
                                <span class="text-sm font-black text-indigo-700">{{ formatCurrency(method.total) }}</span>
                            </div>
                            <div v-if="!charts.methods || charts.methods.length === 0" class="text-center py-4 text-gray-400 text-sm">
                                No collection data for this period.
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
