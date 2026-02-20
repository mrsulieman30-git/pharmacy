<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import Pagination from '@/Components/Pagination.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { BuildingStorefrontIcon, UserIcon, PlusIcon } from '@heroicons/vue/24/solid';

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
                <div v-for="partner in partners.data" :key="partner.id" class="bg-white p-6 rounded-2xl border shadow-sm hover:shadow-md transition relative overflow-hidden">
                    <div class="flex justify-between items-start mb-4">
                        <div>
                            <h3 class="font-bold text-lg text-gray-900">{{ partner.name }}</h3>
                            <p class="text-sm text-gray-500">{{ partner.contact_person }} | {{ partner.phone }}</p>
                        </div>
                        <span class="bg-blue-100 text-blue-800 text-xs px-2 py-1 rounded font-bold">{{ partner.billing_cycle }}</span>
                    </div>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between"><span>Discount:</span> <span class="font-bold text-green-600">{{ partner.discount_percentage }}%</span></div>
                        <div class="flex justify-between"><span>Current Due:</span> <span class="font-bold" :class="partner.current_due > partner.credit_limit ? 'text-red-600 animate-pulse' : 'text-gray-800'">{{ formatCurrency(partner.current_due) }}</span></div>
                        <div class="flex justify-between"><span>Credit Limit:</span> <span class="text-gray-500">{{ formatCurrency(partner.credit_limit) }}</span></div>
                    </div>
                    <div class="mt-4 pt-4 border-t flex gap-2">
                        <Link :href="route('lab-partners.show', partner.id)" class="flex-1 text-center bg-gray-100 hover:bg-gray-200 py-2 rounded-lg text-sm font-bold text-gray-700">View Details</Link>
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
                        <input v-model="form.name" placeholder="Lab Name" class="border rounded p-2 w-full" required>
                        <input v-model="form.contact_person" placeholder="Contact Person" class="border rounded p-2 w-full">
                        <input v-model="form.phone" placeholder="Phone" class="border rounded p-2 w-full" required>
                        <input v-model="form.email" type="email" placeholder="Email (Login Username)" class="border rounded p-2 w-full" required>
                        <div>
                            <label class="text-xs text-gray-500">Discount %</label>
                            <input v-model="form.discount_percentage" type="number" class="border rounded p-2 w-full">
                        </div>
                        <div>
                            <label class="text-xs text-gray-500">Credit Limit ($)</label>
                            <input v-model="form.credit_limit" type="number" class="border rounded p-2 w-full">
                        </div>
                    </div>
                    <div class="flex justify-end pt-4">
                        <button type="submit" class="bg-purple-600 text-white px-6 py-2 rounded-lg font-bold">Create Account</button>
                    </div>
                </form>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
