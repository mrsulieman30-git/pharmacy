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

        <div class="py-8 max-w-[98%] mx-auto">

            <!-- Quick Stats -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <button @click="activeTab='pending'" class="relative overflow-hidden bg-white p-6 rounded-3xl shadow-sm border border-slate-100 group transition hover:shadow-md text-left" :class="activeTab==='pending' ? 'ring-2 ring-amber-400' : ''">
                    <div class="absolute right-0 top-0 p-4 opacity-5 group-hover:opacity-10 transition"><ClockIcon class="w-24 h-24"/></div>
                    <p class="text-sm font-bold text-slate-400 uppercase tracking-wider">Pending Orders</p>
                    <p class="text-4xl font-black text-slate-800 mt-2">{{ pendingOrders.length }}</p>
                    <div class="mt-4 h-1 w-full bg-slate-100 rounded-full overflow-hidden"><div class="h-full bg-amber-400 w-1/3"></div></div>
                </button>

                <button @click="activeTab='scheduled'" class="relative overflow-hidden bg-white p-6 rounded-3xl shadow-sm border border-slate-100 group transition hover:shadow-md text-left" :class="activeTab==='scheduled' ? 'ring-2 ring-blue-500' : ''">
                    <div class="absolute right-0 top-0 p-4 opacity-5 group-hover:opacity-10 transition"><CalendarDaysIcon class="w-24 h-24"/></div>
                    <p class="text-sm font-bold text-slate-400 uppercase tracking-wider">Scheduled Today</p>
                    <p class="text-4xl font-black text-slate-800 mt-2">{{ scheduledOrders.length }}</p>
                    <div class="mt-4 h-1 w-full bg-slate-100 rounded-full overflow-hidden"><div class="h-full bg-blue-500 w-1/2"></div></div>
                </button>

                <button @click="activeTab='completed'" class="relative overflow-hidden bg-white p-6 rounded-3xl shadow-sm border border-slate-100 group transition hover:shadow-md text-left" :class="activeTab==='completed' ? 'ring-2 ring-emerald-500' : ''">
                    <div class="absolute right-0 top-0 p-4 opacity-5 group-hover:opacity-10 transition"><CheckBadgeIcon class="w-24 h-24"/></div>
                    <p class="text-sm font-bold text-slate-400 uppercase tracking-wider">Reports Finalized</p>
                    <p class="text-4xl font-black text-slate-800 mt-2">{{ completedOrders.length }}</p>
                    <div class="mt-4 h-1 w-full bg-slate-100 rounded-full overflow-hidden"><div class="h-full bg-emerald-500 w-3/4"></div></div>
                </button>
            </div>

            <!-- Worklist -->
            <div class="bg-white rounded-3xl shadow-lg border border-slate-100 overflow-hidden flex flex-col min-h-[600px]">

                <!-- Toolbar -->
                <div class="px-8 py-6 border-b border-slate-100 flex flex-col md:flex-row justify-between items-center bg-slate-50/50">
                    <h3 class="text-xl font-black text-slate-800 capitalize flex items-center">
                        <span class="w-2 h-8 bg-indigo-500 rounded-full mr-3"></span>
                        {{ activeTab }} Worklist
                    </h3>
                    <div class="relative w-full md:w-96 mt-4 md:mt-0">
                        <MagnifyingGlassIcon class="w-5 h-5 absolute left-4 top-3.5 text-slate-400"/>
                        <input v-model="search" type="text" placeholder="Search patient by name or UHID..." class="w-full pl-12 pr-4 py-3 rounded-xl border-none bg-white shadow-sm ring-1 ring-slate-200 focus:ring-2 focus:ring-indigo-500 text-sm font-bold text-slate-600 placeholder:font-normal transition">
                    </div>
                </div>

                <!-- Table -->
                <div class="flex-1 overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-slate-50 text-slate-500 text-xs uppercase font-bold tracking-wider">
                            <tr>
                                <th class="px-8 py-4">Date & Time</th>
                                <th class="px-8 py-4">Patient Details</th>
                                <th class="px-8 py-4">Examination</th>
                                <th class="px-8 py-4">Status</th>
                                <th class="px-8 py-4 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm font-medium text-slate-600">
                            <tr v-for="item in currentList" :key="item.id" class="hover:bg-slate-50/80 transition group">
                                <td class="px-8 py-5">
                                    <div class="font-bold text-slate-800">{{ new Date(item.created_at).toLocaleDateString() }}</div>
                                    <div class="text-xs text-slate-400">{{ new Date(item.created_at).toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'}) }}</div>
                                </td>
                                <td class="px-8 py-5">
                                    <div class="flex items-center">
                                        <div class="h-10 w-10 rounded-full bg-slate-200 flex items-center justify-center text-slate-500 mr-4 font-black text-xs">
                                            {{ item.order.patient.first_name[0] }}{{ item.order.patient.last_name[0] }}
                                        </div>
                                        <div>
                                            <div class="font-bold text-slate-900 text-base">{{ item.order.patient.first_name }} {{ item.order.patient.last_name }}</div>
                                            <div class="text-xs font-mono bg-slate-100 px-2 py-0.5 rounded inline-block text-slate-500 mt-1">{{ item.order.patient.uhid }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-8 py-5">
                                    <span class="font-bold text-indigo-700 bg-indigo-50 px-3 py-1.5 rounded-lg border border-indigo-100">{{ item.service.name }}</span>
                                </td>
                                <td class="px-8 py-5">
                                    <span class="px-3 py-1 rounded-full text-xs font-bold uppercase border" :class="getStatusColor(item.status)">
                                        {{ item.status }}
                                    </span>
                                </td>
                                <td class="px-8 py-5 text-right">
                                    <Link v-if="activeTab === 'pending'" :href="route('radiology.schedule.create', item.id)" class="text-indigo-600 bg-white border border-indigo-100 hover:bg-indigo-50 px-4 py-2 rounded-xl font-bold shadow-sm inline-flex items-center transition transform active:scale-95">
                                        Schedule <ChevronRightIcon class="w-4 h-4 ml-2"/>
                                    </Link>
                                    <Link v-if="activeTab === 'scheduled'" :href="route('radiology.report.create', item.id)" class="text-white bg-indigo-600 hover:bg-indigo-700 px-5 py-2.5 rounded-xl font-bold shadow-lg shadow-indigo-200 inline-flex items-center transition transform active:scale-95">
                                        Start Report <FilmIcon class="w-4 h-4 ml-2"/>
                                    </Link>
                                    <button v-if="activeTab === 'completed'" class="text-emerald-600 font-bold flex items-center justify-end w-full cursor-default opacity-60">
                                        <CheckBadgeIcon class="w-5 h-5 mr-1"/> Finalized
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="currentList.length === 0">
                                <td colspan="5" class="px-8 py-20 text-center">
                                    <div class="flex flex-col items-center justify-center opacity-30">
                                        <FilmIcon class="w-16 h-16 text-slate-400 mb-4"/>
                                        <p class="text-xl font-bold text-slate-500">No records found</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </AuthenticatedLayout>
</template>
