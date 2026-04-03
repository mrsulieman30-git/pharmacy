<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { PlusIcon, PencilSquareIcon, TrashIcon, BuildingOfficeIcon } from '@heroicons/vue/24/solid';

const props = defineProps({
    clinics: Object,
    users: Array // List of eligible users (doctors, receptionists)
});

const showModal = ref(false);
const isEditing = ref(false);
const form = useForm({
    id: null,
    name: '',
    code: '',
    department: '',
    location: '',
    is_active: true,
    assigned_users: []
});

const openCreate = () => {
    isEditing.value = false;
    form.reset();
    showModal.value = true;
};

const openEdit = (clinic) => {
    isEditing.value = true;
    form.id = clinic.id;
    form.name = clinic.name;
    form.code = clinic.code;
    form.department = clinic.department;
    form.location = clinic.location;
    form.is_active = !!clinic.is_active;
    form.assigned_users = clinic.users.map(u => u.id);
    showModal.value = true;
};

const submit = () => {
    if (isEditing.value) {
        form.put(route('clinics.update', form.id), {
            onSuccess: () => showModal.value = false
        });
    } else {
        form.post(route('clinics.store'), {
            onSuccess: () => showModal.value = false
        });
    }
};

const destroy = (id) => {
    if (confirm('Are you sure you want to delete this clinic?')) {
        router.delete(route('clinics.destroy', id));
    }
};
</script>

<template>
    <Head title="Clinic Management" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-bold text-xl text-gray-800 leading-tight">Clinics & Shifts</h2>
                <PrimaryButton @click="openCreate">
                    <PlusIcon class="w-5 h-5 mr-2" /> Add Clinic
                </PrimaryButton>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Name</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Code</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Location</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Assigned Staff</th>
                                <th class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <tr v-for="clinic in clinics.data" :key="clinic.id" class="hover:bg-gray-50">
                                <td class="px-6 py-4">
                                    <div class="flex items-center">
                                        <div class="flex-shrink-0 h-10 w-10 bg-indigo-100 rounded-full flex items-center justify-center text-indigo-600">
                                            <BuildingOfficeIcon class="w-5 h-5"/>
                                        </div>
                                        <div class="ml-4">
                                            <Link :href="route('clinics.show', clinic.id)" class="text-sm font-bold text-indigo-600 hover:text-indigo-900">{{ clinic.name }}</Link>
                                            <div class="text-xs text-gray-500">{{ clinic.department }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-500">{{ clinic.code }}</td>
                                <td class="px-6 py-4 text-sm text-gray-500">{{ clinic.location }}</td>
                                <td class="px-6 py-4">
                                    <span :class="clinic.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500'" 
                                          class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-tighter shadow-sm border"
                                          :style="clinic.is_active ? 'border-color: rgba(16, 185, 129, 0.2)' : 'border-color: rgba(148, 163, 184, 0.2)'">
                                        {{ clinic.is_active ? 'Operational' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex -space-x-2 overflow-hidden">
                                        <div v-for="user in clinic.users.slice(0, 5)" :key="user.id"
                                             class="inline-block h-8 w-8 rounded-full ring-2 ring-white bg-gray-200 flex items-center justify-center text-xs font-bold text-gray-600 shadow-sm"
                                             :title="user.name">
                                            {{ user.name.charAt(0) }}
                                        </div>
                                        <div v-if="clinic.users.length > 5" class="inline-block h-8 w-8 rounded-full ring-2 ring-white bg-gray-100 flex items-center justify-center text-xs text-gray-500">
                                            +{{ clinic.users.length - 5 }}
                                        </div>
                                    </div>
                                    <span v-if="clinic.users.length === 0" class="text-[10px] text-gray-400 font-bold uppercase tracking-tighter italic">No staff assigned</span>
                                </td>
                                <td class="px-6 py-4 text-right text-sm font-medium">
                                    <button @click="openEdit(clinic)" class="text-indigo-600 hover:text-indigo-900 mr-3"><PencilSquareIcon class="w-5 h-5"/></button>
                                    <button @click="destroy(clinic.id)" class="text-red-600 hover:text-red-900"><TrashIcon class="w-5 h-5"/></button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <Modal :show="showModal" @close="showModal = false">
            <div class="p-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4">{{ isEditing ? 'Edit Clinic' : 'Create Clinic' }}</h3>
                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <InputLabel value="Clinic Name" />
                        <TextInput v-model="form.name" class="w-full mt-1" required placeholder="e.g. ENT Clinic 1" />
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <InputLabel value="Code" />
                            <TextInput v-model="form.code" class="w-full mt-1" placeholder="e.g. ENT-01" />
                        </div>
                        <div>
                            <InputLabel value="Department" />
                            <TextInput v-model="form.department" class="w-full mt-1" placeholder="e.g. ENT" />
                        </div>
                    </div>
                    <div>
                        <InputLabel value="Location" />
                        <TextInput v-model="form.location" class="w-full mt-1" placeholder="e.g. Building A, Floor 2" />
                    </div>

                    <div class="flex items-center gap-2 py-2">
                        <input type="checkbox" v-model="form.is_active" id="is_active" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                        <label for="is_active" class="text-sm font-bold text-gray-700">Clinic is Operational (Active)</label>
                    </div>

                    <div>
                        <InputLabel value="Assign Staff (Doctors & Reception)" />
                        <select v-model="form.assigned_users" multiple class="w-full mt-1 border-gray-300 rounded-lg shadow-sm focus:border-indigo-500 focus:ring-indigo-500 h-32">
                            <option v-for="user in users" :key="user.id" :value="user.id">
                                {{ user.name }} ({{ user.role }})
                            </option>
                        </select>
                        <p class="text-xs text-gray-500 mt-1">Hold Ctrl/Cmd to select multiple.</p>
                    </div>

                    <div class="flex justify-end gap-3 mt-6">
                        <SecondaryButton @click="showModal = false">Cancel</SecondaryButton>
                        <PrimaryButton :disabled="form.processing">Save</PrimaryButton>
                    </div>
                </form>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
