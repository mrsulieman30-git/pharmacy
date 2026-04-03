<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { PlusIcon, PencilIcon, TrashIcon, AdjustmentsHorizontalIcon, XMarkIcon, BuildingOffice2Icon } from '@heroicons/vue/24/solid';
import Modal from '@/Components/Modal.vue';

const props = defineProps({
    beds: Array,
    wards: Array
});

const page = usePage();
const errorBanner = computed(() => page.props.errors?.error || null);

// --- State ---
const showModal = ref(false);
const showWardModal = ref(false);
const isEditing = ref(false);

const form = useForm({
    id: null,
    ward_id: '',
    bed_number: '',
    status: 'Available'
});

const wardForm = useForm({
    name: '',
    description: '',
    location: ''
});

const openCreateModal = () => {
    isEditing.value = false;
    form.reset();
    form.clearErrors();
    showModal.value = true;
};

const openEditModal = (bed) => {
    isEditing.value = true;
    form.clearErrors();
    form.id = bed.id;
    form.ward_id = bed.ward_id || (props.wards?.find(w => w.name === bed.ward)?.id) || '';
    form.bed_number = bed.bed_number;
    form.status = bed.status;
    showModal.value = true;
};

const submitForm = () => {
    if (isEditing.value) {
        form.put(route('admin.beds.update', form.id), {
            onSuccess: () => { showModal.value = false; }
        });
    } else {
        form.post(route('admin.beds.store'), {
            onSuccess: () => { showModal.value = false; form.reset(); }
        });
    }
};

const deleteForm = useForm({});
const deleteBed = (id) => {
    if (confirm("Are you sure you want to delete this bed?")) {
        deleteForm.delete(route('admin.beds.destroy', id), {
            preserveScroll: true
        });
    }
};

const submitWardForm = () => {
    wardForm.post(route('admin.wards.store'), {
        onSuccess: () => { 
            showWardModal.value = false; 
            wardForm.reset(); 
        }
    });
};

const selectedFilterWardId = ref('All');

const filteredBeds = computed(() => {
    if (selectedFilterWardId.value === 'All') return props.beds;
    const wardName = props.wards.find(w => w.id === selectedFilterWardId.value)?.name;
    return props.beds.filter(b => b.ward === wardName);
});

const getStatusColor = (status) => {
    switch(status) {
        case 'Available': return 'bg-emerald-100 text-emerald-800';
        case 'Occupied': return 'bg-blue-100 text-blue-800';
        case 'Cleaning': return 'bg-amber-100 text-amber-800';
        case 'Maintenance': return 'bg-red-100 text-red-800';
        default: return 'bg-gray-100 text-gray-800';
    }
};
</script>

<template>
    <Head title="Bed & Ward Management" />

    <AuthenticatedLayout>
        <div class="py-12 bg-slate-50 min-h-screen">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                
                <div v-if="errorBanner" class="mb-4 bg-red-100 border border-red-200 text-red-700 px-4 py-3 rounded relative shadow-sm">
                    <span class="block sm:inline font-bold">{{ errorBanner }}</span>
                </div>

                <div class="mb-8 flex justify-between items-center bg-white p-6 rounded-2xl shadow-sm border border-slate-100">
                    <div>
                        <h1 class="text-3xl font-black text-slate-800 tracking-tight flex items-center">
                            <AdjustmentsHorizontalIcon class="w-8 h-8 mr-3 text-indigo-500"/>
                            Bed & Ward Configuration
                        </h1>
                        <p class="text-slate-500 mt-1">Manage hospital wards, add new physical beds, or mark them for maintenance.</p>
                    </div>
                    <div class="flex gap-3">
                        <button @click="showWardModal = true" class="bg-white border text-sm border-slate-200 text-slate-700 hover:bg-slate-50 font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center">
                            <BuildingOffice2Icon class="w-5 h-5 mr-2 text-indigo-500"/> Add Ward
                        </button>
                        <button @click="openCreateModal" class="bg-indigo-600 text-sm hover:bg-indigo-700 text-white font-bold py-2.5 px-5 rounded-xl shadow-lg shadow-indigo-200 transition flex items-center">
                            <PlusIcon class="w-5 h-5 mr-2"/> Add Bed
                        </button>
                    </div>
                </div>

                <!-- Filters -->
                <div class="mb-6 flex gap-2 overflow-x-auto pb-2">
                    <button @click="selectedFilterWardId = 'All'" 
                            class="px-5 py-2 rounded-full font-bold text-sm transition whitespace-nowrap"
                            :class="selectedFilterWardId === 'All' ? 'bg-slate-800 text-white shadow-md' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'">
                        All Wards
                    </button>
                    <button v-for="w in wards" :key="w.id" @click="selectedFilterWardId = w.id"
                            class="px-5 py-2 rounded-full font-bold text-sm transition whitespace-nowrap flex items-center"
                            :class="selectedFilterWardId === w.id ? 'bg-slate-800 text-white shadow-md' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'">
                        {{ w.name }} <span class="ml-2 px-2 py-0.5 rounded-full text-[10px]" :class="selectedFilterWardId === w.id ? 'bg-white/20' : 'bg-slate-100 text-slate-500'">{{ w.beds_count || 0 }}</span>
                    </button>
                </div>

                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
                    <table class="w-full text-left">
                        <thead class="bg-slate-50 border-b border-slate-100">
                            <tr>
                                <th class="py-4 px-6 font-bold text-xs uppercase tracking-wider text-slate-500">Ward</th>
                                <th class="py-4 px-6 font-bold text-xs uppercase tracking-wider text-slate-500">Bed Number</th>
                                <th class="py-4 px-6 font-bold text-xs uppercase tracking-wider text-slate-500">Status</th>
                                <th class="py-4 px-6 font-bold text-xs uppercase tracking-wider text-slate-500 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <tr v-for="bed in filteredBeds" :key="bed.id" class="hover:bg-slate-50/50 transition">
                                <td class="py-4 px-6 font-bold text-slate-800">{{ bed.ward }}</td>
                                <td class="py-4 px-6 font-mono font-bold text-slate-600">{{ bed.bed_number }}</td>
                                <td class="py-4 px-6">
                                    <span class="px-3 py-1 text-[10px] font-bold uppercase tracking-widest rounded-full" :class="getStatusColor(bed.status)">
                                        {{ bed.status }}
                                    </span>
                                </td>
                                <td class="py-4 px-6 flex justify-end gap-2">
                                    <button @click="openEditModal(bed)" class="p-2 text-indigo-400 hover:bg-indigo-50 hover:text-indigo-600 rounded-lg transition" title="Edit">
                                        <PencilIcon class="w-5 h-5"/>
                                    </button>
                                    <button @click="deleteBed(bed.id)" :disabled="bed.status === 'Occupied'" class="p-2 text-red-400 hover:bg-red-50 hover:text-red-600 rounded-lg transition disabled:opacity-30 disabled:cursor-not-allowed" title="Delete">
                                        <TrashIcon class="w-5 h-5"/>
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="filteredBeds.length === 0">
                                <td colspan="4" class="py-12 text-center text-slate-400 font-bold">No beds found in this ward.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

            </div>
        </div>

        <!-- Create / Edit Modal -->
        <Modal :show="showModal" @close="showModal = false" maxWidth="md">
            <div class="p-6">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="font-black text-xl text-slate-800">{{ isEditing ? 'Edit Bed' : 'Add New Bed' }}</h3>
                    <button @click="showModal = false" class="text-slate-400 hover:text-slate-600"><XMarkIcon class="w-6 h-6"/></button>
                </div>

                <form @submit.prevent="submitForm" class="space-y-5">
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Ward Selection</label>
                        <select v-model="form.ward_id" class="w-full rounded-xl border-slate-200 focus:border-indigo-500 focus:ring-indigo-500 font-bold text-slate-800" required>
                            <option value="" disabled>Select a Ward...</option>
                            <option v-for="w in wards" :key="w.id" :value="w.id">{{ w.name }}</option>
                        </select>
                        <div v-if="form.errors.ward_id" class="text-red-500 text-xs mt-1">{{ form.errors.ward_id }}</div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Bed Identifier / Number</label>
                        <input type="text" v-model="form.bed_number" :placeholder="isEditing ? 'e.g. B-01' : 'Auto-generated'" :disabled="!isEditing" class="w-full rounded-xl border-slate-200 focus:border-indigo-500 focus:ring-indigo-500 font-bold text-slate-800 placeholder:text-slate-300 disabled:bg-slate-50 disabled:text-slate-400" :required="isEditing">
                        <p v-if="!isEditing" class="text-[10px] text-slate-400 mt-1">Bed number will be automatically generated upon creation based on the selected ward.</p>
                        <div v-if="form.errors.bed_number" class="text-red-500 text-xs mt-1">{{ form.errors.bed_number }}</div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Operational Status</label>
                        <select v-model="form.status" :disabled="form.status === 'Occupied' && isEditing" class="w-full rounded-xl border-slate-200 focus:border-indigo-500 focus:ring-indigo-500 font-bold text-slate-800">
                            <option value="Available">Available</option>
                            <option value="Cleaning">Cleaning</option>
                            <option value="Maintenance">Maintenance</option>
                            <option value="Occupied" disabled>Occupied</option>
                        </select>
                        <div v-if="form.errors.status" class="text-red-500 text-xs mt-1">{{ form.errors.status }}</div>
                    </div>

                    <div class="pt-6 border-t border-slate-100 flex justify-end gap-3">
                        <button type="button" @click="showModal = false" class="px-5 py-2.5 bg-white border border-slate-200 text-slate-600 font-bold rounded-xl hover:bg-slate-50 transition">Cancel</button>
                        <button type="submit" :disabled="form.processing" class="px-6 py-2.5 bg-indigo-600 text-white font-bold rounded-xl hover:bg-indigo-700 shadow-md transition disabled:opacity-50">
                            {{ isEditing ? 'Save Changes' : 'Create Bed' }}
                        </button>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- Create Ward Modal -->
        <Modal :show="showWardModal" @close="showWardModal = false" maxWidth="md">
            <div class="p-6">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="font-black text-xl text-slate-800">Add New Ward</h3>
                    <button @click="showWardModal = false" class="text-slate-400 hover:text-slate-600"><XMarkIcon class="w-6 h-6"/></button>
                </div>

                <form @submit.prevent="submitWardForm" class="space-y-5">
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Ward Name</label>
                        <input type="text" v-model="wardForm.name" placeholder="e.g. Intensive Care Unit (ICU)" class="w-full rounded-xl border-slate-200 focus:border-indigo-500 focus:ring-indigo-500 font-bold text-slate-800 placeholder:text-slate-300" required>
                        <div v-if="wardForm.errors.name" class="text-red-500 text-xs mt-1">{{ wardForm.errors.name }}</div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Description</label>
                        <textarea v-model="wardForm.description" rows="2" placeholder="Brief details about the ward capabilities..." class="w-full rounded-xl border-slate-200 focus:border-indigo-500 focus:ring-indigo-500 font-bold text-slate-800 placeholder:text-slate-300"></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Location</label>
                        <input type="text" v-model="wardForm.location" placeholder="e.g. 3rd Floor, West Wing" class="w-full rounded-xl border-slate-200 focus:border-indigo-500 focus:ring-indigo-500 font-bold text-slate-800 placeholder:text-slate-300">
                    </div>

                    <div class="pt-6 border-t border-slate-100 flex justify-end gap-3">
                        <button type="button" @click="showWardModal = false" class="px-5 py-2.5 bg-white border border-slate-200 text-slate-600 font-bold rounded-xl hover:bg-slate-50 transition">Cancel</button>
                        <button type="submit" :disabled="wardForm.processing" class="px-6 py-2.5 bg-indigo-600 text-white font-bold rounded-xl hover:bg-indigo-700 shadow-md transition disabled:opacity-50">
                            Create Ward
                        </button>
                    </div>
                </form>
            </div>
        </Modal>

    </AuthenticatedLayout>
</template>
