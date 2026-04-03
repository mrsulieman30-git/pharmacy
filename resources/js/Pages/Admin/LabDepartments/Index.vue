<script setup>
import { ref } from 'vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { 
    PlusIcon, 
    PencilSquareIcon, 
    TrashIcon,
    XMarkIcon,
    BeakerIcon
} from '@heroicons/vue/24/outline';

const props = defineProps({
    departments: Array,
    hospitalLabMode: Boolean
});

// Mode Toggle Form
const modeForm = useForm({
    hospital_lab_mode: props.hospitalLabMode
});

const toggleMode = () => {
    modeForm.post(route('lab-departments.toggle-mode'), {
        preserveScroll: true
    });
};

// Department CRUD
const showModal = ref(false);
const isEditing = ref(false);
const currentId = ref(null);

const form = useForm({
    name: '',
    description: '',
    is_active: true
});

const openModal = (dept = null) => {
    if (dept) {
        isEditing.value = true;
        currentId.value = dept.id;
        form.name = dept.name;
        form.description = dept.description || '';
        form.is_active = dept.is_active;
    } else {
        isEditing.value = false;
        currentId.value = null;
        form.reset();
    }
    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
    form.reset();
    form.clearErrors();
};

const submitForm = () => {
    if (isEditing.value) {
        form.put(route('lab-departments.update', currentId.value), {
            onSuccess: () => closeModal()
        });
    } else {
        form.post(route('lab-departments.store'), {
            onSuccess: () => closeModal()
        });
    }
};

const deleteDept = (id) => {
    if (confirm('Are you sure you want to delete this department?')) {
        router.delete(route('lab-departments.destroy', id), {
            preserveScroll: true
        });
    }
};
</script>

<template>
    <Head title="Lab Departments Strategy" />

    <AuthenticatedLayout>
        <template #header>
            Laboratory Departments Strategy
        </template>

        <div class="max-w-7xl mx-auto py-6">
            
            <!-- Strategy Toggle Card -->
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 mb-6 flex flex-col md:flex-row items-center justify-between gap-6">
                <div>
                    <h3 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                        <BeakerIcon class="h-6 w-6 text-indigo-500"/>
                        Hospital Lab Mode Strategy
                    </h3>
                    <p class="text-sm text-gray-500 mt-1 max-w-2xl">
                        When enabled, the laboratory is divided into specific departments (e.g., Hematology, Microbiology). Lab staff will only have access to tests belonging to their assigned specific specialty role. When disabled, all tests appear in a single central laboratory catalog for all lab staff.
                    </p>
                </div>

                <div class="flex items-center shrink-0">
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" v-model="modeForm.hospital_lab_mode" @change="toggleMode" class="sr-only peer" :disabled="modeForm.processing">
                        <div class="w-14 h-7 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 dark:peer-focus:ring-indigo-800 rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-6 after:w-6 after:transition-all dark:border-gray-600 peer-checked:bg-indigo-600"></div>
                        <span class="ml-3 text-sm font-bold" :class="modeForm.hospital_lab_mode ? 'text-indigo-600' : 'text-gray-500'">
                            {{ modeForm.hospital_lab_mode ? 'Mode: Multi-Department' : 'Mode: Single Central Lab' }}
                        </span>
                    </label>
                </div>
            </div>

            <!-- Departments Table -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden text-left" v-if="modeForm.hospital_lab_mode">
                <div class="p-6 border-b border-gray-100 flex justify-between items-center bg-gray-50/50 text-left">
                    <h3 class="text-lg font-bold text-gray-900">Manage Departments</h3>
                    <button @click="openModal()" class="flex items-center px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-xl shadow-sm hover:shadow-md transition-all">
                        <PlusIcon class="h-5 w-5 mr-2" />
                        Add Department
                    </button>
                </div>

                <div class="overflow-x-auto text-left">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50 text-left">
                                <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider w-1/4">Department Name</th>
                                <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider w-1/3">Description</th>
                                <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider text-center">Status</th>
                                <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider text-center">Assigned Tests</th>
                                <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider text-right w-24">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-left">
                            <tr v-for="dept in departments" :key="dept.id" class="hover:bg-gray-50/50 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="font-bold text-gray-900">{{ dept.name }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-500 line-clamp-2 md:truncate max-w-xs">{{ dept.description || '-' }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold"
                                        :class="dept.is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'">
                                        {{ dept.is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-bold text-gray-700">
                                    {{ dept.tests_count }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <button @click="openModal(dept)" class="text-indigo-600 hover:text-indigo-900 bg-indigo-50 p-1.5 rounded-lg mr-2 transition-colors">
                                        <PencilSquareIcon class="h-5 w-5" />
                                    </button>
                                    <button @click="deleteDept(dept.id)" class="text-red-600 hover:text-red-900 bg-red-50 p-1.5 rounded-lg transition-colors" :disabled="dept.tests_count > 0" :class="{'opacity-50 cursor-not-allowed': dept.tests_count > 0}" :title="dept.tests_count > 0 ? 'Cannot delete because tests are linked' : ''">
                                        <TrashIcon class="h-5 w-5" />
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="departments.length === 0">
                                <td colspan="5" class="px-6 py-12 text-center text-gray-500">
                                    No departments created yet. Click "Add Department" to get started.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div v-else class="text-center py-16 bg-white rounded-3xl border border-dashed border-gray-300 opacity-60">
                <BeakerIcon class="mx-auto h-12 w-12 text-gray-400 mb-3" />
                <h3 class="text-lg font-medium text-gray-900">Hospital Lab Mode is Disabled</h3>
                <p class="text-sm text-gray-500 mt-1 max-w-md mx-auto">Enable Hospital Lab Mode above to manage specific laboratory departments like Hematology and Microbiology.</p>
            </div>
        </div>

        <!-- Create/Edit Modal -->
        <div v-if="showModal" class="fixed inset-0 z-50 overflow-y-auto w-full text-left" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-gray-900/40 backdrop-blur-sm transition-opacity" @click="closeModal"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full">
                    <form @submit.prevent="submitForm">
                        <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4 border-b border-gray-100 w-full text-left">
                            <div class="flex items-center justify-between mb-5 text-left w-full">
                                <h3 class="text-lg font-bold text-gray-900 text-left" id="modal-title">
                                    {{ isEditing ? 'Edit Department' : 'Add Department' }}
                                </h3>
                                <button type="button" @click="closeModal" class="text-gray-400 hover:text-gray-500 bg-gray-50 p-1.5 rounded-full transition-colors">
                                    <XMarkIcon class="h-6 w-6" />
                                </button>
                            </div>
                            
                            <div class="space-y-4 text-left w-full">
                                <div>
                                    <label class="block text-sm font-bold text-gray-700 mb-1">Department Name <span class="text-red-500">*</span></label>
                                    <input type="text" v-model="form.name" class="block w-full border-gray-300 rounded-xl shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm bg-gray-50" placeholder="e.g. Hematology" required>
                                    <div v-if="form.errors.name" class="text-red-500 text-xs mt-1">{{ form.errors.name }}</div>
                                </div>

                                <div>
                                    <label class="block text-sm font-bold text-gray-700 mb-1">Description</label>
                                    <textarea v-model="form.description" rows="3" class="block w-full border-gray-300 rounded-xl shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm bg-gray-50"></textarea>
                                </div>

                                <div class="flex items-center pt-2">
                                    <input id="is_active" v-model="form.is_active" type="checkbox" class="focus:ring-indigo-500 h-4 w-4 text-indigo-600 border-gray-300 rounded">
                                    <label for="is_active" class="ml-2 block text-sm font-medium text-gray-700">Active Status</label>
                                </div>
                            </div>
                        </div>
                        <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse rounded-b-2xl border-t border-gray-100">
                            <button type="submit" :disabled="form.processing" class="w-full inline-flex justify-center rounded-xl border border-transparent shadow-sm px-6 py-2 bg-indigo-600 text-base font-medium text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:ml-3 sm:w-auto sm:text-sm transition-colors">
                                Save
                            </button>
                            <button type="button" @click="closeModal" class="mt-3 w-full inline-flex justify-center rounded-xl border border-gray-300 shadow-sm px-6 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm transition-colors">
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
