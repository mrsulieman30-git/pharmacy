<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import {
    FilmIcon,
    CalendarDaysIcon,
    CheckBadgeIcon,
    ClockIcon,
    MagnifyingGlassIcon,
    UserIcon,
    ChevronRightIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    pendingOrders: Array,
    scheduledOrders: Array,
    completedOrders: Array,
});

const activeTab = ref('pending');
const search = ref('');

const filterList = (list) => {
    if (!search.value) return list;
    const q = search.value.toLowerCase();
    return list.filter(item =>
        item.order.patient.first_name.toLowerCase().includes(q) ||
        item.order.patient.last_name.toLowerCase().includes(q) ||
        item.order.patient.uhid.toLowerCase().includes(q)
    );
};

const currentList = computed(() => {
    if (activeTab.value === 'pending') return filterList(props.pendingOrders);
    if (activeTab.value === 'scheduled') return filterList(props.scheduledOrders);
    return filterList(props.completedOrders);
});

const getStatusColor = (status) => {
    if(status === 'Pending') return 'bg-amber-100 text-amber-700 border-amber-200';
    if(status === 'Scheduled') return 'bg-blue-100 text-blue-700 border-blue-200';
    return 'bg-emerald-100 text-emerald-700 border-emerald-200';
};
</script>

<template>
    <Head title="Radiology Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-bold text-2xl text-gray-800 leading-tight flex items-center">
                <FilmIcon class="w-8 h-8 mr-3 text-indigo-600"/> Radiology Department
            </h2>
        </template>

        <div class="py-8 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Quick Stats -->
            <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200 flex flex-wrap gap-4 justify-between items-center">
                <div class="flex gap-6 text-sm font-medium text-slate-600">
                    <div class="flex items-center"><span class="w-2.5 h-2.5 rounded-full bg-amber-400 mr-2"></span> Pending: <b class="ml-1 text-slate-900">{{ pendingOrders.length }}</b></div>
                    <div class="flex items-center"><span class="w-2.5 h-2.5 rounded-full bg-blue-500 mr-2"></span> Scheduled: <b class="ml-1 text-slate-900">{{ scheduledOrders.length }}</b></div>
                    <div class="flex items-center"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500 mr-2"></span> Finalized: <b class="ml-1 text-slate-900">{{ completedOrders.length }}</b></div>
                </div>
                <div class="relative w-full md:w-80">
                    <MagnifyingGlassIcon class="w-5 h-5 absolute left-3 top-2.5 text-slate-400"/>
                    <input v-model="search" type="text" placeholder="Search patient by name or UHID..." class="pl-10 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                </div>
            </div>

            <!-- EXPLICIT TABS (Matching Lab Dashboard Style) -->
            <div class="bg-white rounded-t-2xl border-b border-slate-200 flex overflow-x-auto shadow-sm">
                <button @click="activeTab='pending'" class="flex-1 py-4 text-sm font-bold text-center border-b-2 transition flex justify-center items-center gap-2" :class="activeTab==='pending' ? 'bg-amber-50 text-amber-700 border-amber-500' : 'text-slate-500 hover:bg-slate-50 border-transparent'">
                    <ClockIcon class="w-5 h-5"/> Pending Orders
                </button>
                <button @click="activeTab='scheduled'" class="flex-1 py-4 text-sm font-bold text-center border-b-2 transition flex justify-center items-center gap-2" :class="activeTab==='scheduled' ? 'bg-blue-50 text-blue-700 border-blue-500' : 'text-slate-500 hover:bg-slate-50 border-transparent'">
                    <CalendarDaysIcon class="w-5 h-5"/> Scheduled Today
                </button>
                <button @click="activeTab='completed'" class="flex-1 py-4 text-sm font-bold text-center border-b-2 transition flex justify-center items-center gap-2" :class="activeTab==='completed' ? 'bg-emerald-50 text-emerald-700 border-emerald-500' : 'text-slate-500 hover:bg-slate-50 border-transparent'">
                    <CheckBadgeIcon class="w-5 h-5"/> Finalized Reports
                </button>
            </div>

            <!-- Worklist -->
            <div class="bg-white rounded-b-2xl shadow-sm border border-t-0 border-slate-200 min-h-[500px] p-6 bg-slate-50/30">

                <div class="bg-white border rounded-xl overflow-hidden shadow-sm">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-slate-500 text-xs uppercase font-bold tracking-wider border-b">
                            <tr>
                                <th class="p-4 pl-6">Date & Time</th>
                                <th class="p-4">Patient Details</th>
                                <th class="p-4">Examination</th>
                                <th class="p-4">Status</th>
                                <th class="p-4 text-right pr-6">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-600">
                            <tr v-for="item in currentList" :key="item.id" class="hover:bg-slate-50 transition group">
                                <td class="p-4 pl-6 align-middle">
                                    <div class="font-bold text-slate-800">{{ new Date(item.created_at).toLocaleDateString() }}</div>
                                    <div class="text-xs text-slate-400 mt-1 flex items-center"><ClockIcon class="w-3 h-3 mr-1"/>{{ new Date(item.created_at).toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'}) }}</div>
                                </td>
                                <td class="p-4 align-middle">
                                    <div class="flex items-center">
                                        <div class="h-9 w-9 rounded-full bg-slate-200 flex items-center justify-center text-slate-500 mr-3 font-black text-xs">
                                            {{ item.order.patient.first_name[0] }}{{ item.order.patient.last_name[0] }}
                                        </div>
                                        <div>
                                            <div class="font-bold text-slate-900">{{ item.order.patient.first_name }} {{ item.order.patient.last_name }}</div>
                                            <div class="text-[10px] font-mono bg-slate-100 px-1.5 py-0.5 rounded text-slate-500 mt-0.5 inline-block">{{ item.order.patient.uhid }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="p-4 align-middle">
                                    <span class="font-bold text-slate-800">{{ item.service.name }}</span>
                                    <div class="text-[10px] text-slate-400 uppercase tracking-wider mt-1">{{ item.service.code || 'RAD' }}</div>
                                </td>
                                <td class="p-4 align-middle">
                                    <span class="px-2.5 py-1 rounded-md text-[10px] font-bold uppercase border" :class="getStatusColor(item.status)">
                                        {{ item.status }}
                                    </span>
                                </td>
                                <td class="p-4 text-right pr-6 align-middle">
                                    <Link v-if="activeTab === 'pending'" :href="route('radiology.schedule.create', item.id)" class="text-indigo-600 bg-indigo-50 hover:bg-indigo-100 px-4 py-2 rounded-lg font-bold text-xs inline-flex items-center transition">
                                        Schedule <ChevronRightIcon class="w-3 h-3 ml-1"/>
                                    </Link>
                                    <Link v-if="activeTab === 'scheduled'" :href="route('radiology.report.create', item.id)" class="text-white bg-indigo-600 hover:bg-indigo-700 px-4 py-2 rounded-lg font-bold text-xs shadow-sm inline-flex items-center transition">
                                        Write Report <FilmIcon class="w-3 h-3 ml-1.5"/>
                                    </Link>
                                    <Link v-if="activeTab === 'completed'" :href="route('radiology.report.show', item.id)" class="text-emerald-600 hover:text-emerald-800 bg-emerald-50 hover:bg-emerald-100 px-4 py-2 rounded-lg font-bold text-xs inline-flex items-center transition">
                                        <CheckBadgeIcon class="w-4 h-4 mr-1.5"/> Finalized (Print)
                                    </Link>
                                </td>
                            </tr>
                            <tr v-if="currentList.length === 0">
                                <td colspan="5" class="p-12 text-center text-slate-400 italic">
                                    <FilmIcon class="w-10 h-10 mx-auto mb-3 opacity-20"/>
                                    No records found in this category.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

            </div>

        </div>
    </AuthenticatedLayout>
</template>
