<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import Modal from '@/Components/Modal.vue';
import { 
    PlusIcon, 
    PencilSquareIcon, 
    TrashIcon, 
    UserPlusIcon,
    ExclamationTriangleIcon,
    MagnifyingGlassIcon,
    IdentificationIcon,
    UserCircleIcon
} from '@heroicons/vue/24/outline';

const props = defineProps({
    visits: Object, // Paginated
    doctors: Array,
});

const showAddModal = ref(false);
const showEditModal = ref(false);
const showDeleteConfirm = ref(false);
const selectedVisit = ref(null);
const searchQuery = ref('');

const form = useForm({
    first_name: '',
    last_name: '',
    date_of_birth: '',
    gender: 'Male',
    primary_phone: '',
    chief_complaint: '',
    triage_level: '3',
    assigned_doctor_id: '',
    bp_systolic: '',
    bp_diastolic: '',
    heart_rate: '',
    temperature: '',
    spo2: '',
});

const editForm = useForm({
    chief_complaint: '',
    triage_level: '',
    assigned_doctor_id: '',
    status: '',
});

const submitAdd = () => {
    form.post(route('emergency.triage.store'), {
        onSuccess: () => {
            showAddModal.value = false;
            form.reset();
        },
    });
};

const openEdit = (visit) => {
    selectedVisit.value = visit;
    editForm.chief_complaint = visit.chief_complaint;
    editForm.triage_level = visit.triage_level;
    editForm.assigned_doctor_id = visit.assigned_doctor_id;
    editForm.status = visit.status;
    showEditModal.value = true;
};

const submitEdit = () => {
    editForm.put(route('emergency.triage.update', selectedVisit.value.id), {
        onSuccess: () => showEditModal.value = false,
    });
};

const confirmDelete = (visit) => {
    selectedVisit.value = visit;
    showDeleteConfirm.value = true;
};

const submitDelete = () => {
    router.delete(route('emergency.triage.destroy', selectedVisit.value.id), {
        onSuccess: () => showDeleteConfirm.value = false,
    });
};

const getTriageClass = (level) => {
    const classes = {
        '1': 'bg-red-600 text-white',
        '2': 'bg-orange-500 text-white',
        '3': 'bg-yellow-400 text-black',
        '4': 'bg-green-500 text-white',
        '5': 'bg-blue-500 text-white',
    };
    return classes[level] || 'bg-gray-100';
};
</script>

<template>
    <Head title="Emergency Triage Registration" />

    <AuthenticatedLayout>
        <template #header>
            Emergency Registry & Triage
        </template>

        <div class="max-w-7xl mx-auto space-y-6">
            <!-- Stats & Action Header -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-6 rounded-2xl shadow-sm border border-slate-100">
                <div class="flex items-center gap-4">
                    <div class="p-3 bg-red-50 rounded-xl">
                        <UserPlusIcon class="w-8 h-8 text-red-600" />
                    </div>
                    <div>
                        <h2 class="text-xl font-black text-slate-800 tracking-tight">Patient Registration</h2>
                        <p class="text-sm text-slate-500 font-medium italic">Reception & Triage Management</p>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <div class="relative group">
                        <MagnifyingGlassIcon class="w-5 h-5 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-indigo-500 transition-colors" />
                        <input 
                            v-model="searchQuery"
                            type="text" 
                            placeholder="Search ER ID or Name..."
                            class="pl-10 pr-4 py-2 bg-slate-50 border-none rounded-xl focus:ring-2 focus:ring-indigo-500 text-sm font-bold w-64 shadow-inner"
                        />
                    </div>
                    <button 
                        @click="showAddModal = true"
                        class="bg-indigo-600 hover:bg-indigo-700 text-white px-5 py-2.5 rounded-xl shadow-lg shadow-indigo-200 font-black flex items-center gap-2 transition transform active:scale-95"
                    >
                        <PlusIcon class="w-5 h-5" />
                        New Admission
                    </button>
                </div>
            </div>

            <!-- Registry Table -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/50 border-b border-slate-100">
                            <th class="px-6 py-4 text-[10px] font-black uppercase text-slate-500 tracking-widest">Arrival / ID</th>
                            <th class="px-6 py-4 text-[10px] font-black uppercase text-slate-500 tracking-widest">Patient Details</th>
                            <th class="px-6 py-4 text-[10px] font-black uppercase text-slate-500 tracking-widest text-center">Triage</th>
                            <th class="px-6 py-4 text-[10px] font-black uppercase text-slate-500 tracking-widest">Complaint</th>
                            <th class="px-6 py-4 text-[10px] font-black uppercase text-slate-500 tracking-widest">Status / Doctor</th>
                            <th class="px-6 py-4 text-[10px] font-black uppercase text-slate-500 tracking-widest text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <tr v-for="visit in visits.data" :key="visit.id" class="hover:bg-slate-50 transition-colors group">
                            <td class="px-6 py-4">
                                <div class="text-sm font-black text-slate-700">{{ new Date(visit.arrival_time).toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'}) }}</div>
                                <div class="text-[10px] font-mono font-bold text-slate-400 uppercase tracking-tighter">{{ visit.patient.uhid }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="h-9 w-9 bg-slate-100 rounded-lg flex items-center justify-center text-slate-500 font-bold uppercase">
                                        {{ visit.patient.first_name[0] }}{{ visit.patient.last_name[0] }}
                                    </div>
                                    <div>
                                        <div class="text-sm font-bold text-slate-800">{{ visit.patient.first_name }} {{ visit.patient.last_name }}</div>
                                        <div class="text-[10px] text-slate-500 font-medium">{{ visit.patient.gender }} • {{ visit.patient.primary_phone }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <span class="px-3 py-1 rounded text-[10px] font-black uppercase shadow-sm border border-black/5" :class="getTriageClass(visit.triage_level)">
                                    Level {{ visit.triage_level }}
                                </span>
                            </td>
                            <td class="px-6 py-4 max-w-xs">
                                <p class="text-xs text-slate-600 line-clamp-1 italic font-medium">"{{ visit.chief_complaint }}"</p>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-col">
                                    <span class="text-[10px] font-black px-2 py-0.5 rounded-full w-fit mb-1 shadow-sm border border-slate-100"
                                        :class="{
                                            'bg-yellow-50 text-yellow-700': visit.status === 'Waiting',
                                            'bg-emerald-50 text-emerald-700': visit.status === 'Admitted' || visit.status === 'In-Treatment',
                                            'bg-slate-100 text-slate-600': visit.status === 'Discharged'
                                        }"
                                    >
                                        {{ visit.status }}
                                    </span>
                                    <span class="text-[10px] font-bold text-slate-400 flex items-center gap-1">
                                        <UserCircleIcon class="w-3 h-3"/> {{ visit.doctor?.name || 'Unassigned' }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex justify-end gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                                    <button @click="openEdit(visit)" class="p-2 text-indigo-500 hover:bg-indigo-50 rounded-lg transition" title="Edit Registration">
                                        <PencilSquareIcon class="w-5 h-5" />
                                    </button>
                                    <button @click="confirmDelete(visit)" class="p-2 text-red-400 hover:bg-red-50 rounded-lg transition" title="Remove Entry">
                                        <TrashIcon class="w-5 h-5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
                
                <div v-if="visits.data.length === 0" class="p-12 text-center text-slate-400 font-medium">
                    No active registrations found.
                </div>
            </div>
        </div>

        <!-- Add Modal -->
        <Modal :show="showAddModal" @close="showAddModal = false" max-width="2xl">
            <div class="p-8">
                <div class="flex items-center gap-4 mb-8">
                    <div class="p-3 bg-indigo-50 rounded-2xl">
                        <UserPlusIcon class="w-8 h-8 text-indigo-600" />
                    </div>
                    <div>
                        <h3 class="text-2xl font-black text-slate-800 tracking-tight">New ER Admission</h3>
                        <p class="text-sm text-slate-500 font-medium">Unified Registration & Primary Triage</p>
                    </div>
                </div>

                <form @submit.prevent="submitAdd" class="space-y-6">
                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <label class="text-[10px] font-black uppercase text-slate-500 tracking-widest pl-1">First Name</label>
                            <input v-model="form.first_name" type="text" required class="w-full bg-slate-50 border-none rounded-xl focus:ring-2 focus:ring-indigo-500 font-bold" />
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-black uppercase text-slate-500 tracking-widest pl-1">Last Name</label>
                            <input v-model="form.last_name" type="text" required class="w-full bg-slate-50 border-none rounded-xl focus:ring-2 focus:ring-indigo-500 font-bold" />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <label class="text-[10px] font-black uppercase text-slate-500 tracking-widest pl-1">Date of Birth</label>
                            <input v-model="form.date_of_birth" type="date" required class="w-full bg-slate-50 border-none rounded-xl focus:ring-2 focus:ring-indigo-500 font-bold" />
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-black uppercase text-slate-500 tracking-widest pl-1">Gender</label>
                            <select v-model="form.gender" required class="w-full bg-slate-50 border-none rounded-xl focus:ring-2 focus:ring-indigo-500 font-bold">
                                <option>Male</option>
                                <option>Female</option>
                            </select>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-[10px] font-black uppercase text-slate-500 tracking-widest pl-1">Primary Phone</label>
                        <input v-model="form.primary_phone" type="text" required class="w-full bg-slate-50 border-none rounded-xl focus:ring-2 focus:ring-indigo-500 font-bold" />
                    </div>

                    <div class="bg-red-50/50 p-6 rounded-2xl border border-red-100 space-y-4">
                        <h4 class="text-xs font-black uppercase text-red-600 tracking-widest mb-2 flex items-center gap-2">
                            <IdentificationIcon class="w-4 h-4"/> Clinical Triage
                        </h4>
                        <div class="space-y-1">
                            <label class="text-[10px] font-black uppercase text-slate-500 tracking-widest pl-1">Chief Complaint</label>
                            <textarea v-model="form.chief_complaint" rows="2" class="w-full bg-white border-none rounded-xl focus:ring-2 focus:ring-red-500 font-bold text-sm" placeholder="Reason for ER arrival..."></textarea>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div class="space-y-1">
                                <label class="text-[10px] font-black uppercase text-slate-500 tracking-widest pl-1">Triage Level (ESI)</label>
                                <select v-model="form.triage_level" class="w-full bg-white border-none rounded-xl focus:ring-2 focus:ring-red-500 font-bold">
                                    <option value="1">ESI-1: Resuscitation (Red)</option>
                                    <option value="2">ESI-2: Emergent (Orange)</option>
                                    <option value="3">ESI-3: Urgent (Yellow)</option>
                                    <option value="4">ESI-4: Less Urgent (Green)</option>
                                    <option value="5">ESI-5: Non-Urgent (Blue)</option>
                                </select>
                            </div>
                            <div class="space-y-1">
                                <label class="text-[10px] font-black uppercase text-slate-500 tracking-widest pl-1">Assigned Doctor</label>
                                <select v-model="form.assigned_doctor_id" class="w-full bg-white border-none rounded-xl focus:ring-2 focus:ring-red-500 font-bold">
                                    <option value="">Unassigned</option>
                                    <option v-for="doc in doctors" :key="doc.id" :value="doc.id">{{ doc.name }}</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 pt-4">
                        <button type="button" @click="showAddModal = false" class="px-6 py-2.5 rounded-xl font-bold text-slate-400 hover:bg-slate-50 transition">Cancel</button>
                        <button type="submit" :disabled="form.processing" class="bg-indigo-600 text-white px-8 py-2.5 rounded-xl font-black shadow-lg shadow-indigo-200 hover:bg-indigo-700 transition">Register & Admit</button>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- Edit Modal -->
        <Modal :show="showEditModal" @close="showEditModal = false">
            <div class="p-8">
                <h3 class="text-xl font-black text-slate-800 mb-6 tracking-tight">Edit ER Registration</h3>
                <form @submit.prevent="submitEdit" class="space-y-4">
                    <div>
                        <label class="text-xs font-black uppercase text-slate-400 mb-1 block">Complaint</label>
                        <textarea v-model="editForm.chief_complaint" rows="3" class="w-full bg-slate-50 border-none rounded-xl font-bold text-sm"></textarea>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="text-xs font-black uppercase text-slate-400 mb-1 block">ESI Level</label>
                            <select v-model="editForm.triage_level" class="w-full bg-slate-50 border-none rounded-xl font-bold">
                                <option value="1">1</option><option value="2">2</option><option value="3">3</option><option value="4">4</option><option value="5">5</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-xs font-black uppercase text-slate-400 mb-1 block">Status</label>
                            <select v-model="editForm.status" class="w-full bg-slate-50 border-none rounded-xl font-bold uppercase text-[10px]">
                                <option>Waiting</option><option>In-Treatment</option><option>Observation</option><option>Discharged</option><option>Admitted</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="text-xs font-black uppercase text-slate-400 mb-1 block">Doctor</label>
                        <select v-model="editForm.assigned_doctor_id" class="w-full bg-slate-50 border-none rounded-xl font-bold">
                            <option :value="null">Unassigned</option>
                            <option v-for="doc in doctors" :key="doc.id" :value="doc.id">{{ doc.name }}</option>
                        </select>
                    </div>
                    <div class="flex justify-end gap-3 pt-6">
                        <button type="button" @click="showEditModal = false" class="px-6 py-2.5 font-bold text-slate-400">Cancel</button>
                        <button type="submit" class="bg-indigo-600 text-white px-8 py-2.5 rounded-xl font-black">Save Changes</button>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- Delete Confirmation -->
        <Modal :show="showDeleteConfirm" @close="showDeleteConfirm = false" max-width="md">
            <div class="p-8 text-center text-slate-300">
                <div class="w-16 h-16 bg-red-50 text-red-500 rounded-full flex items-center justify-center mx-auto mb-4">
                    <ExclamationTriangleIcon class="w-10 h-10" />
                </div>
                <h3 class="text-xl font-black text-slate-800 tracking-tight">Remove Registration?</h3>
                <p class="text-sm text-slate-500 mt-2 font-medium">This will completely remove the patient from the ER registry. This action cannot be undone.</p>
                <div class="flex justify-center gap-4 mt-8">
                    <button @click="showDeleteConfirm = false" class="px-6 py-2.5 font-bold text-slate-400">Keep It</button>
                    <button @click="submitDelete" class="bg-red-600 text-white px-8 py-2.5 rounded-xl font-black shadow-lg shadow-red-200">Yes, Remove</button>
                </div>
            </div>
        </Modal>

    </AuthenticatedLayout>
</template>
