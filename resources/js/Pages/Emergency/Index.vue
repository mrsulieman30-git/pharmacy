<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ClockIcon, UserIcon, HeartIcon } from '@heroicons/vue/24/solid';

const props = defineProps({
    visits: Array,
    stats: Object,
});

const formatTime = (iso) => {
    return new Date(iso).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
};

// Calculate wait time relative to now
const getWaitTime = (arrival) => {
    const diffMins = Math.floor((new Date() - new Date(arrival)) / 60000);
    if (diffMins < 60) return diffMins + ' mins';

    const hours = Math.floor(diffMins / 60);
    const mins = diffMins % 60;

    if (hours < 24) {
        return `${hours}h ${mins}m`;
    }

    const days = Math.floor(hours / 24);
    const remainingHours = hours % 24;
    return `${days}d ${remainingHours}h`;
};
</script>

<template>
    <Head title="ER Whiteboard" />
    <AuthenticatedLayout>
        <div class="py-6 px-4 max-w-full">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h1 class="text-3xl font-black text-gray-800">Emergency Department</h1>
                    <div class="flex gap-4 mt-2 text-sm text-gray-600 font-bold">
                        <span class="bg-red-100 text-red-700 px-2 py-1 rounded">Critical: {{ stats.critical }}</span>
                        <span class="bg-yellow-100 text-yellow-700 px-2 py-1 rounded">Waiting: {{ stats.waiting }}</span>
                    </div>
                </div>
                <Link :href="route('emergency.create')" class="bg-red-600 hover:bg-red-700 text-white px-6 py-3 rounded-lg shadow-lg font-bold flex items-center gap-2 transform active:scale-95 transition">
                    <UserIcon class="w-5 h-5"/> Triage New Patient
                </Link>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                <div v-for="visit in visits" :key="visit.id"
                     class="bg-white rounded-xl shadow-sm border-l-8 hover:shadow-md transition cursor-pointer relative overflow-hidden group"
                     :class="visit.triage_color.replace('text-white', '').replace('text-black', '')"
                >
                    <Link :href="route('emergency.show', visit.id)" class="block p-5 h-full">
                        <div class="absolute top-2 right-2 px-2 py-0.5 rounded text-xs font-black uppercase" :class="visit.triage_color">
                            ESI-{{ visit.triage_level }}
                        </div>

                        <div class="mb-3">
                            <h3 class="text-xl font-bold text-gray-900 truncate">{{ visit.patient.first_name }} {{ visit.patient.last_name }}</h3>
                            <p class="text-xs text-gray-500">{{ visit.patient.gender }} • Age {{ new Date().getFullYear() - new Date(visit.patient.date_of_birth).getFullYear() }}</p>
                        </div>

                        <div class="flex gap-3 text-xs font-mono text-gray-600 bg-gray-50 p-2 rounded mb-3">
                            <div title="BP">BP: {{ visit.bp_systolic }}/{{ visit.bp_diastolic }}</div>
                            <div title="HR" class="text-red-600">HR: {{ visit.heart_rate }}</div>
                            <div title="SpO2" class="text-blue-600">O2: {{ visit.spo2 }}%</div>
                        </div>

                        <p class="text-sm font-medium text-gray-800 line-clamp-2 mb-4">"{{ visit.chief_complaint }}"</p>

                        <div class="flex justify-between items-end border-t pt-3 mt-auto">
                            <div class="text-xs">
                                <p class="text-gray-400">Arrived</p>
                                <p class="font-bold flex items-center"><ClockIcon class="w-3 h-3 mr-1"/> {{ formatTime(visit.arrival_time) }}</p>
                            </div>
                            <div class="text-right">
                                <span class="text-xs font-bold px-2 py-1 rounded bg-gray-100 text-gray-600">
                                    Wait: {{ getWaitTime(visit.arrival_time) }}
                                </span>
                            </div>
                        </div>
                    </Link>
                </div>
            </div>

            <div v-if="visits.length === 0" class="text-center py-20 bg-white rounded-xl border border-dashed border-gray-300 mt-6">
                <HeartIcon class="w-16 h-16 text-gray-200 mx-auto mb-4" />
                <p class="text-gray-500 font-medium">ER is currently clear.</p>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
