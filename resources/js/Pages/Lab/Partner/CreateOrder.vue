<script setup>
import { Head, useForm, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import {
    BeakerIcon, CheckCircleIcon, UserPlusIcon,
    MagnifyingGlassIcon, ArrowLeftIcon,
    ExclamationTriangleIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    partner: Object,
    services: Array
});

const form = useForm({
    first_name: '',
    last_name: '',
    gender: 'Male',
    date_of_birth: '',
    phone: '',
    service_ids: []
});

const searchTest = ref('');
const showConfirmModal = ref(false);

const filteredServices = computed(() => {
    if (!searchTest.value) return props.services;
    const q = searchTest.value.toLowerCase();
    return props.services.filter(s => s.name.toLowerCase().includes(q));
});

const toggleService = (id) => {
    const idx = form.service_ids.indexOf(id);
    if (idx === -1) form.service_ids.push(id);
    else form.service_ids.splice(idx, 1);
};

const selectedServices = computed(() => {
    return props.services.filter(s => form.service_ids.includes(s.id));
});

const calculateTotal = computed(() => {
    const base = selectedServices.value.reduce((sum, s) => sum + parseFloat(s.price), 0);
    const discount = props.partner.discount_percentage > 0
        ? base * (props.partner.discount_percentage / 100)
        : 0;
    return base - discount;
});

// Fix #13: Show confirmation before submitting
const requestConfirmation = () => {
    if (form.service_ids.length === 0) return;
    showConfirmModal.value = true;
};

const confirmSubmit = () => {
    showConfirmModal.value = false;
    form.post(route('lab-partner.storeOrder'));
};
</script>

<template>
    <Head title="New Referral Order" />

    <div class="min-h-screen bg-gray-100 font-sans p-6">
        <div class="max-w-4xl mx-auto">

            <!-- Header -->
            <div class="flex items-center justify-between mb-6">
                <div class="flex items-center gap-4">
                    <Link :href="route('lab-partner.portal')" class="p-2 bg-white rounded-full shadow hover:bg-gray-50 text-gray-600">
                        <ArrowLeftIcon class="w-5 h-5"/>
                    </Link>
                    <h1 class="text-2xl font-bold text-gray-800">New Lab Request</h1>
                </div>
                <div class="bg-purple-600 text-white px-4 py-2 rounded-lg shadow font-bold text-sm">
                    {{ partner.name }} ({{ partner.discount_percentage }}% Off)
                </div>
            </div>

            <form @submit.prevent="requestConfirmation" class="grid grid-cols-1 lg:grid-cols-2 gap-6">

                <!-- 1. Patient Details -->
                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200 h-fit">
                    <div class="flex items-center gap-2 mb-4 border-b pb-2">
                        <UserPlusIcon class="w-5 h-5 text-purple-600"/>
                        <h2 class="font-bold text-gray-700">Patient Information</h2>
                    </div>

                    <div class="space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">First Name</label>
                                <input v-model="form.first_name" type="text" class="w-full rounded-lg border-gray-300 text-sm" required>
                                <div class="text-red-500 text-xs mt-1" v-if="form.errors.first_name">{{ form.errors.first_name }}</div>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Last Name</label>
                                <input v-model="form.last_name" type="text" class="w-full rounded-lg border-gray-300 text-sm" required>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Date of Birth</label>
                                <input v-model="form.date_of_birth" type="date" class="w-full rounded-lg border-gray-300 text-sm" required>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Gender</label>
                                <select v-model="form.gender" class="w-full rounded-lg border-gray-300 text-sm">
                                    <option>Male</option>
                                    <option>Female</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Phone (Optional)</label>
                            <input v-model="form.phone" type="text" class="w-full rounded-lg border-gray-300 text-sm" placeholder="+252...">
                        </div>
                    </div>
                </div>

                <!-- 2. Test Selection -->
                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200 flex flex-col h-[500px]">
                    <div class="flex items-center gap-2 mb-4 border-b pb-2">
                        <BeakerIcon class="w-5 h-5 text-purple-600"/>
                        <h2 class="font-bold text-gray-700">Select Tests</h2>
                    </div>

                    <div class="relative mb-3">
                        <MagnifyingGlassIcon class="w-4 h-4 absolute left-3 top-3 text-gray-400"/>
                        <input v-model="searchTest" type="text" placeholder="Search tests..." class="w-full pl-9 rounded-lg border-gray-300 text-sm">
                    </div>

                    <div class="flex-1 overflow-y-auto space-y-2 pr-2">
                        <div v-for="service in filteredServices" :key="service.id"
                             @click="toggleService(service.id)"
                             class="p-3 rounded border cursor-pointer flex justify-between items-center hover:bg-purple-50 transition"
                             :class="form.service_ids.includes(service.id) ? 'bg-purple-50 border-purple-500' : 'border-gray-200'">
                            <div>
                                <div class="font-bold text-sm text-gray-800">{{ service.name }}</div>
                                <div class="text-xs text-gray-500">${{ service.price }}</div>
                            </div>
                            <CheckCircleIcon v-if="form.service_ids.includes(service.id)" class="w-5 h-5 text-purple-600"/>
                        </div>
                    </div>

                    <div class="mt-4 pt-4 border-t border-gray-100">
                        <div class="flex justify-between items-center mb-4">
                            <span class="text-gray-600 text-sm">Estimated Cost (Net):</span>
                            <span class="text-xl font-black text-gray-900">${{ calculateTotal.toFixed(2) }}</span>
                        </div>
                        <button type="submit" :disabled="form.processing || form.service_ids.length === 0"
                                class="w-full bg-purple-600 text-white py-3 rounded-xl font-bold hover:bg-purple-700 transition shadow-lg disabled:opacity-50">
                            Review & Submit Order
                        </button>
                        <div class="text-red-500 text-xs mt-2 text-center" v-if="form.errors.service_ids">{{ form.errors.service_ids }}</div>
                        <div class="text-red-500 text-xs mt-2 text-center" v-if="form.errors.error">{{ form.errors.error }}</div>
                    </div>
                </div>

            </form>
        </div>
    </div>

    <!-- Fix #13: Confirmation Modal -->
    <Teleport to="body">
        <div v-if="showConfirmModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
                <div class="bg-purple-600 px-6 py-4">
                    <h3 class="text-lg font-bold text-white">Confirm Referral Order</h3>
                </div>
                <div class="p-6 space-y-4">
                    <!-- Patient Summary -->
                    <div class="bg-gray-50 rounded-lg p-3 text-sm">
                        <div class="font-bold text-gray-800">{{ form.first_name }} {{ form.last_name }}</div>
                        <div class="text-gray-500 text-xs">{{ form.gender }} • DOB: {{ form.date_of_birth }}</div>
                    </div>

                    <!-- Tests Summary -->
                    <div>
                        <div class="text-xs font-bold text-gray-500 uppercase mb-2">Selected Tests ({{ selectedServices.length }})</div>
                        <div v-for="s in selectedServices" :key="s.id" class="flex justify-between text-sm py-1 border-b border-gray-100 last:border-0">
                            <span class="text-gray-700">{{ s.name }}</span>
                            <span class="text-gray-500 font-mono">${{ parseFloat(s.price).toFixed(2) }}</span>
                        </div>
                    </div>

                    <!-- Total -->
                    <div class="flex justify-between items-center pt-2 border-t text-lg font-black">
                        <span class="text-gray-600">Total (after {{ partner.discount_percentage }}% off):</span>
                        <span class="text-purple-700">${{ calculateTotal.toFixed(2) }}</span>
                    </div>

                    <!-- Warning -->
                    <div class="bg-amber-50 border border-amber-200 rounded-lg p-3 flex items-start gap-2 text-xs text-amber-700">
                        <ExclamationTriangleIcon class="w-4 h-4 mt-0.5 flex-shrink-0"/>
                        This will be added to your account balance and cannot be undone.
                    </div>
                </div>
                <div class="px-6 py-4 bg-gray-50 flex justify-end gap-3">
                    <button @click="showConfirmModal = false" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg font-bold hover:bg-gray-300 transition">Cancel</button>
                    <button @click="confirmSubmit" :disabled="form.processing" class="px-6 py-2 bg-purple-600 text-white rounded-lg font-bold hover:bg-purple-700 transition shadow">
                        {{ form.processing ? 'Submitting...' : 'Confirm Order' }}
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>
