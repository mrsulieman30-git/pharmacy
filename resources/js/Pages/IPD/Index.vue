<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, h } from 'vue'; // Added 'h' import
import {
    UserIcon, PlusIcon,
    SparklesIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    bedsByWard: Object,
    stats: Object
});

const selectedWard = ref(Object.keys(props.bedsByWard)[0] || '');

// FIX: Define BedIcon using 'h' (render function) instead of template string
const BedIcon = {
    render: () => h('svg', {
        viewBox: "0 0 24 24",
        fill: "currentColor",
        class: "w-6 h-6"
    }, [
        h('path', { d: "M2 13h20v-2h-20v2zm2-5h5v3h-5v-3zm7 0h5v3h-5v-3z" }),
        h('path', { d: "M22 10h-2v-3c0-1.1-.9-2-2-2h-12c-1.1 0-2 .9-2 2v3h-2v9h2v-2h16v2h2v-9z" })
    ])
};

const getBedStyle = (status) => {
    switch (status) {
        case 'Available': return 'bg-white border-emerald-100 shadow-[0_8px_30px_rgb(16,185,129,0.1)] text-emerald-600';
        case 'Occupied': return 'bg-gradient-to-br from-blue-600 to-indigo-600 text-white shadow-[0_8px_30px_rgb(79,70,229,0.3)] border-transparent';
        case 'Cleaning': return 'bg-amber-50 border-amber-100 text-amber-600';
        default: return 'bg-slate-50 text-slate-400 border-slate-200';
    }
};
</script>

<template>
    <Head title="Bed Management" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-[#F8FAFC] p-6 lg:p-10 font-sans">

            <div class="flex flex-col md:flex-row justify-between items-center mb-10">
                <div>
                    <h1 class="text-4xl font-black text-slate-800 tracking-tight">IPD Bed Board</h1>
                    <p class="text-slate-500 mt-2 text-lg">Real-time Ward Occupancy & Admissions</p>
                </div>

                <div class="flex gap-4 mt-6 md:mt-0">
                    <div class="bg-white px-6 py-3 rounded-2xl shadow-lg border border-slate-100 flex items-center gap-3">
                        <div class="p-2 bg-blue-100 text-blue-600 rounded-xl"><UserIcon class="w-5 h-5"/></div>
                        <div>
                            <span class="block text-xs text-slate-400 font-bold uppercase">Occupied</span>
                            <span class="text-xl font-black text-slate-800">{{ stats?.occupied || 0 }}</span>
                        </div>
                    </div>
                    <div class="bg-white px-6 py-3 rounded-2xl shadow-lg border border-slate-100 flex items-center gap-3">
                        <div class="p-2 bg-emerald-100 text-emerald-600 rounded-xl"><SparklesIcon class="w-5 h-5"/></div>
                        <div>
                            <span class="block text-xs text-slate-400 font-bold uppercase">Free</span>
                            <span class="text-xl font-black text-slate-800">{{ (stats?.total_beds - stats?.occupied) || 0 }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex overflow-x-auto space-x-2 pb-6 no-scrollbar">
                <button v-for="(beds, ward) in bedsByWard" :key="ward"
                    @click="selectedWard = ward"
                    class="px-6 py-3 rounded-full text-sm font-bold transition-all duration-300 ease-out transform"
                    :class="selectedWard === ward
                        ? 'bg-slate-900 text-white shadow-xl scale-105'
                        : 'bg-white text-slate-500 hover:bg-slate-100 shadow-sm'">
                    {{ ward }}
                    <span class="ml-2 text-[10px] bg-white/20 px-2 py-0.5 rounded-full" :class="selectedWard !== ward ? 'bg-slate-200 text-slate-600' : ''">
                        {{ beds.length }}
                    </span>
                </button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-5 gap-6">
                <div v-for="bed in bedsByWard[selectedWard]" :key="bed.id"
                     class="relative h-64 rounded-3xl p-6 flex flex-col justify-between border transition-all duration-300 hover:-translate-y-2 hover:shadow-2xl"
                     :class="getBedStyle(bed.status)">

                    <div class="flex justify-between items-start">
                        <div class="text-3xl font-black opacity-90">{{ bed.bed_number }}</div>
                        <div class="p-2 rounded-xl backdrop-blur-md bg-white/20">
                            <component :is="bed.status === 'Occupied' ? UserIcon : BedIcon" class="w-6 h-6"/>
                        </div>
                    </div>

                    <div v-if="bed.status === 'Occupied' && bed.current_admission" class="mt-2">
                        <div class="text-sm font-medium opacity-80 uppercase tracking-wide">Patient</div>
                        <div class="text-xl font-bold truncate leading-tight">
                            {{ bed.current_admission.patient.first_name }}
                            <br>
                            {{ bed.current_admission.patient.last_name }}
                        </div>
                        <span class="mt-2 inline-block text-[10px] bg-black/20 px-2 py-1 rounded-lg backdrop-blur-sm text-white font-mono">
                            {{ bed.current_admission.patient.uhid }}
                        </span>
                    </div>
                    <div v-else class="flex flex-col items-center justify-center flex-1 opacity-40">
                        <span class="text-sm font-bold uppercase tracking-widest">{{ bed.status }}</span>
                    </div>

                    <div class="mt-4 pt-4 border-t border-black/10 flex justify-between items-center">
                        <Link v-if="bed.status === 'Available'"
                              :href="route('ipd.admissions.create', { bed_id: bed.id })"
                              class="w-full py-3 bg-emerald-500 hover:bg-emerald-400 text-white rounded-xl font-bold shadow-lg shadow-emerald-500/40 flex justify-center items-center transition-all">
                            <PlusIcon class="w-5 h-5 mr-2"/> Admit
                        </Link>

                        <Link v-else-if="bed.status === 'Occupied'"
                              :href="route('ipd.patient.dashboard', bed.current_admission.id)"
                              class="w-full py-3 bg-white/20 hover:bg-white/30 text-white rounded-xl font-bold backdrop-blur-sm flex justify-center items-center transition-all">
                            Open Cockpit →
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.no-scrollbar::-webkit-scrollbar { display: none; }
</style>
