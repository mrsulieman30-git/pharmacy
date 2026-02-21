<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref, h, computed } from 'vue';
import {
    UserIcon, PlusIcon,
    SparklesIcon, ArrowRightOnRectangleIcon, CheckBadgeIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    bedsByWard: Object,
    stats: Object
});

const selectedWard = ref(Object.keys(props.bedsByWard)[0] || '');

// Modals and Forms
const showTransferModal = ref(false);
const selectedAdmissionForTransfer = ref(null);
const transferForm = useForm({ new_bed_id: '' });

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

const getBedStyle = (status) => {
    switch (status) {
        case 'Available': return 'bg-white border-emerald-100 shadow-[0_8px_30px_rgb(16,185,129,0.1)] text-emerald-600';
        case 'Occupied': return 'bg-gradient-to-br from-blue-600 to-indigo-600 text-white shadow-[0_8px_30px_rgb(79,70,229,0.3)] border-transparent';
        case 'Cleaning': return 'bg-amber-50 border-amber-200 text-amber-600 shadow-sm';
        default: return 'bg-slate-50 text-slate-400 border-slate-200';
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
</script>

<template>
    <Head title="Bed Management" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-[#F8FAFC] p-6 lg:p-10 font-sans">

            <div class="flex flex-col md:flex-row justify-between items-center mb-10">
                <div>
                    <h1 class="text-4xl font-black text-slate-800 tracking-tight">IPD Bed Board</h1>
                    <p class="text-slate-500 mt-2 text-lg">Real-time Ward Occupancy & Transfers</p>
                </div>

                <div class="flex gap-4 mt-6 md:mt-0">
                    <div class="bg-white px-5 py-3 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-3">
                        <div class="p-2 bg-blue-100 text-blue-600 rounded-xl"><UserIcon class="w-5 h-5"/></div>
                        <div>
                            <span class="block text-[10px] text-slate-400 font-bold uppercase tracking-wider">Occupied</span>
                            <span class="text-xl font-black text-slate-800">{{ stats?.occupied || 0 }}</span>
                        </div>
                    </div>
                    <div class="bg-white px-5 py-3 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-3">
                        <div class="p-2 bg-amber-100 text-amber-600 rounded-xl"><SparklesIcon class="w-5 h-5"/></div>
                        <div>
                            <span class="block text-[10px] text-slate-400 font-bold uppercase tracking-wider">Cleaning</span>
                            <span class="text-xl font-black text-slate-800">{{ stats?.cleaning || 0 }}</span>
                        </div>
                    </div>
                    <div class="bg-white px-5 py-3 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-3">
                        <div class="p-2 bg-emerald-100 text-emerald-600 rounded-xl"><CheckBadgeIcon class="w-5 h-5"/></div>
                        <div>
                            <span class="block text-[10px] text-slate-400 font-bold uppercase tracking-wider">Free</span>
                            <span class="text-xl font-black text-slate-800">{{ (stats?.total_beds - stats?.occupied - stats?.cleaning) || 0 }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex overflow-x-auto space-x-2 pb-6 no-scrollbar">
                <button v-for="(beds, ward) in bedsByWard" :key="ward"
                    @click="selectedWard = ward"
                    class="px-6 py-3 rounded-full text-sm font-bold transition-all duration-300 ease-out transform"
                    :class="selectedWard === ward
                        ? 'bg-slate-900 text-white shadow-xl scale-105'
                        : 'bg-white text-slate-500 hover:bg-slate-100 shadow-sm'">
                    {{ ward }}
                    <span class="ml-2 text-[10px] bg-white/20 px-2 py-0.5 rounded-full" :class="selectedWard !== ward ? 'bg-slate-200 text-slate-600' : ''">
                        {{ beds.length }}
                    </span>
                </button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-5 gap-6">
                <div v-for="bed in bedsByWard[selectedWard]" :key="bed.id"
                     class="relative h-64 rounded-3xl p-6 flex flex-col justify-between border transition-all duration-300 hover:-translate-y-1 hover:shadow-xl group"
                     :class="getBedStyle(bed.status)">

                    <div class="flex justify-between items-start">
                        <div class="text-3xl font-black opacity-90">{{ bed.bed_number }}</div>
                        <div class="p-2 rounded-xl backdrop-blur-md bg-white/20 shadow-sm">
                            <component :is="bed.status === 'Occupied' ? UserIcon : (bed.status === 'Cleaning' ? SparklesIcon : BedIcon)" class="w-6 h-6"/>
                        </div>
                    </div>

                    <div v-if="bed.status === 'Occupied' && bed.current_admission" class="mt-2">
                        <div class="text-[10px] font-bold opacity-80 uppercase tracking-widest mb-1">Patient</div>
                        <div class="text-lg font-bold leading-tight">
                            {{ bed.current_admission.patient.first_name }}
                            {{ bed.current_admission.patient.last_name }}
                        </div>
                        <span class="mt-2 inline-block text-[10px] bg-black/20 px-2 py-1 rounded-md backdrop-blur-sm text-white font-mono tracking-wider">
                            UHID: {{ bed.current_admission.patient.uhid }}
                        </span>
                    </div>
                    <div v-else class="flex flex-col items-center justify-center flex-1 opacity-60">
                        <span class="text-sm font-black uppercase tracking-widest">{{ bed.status }}</span>
                        <span v-if="bed.status === 'Cleaning'" class="text-[10px] mt-2 font-bold bg-amber-200 text-amber-800 px-2 py-1 rounded-md">Housekeeping Reqd</span>
                    </div>

                    <div class="mt-4 pt-4 border-t flex justify-between items-center" :class="bed.status === 'Occupied' ? 'border-white/20' : 'border-black/10'">

                        <Link v-if="bed.status === 'Available'"
                              :href="route('ipd.admissions.create', { bed_id: bed.id })"
                              class="w-full py-2.5 bg-emerald-500 hover:bg-emerald-400 text-white rounded-xl font-bold shadow-md shadow-emerald-500/30 flex justify-center items-center transition-all">
                            <PlusIcon class="w-5 h-5 mr-2"/> Admit
                        </Link>

                        <div v-else-if="bed.status === 'Occupied'" class="w-full flex gap-2">
                            <Link :href="route('ipd.patient.dashboard', bed.current_admission.id)"
                                  class="flex-1 py-2.5 bg-white/20 hover:bg-white/30 text-white rounded-xl font-bold backdrop-blur-sm flex justify-center items-center transition-all text-xs">
                                Cockpit
                            </Link>
                            <button @click="openTransferModal(bed)"
                                    class="p-2.5 bg-black/20 hover:bg-black/40 text-white rounded-xl backdrop-blur-sm transition-all text-xs group-hover:animate-pulse" title="Transfer Patient">
                                <ArrowRightOnRectangleIcon class="w-5 h-5" />
                            </button>
                        </div>

                        <button v-else-if="bed.status === 'Cleaning'"
                                @click="markAsClean(bed)"
                                class="w-full py-2.5 bg-amber-500 hover:bg-amber-600 text-white rounded-xl font-bold shadow-md shadow-amber-500/30 flex justify-center items-center transition-all">
                            <CheckBadgeIcon class="w-5 h-5 mr-2"/> Mark Cleaned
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

    </AuthenticatedLayout>
</template>

<style scoped>
.no-scrollbar::-webkit-scrollbar { display: none; }
</style>
