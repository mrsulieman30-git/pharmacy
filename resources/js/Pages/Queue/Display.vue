<script setup>
/**
 * Queue/Display.vue — Full-screen TV display for patient waiting queues.
 * Designed for wall-mounted monitors in waiting areas.
 * Auto-refreshes every 10 seconds, no interaction needed.
 */
import { Head, router } from '@inertiajs/vue3';
import { ref, computed, onMounted, onUnmounted } from 'vue';

const props = defineProps({
    department: { type: String, required: true },
    queue: { type: Array, default: () => [] },
    nowServing: { type: Object, default: null },
    stats: { type: Object, default: () => ({}) },
    timestamp: { type: String, default: '' },
});

const currentTime = ref(new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' }));
const currentDate = ref(new Date().toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }));
let clockInterval = null;
let refreshInterval = null;

const departmentLabel = computed(() => ({
    clinic: '🏥 Clinic Queue',
    lab: '🔬 Laboratory Queue',
    pharmacy: '💊 Pharmacy Queue',
}[props.department] || 'Patient Queue'));

const departmentColor = computed(() => ({
    clinic: { bg: 'from-blue-600 to-blue-800', accent: 'bg-blue-500', text: 'text-blue-400', ring: 'ring-blue-500/30', badge: 'bg-blue-500/20 text-blue-300' },
    lab: { bg: 'from-indigo-600 to-purple-800', accent: 'bg-indigo-500', text: 'text-indigo-400', ring: 'ring-indigo-500/30', badge: 'bg-indigo-500/20 text-indigo-300' },
    pharmacy: { bg: 'from-emerald-600 to-teal-800', accent: 'bg-emerald-500', text: 'text-emerald-400', ring: 'ring-emerald-500/30', badge: 'bg-emerald-500/20 text-emerald-300' },
}[props.department] || { bg: 'from-gray-600 to-gray-800', accent: 'bg-gray-500', text: 'text-gray-400', ring: 'ring-gray-500/30', badge: 'bg-gray-500/20 text-gray-300' }));

const waitingEntries = computed(() => props.queue.filter(e => e.status !== 'In Progress' && e.status !== 'In Lab'));
const servingEntries = computed(() => props.queue.filter(e => e.status === 'In Progress' || e.status === 'In Lab'));

const getPriorityClass = (priority) => {
    switch (priority) {
        case 'stat': return 'bg-red-500/20 text-red-300 border border-red-500/30 animate-pulse';
        case 'urgent': return 'bg-amber-500/20 text-amber-300 border border-amber-500/30';
        default: return 'bg-white/5 text-gray-400';
    }
};

onMounted(() => {
    clockInterval = setInterval(() => {
        currentTime.value = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        currentDate.value = new Date().toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    }, 1000);

    refreshInterval = setInterval(() => {
        router.reload({ preserveScroll: true });
    }, 10000);
});

onUnmounted(() => {
    if (clockInterval) clearInterval(clockInterval);
    if (refreshInterval) clearInterval(refreshInterval);
});
</script>

<template>
    <Head :title="departmentLabel + ' — Queue Display'" />

    <div class="min-h-screen bg-gray-950 text-white font-sans overflow-hidden select-none" style="cursor: none;">

        <!-- HEADER BAR -->
        <header :class="['bg-gradient-to-r', departmentColor.bg]" class="px-8 py-5 flex justify-between items-center shadow-2xl relative overflow-hidden">
            <!-- Decorative dots -->
            <div class="absolute inset-0 opacity-10">
                <div class="absolute top-2 left-10 w-3 h-3 bg-white rounded-full"></div>
                <div class="absolute bottom-3 left-40 w-2 h-2 bg-white rounded-full"></div>
                <div class="absolute top-4 right-60 w-2 h-2 bg-white rounded-full"></div>
            </div>

            <div class="flex items-center gap-6 relative z-10">
                <div class="text-4xl font-black tracking-tight drop-shadow-lg">{{ departmentLabel }}</div>
            </div>
            <div class="text-right relative z-10">
                <div class="text-5xl font-black tabular-nums tracking-tight drop-shadow-lg">{{ currentTime }}</div>
                <div class="text-sm text-white/70 mt-1 font-medium">{{ currentDate }}</div>
            </div>
        </header>

        <!-- STATS BAR -->
        <div class="bg-gray-900/80 border-b border-white/5 px-8 py-4 flex justify-center gap-12">
            <div class="flex items-center gap-3">
                <div class="w-4 h-4 rounded-full bg-emerald-500 animate-pulse shadow-lg shadow-emerald-500/30"></div>
                <span class="text-gray-400 text-lg font-medium">Serving</span>
                <span class="text-3xl font-black text-white ml-1">{{ stats.serving || 0 }}</span>
            </div>
            <div class="w-px h-10 bg-white/10"></div>
            <div class="flex items-center gap-3">
                <div class="w-4 h-4 rounded-full bg-amber-500 shadow-lg shadow-amber-500/20"></div>
                <span class="text-gray-400 text-lg font-medium">Waiting</span>
                <span class="text-3xl font-black text-white ml-1">{{ stats.waiting || 0 }}</span>
            </div>
            <div class="w-px h-10 bg-white/10"></div>
            <div class="flex items-center gap-3">
                <div class="w-4 h-4 rounded-full bg-gray-500"></div>
                <span class="text-gray-400 text-lg font-medium">Total Today</span>
                <span class="text-3xl font-black text-white ml-1">{{ stats.total || 0 }}</span>
            </div>
        </div>

        <!-- MAIN CONTENT -->
        <div class="flex h-[calc(100vh-200px)]">

            <!-- NOW SERVING PANEL (Left 35%) -->
            <div class="w-[35%] bg-gray-900/50 border-r border-white/5 flex flex-col items-center justify-center p-8">
                <div class="text-gray-500 text-sm uppercase tracking-[0.3em] font-bold mb-6">NOW SERVING</div>

                <template v-if="nowServing || servingEntries.length > 0">
                    <div v-for="entry in (servingEntries.length ? servingEntries : [nowServing])" :key="entry?.queue_number"
                         class="w-full max-w-sm mb-6 last:mb-0">
                        <div :class="[departmentColor.ring]"
                             class="rounded-3xl bg-gradient-to-br from-white/10 to-white/5 border border-white/10 p-8 text-center ring-4 shadow-2xl relative overflow-hidden">
                            <!-- Glow effect -->
                            <div :class="[departmentColor.accent]" class="absolute -top-20 -right-20 w-40 h-40 rounded-full opacity-20 blur-3xl"></div>

                            <div :class="[departmentColor.text]" class="text-8xl font-black mb-4 drop-shadow-lg relative z-10">
                                #{{ entry?.queue_number }}
                            </div>
                            <div class="text-2xl font-bold text-white mb-2 relative z-10">
                                {{ entry?.patient_name }}
                            </div>
                            <div v-if="entry?.doctor" class="text-sm text-gray-400 relative z-10">
                                Dr. {{ entry.doctor }}
                            </div>
                            <div v-if="entry?.clinic" class="text-xs text-gray-500 mt-1 relative z-10">
                                {{ entry.clinic }}
                            </div>
                            <div v-if="entry?.tests" class="text-xs text-gray-500 mt-2 max-w-xs mx-auto truncate relative z-10">
                                {{ entry.tests }}
                            </div>
                            <div :class="[departmentColor.accent]" class="mt-4 inline-block px-4 py-1.5 rounded-full text-white text-sm font-bold animate-pulse relative z-10">
                                IN PROGRESS
                            </div>
                        </div>
                    </div>
                </template>

                <template v-else>
                    <div class="text-center">
                        <div class="text-6xl mb-4 opacity-30">⏳</div>
                        <div class="text-gray-600 text-xl font-medium">No patient being served</div>
                    </div>
                </template>
            </div>

            <!-- WAITING LIST (Right 65%) -->
            <div class="w-[65%] p-6 overflow-hidden">
                <div class="text-gray-500 text-sm uppercase tracking-[0.3em] font-bold mb-4 px-2">WAITING LIST</div>

                <div class="space-y-2 overflow-y-auto max-h-[calc(100vh-280px)] pr-2 queue-scroll">
                    <div v-for="(entry, idx) in waitingEntries" :key="entry.queue_number"
                         class="bg-white/[0.03] hover:bg-white/[0.06] border border-white/5 rounded-xl px-6 py-4 flex items-center transition-all duration-500"
                         :class="{ 'animate-fade-in': true }"
                         :style="{ animationDelay: (idx * 80) + 'ms' }">

                        <!-- Queue Number -->
                        <div :class="[departmentColor.badge]"
                             class="w-14 h-14 rounded-xl flex items-center justify-center text-2xl font-black flex-shrink-0">
                            {{ entry.queue_number }}
                        </div>

                        <!-- Patient Info -->
                        <div class="ml-5 flex-1 min-w-0">
                            <div class="text-lg font-bold text-white truncate">{{ entry.patient_name }}</div>
                            <div class="text-sm text-gray-500 truncate mt-0.5" v-if="department === 'clinic' && entry.doctor">
                                Dr. {{ entry.doctor }}
                                <span v-if="entry.clinic" class="ml-2 text-gray-600">• {{ entry.clinic }}</span>
                            </div>
                            <div class="text-sm text-gray-500 truncate mt-0.5" v-else-if="entry.tests">
                                {{ entry.tests }}
                            </div>
                        </div>

                        <!-- Priority Badge -->
                        <div v-if="entry.priority && entry.priority !== 'normal' && entry.priority !== 'routine'"
                             :class="getPriorityClass(entry.priority)"
                             class="px-3 py-1 rounded-full text-xs font-black uppercase flex-shrink-0 mr-4">
                            {{ entry.priority }}
                        </div>

                        <!-- Time -->
                        <div class="text-gray-600 text-sm font-bold tabular-nums flex-shrink-0">
                            {{ entry.time }}
                        </div>
                    </div>

                    <!-- Empty State -->
                    <div v-if="waitingEntries.length === 0" class="flex flex-col items-center justify-center py-20 text-gray-700">
                        <div class="text-6xl mb-4">✨</div>
                        <div class="text-xl font-medium">No patients waiting</div>
                        <div class="text-sm mt-2 text-gray-600">Queue is clear</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- FOOTER -->
        <div class="fixed bottom-0 left-0 right-0 bg-gray-900/90 border-t border-white/5 px-8 py-2 flex justify-between items-center text-xs text-gray-600">
            <span>Auto-refreshing every 10 seconds</span>
            <span class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                LIVE
            </span>
        </div>
    </div>
</template>

<style scoped>
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}
.animate-fade-in {
    animation: fadeIn 0.5s ease-out both;
}

.queue-scroll::-webkit-scrollbar {
    width: 4px;
}
.queue-scroll::-webkit-scrollbar-track {
    background: transparent;
}
.queue-scroll::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.1);
    border-radius: 999px;
}
</style>
