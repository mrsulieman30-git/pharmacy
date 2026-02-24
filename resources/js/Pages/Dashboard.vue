<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import {
    UsersIcon,
    CalendarDaysIcon,
    BeakerIcon,
    ShoppingBagIcon,
    ArrowTrendingUpIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    stats: Object,
});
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

            <!-- Welcome Section -->
            <div class="bg-gradient-to-br from-gray-900 to-gray-800 rounded-3xl p-8 text-white shadow-xl">
                <h1 class="text-3xl font-bold mb-2">{{ $t('Welcome to HMS Dashboard') }}</h1>
                <p class="text-gray-400 max-w-2xl">
                    {{ $t('Monitor hospital operations, patient flow, and departmental performance in real-time. Use the sidebar to navigate to specific modules.') }}
                </p>
            </div>

        </div>
    </AuthenticatedLayout>
</template>
