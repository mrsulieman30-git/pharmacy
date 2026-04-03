<script setup>
import PatientPortalLayout from '@/Layouts/PatientPortalLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    CalendarIcon,
    UserIcon,
    ClockIcon,
    MapPinIcon,
    ArrowRightIcon,
    ExclamationCircleIcon
} from '@heroicons/vue/24/outline';

const props = defineProps({
    appointments: Object,
});

const getStatusStyles = (status) => {
    const map = {
        'Scheduled': 'bg-blue-50 text-blue-700 border-blue-100',
        'Completed': 'bg-emerald-50 text-emerald-700 border-emerald-100',
        'Cancelled': 'bg-rose-50 text-rose-700 border-rose-100',
        'Requested': 'bg-amber-50 text-amber-700 border-amber-100',
        'No Show': 'bg-slate-50 text-slate-700 border-slate-100',
    };
    return map[status] || 'bg-gray-50 text-gray-700 border-gray-100';
};

const formatDate = (val) => new Date(val).toLocaleDateString(undefined, { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' });
const formatTime = (val) => new Date(val).toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' });

const getCountdown = (dateString) => {
    const now = new Date();
    const aptDate = new Date(dateString);
    const diff = aptDate - now;
    if (diff <= 0) return null;

    const days = Math.floor(diff / (1000 * 60 * 60 * 24));
    const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
    
    if (days > 1) return `${days}d ${hours}h`;
    if (days === 1) return `1d ${hours}h`;
    return `${hours}h remaining`;
};
</script>

<template>
    <Head :title="$t('My Appointments')" />

    <PatientPortalLayout>
        <template #header>
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <h2 class="font-black text-3xl text-slate-800 tracking-tight">{{ $t('My Appointments') }}</h2>
                <Link :href="route('portal.appointments.create')" class="inline-flex items-center px-6 py-3 bg-indigo-600 text-white font-bold rounded-xl shadow-lg shadow-indigo-100 hover:bg-indigo-700 transition transform hover:-translate-y-0.5">
                    <CalendarIcon class="w-5 h-5 mr-2" />
                    {{ $t('Book New Appointment') }}
                </Link>
            </div>
        </template>

        <div class="py-6">
            <div v-if="appointments.data.length === 0" class="bg-white rounded-3xl p-12 text-center border-2 border-dashed border-slate-100">
                <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-6">
                    <CalendarIcon class="w-10 h-10 text-slate-300" />
                </div>
                <h3 class="text-xl font-bold text-slate-700">{{ $t('No Appointments Found') }}</h3>
                <p class="text-slate-500 mt-2 max-w-xs mx-auto">{{ $t('You haven\'t scheduled any appointments yet. Start your journey by booking a consultation.') }}</p>
                <Link :href="route('portal.appointments.create')" class="mt-8 inline-block text-indigo-600 font-bold hover:underline">
                    {{ $t('Schedule your first visit') }} →
                </Link>
            </div>

            <div v-else class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div v-for="apt in appointments.data" :key="apt.id" class="group bg-white rounded-3xl border border-slate-100 shadow-sm hover:shadow-xl transition-all duration-300 overflow-hidden flex flex-col sm:flex-row">
                    <!-- Left Strip: Date -->
                    <div class="sm:w-32 bg-slate-50 p-6 flex flex-col items-center justify-center text-center border-b sm:border-b-0 sm:border-r border-slate-100 group-hover:bg-indigo-50 transition-colors">
                        <span class="text-xs font-black text-slate-400 uppercase tracking-widest">{{ new Date(apt.appointment_time).toLocaleString(undefined, { month: 'short' }) }}</span>
                        <span class="text-3xl font-black text-slate-800">{{ new Date(apt.appointment_time).getDate() }}</span>
                        <span class="text-xs font-bold text-slate-500 mt-1">{{ new Date(apt.appointment_time).getFullYear() }}</span>
                    </div>

                    <!-- Right Body -->
                    <div class="flex-1 p-6">
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <Link :href="route('portal.doctors.show', apt.clinician.id)" class="text-lg font-black text-slate-800 hover:text-indigo-600 transition flex items-center gap-2">
                                    Dr. {{ apt.clinician.name }}
                                    <ArrowRightIcon class="w-4 h-4 opacity-0 group-hover:opacity-100 transition-all transform translate-x--2 group-hover:translate-x-0" />
                                </Link>
                                <p class="text-sm text-slate-500 font-medium">{{ apt.clinician.speciality || 'General Practitioner' }}</p>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-tighter border" :class="getStatusStyles(apt.status)">
                                    {{ $t(apt.status) }}
                                </span>
                                <span v-if="apt.status === 'Scheduled' && getCountdown(apt.appointment_time)" class="text-[10px] font-bold text-indigo-600 bg-indigo-50 px-2 py-1 rounded-lg border border-indigo-100 animate-pulse">
                                    {{ getCountdown(apt.appointment_time) }}
                                </span>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4 mb-6">
                            <div class="flex items-center gap-2 text-slate-600">
                                <ClockIcon class="w-4 h-4 text-indigo-400" />
                                <span class="text-xs font-bold">{{ formatTime(apt.appointment_time) }}</span>
                            </div>
                            <div class="flex items-center gap-2 text-slate-600">
                                <MapPinIcon class="w-4 h-4 text-indigo-400" />
                                <span class="text-xs font-bold">{{ apt.clinic?.name || 'Main Clinic' }}</span>
                            </div>
                        </div>

                        <div v-if="apt.reason_for_visit" class="bg-slate-50 p-3 rounded-xl border border-slate-100 flex items-start gap-3">
                            <ExclamationCircleIcon class="w-4 h-4 text-slate-400 mt-0.5" />
                            <p class="text-xs text-slate-600 leading-relaxed italic line-clamp-2">
                                {{ apt.reason_for_visit }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div v-if="appointments.links && appointments.links.length > 3" class="mt-12 flex justify-center">
                <Pagination :links="appointments.links" />
            </div>
        </div>
    </PatientPortalLayout>
</template>
