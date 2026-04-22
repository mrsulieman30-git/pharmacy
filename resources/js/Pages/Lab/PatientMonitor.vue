<script setup>
import { Head, router } from '@inertiajs/vue3';
import { onMounted, onUnmounted, ref } from 'vue';

const props = defineProps({
    patients: Array
});

// Auto-refresh every 30 seconds
let refreshInterval;

onMounted(() => {
    refreshInterval = setInterval(() => {
        router.reload({ preserveScroll: true });
    }, 30000);
});

onUnmounted(() => {
    clearInterval(refreshInterval);
});

const getStatusColor = (status) => {
    switch (status) {
        case 'Result Ready': return 'bg-emerald-100 text-emerald-800 border-emerald-300';
        case 'In Progress': return 'bg-blue-100 text-blue-800 border-blue-300';
        case 'Pending Verification': return 'bg-amber-100 text-amber-800 border-amber-300';
        default: return 'bg-gray-100 text-gray-600 border-gray-300'; // Pending Collection
    }
};
</script>

<template>
    <Head title="Lab Queue Monitor" />
    <div class="min-h-screen bg-slate-900 text-white flex flex-col font-sans">
        <!-- Header -->
        <header class="bg-black/40 backdrop-blur-md p-6 border-b border-indigo-500/30 shadow-lg flex justify-between items-center z-10">
            <div class="flex items-center gap-4">
                <div class="h-12 w-12 bg-indigo-600 rounded-xl flex items-center justify-center font-bold text-2xl shadow-lg ring-1 ring-white/10">
                    L
                </div>
                <div>
                    <h1 class="text-3xl font-black tracking-tight text-white drop-shadow-sm">Laboratory Waiting Room</h1>
                    <p class="text-sm font-medium text-indigo-300 uppercase tracking-widest mt-1">Patient Status Board</p>
                </div>
            </div>
            <div class="text-right">
                <div class="text-4xl font-mono font-bold tracking-tighter text-emerald-400">
                    {{ new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'}) }}
                </div>
                <div class="text-sm text-slate-400 font-bold uppercase tracking-widest">
                    {{ new Date().toLocaleDateString() }}
                </div>
            </div>
        </header>

        <!-- Main Display -->
        <main class="flex-1 p-8 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 auto-rows-max overflow-y-auto w-full relative">
            <div class="absolute inset-0 bg-gradient-to-t from-slate-900/50 to-transparent pointer-events-none z-0"></div>
            
            <template v-if="patients && patients.length > 0">
                <div v-for="p in patients" :key="p.id" 
                     class="relative z-10 bg-slate-800/80 backdrop-blur-md rounded-2xl p-6 border border-slate-700/50 shadow-xl flex flex-col justify-between transform transition hover:-translate-y-1">
                    
                    <div class="flex justify-between items-start mb-4">
                        <div class="bg-slate-900 text-slate-400 font-mono text-xl px-3 py-1 rounded border border-slate-700">
                            {{ p.uhid }}
                        </div>
                    </div>
                    
                    <div class="mb-6">
                        <h2 class="text-4xl font-bold truncate tracking-tight bg-clip-text text-transparent bg-gradient-to-br from-white to-slate-400">
                            {{ p.name }}
                        </h2>
                    </div>

                    <div class="pt-4 border-t border-slate-700/50">
                        <div class="inline-flex w-full items-center justify-center px-4 py-3 rounded-lg text-lg font-bold border transform transition-all shadow-inner"
                             :class="getStatusColor(p.status)">
                            {{ p.status }}
                        </div>
                    </div>
                </div>
            </template>
            <div v-else class="col-span-full h-full flex flex-col items-center justify-center text-slate-500 z-10 pt-20">
                <svg class="h-24 w-24 mb-4 opacity-50" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.25 18H5.25a2.25 2.25 0 0 1-2.25-2.25V5.25a2.25 2.25 0 0 1 2.25-2.25h13.5a2.25 2.25 0 0 1 2.25 2.25v9m-11.25-3h9m-9-3h9m-9 3h.01M6.75 9h.01M6.75 12h.01M6.75 15h.01m7.135 4.885 3.375 3.375m0 0 3.375-3.375m-3.375 3.375v-10.5" />
                </svg>
                <h3 class="text-2xl font-bold">No Active Patients</h3>
                <p class="font-medium text-slate-600">The queue is currently empty.</p>
            </div>
        </main>
    </div>
</template>
