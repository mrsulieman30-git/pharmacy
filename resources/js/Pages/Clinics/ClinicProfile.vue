<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { 
    BuildingOfficeIcon, 
    UsersIcon, 
    MapPinIcon, 
    ArrowLeftIcon,
    ChartBarIcon,
    UserCircleIcon,
    CalendarDaysIcon,
    ClockIcon,
    AcademicCapIcon
} from '@heroicons/vue/24/outline';

const props = defineProps({
    clinic: Object,
    analytics: Object,
});

// Format analytical data for trend display (simple bar simulation)
const maxCount = Math.max(...props.analytics.monthly_trend.map(d => d.count), 1);
</script>

<template>
    <Head :title="clinic.name + ' Profile'" />

    <AuthenticatedLayout>
        <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
            <!-- Breadcrumbs & Back -->
            <div class="mb-8">
                <Link :href="route('clinics.index')" class="text-slate-400 hover:text-indigo-600 transition-colors flex items-center gap-2 group">
                    <div class="p-2 bg-white rounded-lg shadow-sm group-hover:bg-indigo-50 transition-colors">
                        <ArrowLeftIcon class="w-4 h-4" />
                    </div>
                    <span class="text-xs font-black uppercase tracking-widest">Back to Clinics</span>
                </Link>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
                
                <!-- Profile Sidebar: Info & Quick Stats -->
                <div class="space-y-6">
                    <div class="bg-white rounded-3xl p-8 shadow-sm border border-slate-100 relative overflow-hidden">
                        <!-- Decorative Header -->
                        <div class="absolute top-0 right-0 w-32 h-32 bg-indigo-50/50 rounded-bl-full -mr-8 -mt-8 -z-0 blur-2xl opacity-100"></div>

                        <div class="relative z-10 flex flex-col items-center text-center">
                            <div class="w-20 h-20 bg-indigo-600 rounded-3xl shadow-lg shadow-indigo-200 flex items-center justify-center text-white mb-6 transform -rotate-3 hover:rotate-0 transition-transform duration-500">
                                <BuildingOfficeIcon class="w-10 h-10" />
                            </div>
                            <h2 class="text-2xl font-black text-slate-800 tracking-tight leading-tight mb-2">{{ clinic.name }}</h2>
                            <span class="px-3 py-1 bg-slate-50 text-slate-400 font-mono font-black text-[10px] uppercase tracking-widest rounded-full mb-6 italic">{{ clinic.code }}</span>

                            <!-- Key Contact Points -->
                            <div class="w-full space-y-4">
                                <div class="flex items-center gap-4 p-4 bg-slate-50/50 rounded-2xl border border-slate-50 text-left">
                                    <div class="p-2 bg-white rounded-xl shadow-sm"><MapPinIcon class="w-5 h-5 text-indigo-500" /></div>
                                    <div>
                                        <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Department Location</p>
                                        <p class="text-sm font-bold text-slate-700">{{ clinic.location || 'North Wing, Floor 3' }}</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-4 p-4 bg-slate-50/50 rounded-2xl border border-slate-50 text-left">
                                    <div class="p-2 bg-white rounded-xl shadow-sm"><ClockIcon class="w-5 h-5 text-indigo-500" /></div>
                                    <div>
                                        <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Current Wait Time</p>
                                        <p class="text-sm font-bold text-slate-700">{{ analytics.avg_wait_time }} Minutes <span class="text-xs text-slate-400">(Avg)</span></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Metrics -->
                    <div class="grid grid-cols-2 gap-4">
                        <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-100 overflow-hidden relative">
                            <ChartBarIcon class="w-12 h-12 text-indigo-500/5 absolute -right-2 -bottom-2" />
                            <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Total Case Load</p>
                            <p class="text-2xl font-black text-slate-800 font-mono">{{ analytics.total_patients }}</p>
                        </div>
                        <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-100 overflow-hidden relative">
                            <UsersIcon class="w-12 h-12 text-indigo-500/5 absolute -right-2 -bottom-2" />
                            <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Active Team</p>
                            <p class="text-2xl font-black text-slate-800 font-mono">{{ clinic.users.length }}</p>
                        </div>
                    </div>
                </div>

                <!-- Main Section: Trends & Team -->
                <div class="lg:col-span-2 space-y-8">
                    
                    <!-- Analytics: Volume Trends -->
                    <div class="bg-white rounded-3xl p-8 shadow-sm border border-slate-100">
                        <div class="flex items-center justify-between mb-10">
                            <h3 class="text-xl font-black text-slate-800 flex items-center gap-3 tracking-tight">
                                <span class="w-1.5 h-6 bg-indigo-600 rounded-full"></span>
                                Clinical Volume Trends
                            </h3>
                            <div class="flex items-center gap-2 text-indigo-600 bg-indigo-50 px-3 py-1.5 rounded-xl font-black text-[10px] uppercase tracking-widest">
                                <CalendarDaysIcon class="w-4 h-4" /> Last 6 Months
                            </div>
                        </div>

                        <!-- Mini Chart (Simulated with div bars) -->
                        <div class="flex items-end justify-between h-48 gap-4 px-4 overflow-x-auto pb-4">
                            <div v-for="data in analytics.monthly_trend" :key="data.month" class="flex-1 flex flex-col items-center gap-3 min-w-[50px] group">
                                <div class="w-full bg-slate-50 rounded-xl relative overflow-hidden transition-all duration-500 hover:bg-indigo-50" style="height: 100%;">
                                    <div 
                                        class="absolute bottom-0 left-0 w-full bg-indigo-100 rounded-xl group-hover:bg-indigo-600 transition-all duration-700 ease-out"
                                        :style="{ height: (data.count / maxCount * 100) + '%' }"
                                    ></div>
                                    <div class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                                        <span class="text-xs font-black text-white bg-indigo-800/80 px-2 py-1 rounded shadow-lg">{{ data.count }}</span>
                                    </div>
                                </div>
                                <span class="text-[10px] font-black uppercase tracking-widest text-slate-400">{{ data.month }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Clinical Team: Assigned Doctors -->
                    <div class="bg-white rounded-3xl p-8 shadow-sm border border-slate-100">
                        <div class="flex items-center justify-between mb-8">
                            <h3 class="text-xl font-black text-slate-800 flex items-center gap-3 tracking-tight">
                                <span class="w-1.5 h-6 bg-indigo-600 rounded-full"></span>
                                Medical Team Profiles
                            </h3>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div v-for="user in clinic.users" :key="user.id" class="flex items-center gap-4 p-5 bg-slate-50 rounded-2xl border border-transparent hover:border-indigo-100 hover:bg-white hover:shadow-xl hover:shadow-indigo-500/5 transition-all duration-300 group cursor-pointer group relative">
                                <Link :href="route('users.show', user.id)" class="absolute inset-0 z-10"></Link>
                                <div class="w-14 h-14 bg-white rounded-2xl flex items-center justify-center text-slate-400 border border-slate-100 group-hover:bg-indigo-600 group-hover:text-white group-hover:border-transparent transition-all duration-300 shadow-sm relative overflow-hidden group">
                                    <UserCircleIcon class="w-10 h-10 group-hover:scale-110 transition-transform duration-500" />
                                </div>
                                <div>
                                    <h4 class="text-base font-black text-slate-800 group-hover:text-indigo-700 transition-colors leading-tight">{{ user.name }}</h4>
                                    <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1 flex items-center gap-1">
                                        <AcademicCapIcon class="w-3 h-3 text-indigo-400" /> {{ user.role }}
                                    </p>
                                    <div class="text-[9px] text-indigo-600 bg-white px-2 py-0.5 rounded-full border border-indigo-50 inline-block font-black shadow-sm group-hover:bg-indigo-600 group-hover:text-white transition-colors">
                                        View Profile
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
