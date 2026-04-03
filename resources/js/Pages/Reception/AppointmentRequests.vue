<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import {
    CheckCircleIcon,
    XCircleIcon,
    CalendarDaysIcon,
    UserIcon,
    ClockIcon,
    FunnelIcon,
    BuildingOffice2Icon,
} from '@heroicons/vue/24/solid';

const props = defineProps({
    requests: Object,
    clinics: Array,
    filters: Object,
});

const selectedClinic = ref(props.filters?.clinic_id || '');
const showApproveModal = ref(false);
const showRejectModal = ref(false);
const activeRequest = ref(null);

const approveForm = useForm({
    appointment_time: '',
    clinic_id: '',
    clinician_id: '',
});

const rejectForm = useForm({
    reason: '',
});

function filterByClinic() {
    router.get(route('appointment-requests.index'), {
        clinic_id: selectedClinic.value || undefined,
    }, { preserveState: true });
}

function openApproveModal(req) {
    activeRequest.value = req;
    approveForm.appointment_time = req.appointment_time || '';
    approveForm.clinic_id = req.clinic?.id || '';
    showApproveModal.value = true;
}

function submitApprove() {
    approveForm.post(route('appointment-requests.approve', activeRequest.value.id), {
        preserveScroll: true,
        onSuccess: () => { showApproveModal.value = false; activeRequest.value = null; },
    });
}

function openRejectModal(req) {
    activeRequest.value = req;
    showRejectModal.value = true;
}

function submitReject() {
    rejectForm.post(route('appointment-requests.reject', activeRequest.value.id), {
        preserveScroll: true,
        onSuccess: () => { showRejectModal.value = false; activeRequest.value = null; rejectForm.reset(); },
    });
}
</script>

<template>
    <Head title="Appointment Requests" />
    <AuthenticatedLayout>
        <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-8">
                <div>
                    <h1 class="text-3xl font-black text-slate-900 tracking-tight flex items-center gap-3">
                        <div class="p-2 bg-gradient-to-br from-indigo-500 to-violet-600 rounded-xl text-white">
                            <CalendarDaysIcon class="w-7 h-7" />
                        </div>
                        {{ $t('Appointment Requests') }}
                    </h1>
                    <p class="text-sm text-slate-500 mt-1 font-medium">{{ $t('Review and manage incoming appointment requests') }}</p>
                </div>

                <!-- Filter -->
                <div class="mt-4 sm:mt-0 flex items-center gap-2">
                    <FunnelIcon class="w-4 h-4 text-slate-400" />
                    <select v-model="selectedClinic" @change="filterByClinic"
                        class="rounded-xl border-slate-200 text-sm focus:ring-indigo-500 focus:border-indigo-500 px-3 py-2">
                        <option value="">{{ $t('All Clinics') }}</option>
                        <option v-for="c in clinics" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                </div>
            </div>

            <!-- Empty State -->
            <div v-if="requests.data.length === 0" class="bg-white rounded-2xl shadow-sm border border-slate-100 p-12 text-center">
                <CalendarDaysIcon class="w-16 h-16 text-slate-300 mx-auto" />
                <h3 class="text-lg font-bold text-slate-600 mt-4">{{ $t('No Pending Requests') }}</h3>
                <p class="text-sm text-slate-400 mt-1">{{ $t('All appointment requests have been processed.') }}</p>
            </div>

            <!-- Request Cards -->
            <div class="space-y-4">
                <div v-for="req in requests.data" :key="req.id"
                    class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 hover:shadow-md transition">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <!-- Patient & Details -->
                        <div class="flex-1">
                            <div class="flex items-center gap-3 mb-2">
                                <div class="w-10 h-10 rounded-full bg-indigo-100 flex items-center justify-center">
                                    <UserIcon class="w-5 h-5 text-indigo-600" />
                                </div>
                                <div>
                                    <h3 class="font-bold text-slate-900">{{ req.patient?.name || 'Unknown Patient' }}</h3>
                                    <div class="flex items-center gap-2 text-xs text-slate-500">
                                        <span>UHID: {{ req.patient?.uhid || 'N/A' }}</span>
                                        <span>•</span>
                                        <span>{{ req.patient?.gender }}</span>
                                        <span>•</span>
                                        <span>{{ req.patient?.age }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-3 flex flex-wrap gap-3 text-xs">
                                <span v-if="req.clinic" class="flex items-center gap-1 bg-indigo-50 text-indigo-700 rounded-full px-2.5 py-1 font-bold">
                                    <BuildingOffice2Icon class="w-3 h-3" /> {{ req.clinic.name }}
                                </span>
                                <span v-if="req.appointment_time" class="flex items-center gap-1 bg-emerald-50 text-emerald-700 rounded-full px-2.5 py-1 font-bold">
                                    <ClockIcon class="w-3 h-3" /> {{ new Date(req.appointment_time).toLocaleString() }}
                                </span>
                                <span class="flex items-center gap-1 bg-amber-50 text-amber-700 rounded-full px-2.5 py-1 font-bold">
                                    {{ $t('Requested by') }}: {{ req.requested_by_name }} ({{ req.requested_by_role }})
                                </span>
                            </div>

                            <p v-if="req.notes" class="mt-2 text-xs text-slate-500 bg-slate-50 rounded-xl p-2 font-mono">{{ req.notes }}</p>
                        </div>

                        <!-- Actions -->
                        <div class="flex items-center gap-2 sm:flex-col">
                            <button @click="openApproveModal(req)"
                                class="flex items-center gap-1.5 bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-xl text-sm font-bold shadow-sm transition">
                                <CheckCircleIcon class="w-4 h-4" /> {{ $t('Approve') }}
                            </button>
                            <button @click="openRejectModal(req)"
                                class="flex items-center gap-1.5 bg-red-50 hover:bg-red-100 text-red-600 px-4 py-2 rounded-xl text-sm font-bold border border-red-200 transition">
                                <XCircleIcon class="w-4 h-4" /> {{ $t('Reject') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pagination -->
            <div v-if="requests.links && requests.links.length > 3" class="flex justify-center mt-6 gap-1">
                <template v-for="link in requests.links" :key="link.label">
                    <button v-if="link.url" @click="router.get(link.url)"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition"
                        :class="link.active ? 'bg-indigo-600 text-white' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200'"
                        v-html="link.label">
                    </button>
                </template>
            </div>
        </div>

        <!-- Approve Modal -->
        <teleport to="body">
            <div v-if="showApproveModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-sm" @click.self="showApproveModal = false">
                <div class="bg-white rounded-2xl shadow-xl max-w-md w-full mx-4 p-6">
                    <h3 class="text-lg font-black text-slate-900 mb-4">{{ $t('Approve Appointment') }}</h3>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">{{ $t('Date & Time') }}</label>
                            <input type="datetime-local" v-model="approveForm.appointment_time"
                                class="w-full rounded-xl border-slate-200 text-sm focus:ring-indigo-500 focus:border-indigo-500" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">{{ $t('Clinic') }}</label>
                            <select v-model="approveForm.clinic_id" class="w-full rounded-xl border-slate-200 text-sm focus:ring-indigo-500">
                                <option value="">{{ $t('Keep current') }}</option>
                                <option v-for="c in clinics" :key="c.id" :value="c.id">{{ c.name }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 mt-6">
                        <button @click="showApproveModal = false" class="px-4 py-2 text-sm font-bold text-slate-500 hover:text-slate-700">{{ $t('Cancel') }}</button>
                        <button @click="submitApprove" :disabled="approveForm.processing"
                            class="bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2 rounded-xl text-sm font-bold shadow transition disabled:opacity-50">
                            {{ $t('Confirm & Notify Patient') }}
                        </button>
                    </div>
                </div>
            </div>
        </teleport>

        <!-- Reject Modal -->
        <teleport to="body">
            <div v-if="showRejectModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-sm" @click.self="showRejectModal = false">
                <div class="bg-white rounded-2xl shadow-xl max-w-md w-full mx-4 p-6">
                    <h3 class="text-lg font-black text-slate-900 mb-4 text-red-600">{{ $t('Reject Appointment') }}</h3>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">{{ $t('Reason (optional)') }}</label>
                        <textarea v-model="rejectForm.reason" rows="3"
                            class="w-full rounded-xl border-slate-200 text-sm focus:ring-red-500 focus:border-red-500"
                            :placeholder="$t('Enter rejection reason...')"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 mt-6">
                        <button @click="showRejectModal = false" class="px-4 py-2 text-sm font-bold text-slate-500 hover:text-slate-700">{{ $t('Cancel') }}</button>
                        <button @click="submitReject" :disabled="rejectForm.processing"
                            class="bg-red-600 hover:bg-red-700 text-white px-5 py-2 rounded-xl text-sm font-bold shadow transition disabled:opacity-50">
                            {{ $t('Reject & Notify') }}
                        </button>
                    </div>
                </div>
            </div>
        </teleport>
    </AuthenticatedLayout>
</template>
