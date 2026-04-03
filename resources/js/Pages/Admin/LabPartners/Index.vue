<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import Pagination from '@/Components/Pagination.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import {
    BuildingStorefrontIcon, PlusIcon,
    PencilSquareIcon, EyeIcon,
    ExclamationCircleIcon, CheckCircleIcon,
    NoSymbolIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    partners: Object
});

const showCreate = ref(false);
const form = useForm({
    name: '', contact_person: '', phone: '', email: '',
    discount_percentage: 0, credit_limit: 1000, billing_cycle: 'Monthly'
});

const submit = () => {
    form.post(route('lab-partners.store'), {
        onSuccess: () => { showCreate.value = false; form.reset(); }
    });
};

const toggleActive = (partner) => {
    if (confirm(`Are you sure you want to ${partner.is_active ? 'deactivate' : 'reactivate'} ${partner.name}?`)) {
        router.delete(route('lab-partners.destroy', partner.id));
    }
};

const formatCurrency = (val) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(val);
</script>

<template>
    <Head title="Lab Partners" />
    <AuthenticatedLayout>
        <div class="py-8 max-w-[98%] mx-auto">
            <div class="flex justify-between items-center mb-6 bg-white p-4 rounded-2xl shadow-sm border">
                <div class="flex items-center gap-3">
                    <div class="p-3 bg-purple-100 rounded-xl text-purple-600"><BuildingStorefrontIcon class="w-6 h-6"/></div>
                    <h2 class="text-2xl font-bold text-gray-900">Lab Partners (B2B)</h2>
                </div>
                <button @click="showCreate = true" class="bg-purple-600 text-white px-4 py-2 rounded-xl font-bold shadow hover:bg-purple-700 flex items-center"><PlusIcon class="w-5 h-5 mr-2"/> New Partner</button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div v-for="partner in partners.data" :key="partner.id"
                     class="bg-white p-6 rounded-2xl border shadow-sm hover:shadow-md transition relative overflow-hidden"
                     :class="{ 'opacity-60': !partner.is_active }">

                    <!-- Inactive badge -->
                    <div v-if="!partner.is_active" class="absolute top-3 right-3">
                        <span class="bg-red-100 text-red-700 text-xs px-2 py-1 rounded font-bold flex items-center gap-1">
                            <NoSymbolIcon class="w-3 h-3"/> Inactive
                        </span>
                    </div>

                    <div class="flex justify-between items-start mb-4">
                        <div>
                            <h3 class="font-bold text-lg text-gray-900">{{ partner.name }}</h3>
                            <p class="text-sm text-gray-500">{{ partner.contact_person }} | {{ partner.phone }}</p>
                        </div>
                        <span v-if="partner.is_active" class="bg-blue-100 text-blue-800 text-xs px-2 py-1 rounded font-bold">{{ partner.billing_cycle }}</span>
                    </div>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between"><span>Discount:</span> <span class="font-bold text-green-600">{{ partner.discount_percentage }}%</span></div>
                        <div class="flex justify-between"><span>Current Due:</span> <span class="font-bold" :class="partner.current_due > partner.credit_limit ? 'text-red-600 animate-pulse' : 'text-gray-800'">{{ formatCurrency(partner.current_due) }}</span></div>
                        <div class="flex justify-between"><span>Credit Limit:</span> <span class="text-gray-500">{{ formatCurrency(partner.credit_limit) }}</span></div>
                    </div>
                    <div class="mt-4 pt-4 border-t flex gap-2">
                        <Link :href="route('lab-partners.show', partner.id)" class="flex-1 text-center bg-gray-100 hover:bg-gray-200 py-2 rounded-lg text-sm font-bold text-gray-700 flex items-center justify-center gap-1">
                            <EyeIcon class="w-4 h-4"/> Details
                        </Link>
                        <Link :href="route('lab-partners.edit', partner.id)" class="flex-1 text-center bg-indigo-50 hover:bg-indigo-100 py-2 rounded-lg text-sm font-bold text-indigo-700 flex items-center justify-center gap-1">
                            <PencilSquareIcon class="w-4 h-4"/> Edit
                        </Link>
                        <button @click="toggleActive(partner)"
                                class="px-3 py-2 rounded-lg text-sm font-bold flex items-center gap-1"
                                :class="partner.is_active ? 'bg-red-50 hover:bg-red-100 text-red-600' : 'bg-green-50 hover:bg-green-100 text-green-600'">
                            <NoSymbolIcon v-if="partner.is_active" class="w-4 h-4"/>
                            <CheckCircleIcon v-else class="w-4 h-4"/>
                            {{ partner.is_active ? 'Deactivate' : 'Activate' }}
                        </button>
                    </div>
                </div>
            </div>
            <div class="mt-6"><Pagination :links="partners.links" /></div>
        </div>

        <Modal :show="showCreate" @close="showCreate = false">
            <div class="p-6">
                <h3 class="text-xl font-bold mb-4">Register External Lab</h3>
                <form @submit.prevent="submit" class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Lab Name *</label>
                            <input v-model="form.name" placeholder="Lab Name" class="border rounded-lg p-2 w-full" required>
                            <div v-if="form.errors.name" class="text-red-500 text-xs mt-1">{{ form.errors.name }}</div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Contact Person</label>
                            <input v-model="form.contact_person" placeholder="Contact Person" class="border rounded-lg p-2 w-full">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Phone *</label>
                            <input v-model="form.phone" placeholder="Phone" class="border rounded-lg p-2 w-full" required>
                            <div v-if="form.errors.phone" class="text-red-500 text-xs mt-1">{{ form.errors.phone }}</div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Email (Login) *</label>
                            <input v-model="form.email" type="email" placeholder="Email (Login Username)" class="border rounded-lg p-2 w-full" required>
                            <div v-if="form.errors.email" class="text-red-500 text-xs mt-1">{{ form.errors.email }}</div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Discount %</label>
                            <input v-model="form.discount_percentage" type="number" min="0" max="100" step="0.01" class="border rounded-lg p-2 w-full">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Credit Limit ($)</label>
                            <input v-model="form.credit_limit" type="number" min="0" step="0.01" class="border rounded-lg p-2 w-full">
                        </div>
                        <div class="col-span-2">
                            <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Billing Cycle</label>
                            <select v-model="form.billing_cycle" class="border rounded-lg p-2 w-full">
                                <option>Daily</option>
                                <option>Weekly</option>
                                <option>Monthly</option>
                            </select>
                        </div>
                    </div>
                    <div class="bg-amber-50 border border-amber-200 rounded-lg p-3 text-xs text-amber-700">
                        A random password will be generated and shown after creation. Please save it securely.
                    </div>
                    <div class="flex justify-end pt-4 gap-3">
                        <button type="button" @click="showCreate = false" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg font-bold hover:bg-gray-200">Cancel</button>
                        <button type="submit" :disabled="form.processing" class="bg-purple-600 text-white px-6 py-2 rounded-lg font-bold disabled:opacity-50">Create Account</button>
                    </div>
                </form>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
