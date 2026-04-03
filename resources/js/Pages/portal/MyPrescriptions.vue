<script setup>
import PatientPortalLayout from '@/Layouts/PatientPortalLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    ClipboardDocumentListIcon,
    CalendarIcon,
    UserIcon,
    BoltIcon,
    ClockIcon,
    CheckCircleIcon
} from '@heroicons/vue/24/outline';

const props = defineProps({
    prescriptions: Object,
});

const formatDate = (dateString) => {
    return new Date(dateString).toLocaleDateString(undefined, {
        weekday: 'short',
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
};
</script>

<template>
    <Head :title="$t('My Prescriptions')" />

    <PatientPortalLayout>
        <template #header>
            <h2 class="font-black text-3xl text-slate-800 tracking-tight">{{ $t('My Prescriptions') }}</h2>
        </template>

        <div class="py-6">
            <!-- Informational Banner -->
            <div class="bg-emerald-50 border border-emerald-100 rounded-3xl p-8 mb-8 flex items-start gap-6 shadow-sm">
                <div class="bg-emerald-100 p-4 rounded-2xl text-emerald-600">
                    <ClipboardDocumentListIcon class="w-8 h-8" />
                </div>
                <div>
                    <h3 class="text-xl font-bold text-emerald-900">{{ $t('Your Medication History') }}</h3>
                    <p class="text-emerald-700 mt-2 text-sm leading-relaxed max-w-2xl font-medium">
                        {{ $t('Below is a record of medications prescribed to you during your visits. Always follow the specific instructions provided by your doctor or pharmacist.') }}
                    </p>
                </div>
            </div>

            <div v-if="!prescriptions.data || prescriptions.data.length === 0" class="bg-white rounded-3xl border-2 border-dashed border-slate-100 p-16 text-center">
                <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-6">
                    <ClipboardDocumentListIcon class="w-10 h-10 text-slate-300" />
                </div>
                <h3 class="text-xl font-bold text-slate-700">{{ $t('No Prescriptions Found') }}</h3>
                <p class="text-slate-500 mt-2 max-w-xs mx-auto">{{ $t('You don\'t have any prescription records in your patient portal yet.') }}</p>
            </div>

            <div v-else class="space-y-8">
                <div v-for="prescription in prescriptions.data" :key="prescription.id" class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden hover:shadow-md transition-shadow">
                    
                    <!-- Prescription Header -->
                    <div class="bg-slate-50/50 px-8 py-5 border-b border-slate-100 flex flex-col md:flex-row md:justify-between md:items-center gap-4">
                        <div class="flex items-center gap-4">
                            <div class="bg-white p-3 rounded-2xl border border-slate-100 shadow-sm text-slate-400">
                                <CalendarIcon class="w-6 h-6" />
                            </div>
                            <div>
                                <h4 class="font-black text-slate-800 text-lg tracking-tight">{{ formatDate(prescription.created_at) }}</h4>
                                <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ $t('Order #') }}{{ prescription.id }}</span>
                            </div>
                        </div>

                        <Link :href="route('portal.doctors.show', prescription.doctor?.id || 0)" class="flex items-center gap-3 text-sm text-slate-600 bg-white px-5 py-2.5 rounded-2xl border border-slate-100 shadow-sm hover:text-indigo-600 transition group">
                            <UserIcon class="w-4 h-4 text-emerald-500" />
                            <span class="font-bold">Dr. {{ prescription.doctor?.name || $t('Hospital Staff') }}</span>
                            <BoltIcon class="w-3.5 h-3.5 opacity-0 group-hover:opacity-100 transition-opacity" />
                        </Link>
                    </div>

                    <!-- Medication List -->
                    <div class="p-8">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div v-for="item in prescription.items" :key="item.id" class="flex items-start gap-4 p-5 rounded-2xl border border-slate-50 bg-slate-50/30 hover:bg-white hover:shadow-lg hover:shadow-slate-100 transition-all group/item">
                                <div class="mt-1 w-2.5 h-2.5 rounded-full bg-emerald-400 group-hover/item:scale-125 transition-transform shadow-[0_0_12px_rgba(52,211,153,0.6)]"></div>
                                <div class="flex-1">
                                    <h5 class="font-black text-slate-800 text-lg leading-tight mb-3">
                                        {{ item.service?.name || 'Unknown Medication' }}
                                    </h5>

                                    <div class="flex flex-wrap gap-2">
                                        <div v-if="item.dosage" class="inline-flex items-center px-3 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-tighter bg-white text-slate-600 border border-slate-100 shadow-sm">
                                            {{ $t('Dosage') }}: {{ item.dosage }}
                                        </div>
                                        <div v-if="item.quantity" class="inline-flex items-center px-3 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-tighter bg-emerald-50 text-emerald-700 border border-emerald-100">
                                            <CheckCircleIcon class="w-3 h-3 mr-1" />
                                            {{ $t('Qty') }}: {{ item.quantity }}
                                        </div>
                                    </div>
                                    
                                    <p v-if="item.instructions" class="mt-4 text-xs text-slate-500 italic font-medium leading-relaxed">
                                        "{{ item.instructions }}"
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Footer Action -->
                    <div class="bg-slate-50/20 px-8 py-4 border-t border-slate-50 text-right">
                        <button class="text-[10px] font-black text-slate-400 uppercase tracking-widest hover:text-indigo-600 transition flex items-center justify-end gap-2 ml-auto">
                            <ArrowDownTrayIcon class="w-4 h-4" /> {{ $t('Download PDF') }}
                        </button>
                    </div>
                </div>
            </div>

            <div v-if="prescriptions.links && prescriptions.links.length > 3" class="mt-12 flex justify-center">
                <Pagination :links="prescriptions.links" />
            </div>
        </div>
    </PatientPortalLayout>
</template>
