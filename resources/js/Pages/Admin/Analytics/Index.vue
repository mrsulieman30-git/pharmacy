<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref, onMounted, computed } from 'vue';
import Chart from 'chart.js/auto';
import {
    UsersIcon, CurrencyDollarIcon, BuildingOfficeIcon,
    ClockIcon, ArrowPathIcon, BeakerIcon, ArrowDownTrayIcon,
    ChartBarIcon, CalendarDaysIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    kpis:    { type: Object, default: () => ({}) },
    charts:  { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) },
});

// ─── Chart Refs ───────────────────────────────────────────────────────────────
const revenueChart  = ref(null);
const deptChart     = ref(null);
const servicesChart = ref(null);
const diagnosisChart= ref(null);

// ─── Filters ─────────────────────────────────────────────────────────────────
const period = ref(props.filters.period ?? 'month');

const setFilter = (p) => {
    period.value = p;
    router.get(route('analytics.index'), { period: p }, { preserveScroll: true, preserveState: true });
};

// ─── KPI Cards ───────────────────────────────────────────────────────────────
const kpiCards = computed(() => [
    {
        label: 'Total Patients',
        value: props.kpis.total_patients?.toLocaleString() ?? 0,
        icon: UsersIcon, color: 'indigo', sub: 'All time'
    },
    {
        label: 'Revenue (Period)',
        value: 'SAR ' + Number(props.kpis.revenue ?? 0).toLocaleString(undefined, { minimumFractionDigits: 2 }),
        icon: CurrencyDollarIcon, color: 'emerald', sub: 'Paid bills'
    },
    {
        label: 'Bed Occupancy',
        value: (props.kpis.bed_occupancy ?? 0) + '%',
        icon: BuildingOfficeIcon,
        color: props.kpis.bed_occupancy >= 85 ? 'red' : props.kpis.bed_occupancy >= 70 ? 'amber' : 'emerald',
        sub: 'Current'
    },
    {
        label: 'Avg Length of Stay',
        value: (props.kpis.avg_los ?? 0) + ' days',
        icon: ClockIcon, color: 'violet', sub: 'Discharged patients'
    },
    {
        label: 'Readmission Rate',
        value: (props.kpis.readmission_rate ?? 0) + '%',
        icon: ArrowPathIcon,
        color: props.kpis.readmission_rate >= 30 ? 'red' : props.kpis.readmission_rate >= 15 ? 'amber' : 'emerald',
        sub: 'Patients re-admitted'
    },
    {
        label: 'Lab TAT',
        value: props.kpis.lab_tat_hours != null ? props.kpis.lab_tat_hours + ' hrs' : 'N/A',
        icon: BeakerIcon, color: 'sky', sub: 'Avg order-to-result'
    },
]);

const colorMap = {
    indigo: { bg: 'bg-indigo-50', icon: 'bg-indigo-100 text-indigo-600', val: 'text-indigo-700' },
    emerald: { bg: 'bg-emerald-50', icon: 'bg-emerald-100 text-emerald-600', val: 'text-emerald-700' },
    red: { bg: 'bg-red-50', icon: 'bg-red-100 text-red-600', val: 'text-red-700' },
    amber: { bg: 'bg-amber-50', icon: 'bg-amber-100 text-amber-600', val: 'text-amber-700' },
    violet: { bg: 'bg-violet-50', icon: 'bg-violet-100 text-violet-600', val: 'text-violet-700' },
    sky: { bg: 'bg-sky-50', icon: 'bg-sky-100 text-sky-600', val: 'text-sky-700' },
};

// ─── Charts ──────────────────────────────────────────────────────────────────
onMounted(() => {
    // 1. Revenue vs Expenses trend (line)
    if (revenueChart.value && props.charts.revenue_trend) {
        const trend = props.charts.revenue_trend;
        const labels = Object.keys(trend);
        const revenue = labels.map(l => trend[l].revenue);
        const expenses = labels.map(l => trend[l].expenses);
        new Chart(revenueChart.value, {
            type: 'line',
            data: {
                labels,
                datasets: [
                    { label: 'Revenue', data: revenue, borderColor: '#10b981', backgroundColor: 'rgba(16,185,129,0.1)', tension: 0.4, fill: true },
                    { label: 'Expenses', data: expenses, borderColor: '#f59e0b', backgroundColor: 'rgba(245,158,11,0.08)', tension: 0.4, fill: true },
                ]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'top' } }, scales: { y: { beginAtZero: true } } }
        });
    }

    // 2. Revenue by Department (doughnut)
    if (deptChart.value && props.charts.dept_revenue) {
        const dept = props.charts.dept_revenue;
        const COLORS = ['#6366f1','#10b981','#f59e0b','#ef4444','#8b5cf6','#06b6d4','#f97316','#84cc16','#ec4899','#14b8a6'];
        new Chart(deptChart.value, {
            type: 'doughnut',
            data: {
                labels: Object.keys(dept),
                datasets: [{ data: Object.values(dept), backgroundColor: COLORS, borderWidth: 2 }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'right' } } }
        });
    }

    // 3. Top Services (horizontal bar)
    if (servicesChart.value && props.charts.top_services) {
        const sv = props.charts.top_services;
        new Chart(servicesChart.value, {
            type: 'bar',
            data: {
                labels: Object.keys(sv),
                datasets: [{ label: 'Revenue (SAR)', data: Object.values(sv), backgroundColor: '#6366f1', borderRadius: 6 }]
            },
            options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
        });
    }

    // 4. Top Diagnoses (horizontal bar)
    if (diagnosisChart.value && props.charts.top_diagnoses) {
        const dx = props.charts.top_diagnoses;
        new Chart(diagnosisChart.value, {
            type: 'bar',
            data: {
                labels: Object.keys(dx),
                datasets: [{ label: 'Cases', data: Object.values(dx), backgroundColor: '#8b5cf6', borderRadius: 6 }]
            },
            options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
        });
    }
});

const periods = [
    { key: 'today', label: 'Today' },
    { key: 'week', label: '7 Days' },
    { key: 'month', label: 'This Month' },
    { key: 'last_month', label: 'Last Month' },
    { key: 'quarter', label: 'Quarter' },
    { key: 'year', label: 'Year' },
];
</script>

<template>
    <Head title="Analytics Dashboard" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-lg text-gray-800">📊 Analytics Dashboard</h2>
                <a :href="route('analytics.export') + '?period=' + period" class="flex items-center gap-2 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl transition shadow">
                    <ArrowDownTrayIcon class="w-4 h-4" /> Export CSV
                </a>
            </div>
        </template>

        <div class="py-6 max-w-[98%] mx-auto space-y-8">

            <!-- Period Filter -->
            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-sm font-semibold text-slate-500 mr-2 flex items-center gap-1.5"><CalendarDaysIcon class="w-4 h-4"/> Period:</span>
                <button v-for="p in periods" :key="p.key" @click="setFilter(p.key)"
                    :class="['px-4 py-1.5 rounded-full text-sm font-bold transition', period === p.key ? 'bg-indigo-600 text-white shadow' : 'bg-white border border-slate-200 text-slate-600 hover:border-indigo-300']">
                    {{ p.label }}
                </button>

                <!-- Sub-navigation -->
                <div class="ml-auto flex items-center gap-2">
                    <a :href="route('analytics.department')" class="px-3 py-1.5 text-xs font-bold text-slate-500 hover:text-indigo-700 border border-slate-200 rounded-xl hover:border-indigo-300 transition">Departments →</a>
                    <a :href="route('analytics.insurance')" class="px-3 py-1.5 text-xs font-bold text-slate-500 hover:text-indigo-700 border border-slate-200 rounded-xl hover:border-indigo-300 transition">Insurance →</a>
                    <a :href="route('analytics.staff')" class="px-3 py-1.5 text-xs font-bold text-slate-500 hover:text-indigo-700 border border-slate-200 rounded-xl hover:border-indigo-300 transition">Staff →</a>
                </div>
            </div>

            <!-- KPI Cards -->
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
                <div v-for="card in kpiCards" :key="card.label"
                    :class="['rounded-2xl p-4 border border-transparent transition hover:shadow-md', colorMap[card.color].bg]">
                    <div class="flex items-center gap-2 mb-3">
                        <div :class="['w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0', colorMap[card.color].icon]">
                            <component :is="card.icon" class="w-5 h-5" />
                        </div>
                        <span class="text-xs font-bold text-slate-500 uppercase leading-tight">{{ card.label }}</span>
                    </div>
                    <p :class="['text-2xl font-black leading-tight', colorMap[card.color].val]">{{ card.value }}</p>
                    <p class="text-xs text-slate-400 mt-1">{{ card.sub }}</p>
                </div>
            </div>

            <!-- Charts Row 1 -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Revenue vs Expenses Trend -->
                <div class="lg:col-span-2 bg-white rounded-3xl p-6 shadow-sm border border-slate-100">
                    <h3 class="font-bold text-slate-800 mb-4 flex items-center gap-2">
                        <ChartBarIcon class="w-5 h-5 text-emerald-500"/> Revenue vs Expenses (6 Months)
                    </h3>
                    <div class="h-64"><canvas ref="revenueChart"></canvas></div>
                </div>

                <!-- Dept Revenue Doughnut -->
                <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-100">
                    <h3 class="font-bold text-slate-800 mb-4">Revenue by Department</h3>
                    <div class="h-64"><canvas ref="deptChart"></canvas></div>
                </div>
            </div>

            <!-- Charts Row 2 -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Top Services -->
                <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-100">
                    <h3 class="font-bold text-slate-800 mb-4">🏆 Top Earning Services</h3>
                    <div class="h-72">
                        <canvas ref="servicesChart"></canvas>
                        <p v-if="!Object.keys(charts.top_services ?? {}).length" class="text-center text-slate-400 text-sm mt-10">No data for this period</p>
                    </div>
                </div>

                <!-- Top Diagnoses -->
                <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-100">
                    <h3 class="font-bold text-slate-800 mb-4">🩺 Top Clinical Diagnoses</h3>
                    <div class="h-72">
                        <canvas ref="diagnosisChart"></canvas>
                        <p v-if="!Object.keys(charts.top_diagnoses ?? {}).length" class="text-center text-slate-400 text-sm mt-10">No clinical notes recorded yet</p>
                    </div>
                </div>
            </div>

            <!-- Admissions + Emergency Trend Table -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-100">
                    <h3 class="font-bold text-slate-800 mb-4">📅 Recent Admissions (Last 30 Days)</h3>
                    <div class="space-y-1 max-h-64 overflow-y-auto">
                        <template v-if="Object.keys(charts.admissions_trend ?? {}).length">
                            <div v-for="(count, day) in charts.admissions_trend" :key="day" class="flex items-center justify-between px-3 py-2 rounded-xl hover:bg-slate-50">
                                <span class="text-sm text-slate-600">{{ day }}</span>
                                <span class="font-bold text-indigo-600 text-sm">{{ count }} admitted</span>
                            </div>
                        </template>
                        <p v-else class="text-center text-slate-400 text-sm py-8">No admissions data</p>
                    </div>
                </div>

                <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-100">
                    <h3 class="font-bold text-slate-800 mb-4">🚑 Emergency Visits (Last 30 Days)</h3>
                    <div class="space-y-1 max-h-64 overflow-y-auto">
                        <template v-if="Object.keys(charts.emergency_trend ?? {}).length">
                            <div v-for="(count, day) in charts.emergency_trend" :key="day" class="flex items-center justify-between px-3 py-2 rounded-xl hover:bg-slate-50">
                                <span class="text-sm text-slate-600">{{ day }}</span>
                                <span class="font-bold text-red-500 text-sm">{{ count }} visits</span>
                            </div>
                        </template>
                        <p v-else class="text-center text-slate-400 text-sm py-8">No emergency data</p>
                    </div>
                </div>
            </div>

        </div>
    </AuthenticatedLayout>
</template>
