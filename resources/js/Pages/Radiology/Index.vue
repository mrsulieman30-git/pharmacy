<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import {
    FilmIcon,
    CalendarDaysIcon,
    CheckBadgeIcon,
    ClockIcon,
    MagnifyingGlassIcon
} from '@heroicons/vue/24/outline';

const props = defineProps({
    pendingOrders: Array,    // Requests needing scheduling
    scheduledOrders: Array,  // Scheduled, waiting for exam
    completedOrders: Array,  // Report written
});

const activeTab = ref('pending'); // 'pending', 'scheduled', 'completed'
const search = ref('');

// Helper to filter lists
const filterList = (list) => {
    if (!search.value) return list;
    const q = search.value.toLowerCase();
    return list.filter(item =>
        item.order.patient.first_name.toLowerCase().includes(q) ||
        item.order.patient.last_name.toLowerCase().includes(q) ||
        item.service.name.toLowerCase().includes(q)
    );
};

const currentList = computed(() => {
    if (activeTab.value === 'pending') return filterList(props.pendingOrders);
    if (activeTab.value === 'scheduled') return filterList(props.scheduledOrders);
    return filterList(props.completedOrders);
});
</script>

<template>
    <Head title="Radiology Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Radiology Department</h2>
        </template>

        <div class="py-6">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                    <button @click="activeTab = 'pending'"
                        class="p-4 rounded-xl border transition flex items-center justify-between"
                        :class="activeTab === 'pending' ? 'bg-blue-50 border-blue-500 ring-1 ring-blue-500' : 'bg-white border-gray-200 hover:bg-gray-50'">
                        <div class="flex items-center gap-3">
                            <div class="p-2 bg-blue-100 text-blue-600 rounded-lg"><ClockIcon class="w-6 h-6"/></div>
                            <div class="text-left">
                                <div class="text-sm text-gray-500">Pending Requests</div>
                                <div class="text-xl font-bold text-gray-900">{{ pendingOrders.length }}</div>
                            </div>
                        </div>
                    </button>

                    <button @click="activeTab = 'scheduled'"
                        class="p-4 rounded-xl border transition flex items-center justify-between"
                        :class="activeTab === 'scheduled' ? 'bg-purple-50 border-purple-500 ring-1 ring-purple-500' : 'bg-white border-gray-200 hover:bg-gray-50'">
                        <div class="flex items-center gap-3">
                            <div class="p-2 bg-purple-100 text-purple-600 rounded-lg"><CalendarDaysIcon class="w-6 h-6"/></div>
                            <div class="text-left">
                                <div class="text-sm text-gray-500">Scheduled Today</div>
                                <div class="text-xl font-bold text-gray-900">{{ scheduledOrders.length }}</div>
                            </div>
                        </div>
                    </button>

                    <button @click="activeTab = 'completed'"
                        class="p-4 rounded-xl border transition flex items-center justify-between"
                        :class="activeTab === 'completed' ? 'bg-green-50 border-green-500 ring-1 ring-green-500' : 'bg-white border-gray-200 hover:bg-gray-50'">
                        <div class="flex items-center gap-3">
                            <div class="p-2 bg-green-100 text-green-600 rounded-lg"><CheckBadgeIcon class="w-6 h-6"/></div>
                            <div class="text-left">
                                <div class="text-sm text-gray-500">Reports Done</div>
                                <div class="text-xl font-bold text-gray-900">{{ completedOrders.length }}</div>
                            </div>
                        </div>
                    </button>
                </div>

                <div class="bg-white shadow rounded-xl border border-gray-200 overflow-hidden">

                    <div class="p-4 border-b border-gray-200 flex justify-between items-center bg-gray-50">
                        <h3 class="font-bold text-gray-700 capitalize">{{ activeTab }} Worklist</h3>
                        <div class="relative w-64">
                            <MagnifyingGlassIcon class="w-5 h-5 absolute left-3 top-2.5 text-gray-400"/>
                            <input v-model="search" type="text" placeholder="Search patient..." class="pl-10 w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-white">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Order Date</th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Patient</th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Exam / Study</th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Status</th>
                                    <th class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50 bg-white">
                                <tr v-for="item in currentList" :key="item.id" class="hover:bg-gray-50 transition">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        {{ new Date(item.created_at).toLocaleString() }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">{{ item.order.patient.first_name }} {{ item.order.patient.last_name }}</div>
                                        <div class="text-xs text-gray-500">{{ item.order.patient.uhid }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                        {{ item.service.name }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full"
                                            :class="{
                                                'bg-yellow-100 text-yellow-800': item.status === 'Pending',
                                                'bg-blue-100 text-blue-800': item.status === 'Scheduled',
                                                'bg-green-100 text-green-800': item.status === 'Completed'
                                            }">
                                            {{ item.status }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <Link v-if="activeTab === 'pending'"
                                              :href="route('radiology.schedule.create', item.id)"
                                              class="text-indigo-600 hover:text-indigo-900 bg-indigo-50 px-3 py-1 rounded-md">
                                            Schedule
                                        </Link>

                                        <Link v-if="activeTab === 'scheduled'"
                                              :href="route('radiology.report.create', item.id)"
                                              class="text-green-600 hover:text-green-900 bg-green-50 px-3 py-1 rounded-md">
                                            Write Report
                                        </Link>

                                        <button v-if="activeTab === 'completed'" class="text-gray-400 cursor-not-allowed">
                                            Viewed
                                        </button>
                                    </td>
                                </tr>
                                <tr v-if="currentList.length === 0">
                                    <td colspan="5" class="px-6 py-10 text-center text-gray-500">
                                        No items found in this list.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
