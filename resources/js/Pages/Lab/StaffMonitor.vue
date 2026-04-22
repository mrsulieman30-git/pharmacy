<script setup>
import { Head, router } from '@inertiajs/vue3';
import { onMounted, onUnmounted } from 'vue';

const props = defineProps({
    tasks: Array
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

const getStatusBadge = (status) => {
    switch(status) {
        case 'Pending': return 'bg-amber-100 text-amber-800';
        case 'Sample Collected': return 'bg-blue-100 text-blue-800';
        case 'In Progress': return 'bg-purple-100 text-purple-800';
        default: return 'bg-gray-100 text-gray-800';
    }
};

const getUrgencyBadge = (urgency) => {
    if (urgency === 'Urgent') return 'bg-red-500 text-white animate-pulse shadow-red-500/50 shadow-lg';
    return 'bg-slate-200 text-slate-800';
};
</script>

<template>
    <Head title="Staff Lab Monitor" />
    <div class="min-h-screen bg-white text-slate-900 font-sans">
        <header class="bg-slate-900 text-white p-4 flex justify-between items-center shadow-md border-b-4 border-indigo-500">
            <h1 class="text-2xl font-black tracking-tight uppercase flex items-center gap-3">
                <svg class="h-6 w-6 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0ZM3.751 20.105a8.25 8.25 0 0 1 16.498 0 .75.75 0 0 1-.437.695A18.683 18.683 0 0 1 12 22.5c-2.786 0-5.433-.608-7.812-1.7a.75.75 0 0 1-.437-.695Z" />
                </svg>
                Staff To-Do Monitor
            </h1>
            <div class="text-xl font-bold font-mono bg-slate-800 px-4 py-1 rounded border border-slate-700 shadow-inner">
                {{ new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'}) }}
            </div>
        </header>

        <main class="p-6">
            <div class="overflow-x-auto shadow-xl rounded-xl border border-slate-200 bg-white">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-100">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-black text-slate-500 uppercase tracking-wider">Ordered At</th>
                            <th class="px-6 py-4 text-left text-xs font-black text-slate-500 uppercase tracking-wider">UHID</th>
                            <th class="px-6 py-4 text-left text-xs font-black text-slate-500 uppercase tracking-wider">Patient Name</th>
                            <th class="px-6 py-4 text-left text-xs font-black text-slate-500 uppercase tracking-wider">Test Details</th>
                            <th class="px-6 py-4 text-left text-xs font-black text-slate-500 uppercase tracking-wider">Priority</th>
                            <th class="px-6 py-4 text-left text-xs font-black text-slate-500 uppercase tracking-wider">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white text-lg font-medium">
                        <tr v-for="t in tasks" :key="t.id" class="hover:bg-indigo-50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap text-slate-500 font-mono text-base font-bold">{{ t.ordered_at }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-indigo-700 font-mono font-bold">{{ t.uhid }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-slate-900 font-bold text-xl">{{ t.patient_name }}</td>
                            <td class="px-6 py-4 text-slate-800 font-bold bg-slate-50/50">{{ t.test_name }}</td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-3 py-1 rounded-full text-xs font-black uppercase tracking-widest border border-transparent" :class="getUrgencyBadge(t.urgency)">
                                    {{ t.urgency }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-4 py-1.5 rounded-lg text-sm font-bold border border-transparent" :class="getStatusBadge(t.status)">
                                    {{ t.status }}
                                </span>
                            </td>
                        </tr>
                        <tr v-if="tasks.length === 0">
                            <td colspan="6" class="px-6 py-12 text-center text-slate-400 font-bold text-xl">
                                No active pending tests. Excellent work!
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</template>
