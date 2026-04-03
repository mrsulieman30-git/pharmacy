<script setup>
import PatientPortalLayout from '@/Layouts/PatientPortalLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    AcademicCapIcon,
    BriefcaseIcon,
    BuildingOfficeIcon,
    ArrowLeftIcon,
    UserIcon,
    EnvelopeIcon,
    CheckBadgeIcon
} from '@heroicons/vue/24/outline';
import { SparklesIcon } from '@heroicons/vue/24/solid';

const props = defineProps({
    doctor: Object
});
</script>

<template>
    <Head :title="`Dr. ${doctor.name} - Profile`" />

    <PatientPortalLayout>
        <template #header>
            <div class="flex items-center gap-4">
                <Link :href="route('portal.appointments')" class="p-2 bg-white rounded-full shadow-sm hover:shadow-md transition text-slate-500 hover:text-indigo-600">
                    <ArrowLeftIcon class="w-5 h-5" />
                </Link>
                <h2 class="font-bold text-2xl text-slate-800 leading-tight">{{ $t('Doctor Profile') }}</h2>
            </div>
        </template>

        <div class="max-w-5xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
            <div class="bg-white rounded-[2rem] shadow-[0_20px_60px_-15px_rgba(79,70,229,0.15)] overflow-hidden border border-slate-100">
                <!-- Header / Backdrop -->
                <div class="h-40 bg-gradient-to-br from-indigo-500 via-purple-500 to-indigo-700 relative overflow-hidden">
                    <div class="absolute inset-0 bg-white/10 backdrop-blur-3xl mix-blend-overlay"></div>
                </div>

                <div class="px-8 pb-10">
                    <div class="relative flex flex-col md:flex-row gap-8 items-center md:items-end -mt-20 mb-10">
                        <!-- Avatar -->
                        <div class="w-40 h-40 rounded-[2rem] bg-white p-2 shadow-2xl relative">
                            <div class="w-full h-full rounded-3xl bg-slate-50 border border-slate-100 flex items-center justify-center text-slate-300">
                                <UserIcon class="w-20 h-20" />
                            </div>
                            <div class="absolute -bottom-2 -right-2 bg-emerald-500 text-white p-2 rounded-xl shadow-lg border-2 border-white">
                                <CheckBadgeIcon class="w-6 h-6" />
                            </div>
                        </div>

                        <div class="text-center md:text-left translate-y-2 flex-1">
                            <h1 class="text-4xl font-black text-slate-900 tracking-tight">Dr. {{ doctor.name }}</h1>
                            <div class="mt-4 flex flex-wrap items-center justify-center md:justify-start gap-3">
                                <span class="px-4 py-1.5 bg-indigo-50 text-indigo-700 font-bold rounded-full text-sm flex items-center gap-2 border border-indigo-100">
                                    <BuildingOfficeIcon class="w-4 h-4" />
                                    {{ doctor.speciality || 'General Practitioner' }}
                                </span>
                                <span v-if="doctor.qualifications" class="px-4 py-1.5 bg-purple-50 text-purple-700 font-bold rounded-full text-sm flex items-center gap-2 border border-purple-100">
                                    <AcademicCapIcon class="w-4 h-4" />
                                    {{ doctor.qualifications }}
                                </span>
                                <span v-if="doctor.experience_years" class="px-4 py-1.5 bg-emerald-50 text-emerald-700 font-bold rounded-full text-sm flex items-center gap-2 border border-emerald-100">
                                    <BriefcaseIcon class="w-4 h-4" />
                                    {{ doctor.experience_years }}+ Years
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 pt-8 border-t border-slate-100">

                        <!-- Left Column: AI Summary -->
                        <div class="lg:col-span-2 space-y-8">
                            <!-- AI Summary (If available) -->
                            <div v-if="doctor.ai_summary" class="bg-gradient-to-br from-indigo-50/80 to-purple-50/50 p-6 md:p-8 rounded-3xl border border-indigo-100 relative overflow-hidden group hover:shadow-xl hover:shadow-indigo-500/10 transition duration-500">
                                <div class="absolute top-0 right-0 p-6 opacity-5 group-hover:opacity-10 transition">
                                    <SparklesIcon class="w-48 h-48 text-indigo-500 translate-x-12 -translate-y-12 mix-blend-multiply" />
                                </div>
                                
                                <h3 class="text-sm font-black text-indigo-900 uppercase tracking-widest mb-6 flex items-center gap-2 relative z-10">
                                    <div class="p-1.5 bg-indigo-500 rounded-lg shadow-inner shadow-white/20"><SparklesIcon class="w-4 h-4 text-white"/></div>
                                    Meet the Doctor
                                </h3>
                                <div class="relative z-10 text-slate-700 leading-loose text-lg font-medium whitespace-pre-line">
                                    {{ doctor.ai_summary }}
                                </div>
                            </div>
                            <!-- Fallback Bio -->
                            <div v-else class="p-6 md:p-8 rounded-3xl bg-slate-50 border border-slate-100">
                                <h3 class="text-sm font-black text-slate-400 uppercase tracking-widest mb-4">{{ $t('About') }}</h3>
                                <p class="text-slate-600 leading-relaxed text-lg italic">
                                    {{ doctor.bio || `Dr. ${doctor.name} is a highly skilled medical professional dedicated to providing compassionate care. With extensive expertise in ${doctor.speciality || 'clinical practice'}, they focus on personalized treatment plans for every patient.` }}
                                </p>
                            </div>
                        </div>

                        <!-- Right Column: Quick Stats -->
                        <div class="space-y-6">
                            <div class="bg-white p-6 rounded-3xl shadow-[0_10px_40px_rgba(0,0,0,0.03)] border border-slate-100 flex items-start gap-4">
                                <div class="bg-blue-500 p-3 rounded-2xl text-white shadow-lg shadow-blue-500/30">
                                    <BuildingOfficeIcon class="w-6 h-6" />
                                </div>
                                <div>
                                    <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest">{{ $t('Department') }}</h3>
                                    <p class="text-xl font-black text-slate-800 mt-1">{{ doctor.department || 'General Med' }}</p>
                                </div>
                            </div>

                            <div class="bg-white p-6 rounded-3xl shadow-[0_10px_40px_rgba(0,0,0,0.03)] border border-slate-100 flex items-start gap-4">
                                <div class="bg-indigo-500 p-3 rounded-2xl text-white shadow-lg shadow-indigo-500/30">
                                    <BriefcaseIcon class="w-6 h-6" />
                                </div>
                                <div>
                                    <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest">{{ $t('Experience') }}</h3>
                                    <p class="text-xl font-black text-slate-800 mt-1 text-nowrap">{{ doctor.experience_years || '5' }}+ {{ $t('Years Active') }}</p>
                                </div>
                            </div>

                            <div class="bg-slate-50 p-6 rounded-3xl border border-slate-200 mt-6 relative overflow-hidden">
                                <div class="absolute -top-10 -right-10 opacity-5">
                                    <EnvelopeIcon class="w-40 h-40 text-slate-900" />
                                </div>
                                <h3 class="text-xs font-black text-slate-500 uppercase tracking-widest mb-4 text-center relative z-10">Care & Support</h3>
                                <Link :href="route('portal.appointments.create')" class="w-full px-6 py-4 bg-slate-900 border border-slate-800 text-white font-bold rounded-2xl shadow-xl shadow-slate-900/20 hover:bg-black transition-all transform active:scale-95 flex justify-center items-center gap-2 relative z-10">
                                    <span>Book Consultation</span>
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </PatientPortalLayout>
</template>
