<script setup>
import { Link, Head } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import {
    UserIcon,
    BriefcaseIcon,
    PencilSquareIcon,
    ArrowLeftIcon,
    BanknotesIcon,
    CalendarDaysIcon,
    IdentificationIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    user: { type: Object, required: true },
});

const fmtDate = (d) => {
    if (!d) return '—';
    return new Date(d).toLocaleDateString('en-US', {
        year: 'numeric', month: 'long', day: 'numeric'
    });
};

const formatCurrency = (val) => {
    return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(val || 0);
};

const getRoleStyle = (role) => {
    const styles = {
        admin: 'bg-slate-800 text-white ring-slate-500/30',
        doctor: 'bg-indigo-100 text-indigo-700 ring-indigo-500/20',
        nurse: 'bg-emerald-100 text-emerald-700 ring-emerald-500/20',
        pharmacy: 'bg-orange-100 text-orange-700 ring-orange-500/20',
        lab: 'bg-purple-100 text-purple-700 ring-purple-500/20',
        clerk: 'bg-gray-100 text-gray-700 ring-gray-500/20'
    };
    return styles[role] || 'bg-slate-100 text-slate-600 ring-slate-500/20';
};
</script>

<template>
    <Head :title="user.name" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-[#F8FAFC] p-6 lg:p-10 flex justify-center font-sans">
            <div class="w-full max-w-4xl">

                <div class="flex items-center justify-between mb-8">
                    <Link :href="route('users.index')" class="flex items-center text-slate-500 hover:text-slate-800 transition font-bold text-sm">
                        <div class="p-2 bg-white rounded-lg shadow-sm border border-slate-200 mr-3">
                            <ArrowLeftIcon class="w-4 h-4"/>
                        </div>
                        Back to Directory
                    </Link>
                    <Link :href="route('users.edit', user.id)" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl font-bold shadow-lg shadow-indigo-500/30 flex items-center transition transform hover:-translate-y-0.5">
                        <PencilSquareIcon class="w-4 h-4 mr-2"/> Edit Profile
                    </Link>
                </div>

                <div class="bg-white rounded-3xl shadow-[0_20px_50px_rgba(8,_112,_184,_0.07)] border border-slate-100 overflow-hidden relative">

                    <div class="h-32 bg-gradient-to-r from-slate-100 to-slate-200 w-full relative overflow-hidden">
                        <div class="absolute -right-10 -top-10 w-64 h-64 bg-white/30 rounded-full blur-3xl"></div>
                        <div class="absolute -left-10 bottom-0 w-40 h-40 bg-indigo-500/10 rounded-full blur-2xl"></div>
                    </div>

                    <div class="px-8 lg:px-12 pb-10">

                        <div class="relative -mt-16 mb-6 flex flex-col md:flex-row items-center md:items-end gap-6 text-center md:text-left">
                            <div class="relative">
                                <img :src="user.photo_url || `https://ui-avatars.com/api/?name=${user.name}&background=random`"
                                     class="w-32 h-32 rounded-full border-4 border-white shadow-xl bg-white object-cover" />
                                <div class="absolute bottom-2 right-2 w-6 h-6 bg-green-500 border-4 border-white rounded-full shadow-sm" title="Active"></div>
                            </div>

                            <div class="flex-1 mb-2">
                                <h1 class="text-3xl font-black text-slate-800 tracking-tight">{{ user.name }}</h1>
                                <div class="flex flex-wrap items-center justify-center md:justify-start gap-3 mt-2">
                                    <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider ring-1 ring-inset" :class="getRoleStyle(user.role)">
                                        {{ user.role }}
                                    </span>
                                    <span class="text-slate-400 text-sm font-medium flex items-center">
                                        <div class="w-1 h-1 rounded-full bg-slate-300 mr-3"></div>
                                        {{ user.email }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mt-10">

                            <div class="space-y-6">
                                <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest flex items-center gap-2 mb-4">
                                    <BriefcaseIcon class="w-4 h-4"/> Professional Info
                                </h3>

                                <div class="bg-slate-50 rounded-2xl p-5 border border-slate-100 space-y-4">
                                    <div class="flex justify-between items-center border-b border-slate-200 pb-3 last:border-0 last:pb-0">
                                        <span class="text-sm font-bold text-slate-500">Department</span>
                                        <span class="text-sm font-bold text-slate-800">{{ user.speciality || 'General Staff' }}</span>
                                    </div>
                                    <div v-if="['doctor', 'clinician'].includes(user.role)" class="flex justify-between items-center border-b border-slate-200 pb-3 last:border-0 last:pb-0">
                                        <span class="text-sm font-bold text-slate-500">Consultation Fee</span>
                                        <span class="text-sm font-bold text-indigo-600">{{ formatCurrency(user.consultation_fee) }}</span>
                                    </div>
                                    <div class="flex justify-between items-center border-b border-slate-200 pb-3 last:border-0 last:pb-0">
                                        <span class="text-sm font-bold text-slate-500">Employment Type</span>
                                        <span class="text-sm font-bold text-slate-800">{{ user.employment_type || 'Full-time' }}</span>
                                    </div>
                                    <div class="flex justify-between items-center">
                                        <span class="text-sm font-bold text-slate-500">Date Joined</span>
                                        <span class="text-sm font-bold text-slate-800">{{ fmtDate(user.created_at) }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="space-y-6">
                                <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest flex items-center gap-2 mb-4">
                                    <BanknotesIcon class="w-4 h-4"/> Compensation
                                </h3>

                                <div class="bg-slate-50 rounded-2xl p-5 border border-slate-100 space-y-4">
                                    <div class="flex justify-between items-center border-b border-slate-200 pb-3 last:border-0 last:pb-0">
                                        <span class="text-sm font-bold text-slate-500">Model</span>
                                        <span class="text-sm font-bold text-slate-800">{{ user.compensation_type || 'Salary' }}</span>
                                    </div>

                                    <div v-if="user.fixed_salary > 0" class="flex justify-between items-center border-b border-slate-200 pb-3 last:border-0 last:pb-0">
                                        <span class="text-sm font-bold text-slate-500">Base Salary</span>
                                        <span class="text-sm font-black text-slate-800">{{ formatCurrency(user.fixed_salary) }}</span>
                                    </div>

                                    <div v-if="user.commission_percentage > 0" class="flex justify-between items-center border-b border-slate-200 pb-3 last:border-0 last:pb-0">
                                        <span class="text-sm font-bold text-slate-500">Commission</span>
                                        <span class="text-sm font-black text-green-600">{{ user.commission_percentage }}%</span>
                                    </div>

                                    <div v-if="user.shift_rate > 0" class="flex justify-between items-center border-b border-slate-200 pb-3 last:border-0 last:pb-0">
                                        <span class="text-sm font-bold text-slate-500">Shift Rate</span>
                                        <span class="text-sm font-black text-slate-800">{{ formatCurrency(user.shift_rate) }} / shift</span>
                                    </div>

                                    <div class="flex justify-between items-center">
                                        <span class="text-sm font-bold text-slate-500">Pay Date</span>
                                        <span class="text-xs bg-white border border-slate-200 px-2 py-1 rounded font-mono text-slate-600">
                                            Day {{ user.salary_due_day || 1 }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                        </div>

                        <div class="mt-10 pt-6 border-t border-slate-100 flex flex-col md:flex-row justify-between items-center text-xs text-slate-400 gap-4">
                            <div class="flex items-center gap-2">
                                <IdentificationIcon class="w-4 h-4"/>
                                System ID: <span class="font-mono text-slate-500">{{ String(user.id).padStart(6, '0') }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <CalendarDaysIcon class="w-4 h-4"/>
                                Last Updated: <span class="text-slate-500">{{ fmtDate(user.updated_at) }}</span>
                            </div>
                        </div>

                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
