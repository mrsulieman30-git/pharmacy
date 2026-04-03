<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import {
    HeartIcon, UserGroupIcon, BeakerIcon,
    PlusIcon, MagnifyingGlassIcon, XMarkIcon,
    ExclamationTriangleIcon, CheckCircleIcon,
    ShieldCheckIcon, ArrowPathIcon, FireIcon,
    ClipboardDocumentCheckIcon, ClockIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    stats: { type: Object, default: () => ({ bags: 0, donors: 0, expired: 0, requests_pending: 0, expiring_soon: 0 }) },
    bloodBags: { type: Array, default: () => [] },
    virtualFridge: { type: Object, default: () => ({}) }, // The Matrix Data
    donors: { type: Array, default: () => [] },
    transfusionRequests: { type: Array, default: () => [] },
    lowStockAlerts: { type: Array, default: () => [] }
});

const activeTab = ref('requests'); // Default to workflow
const search = ref('');

// Modals
const showDonorModal = ref(false);
const showBagModal = ref(false);
const showDischargeModal = ref(false);
const showCrossMatchModal = ref(false);
const showStickerModal = ref(false);
const showScreeningModal = ref(false);

// Selected Items
const selectedBag = ref(null);
const selectedRequest = ref(null);
const selectedMatchId = ref(null);
const selectedBagForSticker = ref(null);

const openSticker = (bag) => {
    selectedBagForSticker.value = bag;
    showStickerModal.value = true;
};

const openScreening = (bag) => {
    selectedBag.value = bag;
    screeningForm.is_safe = true;
    screeningForm.verified_blood_group = bag.blood_group;
    screeningForm.remarks = '';
    showScreeningModal.value = true;
};

const printSticker = () => {
    window.print();
};

// Forms
const donorForm = useForm({
    name: '', age: '', gender: 'Male', blood_group: 'O+', contact_no: '', last_donation_date: '',
    weight: '', height: '', medical_history: [], force_register: false
});

const bagForm = useForm({
    donor_id: '', blood_group: 'O+', volume_ml: 450, collection_date: new Date().toISOString().split('T')[0], expiry_date: '', type: 'Whole Blood'
});

const dischargeForm = useForm({
    patient_name: '', reason: 'Transfusion', notes: ''
});

const bagSelectionForm = useForm({ bag_id: '' });
const crossMatchForm = useForm({ status: 'Compatible', notes: '' });
const screeningForm = useForm({ is_safe: true, verified_blood_group: 'O+', remarks: '' });

const recentDonationWarning = ref('');
const isFastTrack = ref(false);
const showFastTrackConfirm = ref(false);

const toggleFastTrack = (e) => {
    if (e.target.checked) {
        showFastTrackConfirm.value = true;
    } else {
        isFastTrack.value = false;
        donorForm.weight = '';
        donorForm.height = '';
        donorForm.medical_history = [];
    }
};

const confirmFastTrack = () => {
    donorForm.weight = 70; // safe default
    donorForm.height = 170; // safe default
    donorForm.medical_history = ['Normal', 'No recent travel', 'No recent illness'];
    isFastTrack.value = true;
    showFastTrackConfirm.value = false;
};

// --- ACTIONS ---

const submitDonor = () => {
    donorForm.post(route('blood-bank.donor.store'), {
        onError: (errors) => {
            if (errors.recent_donation_warning) {
                recentDonationWarning.value = errors.recent_donation_warning;
            }
        },
        onSuccess: () => {
            showDonorModal.value = false;
            donorForm.reset();
            recentDonationWarning.value = '';
            isFastTrack.value = false;
        }
    });
};

const confirmAndSubmitDonor = () => {
    donorForm.force_register = true;
    submitDonor();
};

const submitBag = () => {
    if(!bagForm.expiry_date) {
        const d = new Date(bagForm.collection_date);
        d.setDate(d.getDate() + 35); // Standard 35 days for blood
        bagForm.expiry_date = d.toISOString().split('T')[0];
    }

    // Ensure donor_id is null if it's an empty string to pass validation if nullable or avoid exists: rule failure
    const payload = { ...bagForm };
    if (payload.donor_id === "") {
        payload.donor_id = null;
    }

    router.post(route('blood-bank.bag.store'), payload, {
        onSuccess: () => { showBagModal.value = false; bagForm.reset(); }
    });
};

const submitScreening = () => {
    if (!selectedBag.value) return;
    screeningForm.post(route('blood-bank.bag.verify', selectedBag.value.id), {
        onSuccess: () => {
            showScreeningModal.value = false;
            selectedBag.value = null;
        }
    });
};

const openDischarge = (bag) => {
    selectedBag.value = bag;
    showDischargeModal.value = true;
};

const submitDischarge = () => {
    if(!selectedBag.value) return;
    dischargeForm.post(route('blood-bank.bag.discharge', selectedBag.value.id), {
        onSuccess: () => { showDischargeModal.value = false; dischargeForm.reset(); selectedBag.value = null; }
    });
};

// --- TRANSFUSION LOGIC ---

const openAssignBag = (req) => {
    selectedRequest.value = req;
    bagSelectionForm.clearErrors();
    // Auto-select first compatible bag based on FEFO (First Expire, First Out)
    const match = props.bloodBags.find(b => b.status === 'Available' && b.is_safe && b.is_screened && (b.blood_group === req.blood_group_requested || b.blood_group === 'O-'));
    if(match) {
        bagSelectionForm.bag_id = match.id;
    } else {
        bagSelectionForm.bag_id = '';
    }
};

const assignBag = () => {
    if(!selectedRequest.value || !bagSelectionForm.bag_id) return;
    bagSelectionForm.post(route('blood-bank.assign', selectedRequest.value.id), {
        onSuccess: () => selectedRequest.value = null
    });
};

const openCrossMatchResult = (matchId) => {
    selectedMatchId.value = matchId;
    showCrossMatchModal.value = true;
};

const submitCrossMatch = () => {
    crossMatchForm.post(route('blood-bank.cross-match.update', selectedMatchId.value), {
        onSuccess: () => showCrossMatchModal.value = false
    });
};

// --- COMPUTED / HELPERS ---

const bloodGroups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

const filteredRequests = computed(() => {
    if(!search.value) return props.transfusionRequests;
    const q = search.value.toLowerCase();
    return props.transfusionRequests.filter(r => r.patient.first_name.toLowerCase().includes(q) || r.patient.last_name.toLowerCase().includes(q));
});

const filteredBags = computed(() => {
    let bags = props.bloodBags;

    // In Detailed Inventory, typically only show Available or recently used, exclude quarantine
    if (activeTab.value === 'inventory') {
        bags = bags.filter(b => b.status === 'Available' || b.status === 'Reserved' || b.status === 'Used');
    }

    if (!search.value) return bags;

    const q = search.value.toLowerCase();
    return bags.filter(b =>
        b.blood_group.toLowerCase().includes(q) ||
        b.bag_number.toLowerCase().includes(q)
    );
});

const quarantinedBags = computed(() => {
    let bags = props.bloodBags.filter(b => b.status === 'Quarantine' || !b.is_screened);

    if (!search.value) return bags;
    const q = search.value.toLowerCase();
    return bags.filter(b =>
        b.blood_group.toLowerCase().includes(q) ||
        b.bag_number.toLowerCase().includes(q)
    );
});

const filteredDonors = computed(() => {
    if (!search.value) return props.donors;
    const q = search.value.toLowerCase();
    return props.donors.filter(d =>
        d.name?.toLowerCase().includes(q) || 
        d.full_name?.toLowerCase().includes(q) || 
        d.blood_group?.toLowerCase().includes(q)
    );
});

const getStatusClass = (status) => {
    const map = {
        'Ready': 'bg-green-100 text-green-800 border border-green-200',
        'Pending': 'bg-yellow-100 text-yellow-800 border border-yellow-200',
        'Cross-Matching': 'bg-blue-100 text-blue-800 border border-blue-200',
        'Rejected/Failed': 'bg-red-100 text-red-800 border border-red-200'
    };
    return map[status] || 'bg-gray-100 text-gray-600 border border-gray-200';
};

// Calculate Days until expiry
const daysUntilExpiry = (dateString) => {
    const expiry = new Date(dateString);
    const today = new Date();
    const diffTime = expiry - today;
    return Math.ceil(diffTime / (1000 * 60 * 60 * 24));
};

// Check donor eligibility based on last donation
const checkDonorEligibility = (lastDate) => {
    if (!lastDate) return { status: 'Eligible', class: 'text-green-600 bg-green-50 px-2 py-1 rounded font-bold' };

    const last = new Date(lastDate);
    const today = new Date();
    const diffTime = today - last;
    const daysSince = Math.floor(diffTime / (1000 * 60 * 60 * 24));

    if (daysSince >= 60) { // Approx 2 months
        return { status: 'Eligible', class: 'text-green-600 bg-green-50 px-2 py-1 rounded font-bold' };
    } else {
        return { status: `Wait ${60 - daysSince} days`, class: 'text-orange-600 bg-orange-50 px-2 py-1 rounded font-bold' };
    }
};

</script>

<template>
    <Head title="Blood Bank" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-2xl text-gray-800 flex items-center">
                    <HeartIcon class="w-8 h-8 mr-3 text-red-600"/> Blood Bank Operations
                </h2>
                <div class="flex gap-3">
                    <button @click="showDonorModal=true" class="btn-secondary flex items-center transition hover:-translate-y-0.5">
                        <UserGroupIcon class="w-5 h-5 mr-2 text-gray-500"/> Register Donor
                    </button>
                    <button @click="showBagModal=true" class="btn-primary flex items-center transition hover:-translate-y-0.5 shadow-lg shadow-red-500/30">
                        <PlusIcon class="w-5 h-5 mr-2"/> Receive Blood Bag
                    </button>
                </div>
            </div>
        </template>

        <div class="py-6 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div class="stat-card border-l-4 border-yellow-500 hover:shadow-md transition">
                    <p class="text-xs text-gray-500 font-bold uppercase tracking-wider">Pending Workflows</p>
                    <h3 class="text-3xl font-black text-gray-800 mt-1">{{ props.stats.requests_pending || 0 }}</h3>
                </div>
                <div class="stat-card border-l-4 border-red-500 hover:shadow-md transition relative overflow-hidden">
                    <div class="absolute -right-4 -top-4 opacity-5"><HeartIcon class="w-24 h-24 text-red-900"/></div>
                    <p class="text-xs text-gray-500 font-bold uppercase tracking-wider z-10 relative">Total Valid Bags</p>
                    <h3 class="text-3xl font-black text-gray-800 mt-1 z-10 relative">{{ props.stats.bags || 0 }}</h3>
                </div>
                <!-- New Quarantine Card -->
                <div class="stat-card border-l-4 border-blue-500 hover:shadow-md transition relative">
                    <p class="text-xs text-blue-600 font-bold uppercase tracking-wider flex items-center">
                        <ArrowPathIcon class="w-4 h-4 mr-1"/> Quarantine / Screening
                    </p>
                    <h3 class="text-3xl font-black text-gray-800 mt-1">{{ props.stats.quarantine || 0 }}</h3>
                </div>
                <div class="stat-card border-l-4 border-orange-400 hover:shadow-md transition relative">
                    <p class="text-xs text-orange-600 font-bold uppercase tracking-wider flex items-center">
                        <ClockIcon class="w-4 h-4 mr-1"/> Expiring Soon (< 5 Days)
                    </p>
                    <h3 class="text-3xl font-black mt-1" :class="props.stats.expiring_soon > 0 ? 'text-red-600 animate-pulse' : 'text-gray-800'">
                        {{ props.stats.expiring_soon || 0 }}
                    </h3>
                </div>

                <div class="bg-gradient-to-br from-red-50 to-red-100 p-4 rounded-xl shadow-sm border border-red-200 flex flex-col justify-center">
                    <p class="text-xs text-red-800 uppercase font-black tracking-widest flex items-center mb-2">
                        <ExclamationTriangleIcon class="w-4 h-4 mr-1"/> Critical Low Stock
                    </p>
                    <div class="flex flex-wrap gap-1.5">
                        <span v-for="g in props.lowStockAlerts" :key="g" class="text-[11px] bg-red-600 border border-red-700 px-2 py-1 rounded shadow-sm font-black text-white tracking-widest">
                            {{ g }}
                        </span>
                        <span v-if="!props.lowStockAlerts.length" class="text-xs text-red-500 italic font-bold">All blood types healthy.</span>
                    </div>
                </div>
            </div>

            <div class="bg-slate-100 p-6 rounded-2xl border-4 border-slate-300 shadow-inner relative overflow-hidden">
                <div class="absolute inset-0 pointer-events-none border-b-8 border-slate-400 rounded-xl"></div>
                <h3 class="text-xs font-black text-slate-500 uppercase tracking-widest mb-4 flex items-center absolute top-2 left-4 bg-slate-100 px-2 z-10">
                    <ArchiveBoxIcon class="w-4 h-4 mr-2 text-indigo-600"/> Virtual Fridge
                </h3>
                <div class="grid grid-cols-4 md:grid-cols-8 gap-4 mt-6">
                    <div v-for="group in bloodGroups" :key="group" class="relative flex flex-col items-center justify-end h-32 group border-b-4 border-slate-300 pb-2">

                        <!-- SVG Blood Bag Representation -->
                        <div class="relative w-14 h-20 transition-transform transform group-hover:-translate-y-2 drop-shadow-md" :class="{'opacity-30 grayscale': (props.virtualFridge[group] || 0) === 0}">
                            <svg viewBox="0 0 100 120" class="w-full h-full" xmlns="http://www.w3.org/2000/svg">
                                <path d="M30 10 L70 10 C80 10 90 20 90 30 L90 90 C90 105 80 115 50 115 C20 115 10 105 10 90 L10 30 C10 20 20 10 30 10 Z" fill="#fee2e2" stroke="#dc2626" stroke-width="4"/>
                                <path d="M35 15 L65 15" stroke="#991b1b" stroke-width="6" stroke-linecap="round"/>
                                <!-- Liquid Level inside bag -->
                                <path d="M14 60 L86 60 L86 90 C86 100 75 110 50 110 C25 110 14 100 14 90 Z" fill="#dc2626"/>
                                <!-- Blood Group Text in Bag -->
                                <text x="50" y="45" font-family="sans-serif" font-weight="900" font-size="24" fill="#b91c1c" text-anchor="middle">{{ group }}</text>
                            </svg>
                            <!-- Badge for count -->
                            <div v-if="(props.virtualFridge[group] || 0) > 0" class="absolute -top-2 -right-2 bg-slate-900 text-white w-6 h-6 rounded-full flex items-center justify-center text-xs font-black ring-2 ring-white shadow-lg z-10">
                                {{ props.virtualFridge[group] }}
                            </div>
                        </div>

                        <!-- Status Label -->
                        <span v-if="(props.virtualFridge[group] || 0) < 2" class="absolute bottom-0 text-[9px] uppercase font-black tracking-widest bg-white px-1.5 py-0.5 rounded shadow text-red-600 border border-red-200 z-10 translate-y-1/2">Low</span>
                        <span v-else class="absolute bottom-0 text-[9px] uppercase font-black tracking-widest bg-white px-1.5 py-0.5 rounded shadow text-emerald-600 border border-emerald-200 z-10 translate-y-1/2">Healthy</span>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden min-h-[500px]">

                <div class="border-b border-gray-200 bg-gray-50/50 p-2 flex flex-col sm:flex-row justify-between items-center gap-4">
                    <div class="flex space-x-1 p-1 bg-gray-200/50 rounded-lg">
                        <button @click="activeTab='requests'" :class="activeTab==='requests' ? 'bg-white shadow text-gray-900' : 'text-gray-500 hover:text-gray-700'" class="px-4 py-2 rounded-md text-sm font-bold transition-all">Transfusion Requests</button>
                        <button @click="activeTab='quarantine'" :class="activeTab==='quarantine' ? 'bg-white shadow text-gray-900' : 'text-gray-500 hover:text-gray-700'" class="px-4 py-2 rounded-md text-sm font-bold transition-all">Quarantine & Screening</button>
                        <button @click="activeTab='inventory'" :class="activeTab==='inventory' ? 'bg-white shadow text-gray-900' : 'text-gray-500 hover:text-gray-700'" class="px-4 py-2 rounded-md text-sm font-bold transition-all">Detailed Inventory</button>
                        <button @click="activeTab='donors'" :class="activeTab==='donors' ? 'bg-white shadow text-gray-900' : 'text-gray-500 hover:text-gray-700'" class="px-4 py-2 rounded-md text-sm font-bold transition-all">Donor Registry</button>
                    </div>
                    <div class="relative w-full sm:w-72 pr-2">
                        <MagnifyingGlassIcon class="w-5 h-5 absolute left-3 top-2.5 text-gray-400"/>
                        <input v-model="search" type="text" placeholder="Search records..." class="pl-10 w-full rounded-lg border-gray-300 text-sm focus:ring-red-500 focus:border-red-500 transition-shadow">
                    </div>
                </div>

                <div v-if="activeTab === 'requests'" class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-white text-xs text-gray-400 uppercase tracking-widest border-b">
                            <tr>
                                <th class="px-6 py-4 font-bold">{{ $t('Patient') }}</th>
                                <th class="px-6 py-4 font-bold">{{ $t('Request Details') }}</th>
                                <th class="px-6 py-4 font-bold">{{ $t('Status') }}</th>
                                <th class="px-6 py-4 font-bold">{{ $t('Cross-Match Status') }}</th>
                                <th class="px-6 py-4 font-bold text-right">{{ $t('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="req in filteredRequests" :key="req.id" class="hover:bg-slate-50 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="font-black text-gray-900 text-base">{{ req.patient.first_name }} {{ req.patient.last_name }}</div>
                                    <div class="text-xs text-gray-500 font-mono mt-0.5">UHID: {{ req.patient.uhid }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <span class="bg-red-600 text-white px-2 py-0.5 rounded shadow-sm text-xs font-black tracking-widest">{{ req.blood_group_requested }}</span>
                                        <span class="font-bold text-gray-700">{{ req.units_required }} Unit(s)</span>
                                    </div>
                                    <div class="text-xs font-bold mt-1" :class="req.urgency==='Critical'?'text-red-600 flex items-center':'text-gray-500'">
                                        <FireIcon v-if="req.urgency==='Critical'" class="w-3 h-3 mr-1 animate-pulse"/>
                                        {{ req.urgency }}
                                    </div>
                                </td>
                                <td class="px-6 py-4"><span class="px-3 py-1 rounded-full text-xs" :class="getStatusClass(req.status)">{{ req.status }}</span></td>
                                <td class="px-6 py-4">
                                    <div v-if="req.cross_matches.length">
                                        <div v-for="m in req.cross_matches" :key="m.id" class="flex items-center justify-between bg-white border rounded p-1.5 mb-1 shadow-sm">
                                            <span class="text-[10px] font-mono font-bold text-gray-600">{{ m.bag?.bag_number }}</span>

                                            <button v-if="m.compatibility_status==='Pending'" class="text-[10px] bg-blue-50 text-blue-700 hover:bg-blue-100 px-2 py-1 rounded font-bold transition" @click="openCrossMatchResult(m.id)">
                                                {{ $t('Enter Result') }}
                                            </button>

                                            <span v-else class="text-[10px] px-2 py-1 rounded font-bold flex items-center" :class="m.compatibility_status==='Compatible'?'bg-green-50 text-green-700':'bg-red-50 text-red-700'">
                                                <CheckCircleIcon v-if="m.compatibility_status==='Compatible'" class="w-3 h-3 mr-1"/>
                                                <XMarkIcon v-else class="w-3 h-3 mr-1"/>
                                                {{ m.compatibility_status }}
                                            </span>
                                        </div>
                                    </div>
                                    <span v-else class="text-xs text-gray-400 italic">{{ $t('No bags assigned yet') }}</span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div v-if="req.status==='Pending' || req.status==='Rejected/Failed'">
                                        <div v-if="selectedRequest?.id === req.id" class="flex items-center justify-end gap-2 bg-gray-50 p-2 rounded-lg border border-gray-200 shadow-inner">
                                            <select v-model="bagSelectionForm.bag_id" class="text-xs border-gray-300 rounded font-bold focus:ring-red-500 focus:border-red-500">
                                                <option value="">{{ $t('Select Bag (FEFO)') }}</option>
                                                <option v-for="b in props.bloodBags.filter(x=>x.status==='Available' && x.is_safe && x.is_screened)" :value="b.id">{{ b.bag_number }} ({{ b.blood_group }}) - Exp: {{ new Date(b.expires_at).toLocaleDateString() }}</option>
                                            </select>
                                            <button @click="assignBag" :disabled="bagSelectionForm.processing" class="px-3 py-1.5 bg-gray-900 hover:bg-black text-white rounded text-xs font-bold transition shadow disabled:opacity-50">{{ $t('Lock') }}</button>
                                            <button @click="selectedRequest=null" class="p-1.5 text-gray-400 hover:text-gray-800 transition"><XMarkIcon class="w-4 h-4"/></button>
                                        </div>
                                        <button v-else @click="openAssignBag(req)" class="text-xs border-2 border-gray-900 text-gray-900 hover:bg-gray-900 hover:text-white px-3 py-1.5 rounded-lg font-bold transition">{{ $t('Assign Bag') }}</button>
                                    </div>
                                    <div v-else-if="req.status==='Ready'" class="text-green-600 font-black text-xs flex items-center justify-end">
                                        <CheckCircleIcon class="w-5 h-5 mr-1"/> {{ $t('Ready to Transfuse') }}
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="filteredRequests.length === 0">
                                <td colspan="5" class="px-6 py-12 text-center text-gray-400 font-medium">{{ $t('No active transfusion requests found.') }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="activeTab === 'quarantine'" class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-white text-xs text-gray-400 uppercase tracking-widest border-b">
                            <tr>
                                <th class="px-6 py-4 font-bold">{{ $t('Bag Tracking #') }}</th>
                                <th class="px-6 py-4 font-bold">{{ $t('Blood Group') }}</th>
                                <th class="px-6 py-4 font-bold">{{ $t('Expiration Health') }}</th>
                                <th class="px-6 py-4 font-bold">{{ $t('Screening Status') }}</th>
                                <th class="px-6 py-4 font-bold text-right">{{ $t('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="bag in quarantinedBags" :key="bag.id" class="hover:bg-slate-50 transition-colors">
                                <td class="px-6 py-4 font-mono font-black text-gray-700 text-base flex items-center">
                                    {{ bag.bag_number }}
                                </td>
                                <td class="px-6 py-4"><span class="bg-red-600 shadow-sm text-white font-black px-2.5 py-1 rounded text-sm tracking-widest">{{ bag.blood_group }}</span></td>
                                <td class="px-6 py-4">
                                    <div class="font-bold flex items-center text-gray-800">
                                        {{ new Date(bag.expires_at).toLocaleDateString() }}
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-orange-500 font-bold text-xs italic flex items-center w-max">
                                        <ArrowPathIcon class="w-4 h-4 mr-1 animate-spin"/> {{ $t('Awaiting Screen') }}
                                    </div>
                                    <p class="text-[10px] text-gray-500 mt-1 max-w-[200px] truncate" :title="bag.remarks">{{ bag.remarks || $t('Pending manual verification') }}</p>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <button @click="openScreening(bag)" class="text-xs font-bold text-white bg-indigo-600 shadow-sm px-4 py-2 rounded-lg hover:bg-indigo-700 transition">{{ $t('Screen & Verify') }}</button>
                                </td>
                            </tr>
                            <tr v-if="quarantinedBags.length === 0">
                                <td colspan="5" class="px-6 py-12 text-center text-gray-400 font-medium">{{ $t('No bags currently in quarantine.') }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="activeTab === 'inventory'" class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-white text-xs text-gray-400 uppercase tracking-widest border-b">
                            <tr>
                                <th class="px-6 py-4 font-bold">{{ $t('Bag Tracking #') }}</th>
                                <th class="px-6 py-4 font-bold">{{ $t('Blood Group') }}</th>
                                <th class="px-6 py-4 font-bold">{{ $t('Expiration Health') }}</th>
                                <th class="px-6 py-4 font-bold">{{ $t('Screening Status') }}</th>
                                <th class="px-6 py-4 font-bold text-right">{{ $t('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="bag in filteredBags" :key="bag.id" class="hover:bg-slate-50 transition-colors cursor-pointer" @click="openSticker(bag)">
                                <td class="px-6 py-4 font-mono font-black text-gray-700 text-base flex items-center">
                                    {{ bag.bag_number }}
                                    <span class="ml-2 text-[10px] text-gray-400 font-bold uppercase underline">{{ $t('Print Sticker') }}</span>
                                </td>
                                <td class="px-6 py-4"><span class="bg-red-600 shadow-sm text-white font-black px-2.5 py-1 rounded text-sm tracking-widest">{{ bag.blood_group }}</span></td>
                                <td class="px-6 py-4">
                                    <div class="font-bold flex items-center" :class="daysUntilExpiry(bag.expires_at) <= 5 ? 'text-red-600' : 'text-gray-800'">
                                        <ClockIcon v-if="daysUntilExpiry(bag.expires_at) <= 5" class="w-4 h-4 mr-1"/>
                                        {{ new Date(bag.expires_at).toLocaleDateString() }}
                                    </div>
                                    <div class="text-[10px] font-bold mt-0.5" :class="daysUntilExpiry(bag.expires_at) <= 5 ? 'text-red-500' : 'text-gray-400'">
                                        {{ $t('Expires in') }} {{ daysUntilExpiry(bag.expires_at) }} {{ $t('days') }}
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div v-if="!bag.is_safe && bag.is_screened" class="text-red-700 font-bold text-xs flex items-center bg-red-50 p-1.5 rounded border border-red-200 w-max shadow-sm">
                                        <ExclamationTriangleIcon class="w-4 h-4 mr-1"/> {{ $t('Unsafe / Quarantine') }}
                                    </div>
                                    <div v-else-if="bag.is_safe" class="text-green-700 font-bold text-xs flex items-center w-max">
                                        <ShieldCheckIcon class="w-5 h-5 mr-1 text-green-500"/> {{ $t('Verified Safe') }}
                                    </div>
                                    <div v-else class="text-orange-500 font-bold text-xs italic flex items-center w-max">
                                        <ArrowPathIcon class="w-4 h-4 mr-1 animate-spin"/> {{ $t('Awaiting Screen') }}
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <button v-if="bag.status === 'Available'" @click="openDischarge(bag)" class="text-xs font-bold text-gray-700 bg-white border border-gray-300 shadow-sm px-3 py-1.5 rounded hover:bg-gray-50 transition">{{ $t('Discharge / Discard') }}</button>
                                </td>
                            </tr>
                            <tr v-if="filteredBags.length === 0">
                                <td colspan="5" class="px-6 py-12 text-center text-gray-400 font-medium">{{ $t('No inventory matches your search.') }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="activeTab === 'donors'" class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-white text-xs text-gray-400 uppercase tracking-widest border-b">
                            <tr>
                                <th class="px-6 py-4 font-bold">{{ $t('Donor Name') }}</th>
                                <th class="px-6 py-4 font-bold">{{ $t('Blood Group') }}</th>
                                <th class="px-6 py-4 font-bold">{{ $t('Eligibility Tracker') }}</th>
                                <th class="px-6 py-4 font-bold">{{ $t('Contact') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="d in filteredDonors" :key="d.id" class="hover:bg-slate-50 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="font-black text-gray-800 text-base">{{ d.name || d.full_name }}</div>
                                    <div class="text-[10px] text-blue-600 font-bold mt-0.5 tracking-wider uppercase" v-if="d.linked_patient_id">
                                        {{ $t('Linked Patient') }}
                                    </div>
                                </td>
                                <td class="px-6 py-4"><span class="bg-gray-800 text-white shadow font-black px-2 py-1 rounded tracking-widest">{{ d.blood_group }}</span></td>
                                <td class="px-6 py-4">
                                    <div v-if="d.status==='Disqualified'" class="text-red-600 font-bold text-xs flex items-center">
                                        <XMarkIcon class="w-4 h-4 mr-1"/> {{ $t('Permanently Disqualified') }}
                                    </div>
                                    <div v-else>
                                        <span :class="checkDonorEligibility(d.last_donation_date).class">{{ checkDonorEligibility(d.last_donation_date).status }}</span>
                                        <div class="text-[10px] text-gray-400 font-medium mt-1">Last: {{ d.last_donation_date || $t('First time') }}</div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-xs font-mono text-gray-600 font-bold">{{ d.contact_no }}</td>
                            </tr>
                            <tr v-if="filteredDonors.length === 0">
                                <td colspan="4" class="px-6 py-12 text-center text-gray-400 font-medium">{{ $t('No donors found in the registry.') }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

            </div>
        </div>

        <Modal :show="showDonorModal" @close="showDonorModal=false" maxWidth="2xl">
            <div class="p-6">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-xl font-black text-gray-900 flex items-center">
                        <UserGroupIcon class="w-6 h-6 mr-2 text-red-600"/> {{ $t('Donor Registration Portal') }}
                    </h3>
                    <div class="flex items-center bg-emerald-50 text-emerald-800 border border-emerald-200 px-3 py-1.5 rounded-lg shadow-sm">
                        <input type="checkbox" id="fast-track" @change="toggleFastTrack" :checked="isFastTrack" class="w-4 h-4 text-emerald-600 rounded border-emerald-300 focus:ring-emerald-500">
                        <label for="fast-track" class="ml-2 text-sm font-bold cursor-pointer">{{ $t('Fast-Track Clinical Check (Healthy)') }}</label>
                    </div>
                </div>

                <div v-if="recentDonationWarning" class="mb-6 bg-orange-50 border-l-4 border-orange-500 p-4 rounded-r-lg shadow-sm">
                    <div class="flex">
                        <div class="flex-shrink-0"><ExclamationTriangleIcon class="h-5 w-5 text-orange-400" /></div>
                        <div class="ml-3">
                            <h3 class="text-sm font-bold text-orange-800">{{ $t('Recent Donation Detected') }}</h3>
                            <div class="mt-2 text-sm text-orange-700"><p>{{ recentDonationWarning }}</p></div>
                            <div class="mt-4">
                                <div class="-mx-2 -my-1.5 flex">
                                    <button type="button" @click="confirmAndSubmitDonor" class="rounded-md bg-orange-100 px-3 py-2 text-sm font-bold text-orange-800 hover:bg-orange-200 focus:outline-none focus:ring-2 focus:ring-orange-600 focus:ring-offset-2 focus:ring-offset-orange-50 transition">{{ $t('Force Register') }}</button>
                                    <button type="button" @click="recentDonationWarning=''" class="ml-3 rounded-md bg-white px-3 py-2 text-sm font-bold text-gray-700 shadow-sm border hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition">Cancel</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-4">
                        <h4 class="font-bold text-gray-700 border-b pb-2">{{ $t('Basic Info') }}</h4>
                        <div>
                            <label class="text-xs font-black text-gray-500 uppercase tracking-widest">{{ $t('Full Name') }}</label>
                            <input v-model="donorForm.name" class="mt-1 w-full rounded-lg border-gray-300 focus:border-red-500 focus:ring-red-500 font-medium">
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="text-xs font-black text-gray-500 uppercase tracking-widest">{{ $t('Age') }}</label>
                                <input type="number" v-model="donorForm.age" class="mt-1 w-full rounded-lg border-gray-300 focus:border-red-500 focus:ring-red-500 font-medium">
                            </div>
                            <div>
                                <label class="text-xs font-black text-gray-500 uppercase tracking-widest">{{ $t('Gender') }}</label>
                                <select v-model="donorForm.gender" class="mt-1 w-full rounded-lg border-gray-300 focus:border-red-500 focus:ring-red-500 font-medium">
                                    <option value="Male">{{ $t('Male') }}</option><option value="Female">{{ $t('Female') }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="text-xs font-black text-red-600 uppercase tracking-widest">{{ $t('Blood Group') }}</label>
                                <select v-model="donorForm.blood_group" class="mt-1 w-full rounded-lg border-red-300 bg-red-50 text-red-900 font-black focus:border-red-500 focus:ring-red-500">
                                    <option v-for="g in bloodGroups" :key="g">{{ g }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs font-black text-gray-500 uppercase tracking-widest">{{ $t('Phone Contact') }}</label>
                                <input v-model="donorForm.contact_no" class="mt-1 w-full rounded-lg border-gray-300 focus:border-red-500 focus:ring-red-500 font-medium">
                            </div>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <h4 class="font-bold text-gray-700 border-b pb-2">{{ $t('Clinical Check') }}</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="text-xs font-black text-gray-500 uppercase tracking-widest">{{ $t('Weight (kg)') }}</label>
                                <input type="number" v-model="donorForm.weight" class="mt-1 w-full rounded-lg border-gray-300 focus:border-red-500 focus:ring-red-500 font-medium" :disabled="isFastTrack">
                            </div>
                            <div>
                                <label class="text-xs font-black text-gray-500 uppercase tracking-widest">{{ $t('Height (cm)') }}</label>
                                <input type="number" v-model="donorForm.height" class="mt-1 w-full rounded-lg border-gray-300 focus:border-red-500 focus:ring-red-500 font-medium" :disabled="isFastTrack">
                            </div>
                        </div>
                        <div class="bg-gray-50 p-3 rounded-lg border border-gray-200">
                            <label class="text-xs font-black text-gray-500 uppercase tracking-widest">{{ $t('Last Donation Date (If known)') }}</label>
                            <input type="date" v-model="donorForm.last_donation_date" class="mt-1 w-full rounded-lg border-gray-300 text-sm font-bold focus:border-red-500 focus:ring-red-500">
                            <div v-if="donorForm.errors.last_donation_date" class="text-xs text-red-600 mt-1 font-bold">{{ donorForm.errors.last_donation_date }}</div>
                            <p class="text-[10px] text-gray-500 mt-1">{{ $t('*System enforces donation recovery rules.') }}</p>
                        </div>
                    </div>
                </div>

                <div class="mt-8 flex justify-end gap-3 pt-4 border-t border-gray-100">
                    <button @click="showDonorModal=false" class="px-5 py-2.5 text-sm font-bold text-gray-600 hover:bg-gray-100 rounded-lg transition">{{ $t('Cancel') }}</button>
                    <button @click="submitDonor" :disabled="donorForm.processing || recentDonationWarning !== ''" class="px-6 py-2.5 bg-gray-900 hover:bg-black text-white text-sm rounded-lg font-bold shadow-md transition disabled:opacity-50">{{ $t('Register Donor') }}</button>
                </div>
            </div>
        </Modal>

        <Modal :show="showFastTrackConfirm" @close="showFastTrackConfirm=false" maxWidth="sm">
            <div class="p-6 text-center">
                <ShieldCheckIcon class="w-16 h-16 text-emerald-500 mx-auto mb-4" />
                <h3 class="text-lg font-black text-gray-900 mb-2">{{ $t('Confirm Fast-Track?') }}</h3>
                <p class="text-sm text-gray-600 mb-6">{{ $t('This will automatically fill the clinical check with normal values, indicating the donor is healthy and approved by the doctor.') }}</p>
                <div class="flex justify-center gap-3">
                    <button @click="isFastTrack=false; showFastTrackConfirm=false" class="px-4 py-2 border border-gray-300 rounded-lg text-sm font-bold text-gray-700 hover:bg-gray-50">Cancel</button>
                    <button @click="confirmFastTrack" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-bold shadow">{{ $t('Confirm Normal') }}</button>
                </div>
            </div>
        </Modal>

        <Modal :show="showBagModal" @close="showBagModal=false" maxWidth="md">
            <div class="p-6">
                <h3 class="text-xl font-black mb-6 text-gray-900 flex items-center">
                    <PlusIcon class="w-6 h-6 mr-2 text-red-600"/> {{ $t('Receive Blood Bag') }}
                </h3>
                <div class="space-y-4">
                    <div>
                        <label class="text-xs font-black text-gray-500 uppercase tracking-widest">{{ $t('Linked Donor (Optional)') }}</label>
                        <select v-model="bagForm.donor_id" class="mt-1 w-full rounded-lg border-gray-300 font-medium focus:border-red-500 focus:ring-red-500">
                            <option value="">{{ $t('Anonymous / External Source') }}</option>
                            <option v-for="d in props.donors" :key="d.id" :value="d.id">{{ d.name || d.full_name }} ({{ d.blood_group }})</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="text-xs font-black text-red-600 uppercase tracking-widest">{{ $t('Blood Group') }}</label>
                            <select v-model="bagForm.blood_group" class="mt-1 w-full rounded-lg border-red-300 bg-red-50 text-red-900 font-black focus:border-red-500 focus:ring-red-500">
                                <option v-for="g in bloodGroups" :key="g">{{ g }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-xs font-black text-gray-500 uppercase tracking-widest">{{ $t('Volume (ml)') }}</label>
                            <input type="number" v-model="bagForm.volume_ml" class="mt-1 w-full rounded-lg border-gray-300 font-bold focus:border-red-500 focus:ring-red-500">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4 bg-gray-50 p-3 rounded-lg border border-gray-200">
                        <div>
                            <label class="text-[10px] font-black text-gray-500 uppercase tracking-widest">{{ $t('Collection Date') }}</label>
                            <input type="date" v-model="bagForm.collection_date" class="mt-1 w-full rounded border-gray-300 text-xs font-bold focus:border-red-500 focus:ring-red-500">
                        </div>
                        <div>
                            <label class="text-[10px] font-black text-gray-500 uppercase tracking-widest flex items-center justify-between">
                                {{ $t('Expiry Date') }} <span class="text-blue-500 font-normal capitalize">{{ $t('Auto 35d') }}</span>
                            </label>
                            <input type="date" v-model="bagForm.expiry_date" class="mt-1 w-full rounded border-gray-300 text-xs font-bold focus:border-red-500 focus:ring-red-500">
                        </div>
                    </div>
                </div>
                <div class="mt-8 flex justify-between gap-3 pt-4 border-t border-gray-100">
                    <button @click="showBagModal=false" class="px-5 py-2.5 text-sm font-bold text-gray-600 hover:bg-gray-100 rounded-lg transition">Cancel</button>
                    <button @click="submitBag" :disabled="bagForm.processing" class="px-6 py-2.5 bg-red-600 hover:bg-red-700 text-white shadow-lg shadow-red-500/30 text-sm rounded-lg font-bold transition disabled:opacity-50">{{ $t('Generate Tracking & Save') }}</button>
                </div>
            </div>
        </Modal>

        <!-- Screening Modal -->
        <Modal :show="showScreeningModal" @close="showScreeningModal=false" maxWidth="md">
            <div class="p-6">
                <h3 class="text-xl font-black mb-6 text-gray-900 flex items-center">
                    <ShieldCheckIcon class="w-6 h-6 mr-2 text-indigo-600"/> {{ $t('Screen & Verify Bag') }}
                </h3>
                <div class="bg-indigo-50 border border-indigo-200 p-3 rounded-lg mb-6 flex justify-between items-center">
                    <span class="text-xs text-indigo-700 font-bold uppercase tracking-wider">{{ $t('Bag Tracking #') }}</span>
                    <span class="font-mono font-black text-indigo-900 text-lg">{{ selectedBag?.bag_number }}</span>
                </div>
                <div class="space-y-6">
                    <div>
                        <label class="text-xs font-black text-gray-500 uppercase tracking-widest">{{ $t('Safety Screening') }}</label>
                        <div class="mt-2 flex gap-4">
                            <label class="flex items-center gap-2 cursor-pointer bg-gray-50 p-2 rounded-lg border border-gray-200 flex-1 hover:bg-green-50 hover:border-green-300 transition">
                                <input type="radio" v-model="screeningForm.is_safe" :value="true" class="text-green-600 focus:ring-green-500">
                                <span class="font-bold text-sm text-green-800">{{ $t('Pass (Safe)') }}</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer bg-gray-50 p-2 rounded-lg border border-gray-200 flex-1 hover:bg-red-50 hover:border-red-300 transition">
                                <input type="radio" v-model="screeningForm.is_safe" :value="false" class="text-red-600 focus:ring-red-500">
                                <span class="font-bold text-sm text-red-800">{{ $t('Fail (Unsafe)') }}</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="text-xs font-black text-gray-500 uppercase tracking-widest">{{ $t('Verify Blood Group') }}</label>
                        <select v-model="screeningForm.verified_blood_group" class="mt-1 w-full rounded-lg border-gray-300 font-black text-lg focus:border-indigo-500 focus:ring-indigo-500">
                            <option v-for="g in bloodGroups" :key="g" :value="g">{{ g }}</option>
                        </select>
                        <p class="text-[10px] text-gray-500 mt-1">{{ $t('Ensure the confirmed blood group matches the initial collection log.') }}</p>
                    </div>

                    <div>
                        <label class="text-xs font-black text-gray-500 uppercase tracking-widest">{{ $t('Screening Remarks / Test Details') }}</label>
                        <textarea v-model="screeningForm.remarks" rows="3" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" :placeholder="$t('e.g. Rapid tests clean, verified A+')"></textarea>
                    </div>
                </div>

                <div class="mt-8 flex justify-end gap-3 pt-4 border-t border-gray-100">
                    <button @click="showScreeningModal=false" class="px-5 py-2.5 text-sm font-bold text-gray-600 hover:bg-gray-100 rounded-lg transition">Cancel</button>
                    <button @click="submitScreening" :disabled="screeningForm.processing" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white shadow-lg shadow-indigo-500/30 text-sm rounded-lg font-bold transition disabled:opacity-50">
                        {{ screeningForm.is_safe ? $t('Mark Safe & Available') : $t('Discard Bag') }}
                    </button>
                </div>
            </div>
        </Modal>

        <!-- Sticker Print Modal -->
        <Modal :show="showStickerModal" @close="showStickerModal=false" maxWidth="sm">
            <div class="p-6">
                <div id="print-sticker-area" class="w-80 h-48 border-2 border-black rounded-xl p-4 bg-white mx-auto shadow-sm flex flex-col justify-between">
                    <div class="flex justify-between items-start border-b-2 border-black pb-2 mb-2">
                        <div>
                            <h2 class="text-xs font-black uppercase tracking-widest">{{ $t('Blood Component') }}</h2>
                            <p class="text-[10px] font-bold">{{ selectedBagForSticker?.component_type || $t('Whole Blood') }}</p>
                        </div>
                        <div class="text-right">
                            <h1 class="text-3xl font-black font-sans leading-none">{{ selectedBagForSticker?.blood_group }}</h1>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-[10px] font-bold uppercase mb-2">
                        <div>
                            <p class="text-gray-500">{{ $t('Collection Date') }}</p>
                            <p>{{ selectedBagForSticker?.collected_at }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-gray-500">{{ $t('Expiry Date') }}</p>
                            <p>{{ selectedBagForSticker?.expires_at }}</p>
                        </div>
                        <div>
                            <p class="text-gray-500">{{ $t('Volume') }}</p>
                            <p>{{ selectedBagForSticker?.volume_ml }} ml</p>
                        </div>
                        <div class="text-right">
                            <p class="text-gray-500">{{ $t('Donor ID') }}</p>
                            <p>{{ selectedBagForSticker?.donor_id || $t('Ext') }}</p>
                        </div>
                    </div>
                    <div class="mt-auto text-center border-t-2 border-black pt-2 flex flex-col items-center">
                        <svg xmlns="http://www.w3.org/2000/svg" width="180" height="24" viewBox="0 0 100 50" preserveAspectRatio="none"><path d="M0,0H2V50H0z M4,0H5V50H4z M8,0H9V50H8z M11,0H13V50H11z M15,0H18V50H15z M21,0H22V50H21z M24,0H26V50H24z M28,0H29V50H28z M31,0H34V50H31z M36,0H37V50H36z M40,0H41V50H40z M43,0H45V50H43z M47,0H49V50H47z M52,0H54V50H52z M56,0H58V50H56z M61,0H62V50H61z M65,0H68V50H65z M71,0H72V50H71z M75,0H77V50H75z M80,0H81V50H80z M84,0H86V50H84z M89,0H90V50H89z M93,0H95V50H93z M98,0H100V50H98z" fill="#000"/></svg>
                        <p class="text-[10px] font-mono tracking-widest mt-1 font-black">{{ selectedBagForSticker?.bag_number }}</p>
                    </div>
                </div>
                <div class="mt-6 flex justify-between items-center print:hidden">
                    <p class="text-xs text-gray-500">{{ $t('Preview of Blood Bag Sticker') }}</p>
                    <div class="flex gap-2">
                        <button @click="showStickerModal=false" class="px-4 py-2 border rounded-lg text-sm font-bold text-gray-700 hover:bg-gray-50">{{ $t('Close') }}</button>
                        <button @click="printSticker" class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm font-bold hover:bg-indigo-700 shadow">{{ $t('Print Sticker') }}</button>
                    </div>
                </div>
            </div>
        </Modal>

        <Modal :show="showDischargeModal" @close="showDischargeModal=false" maxWidth="sm">
            <div class="p-6">
                <h3 class="text-lg font-black mb-2 text-gray-900">{{ $t('Discharge / Discard Bag') }}</h3>
                <div class="bg-gray-100 border border-gray-200 p-3 rounded-lg mb-4 flex justify-between items-center">
                    <span class="text-xs text-gray-500 font-bold uppercase tracking-wider">{{ $t('Bag ID') }}</span>
                    <span class="font-mono font-black text-gray-800 text-lg">{{ selectedBag?.bag_number }}</span>
                </div>
                <div class="space-y-4">
                    <div>
                        <label class="text-xs font-black text-gray-500 uppercase tracking-widest">{{ $t('Reason for Discharge') }}</label>
                        <select v-model="dischargeForm.reason" class="mt-1 w-full rounded-lg border-gray-300 font-bold focus:border-gray-900 focus:ring-gray-900">
                            <option value="Transfusion">{{ $t('Transfusion') }}</option>
                            <option value="Expired/Discarded">{{ $t('Expired/Discarded') }}</option>
                            <option value="Transfer to External Facility">{{ $t('Transfer to External Facility') }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-xs font-black text-gray-500 uppercase tracking-widest">{{ $t('Patient / Ref (Optional)') }}</label>
                        <input v-model="dischargeForm.patient_name" class="mt-1 w-full rounded-lg border-gray-300 font-medium focus:border-gray-900 focus:ring-gray-900">
                    </div>
                    <div>
                        <label class="text-xs font-black text-gray-500 uppercase tracking-widest">{{ $t('Notes') }}</label>
                        <textarea v-model="dischargeForm.notes" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-gray-900 focus:ring-gray-900" rows="2"></textarea>
                    </div>
                </div>
                <div class="mt-6 flex justify-end gap-2 pt-4 border-t border-gray-100">
                    <button @click="showDischargeModal=false" class="px-4 py-2 text-sm font-bold text-gray-600 hover:bg-gray-100 rounded-lg transition">{{ $t('Cancel') }}</button>
                    <button @click="submitDischarge" :disabled="dischargeForm.processing" class="px-5 py-2 bg-gray-900 text-white rounded-lg text-sm font-bold hover:bg-black transition disabled:opacity-50">{{ $t('Confirm Discharge') }}</button>
                </div>
            </div>
        </Modal>

        <Modal :show="showCrossMatchModal" @close="showCrossMatchModal=false" maxWidth="sm">
            <div class="p-6">
                <h3 class="text-lg font-black mb-4 flex items-center">
                    <ClipboardDocumentCheckIcon class="w-5 h-5 mr-2 text-blue-600"/> {{ $t('Record Cross-Match') }}
                </h3>
                <label class="text-xs font-black text-gray-500 uppercase tracking-widest">{{ $t('Test Result') }}</label>
                <select v-model="crossMatchForm.status" class="mt-1 w-full rounded-lg border-gray-300 font-bold mb-4 focus:ring-blue-500 focus:border-blue-500"
                        :class="crossMatchForm.status === 'Compatible' ? 'text-green-700 bg-green-50' : 'text-red-700 bg-red-50'">
                    <option value="Compatible">{{ $t('Compatible (Safe to Issue)') }}</option>
                    <option value="Incompatible">{{ $t('Incompatible (Unsafe - Will Discard Bag)') }}</option>
                </select>
                <label class="text-xs font-black text-gray-500 uppercase tracking-widest">{{ $t('Technician Notes') }}</label>
                <textarea v-model="crossMatchForm.notes" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:ring-blue-500 focus:border-blue-500" :placeholder="$t('Reaction details...')"></textarea>

                <div class="mt-6 flex justify-end gap-2">
                    <button @click="showCrossMatchModal=false" class="px-4 py-2 text-sm font-bold text-gray-600 hover:bg-gray-100 rounded-lg transition">{{ $t('Cancel') }}</button>
                    <button @click="submitCrossMatch" :disabled="crossMatchForm.processing" class="px-5 py-2 bg-blue-600 text-white rounded-lg text-sm font-bold hover:bg-blue-700 transition shadow-md disabled:opacity-50">{{ $t('Save Result') }}</button>
                </div>
            </div>
        </Modal>

    </AuthenticatedLayout>
</template>

<style scoped>
.active-tab { @apply text-red-600 font-bold text-sm transition; }
.inactive-tab { @apply text-gray-500 hover:text-gray-700 text-sm transition; }
.btn-primary { @apply px-4 py-2.5 bg-red-600 text-white rounded-xl text-sm font-bold hover:bg-red-700; }
.btn-secondary { @apply px-4 py-2.5 bg-white border border-gray-300 text-gray-700 rounded-xl text-sm font-bold hover:bg-gray-50 shadow-sm; }
.stat-card { @apply bg-white p-5 rounded-xl shadow-sm border border-gray-200 flex flex-col justify-center; }
</style>
