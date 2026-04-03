<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref, onMounted } from 'vue';
import Chart from 'chart.js/auto';
import { ArrowUpTrayIcon, ChartBarIcon } from '@heroicons/vue/24/solid';

const props = defineProps({
    department:   { type: String, default: '' },
    departments:  { type: Array, default: () => [] },
    stats:        { type: Object, default: () => ({}) },
    top_services: { type: Array, default: () => [] },
    daily_trend:  { type: Array, default: () => [] },
    filters:      { type: Object, default: () => ({}) },
});

const period = ref(props.filters.period ?? 'month');
const activeDept = ref(props.department);

const trendChart = ref(null);

const navigate = (dept = activeDept.value, p = period.value) => {
    router.get(route('analytics.department'), { department: dept, period: p }, { preserveScroll: true });
};

const periods = [
    { key: 'today', label: 'Today' }, { key: 'week', label: '7 Days' },
    { key: 'month', label: 'Month' }, { key: 'quarter', label: 'Quarter' },
];

onMounted(() => {
    if (trendChart.value && props.daily_trend.length) {
        new Chart(trendChart.value, {
            type: 'bar',
            data: {
                labels: props.daily_trend.map(d => d.day),
                datasets: [
                    { label: 'Orders/Tests', data: props.daily_trend.map(d => d.count), backgroundColor: '#6366f1', borderRadius: 6, yAxisID: 'y' },
                    { label: 'Revenue (SAR)', data: props.daily_trend.map(d => d.total), backgroundColor: '#10b981', borderRadius: 6, type: 'line', yAxisID: 'y1', tension: 0.4 },
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                scales: {
                    y:  { beginAtZero: true, position: 'left', title: { display: true, text: 'Orders' } },
                    y1: { beginAtZero: true, position: 'right', title: { display: true, text: 'Revenue (SAR)' }, grid: { drawOnChartArea: false } },
                }
            }
        });
    }
});
</script>

<template>
    <Head :title="`${department} Report`" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <a :href="route('analytics.index')" class="text-slate-400 hover:text-slate-600 text-sm font-medium">Analytics</a>
                    <span class="text-slate-300">/</span>
                    <h2 class="font-bold text-lg text-gray-800">{{ department }} Report</h2>
                </div>
                <a :href="route('analytics.export') + `?period=${period}`" class="flex items-center gap-2 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl transition">
                    <ArrowUpTrayIcon class="w-4 h-4" /> Export
                </a>
            </div>
        </template>

        <div class="py-6 max-w-[98%] mx-auto space-y-6">

            <!-- Period + Dept Filters -->
            <div class="flex flex-wrap items-center gap-3">
                <!-- Dept Tabs -->
                <div class="flex flex-wrap gap-2">
                    <button v-for="dept in departments" :key="dept"
                        @click="navigate(dept)"
                        :class="['px-4 py-1.5 rounded-full text-sm font-bold transition',
                            activeDept === dept ? 'bg-indigo-600 text-white' : 'bg-white text-slate-600 border border-slate-200 hover:border-indigo-300']">
                        {{ dept }}
                    </button>
                </div>
                <div class="h-6 w-px bg-slate-200 hidden md:block"></div>
                <!-- Period Tabs -->
                <div class="flex gap-2">
                    <button v-for="p in periods" :key="p.key" @click="navigate(activeDept, p.key)"
                        :class="['px-3 py-1.5 rounded-full text-xs font-bold transition',
                            period === p.key ? 'bg-slate-800 text-white' : 'bg-white text-slate-500 border border-slate-200 hover:border-slate-400']">
                        {{ p.label }}
                    </button>
                </div>
            </div>

            <!-- KPI Summary -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-indigo-50 rounded-2xl p-5">
                    <p class="text-xs font-bold text-indigo-500 uppercase mb-1">Total Revenue</p>
                    <p class="text-2xl font-black text-indigo-700">SAR {{ Number(stats.revenue ?? 0).toLocaleString(undefined, { minimumFractionDigits: 2 }) }}</p>
                </div>
                <div class="bg-emerald-50 rounded-2xl p-5">
                    <p class="text-xs font-bold text-emerald-500 uppercase mb-1">Total Orders</p>
                    <p class="text-2xl font-black text-emerald-700">{{ (stats.order_count ?? 0).toLocaleString() }}</p>
                </div>
                <div class="bg-violet-50 rounded-2xl p-5">
                    <p class="text-xs font-bold text-violet-500 uppercase mb-1">Avg. per Order</p>
                    <p class="text-2xl font-black text-violet-700">
                        SAR {{ stats.order_count > 0 ? (stats.revenue / stats.order_count).toFixed(2) : '0.00' }}
                    </p>
                </div>
                <div class="bg-slate-50 rounded-2xl p-5">
                    <p class="text-xs font-bold text-slate-500 uppercase mb-1">Services Listed</p>
                    <p class="text-2xl font-black text-slate-700">{{ top_services.length }}</p>
                </div>
            </div>

            <!-- Daily Trend Chart -->
            <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-100">
                <h3 class="font-bold text-slate-800 mb-4 flex items-center gap-2">
                    <ChartBarIcon class="w-5 h-5 text-indigo-500"/> Daily Activity Trend
                </h3>
                <div class="h-64">
                    <canvas v-if="daily_trend.length" ref="trendChart"></canvas>
                    <p v-else class="text-center text-slate-400 py-16">No activity data for this period.</p>
                </div>
            </div>

            <!-- Top Services Table -->
            <div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100">
                    <h3 class="font-bold text-slate-800">🏆 Top Services — {{ department }}</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
                            <tr>
                                <th class="px-6 py-3 text-left">#</th>
                                <th class="px-6 py-3 text-left">Service Name</th>
                                <th class="px-6 py-3 text-right">Volume</th>
                                <th class="px-6 py-3 text-right">Revenue (SAR)</th>
                                <th class="px-6 py-3 text-right">Avg/Order</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(svc, i) in top_services" :key="svc.name" class="border-t border-slate-50 hover:bg-slate-50">
                                <td class="px-6 py-3 text-slate-400 font-mono">{{ i + 1 }}</td>
                                <td class="px-6 py-3 font-semibold text-slate-800">{{ svc.name }}</td>
                                <td class="px-6 py-3 text-right text-slate-600">{{ svc.count }}</td>
                                <td class="px-6 py-3 text-right font-bold text-emerald-700">{{ Number(svc.total).toLocaleString(undefined, {minimumFractionDigits: 2}) }}</td>
                                <td class="px-6 py-3 text-right text-slate-500">{{ svc.count > 0 ? (svc.total / svc.count).toFixed(2) : '—' }}</td>
                            </tr>
                            <tr v-if="!top_services.length">
                                <td colspan="5" class="px-6 py-10 text-center text-slate-400">No services recorded for this period.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
