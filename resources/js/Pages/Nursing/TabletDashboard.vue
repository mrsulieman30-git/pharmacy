<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { 
    UserIcon, CalendarIcon, BeakerIcon, 
    ExclamationTriangleIcon, CheckCircleIcon, 
    ClockIcon, HeartIcon, BoltIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    admissions: { type: Array, default: () => [] }
});

const searchQuery = ref('');

const filteredAdmissions = computed(() => {
    return props.admissions.filter(adm => 
        adm.patient?.name?.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
        adm.bed?.name?.toLowerCase().includes(searchQuery.value.toLowerCase())
    );
});

const getNews2Color = (score) => {
    if (score >= 7) return 'bg-red-500 text-white';
    if (score >= 5) return 'bg-orange-500 text-white';
    if (score >= 1) return 'bg-amber-400 text-slate-800';
    return 'bg-emerald-500 text-white';
};

const getNews2Bg = (score) => {
    if (score >= 7) return 'bg-red-50 border-red-200';
    if (score >= 5) return 'bg-orange-50 border-orange-200';
    if (score >= 1) return 'bg-amber-50 border-amber-200';
    return 'bg-emerald-50 border-emerald-200';
};
</script>

<template>
    <Head title="Nursing Tablet Dashboard" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between w-full">
                <h2 class="font-black text-xl text-slate-800 flex items-center gap-2">
                    <BoltIcon class="w-6 h-6 text-yellow-500"/> Tablet Station
                </h2>
                <input v-model="searchQuery" placeholder="Search bed or patient..." class="px-4 py-2 text-sm rounded-xl border border-slate-200 bg-white shadow-sm focus:border-indigo-400 focus:ring-indigo-200 w-64" />
            </div>
        </template>

        <div class="py-4 max-w-[98%] mx-auto pb-24">
            <!-- Grid optimized for 10" Tablets -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                
                <div v-for="adm in filteredAdmissions" :key="adm.id" 
                    :class="['rounded-3xl p-5 border shadow-sm transition-all hover:shadow-md cursor-pointer flex flex-col', 
                        getNews2Bg(adm.news2_score ?? 0)]">
                    
                    <!-- Header: Patient & Bed -->
                    <div class="flex items-start justify-between mb-4">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 bg-white rounded-2xl flex items-center justify-center flex-shrink-0 shadow-sm border border-slate-100">
                                <UserIcon class="w-6 h-6 text-slate-500" />
                            </div>
                            <div>
                                <h3 class="font-black text-slate-800 text-base leading-tight">{{ adm.patient?.name }}</h3>
                                <p class="text-xs text-slate-500 font-bold mt-0.5">{{ adm.patient?.uhid }} • {{ adm.patient?.gender }}</p>
                            </div>
                        </div>
                        <div class="px-3 py-1.5 bg-white font-black text-xs rounded-xl border border-slate-200 shadow-sm text-indigo-700">
                            {{ adm.bed?.name ?? 'No Bed' }}
                        </div>
                    </div>

                    <div class="h-px bg-slate-200/60 mb-4"></div>

                    <!-- Vitals Summary -->
                    <div class="grid grid-cols-3 gap-2 mb-4">
                        <div class="bg-white/80 backdrop-blur-sm rounded-xl p-2 text-center border border-white/40">
                            <p class="text-[10px] text-slate-400 font-bold uppercase">HR</p>
                            <p class="font-black text-slate-700 text-sm flex items-center justify-center gap-1">
                                <HeartIcon class="w-3 h-3 text-red-500" /> {{ adm.patient?.vitals?.[0]?.heart_rate ?? '--' }}
                            </p>
                        </div>
                        <div class="bg-white/80 backdrop-blur-sm rounded-xl p-2 text-center border border-white/40">
                            <p class="text-[10px] text-slate-400 font-bold uppercase">BP</p>
                            <p class="font-black text-slate-700 text-sm">
                                {{ adm.patient?.vitals?.[0]?.bp_systolic ?? '--' }}/{{ adm.patient?.vitals?.[0]?.bp_diastolic ?? '--' }}
                            </p>
                        </div>
                        <div class="bg-white/80 backdrop-blur-sm rounded-xl p-2 text-center border border-white/40">
                            <p class="text-[10px] text-slate-400 font-bold uppercase">Temp</p>
                            <p class="font-black text-slate-700 text-sm">
                                {{ adm.patient?.vitals?.[0]?.temperature ?? '--' }}°C
                            </p>
                        </div>
                    </div>

                    <!-- News2 Alert Badge -->
                    <div v-if="adm.news2_score >= 1" class="mb-4 flex items-center justify-between px-3 py-2 rounded-xl text-xs font-bold shadow-sm" :class="getNews2Color(adm.news2_score)">
                        <div class="flex items-center gap-1.5">
                            <ExclamationTriangleIcon class="w-4 h-4" /> NEWS2 ALERT Score:
                        </div>
                        <span class="text-base font-black">{{ adm.news2_score }}</span>
                    </div>

                    <!-- Task Queue (Large Touch Targets) -->
                    <div class="space-y-2 mt-auto">
                        <div class="bg-white rounded-2xl p-3 border border-slate-100 flex items-center justify-between shadow-sm">
                            <div class="flex items-center gap-2">
                                <ClockIcon class="w-5 h-5 text-indigo-500" />
                                <div>
                                    <p class="text-xs font-bold text-slate-700">Next Med</p>
                                    <p class="text-[10px] text-slate-400">
                                        {{ adm.next_medication_time ? new Date(adm.next_medication_time).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'}) : 'None Scheduled' }}
                                    </p>
                                </div>
                            </div>
                            <Link :href="route('ipd.patient.dashboard', adm.id)" class="px-3 py-1 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold text-xs rounded-lg transition">
                                Give
                            </Link>
                        </div>

                        <!-- Vitals check -->
                        <div class="bg-white rounded-2xl p-3 border border-slate-100 flex items-center justify-between shadow-sm">
                            <div class="flex items-center gap-2">
                                <BeakerIcon class="w-5 h-5 text-emerald-500" />
                                <div>
                                    <p class="text-xs font-bold text-slate-700">Audit Vitals</p>
                                    <p class="text-[10px] text-slate-400">Check schedule standards</p>
                                </div>
                            </div>
                            <Link :href="route('patients.vitals.create', adm.patient_id)" class="px-3 py-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold text-xs rounded-lg transition">
                                Add
                            </Link>
                        </div>
                    </div>

                    <!-- Footer Details -->
                    <div class="flex items-center justify-between mt-4 pt-3 border-t border-slate-200/40 text-[10px] text-slate-400 font-bold">
                        <span>Admitted: {{ new Date(adm.admission_time).toLocaleDateString() }}</span>
                        <Link :href="route('ipd.patient.dashboard', adm.id)" class="text-indigo-600 hover:underline">View Chart →</Link>
                    </div>

                </div>

                <div v-if="!filteredAdmissions.length" class="col-span-full text-center text-slate-400 py-16">
                    No admitted patients found for this station filter view.
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
