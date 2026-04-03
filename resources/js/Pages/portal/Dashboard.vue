<script setup>
import PatientPortalLayout from '@/Layouts/PatientPortalLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    CalendarIcon,
    BanknotesIcon,
    ArrowRightIcon,
    ClockIcon,
    ShieldCheckIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    patient: Object,
    appointments: Array,
    bills: Array,
    stats: Object
});

const formatDate = (val) => new Date(val).toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' });
const formatTime = (val) => new Date(val).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
const formatCurrency = (val) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(val || 0);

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
    <Head title="Patient Dashboard" />

    <PatientPortalLayout>
        <template #header>
            <div class="flex items-center">
                <h2 class="text-2xl font-bold text-gray-800">
                    Hello, {{ patient?.first_name || 'Patient' }}!
                </h2>
            </div>
        </template>

        <div class="space-y-8">

            <!-- Welcome Banner -->
            <div class="bg-gradient-to-r from-blue-600 to-indigo-700 rounded-3xl p-8 text-white shadow-xl relative overflow-hidden">
                <div class="relative z-10">
                    <h3 class="text-3xl font-black mb-2">Your Health Hub</h3>
                    <p class="text-blue-100 max-w-xl text-lg">Access your appointments, lab results, and billing history all in one secure place.</p>
                    <div class="mt-6 flex gap-4">
                        <Link :href="route('portal.appointments.create')" class="bg-white text-blue-600 px-6 py-3 rounded-xl font-bold shadow-md hover:bg-blue-50 transition transform hover:-translate-y-0.5">
                            Book Appointment
                        </Link>
                        <Link :href="route('portal.bills')" class="bg-blue-500/30 text-white border border-white/30 px-6 py-3 rounded-xl font-bold hover:bg-blue-500/50 transition backdrop-blur-md">
                            Pay Bills
                        </Link>
                    </div>
                </div>
                <!-- Decor -->
                <div class="absolute right-0 bottom-0 opacity-10 transform translate-x-10 translate-y-10">
                    <ShieldCheckIcon class="w-64 h-64"/>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                <!-- Upcoming Appointments -->
                <div class="bg-white/80 backdrop-blur-xl rounded-3xl p-6 border border-white shadow-sm hover:shadow-md transition group">
                    <div class="flex justify-between items-start mb-6">
                        <div class="flex items-center gap-4">
                            <div class="p-3 bg-blue-100 text-blue-600 rounded-2xl group-hover:scale-110 transition-transform duration-300">
                                <CalendarIcon class="w-8 h-8"/>
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-slate-800">Appointments</h3>
                                <p class="text-xs text-slate-500 font-medium uppercase tracking-wide">Upcoming</p>
                            </div>
                        </div>
                        <Link :href="route('portal.appointments')" class="text-sm font-bold text-blue-600 hover:underline flex items-center bg-blue-50 px-3 py-1.5 rounded-lg transition">
                            View All <ArrowRightIcon class="w-4 h-4 ml-1"/>
                        </Link>
                    </div>

                    <div v-if="appointments && appointments.length > 0" class="space-y-3">
                        <div v-for="apt in appointments" :key="apt.id" class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm flex justify-between items-center">
                            <div class="flex items-center gap-3">
                                <div class="bg-slate-100 text-slate-600 px-3 py-2 rounded-xl text-center min-w-[60px]">
                                    <span class="block text-xs font-bold uppercase text-slate-400">{{ new Date(apt.appointment_time).toLocaleString('en-US', { month: 'short'}) }}</span>
                                    <span class="block text-lg font-black leading-none">{{ new Date(apt.appointment_time).getDate() }}</span>
                                </div>
                                <div>
                                    <div class="font-bold text-slate-800">Dr. {{ apt.clinician?.name }}</div>
                                    <div class="text-xs text-slate-500 flex items-center">
                                        <ClockIcon class="w-3 h-3 mr-1"/> {{ formatTime(apt.appointment_time) }}
                                    </div>
                                </div>
                            </div>
                            <div class="flex flex-col items-end gap-2">
                                <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-tighter border shadow-sm"
                                    :class="apt.status === 'Scheduled' ? 'bg-blue-50 text-blue-700 border-blue-100' : 'bg-amber-50 text-amber-700 border-amber-100'">
                                    {{ $t(apt.status) }}
                                </span>
                                <span v-if="apt.status === 'Scheduled' && getCountdown(apt.appointment_time)" class="text-[9px] font-bold text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded-lg border border-indigo-100">
                                    {{ getCountdown(apt.appointment_time) }}
                                </span>
                            </div>
                        </div>
                    </div>
                    <div v-else class="text-center py-8 text-slate-400 bg-slate-50/50 rounded-2xl border border-dashed border-slate-200">
                        No upcoming appointments.
                    </div>
                </div>

                <!-- Outstanding Bills -->
                <div class="bg-white/80 backdrop-blur-xl rounded-3xl p-6 border border-white shadow-sm hover:shadow-md transition group">
                    <div class="flex justify-between items-start mb-6">
                        <div class="flex items-center gap-4">
                            <div class="p-3 bg-green-100 text-green-600 rounded-2xl group-hover:scale-110 transition-transform duration-300">
                                <BanknotesIcon class="w-8 h-8"/>
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-slate-800">Billing</h3>
                                <p class="text-xs text-slate-500 font-medium uppercase tracking-wide">Pending Payments</p>
                            </div>
                        </div>
                        <Link :href="route('portal.bills')" class="text-sm font-bold text-green-600 hover:underline flex items-center bg-green-50 px-3 py-1.5 rounded-lg transition">
                            History <ArrowRightIcon class="w-4 h-4 ml-1"/>
                        </Link>
                    </div>

                    <div v-if="bills && bills.length > 0" class="space-y-3">
                        <div v-for="bill in bills" :key="bill.id" class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm flex justify-between items-center">
                            <div>
                                <div class="font-bold text-slate-800">Invoice #{{ String(bill.id).padStart(5, '0') }}</div>
                                <div class="text-xs text-slate-400">{{ formatDate(bill.created_at) }}</div>
                            </div>
                            <div class="text-right">
                                <div class="font-black text-lg text-red-500">{{ formatCurrency(bill.total_amount - bill.paid_amount) }}</div>
                                <div class="text-[10px] text-slate-400 uppercase font-bold tracking-wider">Due Amount</div>
                            </div>
                        </div>
                    </div>
                    <div v-else class="text-center py-8 text-slate-400 bg-slate-50/50 rounded-2xl border border-dashed border-slate-200">
                        No pending bills. You're all set!
                    </div>
                </div>

            </div>

        </div>
    </PatientPortalLayout>
</template>
