<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { ArrowTrendingUpIcon, UserGroupIcon, HomeModernIcon, CurrencyDollarIcon } from '@heroicons/vue/24/outline';
import { onMounted, ref } from 'vue';
// Import Chart.js - Ensure you have installed it: npm install chart.js
import Chart from 'chart.js/auto';

const props = defineProps({
    stats: Object, // { total_patients, bed_occupancy_rate, total_revenue_this_month, avg_length_of_stay_days }
});

// Canvas Refs
const revenueChart = ref(null);
const patientChart = ref(null);

onMounted(() => {
    // Mock Data for charts (Ideally passed from controller)
    const revenueData = [1200, 1900, 3000, 5000, 2300, props.stats.total_revenue_this_month || 4000];
    const patientData = [50, 60, 70, 65, 80, 95];

    // Revenue Chart
    new Chart(revenueChart.value, {
        type: 'line',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
            datasets: [{
                label: 'Revenue ($)',
                data: revenueData,
                borderColor: 'rgb(75, 192, 192)',
                tension: 0.1,
                fill: true,
                backgroundColor: 'rgba(75, 192, 192, 0.1)'
            }]
        }
    });

    // Patient Volume Chart
    new Chart(patientChart.value, {
        type: 'bar',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
            datasets: [{
                label: 'New Patients',
                data: patientData,
                backgroundColor: 'rgb(54, 162, 235)',
            }]
        }
    });
});
</script>

<template>
    <Head title="Hospital Analytics" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Analytics & KPIs</h2>
        </template>

        <div class="py-6">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

                <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                    <div class="bg-white p-6 rounded-lg shadow border-l-4 border-indigo-500">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-sm font-medium text-gray-500">Total Patients</p>
                                <h3 class="text-2xl font-bold text-gray-900">{{ stats.total_patients }}</h3>
                            </div>
                            <UserGroupIcon class="h-8 w-8 text-indigo-200"/>
                        </div>
                    </div>

                    <div class="bg-white p-6 rounded-lg shadow border-l-4 border-green-500">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-sm font-medium text-gray-500">Monthly Revenue</p>
                                <h3 class="text-2xl font-bold text-gray-900">${{ stats.total_revenue_this_month }}</h3>
                            </div>
                            <CurrencyDollarIcon class="h-8 w-8 text-green-200"/>
                        </div>
                    </div>

                    <div class="bg-white p-6 rounded-lg shadow border-l-4 border-blue-500">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-sm font-medium text-gray-500">Bed Occupancy</p>
                                <h3 class="text-2xl font-bold text-gray-900">{{ stats.bed_occupancy_rate }}%</h3>
                            </div>
                            <HomeModernIcon class="h-8 w-8 text-blue-200"/>
                        </div>
                    </div>

                    <div class="bg-white p-6 rounded-lg shadow border-l-4 border-purple-500">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-sm font-medium text-gray-500">Avg. Length of Stay</p>
                                <h3 class="text-2xl font-bold text-gray-900">{{ stats.avg_length_of_stay_days }} days</h3>
                            </div>
                            <ArrowTrendingUpIcon class="h-8 w-8 text-purple-200"/>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div class="bg-white p-6 rounded-lg shadow">
                        <h3 class="text-lg font-semibold text-gray-700 mb-4">Revenue Trend</h3>
                        <canvas ref="revenueChart"></canvas>
                    </div>
                    <div class="bg-white p-6 rounded-lg shadow">
                        <h3 class="text-lg font-semibold text-gray-700 mb-4">Patient Volume</h3>
                        <canvas ref="patientChart"></canvas>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
