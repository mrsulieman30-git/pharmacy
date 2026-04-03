<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import {
    FilmIcon, CalendarDaysIcon, CheckBadgeIcon, ClockIcon, MagnifyingGlassIcon,
    ChevronRightIcon, BoltIcon, DocumentTextIcon, CheckCircleIcon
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

// Sort STAT first
const sortList = (list) => {
    return filterList(list).sort((a,b) => {
        if (a.order.priority === 'Stat' && b.order.priority !== 'Stat') return -1;
        if (a.order.priority !== 'Stat' && b.order.priority === 'Stat') return 1;
        return new Date(b.created_at) - new Date(a.created_at);
    });
};

const currentList = computed(() => {
    if (activeTab.value === 'pending') return sortList(props.pendingOrders);
    if (activeTab.value === 'scheduled') return sortList(props.scheduledOrders);
    return sortList(props.completedOrders);
});
</script>

<template>
    <Head title="Radiology Control Center" />

    <AuthenticatedLayout>
        <div class="h-[calc(100vh-65px)] overflow-hidden bg-slate-50 flex flex-col font-sans">
            
            <!-- Sleek Control Center Header -->
            <div class="bg-white border-b px-8 py-5 flex justify-between items-center shadow-sm shrink-0">
                <div>
                    <h2 class="font-black text-2xl text-slate-800 tracking-tight flex items-center">
                        <FilmIcon class="w-8 h-8 mr-3 text-indigo-600"/> Radiology Control Center
                    </h2>
                    <p class="text-slate-500 text-sm mt-1 ml-11 font-medium">Departmental RIS & PACS Workflow Management</p>
                </div>
                
                <div class="relative w-96">
                    <MagnifyingGlassIcon class="w-5 h-5 absolute left-3 top-2.5 text-slate-400"/>
                    <input v-model="search" type="text" placeholder="Search Patient Name or UHID..." class="pl-10 w-full rounded-xl border-slate-200 bg-slate-50 text-sm focus:ring-indigo-500 focus:border-indigo-500 transition shadow-inner">
                </div>
            </div>

            <!-- Dashboard Content -->
            <div class="flex-1 flex flex-col overflow-hidden max-w-[1600px] w-full mx-auto p-8 gap-6">

                <!-- Stats Row -->
                <div class="grid grid-cols-4 gap-6 shrink-0">
                    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
                        <div><p class="text-slate-400 text-xs font-bold uppercase tracking-widest mb-1">Awaiting Schedule</p><h3 class="text-3xl font-black text-slate-800">{{ pendingOrders.length }}</h3></div>
                        <div class="h-12 w-12 rounded-full bg-amber-50 text-amber-500 flex items-center justify-center"><ClockIcon class="w-6 h-6"/></div>
                    </div>
                    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
                        <div><p class="text-slate-400 text-xs font-bold uppercase tracking-widest mb-1">Scans Today</p><h3 class="text-3xl font-black text-slate-800">{{ scheduledOrders.length }}</h3></div>
                        <div class="h-12 w-12 rounded-full bg-blue-50 text-blue-500 flex items-center justify-center"><CalendarDaysIcon class="w-6 h-6"/></div>
                    </div>
                    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between relative overflow-hidden group">
                        <div class="absolute right-0 top-0 w-2 h-full bg-red-500"></div>
                        <div><p class="text-red-400 text-xs font-bold uppercase tracking-widest mb-1 flex items-center"><BoltIcon class="w-3 h-3 mr-1"/> STAT Tasks</p><h3 class="text-3xl font-black text-red-600">{{ [...pendingOrders, ...scheduledOrders].filter(o => o.order.priority === 'Stat').length }}</h3></div>
                        <div class="h-12 w-12 rounded-full bg-red-50 text-red-500 flex items-center justify-center animate-pulse"><FilmIcon class="w-6 h-6"/></div>
                    </div>
                    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
                        <div><p class="text-slate-400 text-xs font-bold uppercase tracking-widest mb-1">Finalized</p><h3 class="text-3xl font-black text-slate-800">{{ completedOrders.length }}</h3></div>
                        <div class="h-12 w-12 rounded-full bg-emerald-50 text-emerald-500 flex items-center justify-center"><CheckBadgeIcon class="w-6 h-6"/></div>
                    </div>
                </div>

                <!-- Main Worklist View -->
                <div class="flex-1 bg-white rounded-2xl shadow-sm border border-slate-200 flex flex-col overflow-hidden">
                    
                    <!-- Tabs -->
                    <div class="flex border-b border-slate-100 bg-slate-50 shrink-0 px-2 pt-2 gap-2">
                        <button @click="activeTab='pending'" class="px-6 py-3 text-sm font-bold transition flex items-center gap-2 rounded-t-xl" :class="activeTab==='pending' ? 'bg-white text-indigo-700 border border-t-2 border-t-indigo-500 border-x border-slate-200 shadow-[0_-4px_6px_-2px_rgba(0,0,0,0.02)]' : 'text-slate-500 hover:bg-slate-100 border border-transparent'">
                            <ClockIcon class="w-4 h-4"/> Pending 
                            <span class="bg-indigo-100 text-indigo-700 py-0.5 px-2 rounded-full text-[10px] ml-1">{{pendingOrders.length}}</span>
                        </button>
                        <button @click="activeTab='scheduled'" class="px-6 py-3 text-sm font-bold transition flex items-center gap-2 rounded-t-xl" :class="activeTab==='scheduled' ? 'bg-white text-indigo-700 border border-t-2 border-t-indigo-500 border-x border-slate-200 shadow-[0_-4px_6px_-2px_rgba(0,0,0,0.02)]' : 'text-slate-500 hover:bg-slate-100 border border-transparent'">
                            <CalendarDaysIcon class="w-4 h-4"/> Active Scans
                            <span class="bg-indigo-100 text-indigo-700 py-0.5 px-2 rounded-full text-[10px] ml-1">{{scheduledOrders.length}}</span>
                        </button>
                        <button @click="activeTab='completed'" class="px-6 py-3 text-sm font-bold transition flex items-center gap-2 rounded-t-xl" :class="activeTab==='completed' ? 'bg-white text-indigo-700 border border-t-2 border-t-indigo-500 border-x border-slate-200 shadow-[0_-4px_6px_-2px_rgba(0,0,0,0.02)]' : 'text-slate-500 hover:bg-slate-100 border border-transparent'">
                            <CheckCircleIcon class="w-4 h-4"/> Finalized Reports
                        </button>
                    </div>

                    <!-- List container -->
                    <div class="flex-1 overflow-y-auto custom-scrollbar p-6 bg-slate-50/50">
                        <div class="space-y-3">
                            <div v-for="item in currentList" :key="item.id" class="group relative bg-white border border-slate-200 rounded-xl flex items-center justify-between hover:border-indigo-300 hover:shadow-md transition-all">
                                
                                <!-- Alert Strip -->
                                <div v-if="item.order.priority === 'Stat'" class="absolute h-full w-1.5 bg-red-500 left-[-1px] top-[0] rounded-l-xl animate-pulse"></div>

                                <div class="flex items-center gap-6 w-1/3 p-4 pl-6">
                                    <div class="h-12 w-12 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center font-black text-sm uppercase shrink-0 ring-4 ring-white shadow-sm">
                                        {{ item.order.patient.first_name[0] }}{{ item.order.patient.last_name[0] }}
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <h4 class="font-black text-slate-800 text-lg">{{ item.order.patient.first_name }} {{ item.order.patient.last_name }}</h4>
                                            <span v-if="item.order.priority === 'Stat'" class="bg-red-100 text-red-700 text-[9px] font-black uppercase tracking-widest px-2 py-0.5 rounded flex items-center"><BoltIcon class="w-2.5 h-2.5 mr-0.5"/> STAT</span>
                                        </div>
                                        <p class="text-[11px] font-mono text-slate-500 mt-0.5 bg-slate-100 px-1.5 py-0.5 rounded inline-block border border-slate-200">UHID: {{ item.order.patient.uhid }}</p>
                                    </div>
                                </div>

                                <div class="w-1/4 p-4 text-left">
                                    <h4 class="font-bold text-slate-800 flex items-center gap-2">
                                        <FilmIcon class="w-4 h-4 text-slate-400"/>
                                        {{ item.service.name }}
                                    </h4>
                                    <p class="text-[10px] text-slate-500 font-mono mt-1 bg-slate-100 px-1.5 py-0.5 rounded inline-block">{{ item.service.code || 'RAD-IMG' }}</p>
                                </div>

                                <div class="w-1/6 p-4">
                                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1 flex items-center"><ClockIcon class="w-3 h-3 mr-1"/> Ordered At</p>
                                    <p class="text-sm font-bold text-slate-700">{{ new Date(item.created_at).toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'}) }}</p>
                                    <p class="text-[10px] text-slate-400 mt-0.5">{{ new Date(item.created_at).toLocaleDateString() }}</p>
                                </div>

                                <div class="w-1/4 text-right p-4 pr-6 flex justify-end">
                                    <Link v-if="activeTab === 'pending'" :href="route('radiology.schedule.create', item.id)" class="text-indigo-600 bg-white hover:bg-slate-50 px-5 py-2.5 rounded-lg font-bold text-sm inline-flex items-center transition shadow-sm border border-slate-200 group-hover:border-indigo-200">
                                        Manage Schedule <ChevronRightIcon class="w-4 h-4 ml-1.5"/>
                                    </Link>
                                    <Link v-if="activeTab === 'scheduled'" :href="route('radiology.report.create', item.id)" class="text-white bg-slate-900 hover:bg-indigo-600 px-6 py-2.5 rounded-lg font-bold text-sm shadow-md hover:shadow-lg inline-flex items-center transition">
                                        Open PACS Workstation <FilmIcon class="w-4 h-4 ml-2"/>
                                    </Link>
                                    <Link v-if="activeTab === 'completed'" :href="route('radiology.report.show', item.id)" class="text-emerald-700 bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 px-5 py-2.5 rounded-lg font-bold text-sm inline-flex items-center transition">
                                        <DocumentTextIcon class="w-4 h-4 mr-2"/> View Report
                                    </Link>
                                </div>
                            </div>

                            <!-- Empty State -->
                            <div v-if="currentList.length === 0" class="py-20 text-center flex flex-col items-center justify-center bg-white border border-slate-100 rounded-2xl shadow-sm">
                                <div class="h-16 w-16 bg-slate-50 text-slate-300 rounded-full flex items-center justify-center mb-4"><FilmIcon class="w-8 h-8"/></div>
                                <h3 class="font-bold text-slate-700 text-lg">No Orders Found</h3>
                                <p class="text-slate-400 text-sm mt-1 max-w-sm mx-auto">There are currently no tasks awaiting your attention in this queue.</p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar { width: 6px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { @apply bg-slate-300 rounded-full; }
</style>
