<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import { Head, Link, useForm, router, usePage } from '@inertiajs/vue3';
import { ref, h, computed } from 'vue';
import {
    UserIcon, PlusIcon,
    SparklesIcon, ArrowRightOnRectangleIcon, CheckBadgeIcon,
    ExclamationCircleIcon, ArrowDownOnSquareIcon, Cog6ToothIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    bedsByWard: Object,
    stats: Object,
    pendingAdmissions: Array
});

const page = usePage();
const isAdmin = computed(() => ['admin', 'superadmin'].includes(page.props.auth.user?.role?.toLowerCase()));

const selectedWard = ref(Object.keys(props.bedsByWard)[0] || '');

// Modals and Forms
const showTransferModal = ref(false);
const selectedAdmissionForTransfer = ref(null);
const transferForm = useForm({ new_bed_id: '' });

const showAssignBedModal = ref(false);
const selectedRequest = ref(null);
const assignBedForm = useForm({ bed_id: '' });

// Calculate all currently available beds across the whole hospital for the transfer dropdown
const allAvailableBeds = computed(() => {
    let available = [];
    for (const ward in props.bedsByWard) {
        const freeBeds = props.bedsByWard[ward].filter(b => b.status === 'Available');
        available.push(...freeBeds);
    }
    return available;
});

// Custom Bed SVG Icon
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

const getWardColor = (wardName) => {
    const name = (wardName || '').toUpperCase();
    if (name.includes('ICU') || name.includes('CRITICAL')) return { primary: '#e11d48', secondary: '#fff1f2', text: '#9f1239' }; // Rose
    if (name.includes('NICU') || name.includes('NEONATAL') || name.includes('PEDIATRIC')) return { primary: '#0891b2', secondary: '#ecfeff', text: '#155e75' }; // Cyan
    if (name.includes('GENERAL')) return { primary: '#4f46e5', secondary: '#eef2ff', text: '#3730a3' }; // Indigo
    if (name.includes('MATERNITY') || name.includes('WOMEN')) return { primary: '#db2777', secondary: '#fdf2f8', text: '#9d174d' }; // Pink
    if (name.includes('VIP') || name.includes('PRIVATE')) return { primary: '#9333ea', secondary: '#f5f3ff', text: '#6b21a8' }; // Purple
    if (name.includes('EMERGENCY')) return { primary: '#dc2626', secondary: '#fef2f2', text: '#991b1b' }; // Red
    if (name.includes('SURGERY') || name.includes('OT')) return { primary: '#059669', secondary: '#ecfdf5', text: '#065f46' }; // Emerald
    
    return { primary: '#475569', secondary: '#f8fafc', text: '#1e293b' }; // Default Slate
};

const getBedStyle = (status, wardName) => {
    const colors = getWardColor(wardName);
    
    switch (status) {
        case 'Available': 
            return 'bg-white border-slate-200 shadow-sm text-slate-400';
        case 'Occupied': 
            // Return a dynamic style directly or use a class combined with style binding
            // Here we return the base classes, and we'll use :style in the template for the gradient
            return 'text-white border-transparent shadow-2xl';
        case 'Cleaning': 
            return 'bg-amber-50 border-amber-200 text-amber-600 shadow-sm';
        default: 
            return 'bg-slate-50 text-slate-400 border-slate-200';
    }
};

// --- Actions ---

const markAsClean = (bed) => {
    router.patch(route('ipd.beds.status', bed.id), { status: 'Available' }, {
        preserveScroll: true
    });
};

const openTransferModal = (bed) => {
    selectedAdmissionForTransfer.value = bed.current_admission;
    transferForm.new_bed_id = '';
    showTransferModal.value = true;
};

const submitTransfer = () => {
    if (!selectedAdmissionForTransfer.value) return;
    transferForm.post(route('ipd.admissions.transfer', selectedAdmissionForTransfer.value.id), {
        onSuccess: () => {
            showTransferModal.value = false;
            transferForm.reset();
            selectedAdmissionForTransfer.value = null;
        }
    });
};

const openAssignBedModal = (req) => {
    selectedRequest.value = req;
    assignBedForm.bed_id = '';
    showAssignBedModal.value = true;
};

const submitAssignBed = () => {
    if (!selectedRequest.value) return;
    assignBedForm.post(route('ipd.admissions.assign_bed', selectedRequest.value.id), {
        onSuccess: () => {
            showAssignBedModal.value = false;
            assignBedForm.reset();
            selectedRequest.value = null;
        }
    });
};
</script>

<template>
    <Head title="Bed Management" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-[#F8FAFC] p-6 lg:p-10 font-sans">

            <div class="flex flex-col md:flex-row justify-between items-center mb-10">
                <div>
                    <h1 class="text-4xl font-black text-slate-800 tracking-tight flex items-center">
                        IPD Bed Board
                        <Link v-if="isAdmin" :href="route('admin.beds.index')" class="ml-6 text-xs bg-slate-100 hover:bg-slate-200 text-slate-600 px-3 py-1.5 rounded-full border border-slate-200 shadow-sm flex items-center transition">
                            <Cog6ToothIcon class="w-4 h-4 mr-1.5"/> Manage Beds & Wards (Admin)
                        </Link>
                    </h1>
                    <p class="text-slate-500 mt-2 text-lg">Real-time Ward Occupancy & Transfers</p>
                </div>

                <div class="flex flex-wrap md:flex-nowrap gap-4 mt-6 md:mt-0 w-full md:w-auto">
                    <div class="bg-white w-full md:w-auto px-5 py-3 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-3 flex-1">
                        <div class="p-2 bg-blue-100 text-blue-600 rounded-xl"><UserIcon class="w-5 h-5"/></div>
                        <div>
                            <span class="block text-[10px] text-slate-400 font-bold uppercase tracking-wider">Occupied</span>
                            <span class="text-xl font-black text-slate-800">{{ stats?.occupied || 0 }}</span>
                        </div>
                    </div>
                    <div class="bg-white w-full md:w-auto px-5 py-3 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-3 flex-1">
                        <div class="p-2 bg-amber-100 text-amber-600 rounded-xl"><SparklesIcon class="w-5 h-5"/></div>
                        <div>
                            <span class="block text-[10px] text-slate-400 font-bold uppercase tracking-wider">Cleaning</span>
                            <span class="text-xl font-black text-slate-800">{{ stats?.cleaning || 0 }}</span>
                        </div>
                    </div>
                    <div class="bg-white w-full md:w-auto px-5 py-3 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-3 flex-1">
                        <div class="p-2 bg-emerald-100 text-emerald-600 rounded-xl"><CheckBadgeIcon class="w-5 h-5"/></div>
                        <div>
                            <span class="block text-[10px] text-slate-400 font-bold uppercase tracking-wider">Free</span>
                            <span class="text-xl font-black text-slate-800">{{ (stats?.total_beds - stats?.occupied - stats?.cleaning) || 0 }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div v-if="pendingAdmissions && pendingAdmissions.length > 0" class="mb-10 bg-white rounded-3xl p-6 shadow-sm border border-red-100">
                <h2 class="text-xl font-black text-red-600 mb-6 flex items-center">
                    <ExclamationCircleIcon class="w-6 h-6 mr-2 animate-pulse"/> Pending Admission Requests
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                    <div v-for="req in pendingAdmissions" :key="req.id" class="bg-red-50 border border-red-100 rounded-2xl p-5 flex flex-col justify-between shadow-sm hover:shadow-md transition">
                        <div>
                            <div class="flex justify-between items-start mb-2">
                                <h3 class="font-bold text-slate-800 text-lg">{{ req.patient.first_name }} {{ req.patient.last_name }}</h3>
                                <span class="text-[10px] font-bold uppercase bg-red-200 text-red-800 px-2 py-0.5 rounded">{{ req.status }}</span>
                            </div>
                            <div class="text-xs text-slate-500 font-mono mb-2">UHID: {{ req.patient.uhid }}</div>
                            <p class="text-sm text-slate-700 italic border-l-2 border-red-200 pl-3 mb-4">{{ req.reason_for_admission }}</p>
                        </div>
                        <button @click="openAssignBedModal(req)" class="w-full bg-red-600 text-white font-bold text-sm py-2.5 rounded-xl hover:bg-red-700 transition shadow-md shadow-red-500/30 flex justify-center items-center">
                            <ArrowDownOnSquareIcon class="w-4 h-4 mr-2"/> Assign Bed
                        </button>
                    </div>
                </div>
            </div>

            <!-- Ward Selection Tabs -->
            <div class="flex overflow-x-auto space-x-2 pb-6 no-scrollbar">
                <button v-for="(beds, ward) in bedsByWard" :key="ward"
                    @click="selectedWard = ward"
                    class="px-6 py-3 rounded-full text-sm font-bold transition-all duration-300 ease-out transform flex items-center gap-2"
                    :class="selectedWard === ward
                        ? `bg-slate-900 text-white shadow-xl scale-105`
                        : `bg-white text-slate-500 hover:bg-slate-100 shadow-sm border border-slate-200`"
                    :style="selectedWard === ward ? { borderBottom: `4px solid ${getWardColor(ward).primary}` } : {}">
                    <span class="w-2 h-2 rounded-full" :style="{ backgroundColor: getWardColor(ward).primary }"></span>
                    {{ ward }}
                    <span class="ml-2 text-[10px] px-2 py-0.5 rounded-full" :class="selectedWard !== ward ? 'bg-slate-100 text-slate-500' : 'bg-white/20'">
                        {{ beds.length }}
                    </span>
                </button>
            </div>

            <!-- Bed Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-5 gap-x-6 gap-y-10">
                <div v-for="bed in bedsByWard[selectedWard]" :key="bed.id"
                     class="relative min-h-[17rem] h-auto rounded-[32px] p-6 flex flex-col justify-between border-2 transition-all duration-500 hover:-translate-y-2 hover:shadow-2xl hover:shadow-slate-200 group overflow-hidden"
                     :class="getBedStyle(bed.status, selectedWard)"
                     :style="bed.status === 'Occupied' ? { background: `linear-gradient(135deg, ${getWardColor(selectedWard).primary}, ${getWardColor(selectedWard).primary}dd)` } : {}">

                    <!-- Absolute Ward Accent Decor -->
                    <div class="absolute -top-12 -right-12 w-24 h-24 rounded-full opacity-10 group-hover:scale-150 transition-transform duration-700"
                         :style="{ backgroundColor: getWardColor(selectedWard).primary }"></div>

                    <div class="flex justify-between items-start relative z-10">
                        <div class="text-4xl font-black opacity-90 tracking-tighter">{{ bed.bed_number }}</div>
                        <div class="p-2.5 rounded-2xl backdrop-blur-md shadow-sm border border-white/20"
                             :class="bed.status === 'Occupied' ? 'bg-white/20' : 'bg-slate-100 text-slate-500'">
                            <component :is="bed.status === 'Occupied' ? UserIcon : (bed.status === 'Cleaning' ? SparklesIcon : BedIcon)" class="w-6 h-6"/>
                        </div>
                    </div>

                    <!-- Middle Content (Patient or Status) -->
                    <div class="flex-1 flex flex-col justify-center py-4 relative z-10">
                        <div v-if="bed.status === 'Occupied' && bed.current_admission" class="animate-fade-in flex items-center gap-4">
                            <!-- Patient Photo Thumbnail -->
                            <div class="relative flex-shrink-0">
                                <img v-if="bed.current_admission.patient.photo_url" 
                                     :src="bed.current_admission.patient.photo_url" 
                                     class="h-14 w-14 rounded-2xl object-cover border-2 border-white/30 shadow-lg" />
                                <div v-else 
                                     class="h-14 w-14 rounded-2xl bg-black/20 backdrop-blur-md flex items-center justify-center border-2 border-white/20 shadow-lg">
                                    <span class="text-lg font-black text-white uppercase tracking-tighter">
                                        {{ bed.current_admission.patient.first_name[0] }}{{ bed.current_admission.patient.last_name[0] }}
                                    </span>
                                </div>
                                <div class="absolute -bottom-1 -right-1 w-4 h-4 bg-emerald-400 border-2 border-white rounded-full"></div>
                            </div>

                            <div>
                                <div class="text-[10px] font-black opacity-60 uppercase tracking-[0.2em] mb-1">Inpatient</div>
                                <div class="text-xl font-black leading-tight tracking-tight text-white drop-shadow-sm">
                                    {{ bed.current_admission.patient.first_name }}
                                    {{ bed.current_admission.patient.last_name }}
                                </div>
                                <div class="mt-2 flex items-center gap-1.5 font-mono text-[9px] font-bold bg-black/30 w-fit px-2 py-1 rounded-lg backdrop-blur-sm border border-white/10 uppercase">
                                    {{ bed.current_admission.patient.uhid }}
                                </div>
                            </div>
                        </div>
                        <div v-else class="flex flex-col items-center justify-center opacity-60">
                            <span class="text-[11px] font-black uppercase tracking-[0.25em] text-center">{{ bed.status }}</span>
                            <span v-if="bed.status === 'Cleaning'" class="text-[9px] mt-2 font-black bg-amber-500 text-white px-2.5 py-1 rounded-full uppercase tracking-widest shadow-sm">Sanitizing</span>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="mt-2 pt-5 border-t relative z-10" :class="bed.status === 'Occupied' ? 'border-white/10' : 'border-slate-100'">

                        <Link v-if="bed.status === 'Available'"
                               :href="route('ipd.admissions.create', { bed_id: bed.id })"
                               class="w-full py-3 bg-white text-slate-900 shadow-xl shadow-emerald-900/10 rounded-2xl font-black uppercase text-[10px] tracking-widest flex justify-center items-center hover:bg-slate-50 active:scale-95 transition-all border border-slate-200">
                            <PlusIcon class="w-4 h-4 mr-2 text-emerald-500"/> Admit Patient
                        </Link>

                        <div v-else-if="bed.status === 'Occupied'" class="w-full flex gap-2">
                            <Link :href="route('ipd.patient.dashboard', bed.current_admission.id)"
                                  class="flex-1 py-3 bg-white text-slate-900 rounded-2xl font-black uppercase text-[10px] tracking-[0.15em] shadow-xl flex justify-center items-center hover:bg-slate-50 active:scale-95 transition-all border border-white/20">
                                <span class="bg-indigo-600 w-1.5 h-1.5 rounded-full mr-2"></span> Cockpit
                            </Link>
                            <button @click="openTransferModal(bed)"
                                    class="p-3 bg-white/10 hover:bg-white/30 text-white rounded-2xl backdrop-blur-md transition-all active:scale-90 border border-white/10" title="Transfer Patient">
                                <ArrowRightOnRectangleIcon class="w-5 h-5" />
                            </button>
                        </div>

                        <button v-else-if="bed.status === 'Cleaning'"
                                @click="markAsClean(bed)"
                                class="w-full py-3 bg-slate-900 text-white rounded-2xl font-black uppercase text-[10px] tracking-widest flex justify-center items-center hover:bg-black shadow-xl active:scale-95 transition-all">
                            <CheckBadgeIcon class="w-4 h-4 mr-2 text-amber-400"/> Release Bed
                        </button>

                    </div>
                </div>
            </div>
        </div>

        <Modal :show="showTransferModal" @close="showTransferModal=false" maxWidth="md">
            <div class="p-6">
                <h3 class="text-xl font-black text-gray-900 mb-2 flex items-center">
                    <ArrowRightOnRectangleIcon class="w-6 h-6 mr-2 text-blue-600"/>
                    Transfer Patient
                </h3>
                <p class="text-sm text-gray-500 mb-6">
                    Move <span class="font-bold text-gray-800">{{ selectedAdmissionForTransfer?.patient?.first_name }} {{ selectedAdmissionForTransfer?.patient?.last_name }}</span> to a new bed. The current bed will be automatically marked for cleaning.
                </p>

                <div class="space-y-4">
                    <div>
                        <label class="text-xs font-black text-gray-500 uppercase tracking-widest">Select Destination Bed</label>
                        <select v-model="transferForm.new_bed_id" class="mt-1 w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 font-bold text-gray-800 p-3">
                            <option value="" disabled>Choose an available bed...</option>
                            <option v-for="b in allAvailableBeds" :key="b.id" :value="b.id">
                                {{ b.ward }} Ward - Bed {{ b.bed_number }}
                            </option>
                        </select>
                        <div v-if="transferForm.errors.new_bed_id" class="text-red-500 text-xs mt-1 font-bold">{{ transferForm.errors.new_bed_id }}</div>
                    </div>
                </div>

                <div class="mt-8 flex justify-end gap-3 pt-4 border-t border-gray-100">
                    <button @click="showTransferModal=false" class="px-5 py-2.5 text-sm font-bold text-gray-600 hover:bg-gray-100 rounded-xl transition">Cancel</button>
                    <button @click="submitTransfer" :disabled="transferForm.processing || !transferForm.new_bed_id" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm rounded-xl font-bold shadow-lg shadow-blue-500/30 transition disabled:opacity-50">Confirm Transfer</button>
                </div>
            </div>
        </Modal>

        <Modal :show="showAssignBedModal" @close="showAssignBedModal=false" maxWidth="md">
            <div class="p-6">
                <h3 class="text-xl font-black text-red-600 mb-2 flex items-center">
                    <ArrowDownOnSquareIcon class="w-6 h-6 mr-2"/>
                    Assign Bed to Patient
                </h3>
                <p class="text-sm text-gray-500 mb-6">
                    Assign a bed to <span class="font-bold text-gray-800">{{ selectedRequest?.patient?.first_name }} {{ selectedRequest?.patient?.last_name }}</span>.
                </p>

                <div class="space-y-4">
                    <div>
                        <label class="text-xs font-black text-gray-500 uppercase tracking-widest">Select Available Bed</label>
                        <select v-model="assignBedForm.bed_id" class="mt-1 w-full rounded-xl border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500 font-bold text-gray-800 p-3">
                            <option value="" disabled>Choose an available bed...</option>
                            <option v-for="b in allAvailableBeds" :key="b.id" :value="b.id">
                                {{ b.ward }} Ward - Bed {{ b.bed_number }}
                            </option>
                        </select>
                        <div v-if="assignBedForm.errors.bed_id" class="text-red-500 text-xs mt-1 font-bold">{{ assignBedForm.errors.bed_id }}</div>
                    </div>
                </div>

                <div class="mt-8 flex justify-end gap-3 pt-4 border-t border-gray-100">
                    <button @click="showAssignBedModal=false" class="px-5 py-2.5 text-sm font-bold text-gray-600 hover:bg-gray-100 rounded-xl transition">Cancel</button>
                    <button @click="submitAssignBed" :disabled="assignBedForm.processing || !assignBedForm.bed_id" class="px-6 py-2.5 bg-red-600 hover:bg-red-700 text-white text-sm rounded-xl font-bold shadow-lg shadow-red-500/30 transition disabled:opacity-50">Assign & Admit</button>
                </div>
            </div>
        </Modal>

    </AuthenticatedLayout>
</template>

<style scoped>
.no-scrollbar::-webkit-scrollbar { display: none; }
</style>
