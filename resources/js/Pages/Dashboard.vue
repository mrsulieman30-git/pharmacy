<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import {
    UsersIcon,
    CalendarDaysIcon,
    BeakerIcon,
    ShoppingBagIcon,
    ArrowTrendingUpIcon,
    ClockIcon,
    BuildingOfficeIcon
} from '@heroicons/vue/24/solid';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    stats: Object,
    upcomingAppointmentsList: {
        type: Array,
        default: () => []
    }
});

const formatDate = (dateString) => {
    if (!dateString) return '';
    return new Date(dateString).toLocaleDateString(undefined, {
        weekday: 'short', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit'
    });
};
</script>

<template>
    <Head :title="$t('Dashboard')" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-bold text-2xl text-gray-800 leading-tight">{{ $t('Dashboard Overview') }}</h2>
        </template>

        <div class="py-6 max-w-[98%] mx-auto">

            <!-- Stats Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">

                <!-- Total Patients -->
                <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 relative overflow-hidden group hover:shadow-md transition">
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

                <!-- Appointments -->
                <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 relative overflow-hidden group hover:shadow-md transition">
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

                <!-- Lab Orders -->
                <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 relative overflow-hidden group hover:shadow-md transition">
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
                    <div class="text-xs text-indigo-600 font-bold mt-1">{{ $t('Tests Processing') }}</div>
                </div>

                <!-- Pharmacy -->
                <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 relative overflow-hidden group hover:shadow-md transition">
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

            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Welcome Section -->
                <div class="bg-gradient-to-br from-gray-900 to-gray-800 rounded-3xl p-8 text-white shadow-xl lg:col-span-2">
                    <h1 class="text-3xl font-bold mb-2">{{ $t('Welcome to HMS Dashboard') }}</h1>
                    <p class="text-gray-400 max-w-2xl">
                        {{ $t('Monitor hospital operations, patient flow, and departmental performance in real-time. Use the sidebar to navigate to specific modules.') }}
                    </p>
                </div>

                <!-- Upcoming Appointments for Doctors -->
                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6 flex flex-col h-full lg:col-span-1" v-if="['doctor', 'clinician'].includes($page.props.auth.user.role)">
                    <h3 class="font-bold text-gray-800 text-lg mb-4 flex items-center">
                        <CalendarDaysIcon class="w-5 h-5 mr-2 text-indigo-500"/>
                        Upcoming Appointments
                    </h3>

                    <div v-if="upcomingAppointmentsList.length > 0" class="flex-1 overflow-y-auto space-y-3 pr-2">
                        <Link :href="route('appointments.consultation', apt.id)" v-for="apt in upcomingAppointmentsList" :key="apt.id" class="block bg-gray-50 hover:bg-indigo-50 border border-gray-100 p-3 rounded-xl transition cursor-pointer">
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
            </div>

        </div>
    </AuthenticatedLayout>
</template>
