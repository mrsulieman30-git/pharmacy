<script setup>
import PatientPortalLayout from '@/Layouts/PatientPortalLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    CalendarDaysIcon,
    CurrencyDollarIcon,
    BeakerIcon,
    ClipboardDocumentCheckIcon
} from '@heroicons/vue/24/outline';

const props = defineProps({
    patient: Object, // Includes eager loaded appointments and recent orders
});

const upcomingAppointment = props.patient.appointments.find(a => new Date(a.appointment_time) > new Date());
const recentResults = props.patient.orders
    .flatMap(o => o.items)
    .filter(i => i.lab_result)
    .slice(0, 3);
</script>

<template>
    <Head title="My Health Dashboard" />

    <PatientPortalLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Welcome, {{ patient.first_name }}</h2>
        </template>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 border-l-4 border-blue-500">
                <div class="flex items-center">
                    <CalendarDaysIcon class="h-8 w-8 text-blue-500 mr-3"/>
                    <div>
                        <div class="text-sm text-gray-500">Next Appointment</div>
                        <div class="font-bold text-gray-900">
                            {{ upcomingAppointment ? new Date(upcomingAppointment.appointment_time).toLocaleDateString() : 'None Scheduled' }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 border-l-4 border-green-500">
                <div class="flex items-center">
                    <CurrencyDollarIcon class="h-8 w-8 text-green-500 mr-3"/>
                    <div>
                        <div class="text-sm text-gray-500">Outstanding Balance</div>
                        <div class="font-bold text-gray-900">$0.00</div>
                    </div>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 border-l-4 border-purple-500">
                <div class="flex items-center">
                    <BeakerIcon class="h-8 w-8 text-purple-500 mr-3"/>
                    <div>
                        <div class="text-sm text-gray-500">Recent Test Results</div>
                        <div class="font-bold text-gray-900">{{ recentResults.length }} New</div>
                    </div>
                </div>
            </div>

            <div class="md:col-span-2 bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4 border-b pb-2">Recent Lab Results</h3>
                <div v-if="recentResults.length > 0" class="space-y-4">
                    <div v-for="item in recentResults" :key="item.id" class="flex justify-between items-center p-3 bg-gray-50 rounded-md">
                        <div>
                            <div class="font-bold text-gray-800">{{ item.service.name }}</div>
                            <div class="text-sm text-gray-500">{{ new Date(item.updated_at).toLocaleDateString() }}</div>
                        </div>
                        <div class="text-right">
                            <span class="text-sm font-mono">{{ item.lab_result.result_value }} {{ item.service.units }}</span>
                            <span v-if="item.lab_result.flag" class="ml-2 px-2 py-0.5 text-xs rounded-full bg-yellow-100 text-yellow-800">{{ item.lab_result.flag }}</span>
                        </div>
                    </div>
                </div>
                <div v-else class="text-gray-500 text-sm italic">No recent lab results available.</div>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Quick Actions</h3>
                <div class="space-y-3">
                    <Link :href="route('portal.appointments.create')" class="block w-full text-center px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition">
                        Request Appointment
                    </Link>
                    <Link :href="route('portal.bills')" class="block w-full text-center px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-md hover:bg-gray-50 transition">
                        View My Bills
                    </Link>
                </div>
            </div>

        </div>
    </PatientPortalLayout>
</template>
