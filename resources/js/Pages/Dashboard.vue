<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    UsersIcon,
    CalendarDaysIcon,
    BeakerIcon,
    ShoppingBagIcon,
    ArrowTrendingUpIcon,
    ClockIcon,
    BuildingOfficeIcon,
    ExclamationTriangleIcon,
    ExclamationCircleIcon,
    FilmIcon
} from '@heroicons/vue/24/solid';

import { onMounted, ref } from 'vue';
import Chart from 'chart.js/auto';
import BedOccupancyWidget from '@/Components/BedOccupancyWidget.vue';
import LabStatusWidget from '@/Components/LabStatusWidget.vue';
import AuditTrailWidget from '@/Components/AuditTrailWidget.vue';

const props = defineProps({
    stats: Object,
    upcomingAppointmentsList: {
        type: Array,
        default: () => []
    },
    bedPrediction: {
        type: Object,
        default: null
    },
    recentAuditLogs: {
        type: Array,
        default: () => []
    }
});

const trendChart = ref(null);

onMounted(() => {
    if (props.stats?.visits_trend) {
        const labels = Object.keys(props.stats.visits_trend);
        const values = Object.values(props.stats.visits_trend);

        new Chart(trendChart.value, {
            type: 'line',
            data: {
                labels: labels.length ? labels : ['No Data'],
                datasets: [{
                    label: 'Patients Visited',
                    data: values,
                    borderColor: 'rgb(79, 70, 229)',
                    backgroundColor: 'rgba(79, 70, 229, 0.1)',
                    tension: 0.3,
                    fill: true,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1, color: '#9ca3af' }, grid: { borderDash: [2, 2] } },
                    x: { ticks: { color: '#9ca3af' }, grid: { display: false } }
                }
            }
        });
    }
});

const formatDate = (dateString) => {
    if (!dateString) return '';
    return new Date(dateString).toLocaleDateString(undefined, {
        weekday: 'short', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit'
    });
};
const filterPeriod = (e) => {
    const period = e.target.value;
    if (period === 'custom') {
        router.get(route('dashboard'), { period: 'custom', start_date: props.stats?.start_date, end_date: props.stats?.end_date }, { preserveScroll: true });
    } else {
        router.get(route('dashboard'), { period: period }, { preserveScroll: true });
    }
};

const updateStartDate = (e) => {
    router.get(route('dashboard'), { period: 'custom', start_date: e.target.value, end_date: props.stats?.end_date }, { preserveScroll: true });
};

const updateEndDate = (e) => {
    router.get(route('dashboard'), { period: 'custom', start_date: props.stats?.start_date, end_date: e.target.value }, { preserveScroll: true });
};
</script>

<template>
    <Head :title="$t('Dashboard')" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-bold text-lg text-gray-800 leading-tight">{{ $t('Dashboard Overview') }}</h2>
        </template>

        <div class="py-6 max-w-[98%] mx-auto relative">

            <!-- 📅 Modern Filter Bar -->
            <div class="bg-white/80 backdrop-blur-md rounded-2xl p-4 shadow-sm border border-gray-100 flex flex-col md:flex-row justify-between items-center gap-4 mb-6 sticky top-1 z-10">
                <div class="flex items-center gap-3">
                    <div class="p-2.5 bg-indigo-50 text-indigo-600 rounded-xl">
                        <CalendarDaysIcon class="w-5 h-5" />
                    </div>
                    <div>
                        <h4 class="font-black text-gray-900 text-sm tracking-tight">{{ $t('Analytics Window') }}</h4>
                        <p class="text-[11px] text-gray-500 font-semibold">{{ $t('Toggle summary date ranges') }}</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 w-full md:w-auto justify-end">
                    <div class="flex items-center gap-2 bg-gray-50/50 border border-gray-100 rounded-xl px-3 py-2 focus-within:ring-2 focus-within:ring-indigo-200 transition-all">
                        <select :value="stats?.current_period || 'today'" @change="filterPeriod" class="border-0 bg-transparent text-xs font-bold text-gray-700 py-0 focus:ring-0 cursor-pointer pr-8">
                            <option value="today">Today</option>
                            <option value="yesterday">Yesterday</option>
                            <option value="week">Last 7 Days</option>
                            <option value="month">This Month</option>
                            <option value="custom">Custom Range</option>
                        </select>
                    </div>

                    <div v-if="stats?.current_period === 'custom'" class="flex items-center gap-2 animate-fadeIn">
                        <input type="date" :value="stats?.start_date" @change="updateStartDate" class="rounded-xl border-gray-100 text-xs focus:ring-indigo-400 py-2 font-bold text-gray-600">
                        <span class="text-gray-400 font-bold">-</span>
                        <input type="date" :value="stats?.end_date" @change="updateEndDate" class="rounded-xl border-gray-100 text-xs focus:ring-indigo-400 py-2 font-bold text-gray-600">
                    </div>
                </div>
            </div>

            <!-- ⚠️ Inventory Alerts (For Admin/Pharmacy Roles) -->
            <div v-if="(['admin', 'pharmacy', 'super_admin'].includes($page.props.auth.user.role)) && (stats?.low_stock_count > 0 || stats?.expiring_soon_count > 0)" class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <!-- Low Stock Alert -->
                <div v-if="stats?.low_stock_count > 0" class="bg-amber-50 border border-amber-200 rounded-2xl p-5 flex items-center gap-4 shadow-sm">
                    <div class="p-3 bg-amber-100 text-amber-600 rounded-xl">
                        <ExclamationTriangleIcon class="h-6 w-6"/>
                    </div>
                    <div>
                        <h4 class="font-bold text-amber-900 text-sm">Low Stock Alert</h4>
                        <p class="text-xs text-amber-700 mt-1">{{ stats.low_stock_count }} items are hitting reorder critical levels.</p>
                    </div>
                </div>

                <!-- Expiring Soon Alert -->
                <div v-if="stats?.expiring_soon_count > 0" class="bg-red-50 border border-red-200 rounded-2xl p-5 flex items-center gap-4 shadow-sm">
                    <div class="p-3 bg-red-100 text-red-600 rounded-xl">
                        <ExclamationCircleIcon class="h-6 w-6"/>
                    </div>
                    <div>
                        <h4 class="font-bold text-red-900 text-sm">Medication Expiry Warning</h4>
                        <p class="text-xs text-red-700 mt-1">{{ stats.expiring_soon_count }} items expiring within the next 30 days.</p>
                    </div>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8 group">

                <!-- Total Patients (Admin/Clerk only) -->
                <div v-if="['admin', 'super_admin', 'clerk', 'reception'].includes($page.props.auth.user.role.toLowerCase()) && stats?.total_patients !== undefined" class="bg-white rounded-2xl p-4 md:p-6 shadow-sm border border-gray-100 relative overflow-hidden group hover:shadow-md transition">
                    <div class="absolute right-0 top-0 p-4 opacity-10 transform group-hover:scale-110 transition duration-500">
                        <UsersIcon class="w-24 h-24 text-blue-600"/>
                    </div>
                    <div class="flex items-center gap-4 mb-2">
                        <div class="p-3 bg-blue-50 text-blue-600 rounded-xl">
                            <UsersIcon class="w-6 h-6"/>
                        </div>
                        <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">{{ $t('Patients') }}</span>
                    </div>
                    <div class="text-3xl font-black text-gray-900">{{ stats?.total_patients || 0 }}</div>
                    <div class="text-xs text-green-600 font-bold mt-1 flex items-center">
                        <ArrowTrendingUpIcon class="w-3 h-3 mr-1"/> {{ $t('Active Records') }}
                    </div>
                </div>

                <!-- Appointments (Doctor/Admin/Reception) -->
                <div v-if="['admin', 'super_admin', 'doctor', 'clinician', 'reception'].includes($page.props.auth.user.role.toLowerCase()) && stats?.upcoming_appointments !== undefined" class="bg-white rounded-2xl p-4 md:p-6 shadow-sm border border-gray-100 relative overflow-hidden group hover:shadow-md transition">
                    <div class="absolute right-0 top-0 p-4 opacity-10 transform group-hover:scale-110 transition duration-500">
                        <CalendarDaysIcon class="w-24 h-24 text-purple-600"/>
                    </div>
                    <div class="flex items-center gap-4 mb-2">
                        <div class="p-3 bg-purple-50 text-purple-600 rounded-xl">
                            <CalendarDaysIcon class="w-6 h-6"/>
                        </div>
                        <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">{{ $t('Appointments') }}</span>
                    </div>
                    <div class="text-3xl font-black text-gray-900">{{ stats?.upcoming_appointments || 0 }}</div>
                    <div class="text-xs text-purple-600 font-bold mt-1">{{ $t('Upcoming') }}</div>
                </div>

                <!-- Lab Orders (Lab/Doctor/Admin) -->
                <!-- Lab Orders (Lab/Doctor/Admin) -->
                <div v-if="['admin', 'super_admin', 'doctor', 'clinician', 'lab', 'lab technician', 'laboratory'].includes($page.props.auth.user.role.toLowerCase()) && stats?.pending_lab_orders !== undefined" class="bg-white rounded-2xl p-4 md:p-6 shadow-sm border border-gray-100 relative overflow-hidden group hover:shadow-md transition">
                    <div class="absolute right-0 top-0 p-4 opacity-10 transform group-hover:scale-110 transition duration-500">
                        <BeakerIcon class="w-24 h-24 text-indigo-600"/>
                    </div>
                    <div class="flex items-center gap-4 mb-2">
                        <div class="p-3 bg-indigo-50 text-indigo-600 rounded-xl">
                            <BeakerIcon class="w-6 h-6"/>
                        </div>
                        <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">{{ $t('Lab Pending') }}</span>
                    </div>
                    <div class="text-3xl font-black text-gray-900">{{ stats?.pending_lab_orders || 0 }}</div>
                    <div class="text-xs text-indigo-600 font-bold mt-1">{{ $t('Tests Queue') }}</div>
                </div>

                <!-- Collected Samples / Pending Testing -->
                <div v-if="['admin', 'super_admin', 'lab', 'lab technician', 'laboratory'].includes($page.props.auth.user.role.toLowerCase()) && stats?.collected_samples !== undefined" class="bg-white rounded-2xl p-4 md:p-6 shadow-sm border border-gray-100 relative overflow-hidden group hover:shadow-md transition">
                    <div class="absolute right-0 top-0 p-4 opacity-10 transform group-hover:scale-110 transition duration-500">
                        <BeakerIcon class="w-24 h-24 text-blue-600"/>
                    </div>
                    <div class="flex items-center gap-4 mb-2">
                        <div class="p-3 bg-blue-50 text-blue-600 rounded-xl">
                            <BeakerIcon class="w-6 h-6"/>
                        </div>
                        <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">{{ $t('Samples Collected') }}</span>
                    </div>
                    <div class="text-3xl font-black text-gray-900">{{ stats?.collected_samples || 0 }}</div>
                    <div class="text-xs text-blue-600 font-bold mt-1">{{ $t('Testing Phase') }}</div>
                </div>

                <!-- Pending Verification -->
                <div v-if="['admin', 'super_admin', 'lab', 'lab technician', 'laboratory'].includes($page.props.auth.user.role.toLowerCase()) && stats?.pending_verification !== undefined" class="bg-white rounded-2xl p-4 md:p-6 shadow-sm border border-gray-100 relative overflow-hidden group hover:shadow-md transition">
                    <div class="absolute right-0 top-0 p-4 opacity-10 transform group-hover:scale-110 transition duration-500">
                        <BeakerIcon class="w-24 h-24 text-orange-600"/>
                    </div>
                    <div class="flex items-center gap-4 mb-2">
                        <div class="p-3 bg-orange-50 text-orange-600 rounded-xl">
                            <BeakerIcon class="w-6 h-6"/>
                        </div>
                        <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">{{ $t('Result Ready') }}</span>
                    </div>
                    <div class="text-3xl font-black text-gray-900">{{ stats?.pending_verification || 0 }}</div>
                    <div class="text-xs text-orange-600 font-bold mt-1">{{ $t('Awaiting Sign-off') }}</div>
                </div>

                <!-- Completed Tests -->
                <div v-if="['admin', 'super_admin', 'lab', 'lab technician', 'laboratory'].includes($page.props.auth.user.role.toLowerCase()) && stats?.completed_tests !== undefined" class="bg-white rounded-2xl p-4 md:p-6 shadow-sm border border-gray-100 relative overflow-hidden group hover:shadow-md transition">
                    <div class="absolute right-0 top-0 p-4 opacity-10 transform group-hover:scale-110 transition duration-500">
                        <BeakerIcon class="w-24 h-24 text-green-600"/>
                    </div>
                    <div class="flex items-center gap-4 mb-2">
                        <div class="p-3 bg-green-50 text-green-600 rounded-xl">
                            <BeakerIcon class="w-6 h-6"/>
                        </div>
                        <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">{{ $t('Completed') }}</span>
                    </div>
                    <div class="text-3xl font-black text-gray-900">{{ stats?.completed_tests || 0 }}</div>
                    <div class="text-xs text-green-600 font-bold mt-1">{{ $t('Verified & Ready') }}</div>
                </div>

                <!-- Pharmacy Orders (Pharmacy/Doctor/Admin) -->
                <div v-if="['admin', 'super_admin', 'doctor', 'clinician', 'pharmacy'].includes($page.props.auth.user.role.toLowerCase()) && stats?.pending_pharmacy_orders !== undefined" class="bg-white rounded-2xl p-4 md:p-6 shadow-sm border border-gray-100 relative overflow-hidden group hover:shadow-md transition">
                    <div class="absolute right-0 top-0 p-4 opacity-10 transform group-hover:scale-110 transition duration-500">
                        <ShoppingBagIcon class="w-24 h-24 text-emerald-600"/>
                    </div>
                    <div class="flex items-center gap-4 mb-2">
                        <div class="p-3 bg-emerald-50 text-emerald-600 rounded-xl">
                            <ShoppingBagIcon class="w-6 h-6"/>
                        </div>
                        <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">{{ $t('Pharmacy') }}</span>
                    </div>
                    <div class="text-3xl font-black text-gray-900">{{ stats?.pending_pharmacy_orders || 0 }}</div>
                    <div class="text-xs text-emerald-600 font-bold mt-1">{{ $t('Orders Queue') }}</div>
                </div>

                <!-- Radiology (Radiology/Admin) -->
                <div v-if="['admin', 'super_admin', 'radiology'].includes($page.props.auth.user.role.toLowerCase()) && stats?.pending_radio_orders !== undefined" class="bg-white rounded-2xl p-4 md:p-6 shadow-sm border border-gray-100 relative overflow-hidden group hover:shadow-md transition">
                    <div class="absolute right-0 top-0 p-4 opacity-10 transform group-hover:scale-110 transition duration-500">
                        <FilmIcon class="w-24 h-24 text-rose-600"/>
                    </div>
                    <div class="flex items-center gap-4 mb-2">
                        <div class="p-3 bg-rose-50 text-rose-600 rounded-xl">
                            <FilmIcon class="w-6 h-6"/>
                        </div>
                        <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">Radiology Pending</span>
                    </div>
                    <div class="text-3xl font-black text-gray-900">{{ stats?.pending_radio_orders || 0 }}</div>
                    <div class="text-xs text-rose-600 font-bold mt-1">Scheduled Tests</div>
                </div>

                <!-- Active Patients (Nurse/Admin) -->
                <div v-if="['admin', 'super_admin', 'nurse'].includes($page.props.auth.user.role.toLowerCase()) && stats?.active_patients !== undefined" class="bg-white rounded-2xl p-4 md:p-6 shadow-sm border border-gray-100 relative overflow-hidden group hover:shadow-md transition">
                    <div class="absolute right-0 top-0 p-4 opacity-10 transform group-hover:scale-110 transition duration-500">
                        <UsersIcon class="w-24 h-24 text-teal-600"/>
                    </div>
                    <div class="flex items-center gap-4 mb-2">
                        <div class="p-3 bg-teal-50 text-teal-600 rounded-xl">
                            <UsersIcon class="w-6 h-6"/>
                        </div>
                        <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">Active Patients</span>
                    </div>
                    <div class="text-3xl font-black text-gray-900">{{ stats?.active_patients || 0 }}</div>
                    <div class="text-xs text-teal-600 font-bold mt-1">Inpatient</div>
                </div>

                <!-- Emergency Active (Nurse/Admin) -->
                <div v-if="['admin', 'super_admin', 'nurse'].includes($page.props.auth.user.role.toLowerCase()) && stats?.emergency_active !== undefined" class="bg-white rounded-2xl p-4 md:p-6 shadow-sm border border-gray-100 relative overflow-hidden group hover:shadow-md transition">
                    <div class="absolute right-0 top-0 p-4 opacity-10 transform group-hover:scale-110 transition duration-500">
                        <ExclamationTriangleIcon class="w-24 h-24 text-orange-600"/>
                    </div>
                    <div class="flex items-center gap-4 mb-2">
                        <div class="p-3 bg-orange-50 text-orange-600 rounded-xl">
                            <ExclamationTriangleIcon class="w-6 h-6"/>
                        </div>
                        <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">Emergency Active</span>
                    </div>
                    <div class="text-3xl font-black text-gray-900">{{ stats?.emergency_active || 0 }}</div>
                    <div class="text-xs text-orange-600 font-bold mt-1">ER Ward</div>
                </div>

                <!-- Wards Occupancy Grid (Nurse Full Width Layout) -->
                <div v-if="$page.props.auth.user.role.toLowerCase() === 'nurse' && stats?.wards_occupancy" class="col-span-1 md:col-span-2 lg:col-span-4 bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
                    <div class="flex items-center gap-2 mb-4">
                        <div class="p-2 bg-indigo-50 text-indigo-600 rounded-lg">
                            <BuildingOfficeIcon class="h-5 w-5"/>
                        </div>
                        <h3 class="font-bold text-gray-800 text-base">Wards Distribution</h3>
                    </div>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div v-for="w in stats?.wards_occupancy" :key="w.ward_name" class="bg-slate-50 border border-slate-100 p-4 rounded-xl hover:shadow-sm transition">
                            <div class="text-xs font-bold text-gray-400 uppercase tracking-wider">{{ w.ward_name }}</div>
                            <div class="text-2xl font-black text-gray-900 mt-1">{{ w.occupied_beds }} / {{ w.total_beds }}</div>
                            <div class="text-xs text-indigo-600 font-bold mt-1">Beds Occupied</div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- 💎 Premium Welcome Header -->
            <!-- 💎 Premium Welcome Header -->
            <div class="relative overflow-hidden bg-white/40 backdrop-blur-3xl rounded-[2.5rem] p-6 text-center md:text-left md:p-10 border border-white/50 shadow-2xl shadow-indigo-100/20 mb-4 mt-1 group">
                <!-- Background Decorative Gradients -->
                <div class="absolute -top-24 -right-24 w-96 h-96 bg-indigo-400/10 blur-[120px] rounded-full group-hover:bg-indigo-400/20 transition-all duration-1000"></div>
                <div class="absolute -bottom-24 -left-24 w-96 h-96 bg-violet-400/10 blur-[120px] rounded-full group-hover:bg-violet-400/20 transition-all duration-1000"></div>

                <div class="relative z-10 flex flex-col md:flex-row items-center justify-between gap-8">
                    <div class="space-y-4 text-center md:text-left max-w-xl">
                        <div class="inline-flex items-center gap-2 px-4 py-1.5 bg-indigo-50 text-indigo-600 rounded-full text-xs font-black uppercase tracking-widest animate-pulse-slow">
                            <span class="relative flex h-2 w-2">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-indigo-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2 w-2 bg-indigo-500"></span>
                            </span>
                            {{ $page.props.auth.user.role }} {{ $t('Command Center') }}
                        </div>
                        <h1 class="text-4xl md:text-5xl font-black text-slate-900 tracking-tight leading-[1.1]">
                            {{ $t('Good') }} {{ new Date().getHours() < 12 ? $t('Morning') : $t('Afternoon') }}, <br class="hidden md:block"/>
                            <span class="text-transparent bg-clip-text bg-gradient-to-r from-indigo-600 via-violet-600 to-indigo-600 bg-size-200 animate-gradient-x underline decoration-indigo-200 underline-offset-8 max-md:text-wrap md:text-nowrap">
                                {{ $page.props.auth.user.name }}
                            </span>
                        </h1>
                        <p class="text-lg text-slate-500 font-medium leading-relaxed italic">
                            "{{ $t('Excellence is not an act, but a habit.') }}" — {{ $t('Monitor hospital operations in real-time.') }}
                        </p>
                    </div>

                    <!-- Quick Action Summary -->
                    <div class="grid grid-cols-2 gap-4 w-full md:w-auto">
                        <div class="p-5 bg-white/60 backdrop-blur-md rounded-3xl border border-white/80 shadow-sm text-center min-w-[140px] hover:scale-105 transition-transform duration-300">
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">{{ $t('Active Status') }}</p>
                            <p class="text-2xl font-black text-emerald-500">{{ stats?.total_patients || stats?.active_patients || 0 }}</p>
                            <p class="text-[10px] font-bold text-slate-500">{{ $t('Patients') }}</p>
                        </div>
                        <div class="p-5 bg-white/60 backdrop-blur-md rounded-3xl border border-white/80 shadow-sm text-center min-w-[140px] hover:scale-105 transition-transform duration-300">
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">{{ $t('Daily Task') }}</p>
                            <p class="text-2xl font-black text-indigo-500">{{ stats?.upcoming_appointments || stats?.pending_lab_orders || 0 }}</p>
                            <p class="text-[10px] font-bold text-slate-500">{{ $t('Actions') }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 🏥 Bed Occupancy Forecast (High Priority for Admin/Nurse) -->
            <div v-if="bedPrediction" class="mb-4">
                <BedOccupancyWidget :prediction="bedPrediction" />
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 mb-4 items-start">
                <!-- 🧪 Lab Pipeline (Unified Width) -->
                <div v-if="['admin', 'super_admin', 'lab', 'laboratory'].includes($page.props.auth.user.role.toLowerCase())" 
                     class="lg:col-span-12 xl:col-span-6">
                    <LabStatusWidget :stats="stats" />
                </div>

                <!-- 🕵️ Audit Trail (Unified Width) -->
                <div v-if="['admin', 'super_admin'].includes($page.props.auth.user.role.toLowerCase())"
                     class="lg:col-span-12 xl:col-span-6">
                    <AuditTrailWidget :logs="recentAuditLogs" />
                </div>
            </div>

                <!-- Upcoming Appointments for Doctors -->
                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6 flex flex-col h-full lg:col-span-1" v-if="['doctor', 'clinician'].includes($page.props.auth.user.role)">
                    <h3 class="font-bold text-gray-800 text-lg mb-4 flex items-center">
                        <CalendarDaysIcon class="w-5 h-5 mr-2 text-indigo-500"/>
                        Upcoming Appointments
                    </h3>

                    <div v-if="upcomingAppointmentsList.length > 0" class="flex-1 overflow-y-auto space-y-3 pr-2">
                        <Link :href="route('consultation.create', apt.id)" v-for="apt in upcomingAppointmentsList" :key="apt.id" class="block bg-gray-50 hover:bg-indigo-50 border border-gray-100 p-3 rounded-xl transition cursor-pointer">
                            <div class="flex justify-between items-start mb-2">
                                <div class="font-bold text-sm text-gray-900">{{ apt.patient?.user?.name || 'Unknown Patient' }}</div>
                                <span class="px-2 py-0.5 bg-blue-100 text-blue-800 text-[10px] rounded font-bold uppercase">{{ apt.status }}</span>
                            </div>
                            <div class="text-xs text-gray-500 flex items-center mb-1">
                                <ClockIcon class="w-3.5 h-3.5 mr-1" /> {{ formatDate(apt.appointment_time) }}
                            </div>
                            <div class="text-xs text-gray-500 flex items-center">
                                <BuildingOfficeIcon class="w-3.5 h-3.5 mr-1" /> {{ apt.clinic?.name || 'General Clinic' }}
                            </div>
                        </Link>
                    </div>
                    <div v-else class="flex-1 flex flex-col items-center justify-center text-gray-400 py-10">
                        <CalendarDaysIcon class="w-12 h-12 mb-2 opacity-20"/>
                        <p class="text-sm">No upcoming appointments.</p>
                    </div>
                    <div class="mt-4 pt-4 border-t border-gray-100">
                        <Link :href="route('appointments.index')" class="text-sm font-bold text-indigo-600 hover:text-indigo-800 text-center block w-full">View Calendar &rarr;</Link>
                    </div>
                </div>

            <!-- Doctor Trends Chart -->
            <div v-if="stats?.visits_trend" class="bg-white rounded-3xl p-6 shadow-sm border border-gray-100 mt-6 overflow-hidden">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="font-bold text-gray-800 text-lg flex items-center">
                        <ArrowTrendingUpIcon class="w-5 h-5 mr-2 text-indigo-500"/>
                        Patient Visits Trends (Last 30 Days)
                    </h3>
                    <span class="text-xs text-slate-400 font-medium">Daily visits overview</span>
                </div>
                <div class="h-64 relative">
                    <canvas ref="trendChart" class="w-full h-full"></canvas>
                </div>
            </div>

        </div>
    </AuthenticatedLayout>
</template>
