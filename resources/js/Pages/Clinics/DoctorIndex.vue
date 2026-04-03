<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { 
    BuildingOfficeIcon, 
    UsersIcon, 
    ArrowRightIcon, 
    MapPinIcon,
    ChevronRightIcon
} from '@heroicons/vue/24/outline';

const props = defineProps({
    clinics: Array,
});
</script>

<template>
    <Head title="Our Clinics" />

    <AuthenticatedLayout>
        <template #header>
            Hospital Clinics & Centers
        </template>

        <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8 space-y-8">
            <!-- Hero Section -->
            <div class="relative overflow-hidden bg-white rounded-3xl p-8 shadow-sm border border-slate-100 flex flex-col md:flex-row items-center justify-between gap-8">
                <div class="relative z-10 max-w-2xl">
                    <h2 class="text-3xl font-black text-slate-800 tracking-tight mb-4">Interdisciplinary Excellence</h2>
                    <p class="text-slate-500 font-medium leading-relaxed italic">
                        Explore our specialized clinics and collaborative centers. Click any clinic to view clinical trends, staff distribution, and operational metrics.
                    </p>
                </div>
                <div class="relative group">
                    <div class="absolute -inset-4 bg-indigo-500/10 rounded-full blur-2xl group-hover:bg-indigo-500/20 transition-all duration-500"></div>
                    <BuildingOfficeIcon class="w-24 h-24 text-indigo-600 relative z-10" />
                </div>
            </div>

            <!-- Clinic Cards Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div v-for="clinic in clinics" :key="clinic.id" class="group relative bg-white rounded-3xl p-6 shadow-sm border border-slate-100 hover:shadow-xl hover:shadow-indigo-500/5 hover:-translate-y-1 transition-all duration-500 cursor-pointer overflow-hidden">
                    <Link :href="route('clinics.show', clinic.id)" class="absolute inset-0 z-10"></Link>
                    
                    <!-- Card Background Glow -->
                    <div class="absolute -right-8 -top-8 w-32 h-32 bg-indigo-50 rounded-full opacity-0 group-hover:opacity-100 transition-opacity duration-500 blur-2xl"></div>

                    <div class="relative z-20">
                        <div class="flex items-start justify-between mb-6">
                            <div class="p-3 bg-slate-50 rounded-2xl group-hover:bg-indigo-600 group-hover:text-white transition-colors duration-500">
                                <BuildingOfficeIcon class="w-8 h-8" />
                            </div>
                            <span class="text-[10px] font-black uppercase tracking-widest text-slate-400 font-mono bg-slate-50 px-2.5 py-1 rounded-full group-hover:bg-indigo-50 group-hover:text-indigo-600 transition-colors">
                                {{ clinic.code || 'NO-CODE' }}
                            </span>
                        </div>

                        <h3 class="text-xl font-black text-slate-800 mb-2 group-hover:text-indigo-700 transition-colors">{{ clinic.name }}</h3>
                        <div class="flex items-center gap-2 text-slate-400 text-xs font-bold uppercase tracking-wide mb-4">
                            <MapPinIcon class="w-4 h-4" />
                            {{ clinic.location || 'Building A, Floor 2' }}
                        </div>

                        <div class="flex items-center justify-between pt-6 border-t border-slate-50">
                            <div class="flex items-center gap-1.5">
                                <UsersIcon class="w-4 h-4 text-slate-400" />
                                <span class="text-sm font-bold text-slate-600">{{ clinic.users_count }} <span class="text-[10px] font-black text-slate-400 uppercase">Doctors</span></span>
                            </div>
                            <div class="flex items-center gap-1 text-indigo-600 font-black text-xs uppercase tracking-widest group-hover:translate-x-1 transition-transform">
                                Explore <ChevronRightIcon class="w-4 h-4" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div v-if="clinics.length === 0" class="text-center py-20 bg-white rounded-3xl border border-dashed border-slate-200">
                <BuildingOfficeIcon class="w-16 h-16 text-slate-200 mx-auto mb-4" />
                <p class="text-slate-400 font-black uppercase tracking-widest text-sm">No clinics registered in the system</p>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
