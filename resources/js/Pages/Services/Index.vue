<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import Modal from '@/Components/Modal.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import {
    CircleStackIcon,
    PlusIcon,
    PencilSquareIcon,
    TrashIcon,
    MagnifyingGlassIcon
} from '@heroicons/vue/24/outline';

const props = defineProps({
    services: Object,
});

const showModal = ref(false);
const isEditing = ref(false);
const search = ref('');

const form = useForm({
    id: null,
    name: '',
    department: 'General',
    price: 0,
    code: '', // CPT/Billing Code
    is_active: true,
});

const openCreateModal = () => {
    isEditing.value = false;
    form.reset();
    form.department = 'General';
    showModal.value = true;
};

const openEditModal = (service) => {
    isEditing.value = true;
    form.id = service.id;
    form.name = service.name;
    form.department = service.department;
    form.price = service.price;
    form.code = service.code;
    form.is_active = !!service.is_active;
    showModal.value = true;
};

const submit = () => {
    if (isEditing.value) {
        form.put(route('services.update', form.id), {
            onSuccess: () => showModal.value = false
        });
    } else {
        form.post(route('services.store'), {
            onSuccess: () => showModal.value = false
        });
    }
};

const deleteService = (id) => {
    if (confirm('Are you sure? This might affect historical records.')) {
        router.delete(route('services.destroy', id));
    }
};

// Simple client-side filter for the current page (Server-side search is better for large datasets)
const handleSearch = () => {
    router.get(route('services.index'), { search: search.value }, { preserveState: true });
};
</script>

<template>
    <Head title="Service Catalogue" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Service Catalogue</h2>
        </template>

        <div class="py-6">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

                <div class="flex justify-between items-center mb-6">
                    <div class="relative w-72">
                        <input v-model="search" @keyup.enter="handleSearch" type="text" placeholder="Search services..." class="w-full pl-10 pr-4 py-2 border rounded-lg focus:ring-indigo-500">
                        <MagnifyingGlassIcon class="w-5 h-5 absolute left-3 top-2.5 text-gray-400"/>
                    </div>
                    <PrimaryButton @click="openCreateModal">
                        <PlusIcon class="w-4 h-4 mr-2"/> Add Service
                    </PrimaryButton>
                </div>

                <div class="bg-white shadow-sm rounded-lg overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Code</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Department</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Price</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <tr v-for="service in services.data" :key="service.id" class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 font-mono">{{ service.code || '-' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ service.name }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <span class="px-2 py-1 rounded text-xs font-bold"
                                        :class="{
                                            'bg-purple-100 text-purple-800': service.department === 'Laboratory',
                                            'bg-green-100 text-green-800': service.department === 'Pharmacy',
                                            'bg-blue-100 text-blue-800': service.department === 'Radiology',
                                            'bg-gray-100 text-gray-800': service.department === 'General',
                                        }">
                                        {{ service.department }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-bold text-gray-900">${{ service.price }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    <span v-if="service.is_active" class="text-green-600 text-xs uppercase font-bold">Active</span>
                                    <span v-else class="text-red-500 text-xs uppercase font-bold">Inactive</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <button @click="openEditModal(service)" class="text-indigo-600 hover:text-indigo-900 mr-3"><PencilSquareIcon class="w-5 h-5"/></button>
                                    <button @click="deleteService(service.id)" class="text-red-600 hover:text-red-900"><TrashIcon class="w-5 h-5"/></button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="p-4 border-t">
                        <Pagination :links="services.links" />
                    </div>
                </div>

            </div>
        </div>

        <Modal :show="showModal" @close="showModal = false">
            <div class="p-6">
                <h2 class="text-lg font-medium text-gray-900 mb-4">{{ isEditing ? 'Edit Service' : 'Create Service' }}</h2>
                <form @submit.prevent="submit" class="space-y-4">

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <InputLabel value="Department" />
                            <select v-model="form.department" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                                <option value="General">General / Consultation</option>
                                <option value="Laboratory">Laboratory</option>
                                <option value="Pharmacy">Pharmacy</option>
                                <option value="Radiology">Radiology</option>
                                <option value="Procedure">Procedure / Surgery</option>
                            </select>
                        </div>
                        <div>
                            <InputLabel value="Billing Code (Optional)" />
                            <TextInput v-model="form.code" type="text" class="mt-1 block w-full" placeholder="e.g. 99213"/>
                        </div>
                    </div>

                    <div>
                        <InputLabel value="Service Name" />
                        <TextInput v-model="form.name" type="text" class="mt-1 block w-full" required />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div>
                        <InputLabel value="Price ($)" />
                        <TextInput v-model="form.price" type="number" step="0.01" class="mt-1 block w-full" required />
                    </div>

                    <div class="flex items-center">
                        <input type="checkbox" v-model="form.is_active" id="is_active" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                        <label for="is_active" class="ml-2 text-sm text-gray-600">Service is Active</label>
                    </div>

                    <div class="flex justify-end gap-2 mt-6">
                        <SecondaryButton @click="showModal = false">Cancel</SecondaryButton>
                        <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                            {{ isEditing ? 'Update' : 'Save' }}
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </Modal>

    </AuthenticatedLayout>
</template>
