<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { CalendarDaysIcon, ArrowDownTrayIcon, BeakerIcon } from '@heroicons/vue/24/solid';
import { ref, watch, onMounted } from 'vue';
import Chart from 'chart.js/auto';

const props = defineProps({
    tests: Array,
    results: Object,
    summary: Object,
    timeline: Array,
    filters: Object
});

const timelineCanvas = ref(null);
const citiesCanvas = ref(null);
let tChart = null;
let cChart = null;

const initCharts = () => {
    if (!timelineCanvas.value || !citiesCanvas.value) return;
    if (tChart) tChart.destroy();
    if (cChart) cChart.destroy();

    const tCtx = timelineCanvas.value.getContext('2d');
    tChart = new Chart(tCtx, {
        type: 'line',
        data: {
            labels: props.timeline.map(t => t.date),
            datasets: [{
                label: 'Avg Result Value',
                data: props.timeline.map(t => t.avg_value),
                borderColor: '#4f46e5',
                backgroundColor: 'rgba(79, 70, 229, 0.1)',
                tension: 0.3,
                fill: true
            }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });

    const cCtx = citiesCanvas.value.getContext('2d');
    const cityLabels = Object.keys(props.summary.cities || {});
    const cityValues = Object.values(props.summary.cities || {});
    
    cChart = new Chart(cCtx, {
        type: 'bar',
        data: {
            labels: cityLabels,
            datasets: [{
                label: 'Patients',
                data: cityValues,
                backgroundColor: '#10b981'
            }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });
};

onMounted(initCharts);
watch(() => props.results, initCharts);

const filterPeriod = (e) => {
    const period = e.target.value;
    router.get(route('lab.reports'), { ...props.filters, period: period }, { preserveScroll: true });
};

const filterTest = (e) => {
    router.get(route('lab.reports'), { ...props.filters, test_id: e.target.value }, { preserveScroll: true });
};

const updateStartDate = (e) => {
    router.get(route('lab.reports'), { ...props.filters, period: 'custom', start_date: e.target.value }, { preserveScroll: true });
};

const updateEndDate = (e) => {
    router.get(route('lab.reports'), { ...props.filters, period: 'custom', end_date: e.target.value }, { preserveScroll: true });
};
</script>

<template>
    <Head :title="$t('Lab Reports')" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-bold text-lg text-gray-800 leading-tight">{{ $t('Laboratory Research Reports') }}</h2>
        </template>

        <div class="py-6 max-w-[98%] mx-auto relative">

            <!-- 📅 Filters Bar -->
            <div class="bg-white/80 backdrop-blur-md rounded-2xl p-4 shadow-sm border border-gray-100 flex flex-col md:flex-row justify-between items-center gap-4 mb-6 sticky top-1 z-10">
                <div class="flex items-center gap-3">
                    <div class="p-2.5 bg-indigo-50 text-indigo-600 rounded-xl">
                        <BeakerIcon class="w-5 h-5" />
                    </div>
                    <div>
                        <h4 class="font-black text-gray-900 text-sm tracking-tight">{{ $t('Filter Criteria') }}</h4>
                        <p class="text-[11px] text-gray-500 font-semibold">{{ $t('Analyze isolated test aggregates') }}</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 w-full md:w-auto justify-end">
                    <!-- Test Select -->
                    <div class="flex items-center gap-2 bg-gray-50/50 border border-gray-100 rounded-xl px-3 py-2">
                        <select :value="filters.test_id" @change="filterTest" class="border-0 bg-transparent text-xs font-bold text-gray-700 py-0 focus:ring-0 cursor-pointer pr-8">
                            <option value="">-- ALL TESTS --</option>
                            <option v-for="t in tests" :key="t.id" :value="t.id">{{ t.name }}</option>
                        </select>
                    </div>

                    <!-- Period Select -->
                    <div class="flex items-center gap-2 bg-gray-50/50 border border-gray-100 rounded-xl px-3 py-2">
                        <select :value="filters.period || 'today'" @change="filterPeriod" class="border-0 bg-transparent text-xs font-bold text-gray-700 py-0 focus:ring-0 cursor-pointer pr-8">
                            <option value="today">Today</option>
                            <option value="yesterday">Yesterday</option>
                            <option value="week">Last 7 Days</option>
                            <option value="month">This Month</option>
                            <option value="custom">Custom Range</option>
                        </select>
                    </div>

                    <div v-if="filters.period === 'custom'" class="flex items-center gap-2 animate-fadeIn">
                        <input type="date" :value="filters.start_date" @change="updateStartDate" class="rounded-xl border-gray-100 text-xs focus:ring-indigo-400 py-2 font-bold text-gray-600">
                        <span class="text-gray-400 font-bold">-</span>
                        <input type="date" :value="filters.end_date" @change="updateEndDate" class="rounded-xl border-gray-100 text-xs focus:ring-indigo-400 py-2 font-bold text-gray-600">
                    </div>

                    <a :href="route('lab.reports.export', filters)" class="flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl px-4 py-2 text-xs font-bold shadow-sm transition">
                        <ArrowDownTrayIcon class="w-4 h-4" /> Export CSV
                    </a>
                </div>
            </div>

            <!-- 📊 Summary Stats Grid -->
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-6">
                <!-- Total -->
                <div class="bg-white rounded-2xl p-4 shadow-sm border border-gray-100 flex items-center gap-4">
                    <div class="p-3 bg-indigo-50 text-indigo-600 rounded-xl"><BeakerIcon class="w-5 h-5"/></div>
                    <div><h4 class="text-[10px] font-bold text-gray-400 uppercase">{{ $t('Total Patients') }}</h4><p class="text-xl font-black text-gray-900">{{ summary.total || 0 }}</p></div>
                </div>
                <!-- Male -->
                <div class="bg-white rounded-2xl p-4 shadow-sm border border-gray-100 flex items-center gap-4">
                    <div class="p-3 bg-blue-50 text-blue-600 rounded-xl"><BeakerIcon class="w-5 h-5"/></div>
                    <div><h4 class="text-[10px] font-bold text-gray-400 uppercase">{{ $t('Male') }}</h4><p class="text-xl font-black text-gray-900">{{ summary.male || 0 }}</p></div>
                </div>
                <!-- Female -->
                <div class="bg-white rounded-2xl p-4 shadow-sm border border-gray-100 flex items-center gap-4">
                    <div class="p-3 bg-pink-50 text-pink-600 rounded-xl"><BeakerIcon class="w-5 h-5"/></div>
                    <div><h4 class="text-[10px] font-bold text-gray-400 uppercase">{{ $t('Female') }}</h4><p class="text-xl font-black text-gray-900">{{ summary.female || 0 }}</p></div>
                </div>
                <!-- Children -->
                <div class="bg-white rounded-2xl p-4 shadow-sm border border-gray-100 flex items-center gap-4">
                    <div class="p-3 bg-green-50 text-green-600 rounded-xl"><BeakerIcon class="w-5 h-5"/></div>
                    <div><h4 class="text-[10px] font-bold text-gray-400 uppercase">{{ $t('Children') }}</h4><p class="text-xl font-black text-gray-900">{{ summary.children || 0 }}</p></div>
                </div>
                <!-- Adult & Elderly -->
                <div class="bg-white rounded-2xl p-4 shadow-sm border border-gray-100 flex items-center gap-4">
                    <div class="p-3 bg-amber-50 text-amber-600 rounded-xl"><BeakerIcon class="w-5 h-5"/></div>
                    <div><h4 class="text-[10px] font-bold text-gray-400 uppercase">{{ $t('Adults / Elderly') }}</h4><p class="text-xl font-black text-gray-900">{{ summary.adult }} / {{ summary.elderly }}</p></div>
                </div>
            </div>

            <!-- 📉 Charts Container -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <!-- Timeline -->
                <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100">
                    <h4 class="font-bold text-gray-800 mb-4 text-xs uppercase tracking-wider text-gray-400">{{ $t('Result Trends Timeline') }}</h4>
                    <div class="h-64"><canvas ref="timelineCanvas"></canvas></div>
                </div>
                <!-- Cities -->
                <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100">
                    <h4 class="font-bold text-gray-800 mb-4 text-xs uppercase tracking-wider text-gray-400">{{ $t('Patient Geography Distribution') }}</h4>
                    <div class="h-64"><canvas ref="citiesCanvas"></canvas></div>
                </div>
            </div>

            <!-- Table -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50/50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">ID</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Test Name</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Result</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Gender</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Age</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">City</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Phone</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Date</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100">
                        <tr v-for="res in results.data" :key="res.id" class="hover:bg-gray-50/50 transition">
                            <td class="px-6 py-4 whitespace-nowrap text-xs font-bold text-gray-900">{{ res.id }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-500">{{ res.test?.name || 'N/A' }}</td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 py-1 rounded-md text-xs font-bold" :class="res.flag !== 'Normal' && res.flag !== '' ? 'bg-red-50 text-red-700' : 'bg-green-50 text-green-700'">
                                    {{ res.result_value }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-500 capitalize">{{ res.lab_order?.patient?.gender || 'N/A' }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-500">{{ res.lab_order?.patient?.date_of_birth ? Math.floor((new Date() - new Date(res.lab_order.patient.date_of_birth)) / 31557600000) : 'N/A' }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-500">
                                <template v-if="res.lab_order?.patient?.addresses && Array.isArray(res.lab_order.patient.addresses)">
                                    {{ res.lab_order.patient.addresses[0]?.city || 'N/A' }}
                                </template>
                                <template v-else>{{ res.lab_order?.patient?.addresses?.find(a => a.city)?.city || 'N/A' }}</template>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-500">{{ res.lab_order?.patient?.primary_phone || 'N/A' }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-400">{{ new Date(res.created_at).toLocaleDateString() }}</td>
                        </tr>
                        <tr v-if="results.data?.length === 0">
                            <td colspan="8" class="px-6 py-10 text-center text-gray-400 text-sm">No records matching interval benchmarks.</td>
                        </tr>
                    </tbody>
                </table>
                
                <!-- Simple Pagination -->
                <div class="px-6 py-4 border-t border-gray-100 flex items-center justify-between">
                    <div class="flex gap-1">
                        <Link v-for="link in results.links" :key="link.label" :href="link.url || '#'" v-html="link.label" class="px-3 py-1 border rounded-lg text-xs font-medium transition" :class="link.active ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-gray-700 hover:bg-gray-50'" />
                    </div>
                </div>
            </div>

        </div>
    </AuthenticatedLayout>
</template>
