<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { BuildingOfficeIcon, UserIcon, ArrowLeftIcon, CalendarIcon } from '@heroicons/vue/24/outline';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import Modal from '@/Components/Modal.vue';
import TextInput from '@/Components/TextInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

const props = defineProps({
    clinic: Object,
    users: Array, // all users for assigning
});

const isEditing = ref(false);
const showModal = ref(false);

const form = useForm({
    id: props.clinic.id,
    name: props.clinic.name,
    code: props.clinic.code,
    department: props.clinic.department,
    location: props.clinic.location,
    assigned_users: props.clinic.users.map(u => u.id),
});

const openEdit = () => {
    isEditing.value = true;
    showModal.value = true;
};

const submit = () => {
    form.put(route('clinics.update', form.id), {
        onSuccess: () => showModal.value = false
    });
};

const destroy = (id) => {
    if (confirm('Are you sure you want to delete this clinic?')) {
        router.delete(route('clinics.destroy', id), {
            onSuccess: () => router.visit(route('clinics.index'))
        });
    }
};

const getRoleColor = (role) => {
    switch (role?.toLowerCase()) {
        case 'doctor': return 'bg-blue-100 text-blue-800 border-blue-200';
        case 'nurse': return 'bg-teal-100 text-teal-800 border-teal-200';
        case 'admin': return 'bg-purple-100 text-purple-800 border-purple-200';
        case 'reception': return 'bg-orange-100 text-orange-800 border-orange-200';
        default: return 'bg-gray-100 text-gray-800 border-gray-200';
    }
};
</script>

<template>
    <Head :title="clinic.name + ' - Clinic Overview'" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <div class="flex items-center space-x-4">
                    <Link :href="route('clinics.index')" class="text-gray-500 hover:text-gray-700">
                        <ArrowLeftIcon class="w-5 h-5" />
                    </Link>
                    <h2 class="font-bold text-xl text-gray-800 leading-tight">{{ clinic.name }} Overview</h2>
                </div>
                <div class="flex space-x-2">
                    <SecondaryButton @click="openEdit" v-if="$page.props.auth.user.role === 'Admin'">
                        Settings / Edit
                    </SecondaryButton>
                    <button @click="destroy(clinic.id)" class="px-4 py-2 bg-red-50 text-red-600 rounded-lg text-sm font-semibold hover:bg-red-100" v-if="$page.props.auth.user.role === 'Admin'">
                        Delete Clinic
                    </button>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <!-- Clinic Details Card -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 flex flex-col md:flex-row md:items-center justify-between">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 h-16 w-16 bg-indigo-50 rounded-full flex items-center justify-center text-indigo-600 border border-indigo-100">
                            <BuildingOfficeIcon class="w-8 h-8"/>
                        </div>
                        <div class="ml-6">
                            <h3 class="text-2xl font-bold text-gray-900">{{ clinic.name }}</h3>
                            <div class="mt-1 text-sm text-gray-500 flex items-center space-x-4">
                                <span class="bg-gray-100 px-2 py-0.5 rounded text-xs font-semibold">{{ clinic.code || 'NO-CODE' }}</span>
                                <span>{{ clinic.department }}</span>
                                <span>•</span>
                                <span>{{ clinic.location }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Assigned Staff -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <h4 class="text-lg font-bold text-gray-800 mb-4 flex items-center border-b pb-2">
                            <UserIcon class="w-5 h-5 mr-2 text-indigo-500" />
                            Assigned Staff
                        </h4>

                        <div v-if="clinic.users && clinic.users.length > 0" class="space-y-3">
                            <div v-for="user in clinic.users" :key="user.id" class="flex items-center justify-between p-3 bg-gray-50 rounded-lg border border-gray-100">
                                <div class="flex items-center">
                                    <div class="h-10 w-10 rounded-full bg-indigo-100 flex items-center justify-center text-indigo-700 font-bold">
                                        {{ user.name.charAt(0) }}
                                    </div>
                                    <div class="ml-3">
                                        <!-- Clickable doctor name links to user profile if available, for now just show name -->
                                        <div class="text-sm font-bold text-gray-900">
                                           <Link v-if="user.role === 'Doctor'" :href="route('users.show', user.id)" class="text-indigo-600 hover:underline">{{ user.name }}</Link>
                                           <span v-else>{{ user.name }}</span>
                                        </div>
                                        <div class="text-xs text-gray-500">{{ user.email }}</div>
                                    </div>
                                </div>
                                <div>
                                    <span :class="['px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider border', getRoleColor(user.role)]">
                                        {{ user.role }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div v-else class="text-center py-8 text-gray-500 italic">
                            No staff assigned to this clinic yet.
                        </div>
                    </div>

                    <!-- Today's Appointments Summary (Placeholder for Future Expansion) -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <h4 class="text-lg font-bold text-gray-800 mb-4 flex items-center border-b pb-2">
                            <CalendarIcon class="w-5 h-5 mr-2 text-indigo-500" />
                            Recent Activity / Appointments
                        </h4>

                        <div class="text-center py-12 text-gray-500">
                            <p class="mb-2">Appointment data will appear here.</p>
                            <Link :href="route('appointments.index', { clinic_id: clinic.id })" class="text-sm text-indigo-600 hover:text-indigo-800 font-semibold">
                                View all appointments for this clinic &rarr;
                            </Link>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- Settings Modal -->
        <Modal :show="showModal" @close="showModal = false">
            <div class="p-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4">Edit Clinic Settings</h3>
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
                        <PrimaryButton :disabled="form.processing">Save Changes</PrimaryButton>
                    </div>
                </form>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>