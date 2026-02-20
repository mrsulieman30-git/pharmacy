<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import {
    ClockIcon,
    CalendarDaysIcon,
    ClipboardDocumentCheckIcon,
    UserIcon,
    MagnifyingGlassIcon
} from '@heroicons/vue/24/outline';

const props = defineProps({
    pendingOrders: Array,    // Orders waiting to be scheduled
    scheduledOrders: Array,  // Surgeries booked with a room/time
});

const activeTab = ref('scheduled'); // 'pending', 'scheduled'
const search = ref('');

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
    return filterList(props.scheduledOrders);
});

const formatDateTime = (date) => new Date(date).toLocaleString([], { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
</script>

<template>
    <Head title="Operating Theater" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Operating Theater Management</h2>
        </template>

        <div class="py-6">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                    <button @click="activeTab = 'scheduled'"
                        class="p-4 rounded-xl border transition flex items-center justify-between"
                        :class="activeTab === 'scheduled' ? 'bg-indigo-50 border-indigo-500 ring-1 ring-indigo-500' : 'bg-white border-gray-200 hover:bg-gray-50'">
                        <div class="flex items-center gap-3">
                            <div class="p-2 bg-indigo-100 text-indigo-600 rounded-lg"><CalendarDaysIcon class="w-6 h-6"/></div>
                            <div class="text-left">
                                <div class="text-sm text-gray-500">Scheduled Surgeries</div>
                                <div class="text-xl font-bold text-gray-900">{{ scheduledOrders.length }}</div>
                            </div>
                        </div>
                    </button>

                    <button @click="activeTab = 'pending'"
                        class="p-4 rounded-xl border transition flex items-center justify-between"
                        :class="activeTab === 'pending' ? 'bg-yellow-50 border-yellow-500 ring-1 ring-yellow-500' : 'bg-white border-gray-200 hover:bg-gray-50'">
                        <div class="flex items-center gap-3">
                            <div class="p-2 bg-yellow-100 text-yellow-600 rounded-lg"><ClockIcon class="w-6 h-6"/></div>
                            <div class="text-left">
                                <div class="text-sm text-gray-500">Pending Booking</div>
                                <div class="text-xl font-bold text-gray-900">{{ pendingOrders.length }}</div>
                            </div>
                        </div>
                    </button>
                </div>

                <div class="bg-white shadow rounded-xl border border-gray-200 overflow-hidden">

                    <div class="p-4 border-b border-gray-200 flex justify-between items-center bg-gray-50">
                        <h3 class="font-bold text-gray-700 capitalize">{{ activeTab }} Procedures</h3>
                        <div class="relative w-64">
                            <MagnifyingGlassIcon class="w-5 h-5 absolute left-3 top-2.5 text-gray-400"/>
                            <input v-model="search" type="text" placeholder="Search patient..." class="pl-10 w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-white">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Date/Time</th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Patient</th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Procedure</th>
                                    <th v-if="activeTab === 'scheduled'" class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Surgeon / Theater</th>
                                    <th class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50 bg-white">
                                <tr v-for="item in currentList" :key="item.id" class="hover:bg-gray-50 transition">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <span v-if="activeTab === 'scheduled' && item.ot_schedule">
                                            {{ formatDateTime(item.ot_schedule.scheduled_start_time) }}
                                        </span>
                                        <span v-else>Ordered: {{ formatDateTime(item.created_at) }}</span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">{{ item.order.patient.first_name }} {{ item.order.patient.last_name }}</div>
                                        <div class="text-xs text-gray-500">{{ item.order.patient.uhid }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                        {{ item.service.name }}
                                    </td>
                                    <td v-if="activeTab === 'scheduled'" class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                        <div v-if="item.ot_schedule">
                                            <div class="font-medium text-gray-900">{{ item.ot_schedule.surgeon?.name }}</div>
                                            <div class="text-xs">{{ item.ot_schedule.theater_room }}</div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <Link v-if="activeTab === 'pending'"
                                              :href="route('ot.schedule.create', item.id)"
                                              class="text-white bg-indigo-600 hover:bg-indigo-700 px-3 py-1 rounded-md shadow-sm">
                                            Book Theater
                                        </Link>

                                        <div v-if="activeTab === 'scheduled'" class="flex justify-end gap-2">
                                            <Link :href="route('ot.operative-notes.create', item.id)"
                                                  class="text-green-700 bg-green-100 hover:bg-green-200 px-3 py-1 rounded-md border border-green-200 flex items-center">
                                                <ClipboardDocumentCheckIcon class="w-4 h-4 mr-1"/> Op Notes
                                            </Link>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="currentList.length === 0">
                                    <td :colspan="activeTab === 'scheduled' ? 5 : 4" class="px-6 py-10 text-center text-gray-500">
                                        No procedures found in this list.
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
