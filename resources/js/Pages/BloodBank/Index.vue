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
    ClipboardDocumentCheckIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    stats: { type: Object, default: () => ({ bags: 0, donors: 0, expired: 0, requests_pending: 0 }) },
    bloodBags: { type: Array, default: () => [] }, // Note: changed from Object to Array based on Controller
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

// Selected Items
const selectedBag = ref(null);
const selectedRequest = ref(null);
const selectedMatchId = ref(null);

// Forms
const donorForm = useForm({
    name: '', age: '', gender: 'Male', blood_group: 'O+', contact_no: '', last_donation_date: ''
});

const bagForm = useForm({
    donor_id: '', blood_group: 'O+', volume_ml: 450, collection_date: new Date().toISOString().split('T')[0], expiry_date: '', type: 'Whole Blood'
});

const dischargeForm = useForm({
    patient_name: '', reason: 'Transfusion', notes: ''
});

const bagSelectionForm = useForm({ bag_id: '' });
const crossMatchForm = useForm({ status: 'Compatible', notes: '' });

// --- ACTIONS ---

const submitDonor = () => {
    donorForm.post(route('blood-bank.donor.store'), {
        onSuccess: () => { showDonorModal.value = false; donorForm.reset(); }
    });
};

const submitBag = () => {
    if(!bagForm.expiry_date) {
        const d = new Date(bagForm.collection_date);
        d.setDate(d.getDate() + 35);
        bagForm.expiry_date = d.toISOString().split('T')[0];
    }
    bagForm.post(route('blood-bank.bag.store'), {
        onSuccess: () => { showBagModal.value = false; bagForm.reset(); }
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
    // Auto-select first compatible bag
    const match = props.bloodBags.find(b => b.status === 'Available' && b.blood_group === req.blood_group_requested);
    if(match) bagSelectionForm.bag_id = match.id;
};

const assignBag = () => {
    if(!selectedRequest.value) return;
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

// --- COMPUTED ---

const bloodGroups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

const filteredRequests = computed(() => {
    if(!search.value) return props.transfusionRequests;
    const q = search.value.toLowerCase();
    return props.transfusionRequests.filter(r => r.patient.first_name.toLowerCase().includes(q));
});

const filteredBags = computed(() => {
    if (!search.value) return props.bloodBags;
    const q = search.value.toLowerCase();
    return props.bloodBags.filter(b =>
        b.blood_group.toLowerCase().includes(q) ||
        b.bag_number.toLowerCase().includes(q)
    );
});

const filteredDonors = computed(() => {
    if (!search.value) return props.donors;
    const q = search.value.toLowerCase();
    return props.donors.filter(d =>
        d.name?.toLowerCase().includes(q) || d.full_name?.toLowerCase().includes(q)
    );
});

const getStatusClass = (status) => {
    const map = {
        'Ready': 'bg-green-100 text-green-800',
        'Pending': 'bg-yellow-100 text-yellow-800',
        'Cross-Matching': 'bg-blue-100 text-blue-800',
        'Rejected/Failed': 'bg-red-100 text-red-800'
    };
    return map[status] || 'bg-gray-100 text-gray-600';
};
</script>

<template>
    <Head title="Blood Bank" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 flex items-center">
                    <HeartIcon class="w-6 h-6 mr-2 text-red-600"/> Blood Bank Management
                </h2>
                <div class="flex gap-2">
                    <button @click="showDonorModal=true" class="btn-secondary flex items-center">
                        <UserGroupIcon class="w-4 h-4 mr-2"/> Register Donor
                    </button>
                    <button @click="showBagModal=true" class="btn-primary flex items-center">
                        <PlusIcon class="w-4 h-4 mr-2"/> Add Bag
                    </button>
                </div>
            </div>
        </template>

        <div class="py-6 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="stat-card border-l-4 border-yellow-500">
                    <p class="text-xs text-gray-500 font-bold uppercase">Pending Requests</p>
                    <h3 class="text-2xl font-black text-gray-800">{{ props.stats.requests_pending || 0 }}</h3>
                </div>
                <div class="stat-card border-l-4 border-red-500">
                    <p class="text-xs text-gray-500 font-bold uppercase">Total Bags</p>
                    <h3 class="text-2xl font-black text-gray-800">{{ props.stats.bags || 0 }}</h3>
                </div>
                <div class="stat-card border-l-4 border-blue-500">
                    <p class="text-xs text-gray-500 font-bold uppercase">Total Donors</p>
                    <h3 class="text-2xl font-black text-gray-800">{{ props.stats.donors || 0 }}</h3>
                </div>
                <div class="bg-red-50 p-4 rounded-xl shadow-sm border border-red-200">
                    <p class="text-xs text-red-800 uppercase font-bold flex items-center mb-1">
                        <ExclamationTriangleIcon class="w-4 h-4 mr-1"/> Low Stock Alerts
                    </p>
                    <div class="flex flex-wrap gap-1">
                        <span v-for="g in props.lowStockAlerts" :key="g" class="text-[10px] bg-white border border-red-200 px-2 py-0.5 rounded font-bold text-red-600">{{ g }}</span>
                        <span v-if="!props.lowStockAlerts.length" class="text-xs text-red-400 italic">Stock levels healthy.</span>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden min-h-[500px]">

                <div class="border-b bg-gray-50 p-4 flex justify-between items-center">
                    <div class="flex gap-4">
                        <button @click="activeTab='requests'" :class="activeTab==='requests' ? 'active-tab' : 'inactive-tab'">Transfusion Requests</button>
                        <button @click="activeTab='inventory'" :class="activeTab==='inventory' ? 'active-tab' : 'inactive-tab'">Inventory</button>
                        <button @click="activeTab='donors'" :class="activeTab==='donors' ? 'active-tab' : 'inactive-tab'">Donors</button>
                    </div>
                    <div class="relative w-64">
                        <MagnifyingGlassIcon class="w-4 h-4 absolute left-3 top-3 text-gray-400"/>
                        <input v-model="search" type="text" placeholder="Search..." class="pl-9 w-full rounded-lg border-gray-300 text-sm">
                    </div>
                </div>

                <div v-if="activeTab === 'requests'" class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-50 text-xs text-gray-500 uppercase">
                            <tr>
                                <th class="p-4">Patient</th>
                                <th class="p-4">Request</th>
                                <th class="p-4">Urgency</th>
                                <th class="p-4">Status</th>
                                <th class="p-4">Bag Status</th>
                                <th class="p-4 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="req in filteredRequests" :key="req.id" class="hover:bg-gray-50">
                                <td class="p-4">
                                    <div class="font-bold text-gray-900">{{ req.patient.first_name }} {{ req.patient.last_name }}</div>
                                    <div class="text-xs text-gray-500">{{ req.patient.uhid }}</div>
                                </td>
                                <td class="p-4">
                                    {{ req.units_required }} Unit(s) <span class="bg-red-50 text-red-800 px-1 rounded text-xs font-bold">{{ req.blood_group_requested }}</span>
                                </td>
                                <td class="p-4 font-bold" :class="req.urgency==='Critical'?'text-red-600 animate-pulse':'text-gray-600'">{{ req.urgency }}</td>
                                <td class="p-4"><span class="px-2 py-1 rounded-full text-xs font-bold" :class="getStatusClass(req.status)">{{ req.status }}</span></td>
                                <td class="p-4">
                                    <div v-if="req.cross_matches.length">
                                        <div v-for="m in req.cross_matches" :key="m.id" class="flex items-center gap-2 mb-1">
                                            <span class="text-xs font-mono bg-gray-100 px-1">{{ m.bag?.bag_number }}</span>
                                            <span v-if="m.compatibility_status==='Pending'" class="text-xs text-blue-600 font-bold cursor-pointer underline" @click="openCrossMatchResult(m.id)">Result?</span>
                                            <span v-else class="text-xs font-bold" :class="m.compatibility_status==='Compatible'?'text-green-600':'text-red-600'">{{ m.compatibility_status }}</span>
                                        </div>
                                    </div>
                                    <span v-else class="text-xs text-gray-400 italic">None assigned</span>
                                </td>
                                <td class="p-4 text-right">
                                    <div v-if="req.status==='Pending' || req.status==='Rejected/Failed'">
                                        <div v-if="selectedRequest?.id === req.id" class="flex items-center justify-end gap-2">
                                            <select v-model="bagSelectionForm.bag_id" class="text-xs border-gray-300 rounded w-32">
                                                <option value="" disabled>Select Bag</option>
                                                <option v-for="b in props.bloodBags.filter(x=>x.status==='Available')" :value="b.id">{{ b.bag_number }} ({{ b.blood_group }})</option>
                                            </select>
                                            <button @click="assignBag" class="px-2 py-1 bg-blue-600 text-white rounded text-xs font-bold">OK</button>
                                            <button @click="selectedRequest=null" class="px-2 py-1 border rounded text-xs">X</button>
                                        </div>
                                        <button v-else @click="openAssignBag(req)" class="text-xs bg-gray-900 text-white px-3 py-1.5 rounded font-bold">Assign Bag</button>
                                    </div>
                                    <div v-else-if="req.status==='Ready'" class="text-green-600 font-bold text-xs flex items-center justify-end">
                                        <CheckCircleIcon class="w-4 h-4 mr-1"/> Ready to Issue
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="activeTab === 'inventory'" class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-50 text-xs text-gray-500 uppercase">
                            <tr>
                                <th class="p-4">Bag ID</th>
                                <th class="p-4">Group</th>
                                <th class="p-4">Expiry</th>
                                <th class="p-4">Status</th>
                                <th class="p-4">Safety</th>
                                <th class="p-4 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="bag in filteredBags" :key="bag.id" class="hover:bg-gray-50">
                                <td class="p-4 font-mono font-bold">{{ bag.bag_number }}</td>
                                <td class="p-4"><span class="bg-red-100 text-red-800 font-black px-2 py-1 rounded text-xs">{{ bag.blood_group }}</span></td>
                                <td class="p-4 font-bold" :class="new Date(bag.expiry_date) < new Date() ? 'text-red-600' : 'text-green-600'">{{ bag.expiry_date }}</td>
                                <td class="p-4">{{ bag.status }}</td>
                                <td class="p-4">
                                    <div v-if="!bag.is_safe && bag.is_screened" class="text-red-600 font-bold text-xs flex items-center bg-red-50 p-1 rounded border border-red-100">
                                        <ExclamationTriangleIcon class="w-4 h-4 mr-1"/> Unsafe
                                    </div>
                                    <div v-else-if="bag.is_safe" class="text-green-600 font-bold text-xs flex items-center">
                                        <ShieldCheckIcon class="w-4 h-4 mr-1"/> Screened
                                    </div>
                                    <div v-else class="text-orange-500 text-xs italic">Pending Screening</div>
                                </td>
                                <td class="p-4 text-right">
                                    <button v-if="bag.status === 'Available'" @click="openDischarge(bag)" class="text-xs font-bold text-white bg-gray-900 px-3 py-1.5 rounded hover:bg-black transition">Discharge</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="activeTab === 'donors'" class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-50 text-xs text-gray-500 uppercase">
                            <tr>
                                <th class="p-4">Name</th>
                                <th class="p-4">Group</th>
                                <th class="p-4">Status</th>
                                <th class="p-4">Linked Patient</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="d in filteredDonors" :key="d.id" class="hover:bg-gray-50">
                                <td class="p-4 font-bold text-gray-800">{{ d.name || d.full_name }}</td>
                                <td class="p-4"><span class="bg-blue-100 text-blue-800 font-bold px-2 py-1 rounded text-xs">{{ d.blood_group }}</span></td>
                                <td class="p-4"><span :class="d.status==='Disqualified'?'text-red-600 font-bold':'text-green-600'">{{ d.status }}</span></td>
                                <td class="p-4 text-xs text-gray-500">{{ d.linked_patient_id ? `Yes (${d.patient.first_name})` : 'No' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

            </div>
        </div>

        <Modal :show="showDonorModal" @close="showDonorModal=false" maxWidth="md">
            <div class="p-6">
                <h3 class="text-lg font-bold mb-4 text-gray-800">Register New Donor</h3>
                <div class="space-y-3">
                    <div><label class="text-xs font-bold text-gray-500">Name</label><input v-model="donorForm.name" class="w-full rounded border-gray-300"></div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="text-xs font-bold text-gray-500">Age</label><input type="number" v-model="donorForm.age" class="w-full rounded border-gray-300"></div>
                        <div><label class="text-xs font-bold text-gray-500">Gender</label><select v-model="donorForm.gender" class="w-full rounded border-gray-300"><option>Male</option><option>Female</option></select></div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="text-xs font-bold text-gray-500">Blood Group</label><select v-model="donorForm.blood_group" class="w-full rounded border-gray-300"><option v-for="g in bloodGroups" :key="g">{{ g }}</option></select></div>
                        <div><label class="text-xs font-bold text-gray-500">Contact</label><input v-model="donorForm.contact_no" class="w-full rounded border-gray-300"></div>
                    </div>
                    <div><label class="text-xs font-bold text-gray-500">Last Donation (Optional)</label><input type="date" v-model="donorForm.last_donation_date" class="w-full rounded border-gray-300"></div>
                </div>
                <div class="mt-6 flex justify-end gap-2">
                    <button @click="showDonorModal=false" class="px-4 py-2 border rounded text-gray-600">Cancel</button>
                    <button @click="submitDonor" class="px-4 py-2 bg-blue-600 text-white rounded font-bold">Register</button>
                </div>
            </div>
        </Modal>

        <Modal :show="showBagModal" @close="showBagModal=false" maxWidth="md">
            <div class="p-6">
                <h3 class="text-lg font-bold mb-4 text-gray-800">Add Blood Bag</h3>
                <div class="space-y-3">
                    <div>
                        <label class="text-xs font-bold text-gray-500">Donor (Optional)</label>
                        <select v-model="bagForm.donor_id" class="w-full rounded border-gray-300">
                            <option value="">Anonymous / External</option>
                            <option v-for="d in props.donors" :key="d.id" :value="d.id">{{ d.name || d.full_name }} ({{ d.blood_group }})</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="text-xs font-bold text-gray-500">Blood Group</label><select v-model="bagForm.blood_group" class="w-full rounded border-gray-300"><option v-for="g in bloodGroups" :key="g">{{ g }}</option></select></div>
                        <div><label class="text-xs font-bold text-gray-500">Volume (ml)</label><input type="number" v-model="bagForm.volume_ml" class="w-full rounded border-gray-300"></div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="text-xs font-bold text-gray-500">Collection Date</label><input type="date" v-model="bagForm.collection_date" class="w-full rounded border-gray-300"></div>
                        <div><label class="text-xs font-bold text-gray-500">Expiry Date</label><input type="date" v-model="bagForm.expiry_date" class="w-full rounded border-gray-300"></div>
                    </div>
                </div>
                <div class="mt-6 flex justify-end gap-2">
                    <button @click="showBagModal=false" class="px-4 py-2 border rounded text-gray-600">Cancel</button>
                    <button @click="submitBag" class="px-4 py-2 bg-red-600 text-white rounded font-bold">Save Bag</button>
                </div>
            </div>
        </Modal>

        <Modal :show="showDischargeModal" @close="showDischargeModal=false" maxWidth="sm">
            <div class="p-6">
                <h3 class="text-lg font-bold mb-2 text-gray-800">Discharge Blood Bag</h3>
                <p class="text-xs text-gray-500 mb-4">Bag ID: <span class="font-mono font-bold text-gray-800">{{ selectedBag?.bag_number }}</span></p>
                <div class="space-y-3">
                    <div><label class="text-xs font-bold text-gray-500">Patient Name / Ref</label><input v-model="dischargeForm.patient_name" class="w-full rounded border-gray-300"></div>
                    <div>
                        <label class="text-xs font-bold text-gray-500">Reason</label>
                        <select v-model="dischargeForm.reason" class="w-full rounded border-gray-300">
                            <option>Transfusion</option>
                            <option>Expired/Discarded</option>
                            <option>Transfer Out</option>
                        </select>
                    </div>
                    <div><label class="text-xs font-bold text-gray-500">Notes</label><textarea v-model="dischargeForm.notes" class="w-full rounded border-gray-300" rows="2"></textarea></div>
                </div>
                <div class="mt-6 flex justify-end gap-2">
                    <button @click="showDischargeModal=false" class="px-4 py-2 border rounded text-gray-600">Cancel</button>
                    <button @click="submitDischarge" class="px-4 py-2 bg-gray-900 text-white rounded font-bold">Confirm Discharge</button>
                </div>
            </div>
        </Modal>

        <Modal :show="showCrossMatchModal" @close="showCrossMatchModal=false" maxWidth="sm">
            <div class="p-6">
                <h3 class="text-lg font-bold mb-4">Record Cross-Match Result</h3>
                <select v-model="crossMatchForm.status" class="w-full rounded border-gray-300 mb-3">
                    <option value="Compatible">Compatible (Safe)</option>
                    <option value="Incompatible">Incompatible (Unsafe)</option>
                </select>
                <textarea v-model="crossMatchForm.notes" class="w-full rounded border-gray-300" placeholder="Notes..."></textarea>
                <div class="mt-4 flex justify-end gap-2">
                    <button @click="showCrossMatchModal=false" class="px-4 py-2 border rounded">Cancel</button>
                    <button @click="submitCrossMatch" class="px-4 py-2 bg-blue-600 text-white rounded font-bold">Save Result</button>
                </div>
            </div>
        </Modal>

    </AuthenticatedLayout>
</template>

<style scoped>
.active-tab { @apply text-red-600 border-b-2 border-red-600 font-bold text-sm transition pb-2; }
.inactive-tab { @apply text-gray-500 hover:text-gray-700 text-sm transition pb-2; }
.btn-primary { @apply px-4 py-2 bg-red-600 text-white rounded-lg text-sm font-bold shadow-sm hover:bg-red-700; }
.btn-secondary { @apply px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg text-sm font-bold shadow-sm hover:bg-gray-50; }
.stat-card { @apply bg-white p-4 rounded-xl shadow-sm border border-gray-200 flex items-center justify-between; }
</style>
