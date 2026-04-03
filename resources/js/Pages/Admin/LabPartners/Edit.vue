<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeftIcon, PencilSquareIcon } from '@heroicons/vue/24/solid';

const props = defineProps({
    partner: Object
});

const form = useForm({
    name: props.partner.name,
    contact_person: props.partner.contact_person || '',
    phone: props.partner.phone || '',
    email: props.partner.email || '',
    discount_percentage: props.partner.discount_percentage,
    credit_limit: props.partner.credit_limit,
    billing_cycle: props.partner.billing_cycle,
    is_active: props.partner.is_active,
});

const submit = () => {
    form.put(route('lab-partners.update', props.partner.id));
};
</script>

<template>
    <Head :title="`Edit ${partner.name}`" />

    <AuthenticatedLayout>
        <div class="py-8 max-w-3xl mx-auto">

            <!-- Header -->
            <div class="flex items-center gap-4 mb-6 bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
                <Link :href="route('lab-partners.show', partner.id)" class="p-2 rounded-full hover:bg-gray-100 text-gray-500 transition">
                    <ArrowLeftIcon class="w-5 h-5"/>
                </Link>
                <div class="flex-1">
                    <h1 class="text-2xl font-black text-gray-900">Edit {{ partner.name }}</h1>
                    <p class="text-sm text-gray-500">Update partner profile and contract terms</p>
                </div>
                <PencilSquareIcon class="w-8 h-8 text-purple-300"/>
            </div>

            <form @submit.prevent="submit" class="bg-white p-8 rounded-2xl shadow-sm border border-gray-200 space-y-6">

                <!-- Lab Details -->
                <div>
                    <h3 class="text-sm font-bold text-gray-500 uppercase tracking-wider mb-4 border-b pb-2">Lab Information</h3>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Lab Name *</label>
                            <input v-model="form.name" type="text" class="w-full rounded-lg border-gray-300 text-sm" required>
                            <div v-if="form.errors.name" class="text-red-500 text-xs mt-1">{{ form.errors.name }}</div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Contact Person</label>
                            <input v-model="form.contact_person" type="text" class="w-full rounded-lg border-gray-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Phone *</label>
                            <input v-model="form.phone" type="text" class="w-full rounded-lg border-gray-300 text-sm" required>
                            <div v-if="form.errors.phone" class="text-red-500 text-xs mt-1">{{ form.errors.phone }}</div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Email *</label>
                            <input v-model="form.email" type="email" class="w-full rounded-lg border-gray-300 text-sm" required>
                            <div v-if="form.errors.email" class="text-red-500 text-xs mt-1">{{ form.errors.email }}</div>
                        </div>
                    </div>
                </div>

                <!-- Contract Terms -->
                <div>
                    <h3 class="text-sm font-bold text-gray-500 uppercase tracking-wider mb-4 border-b pb-2">Contract Terms</h3>
                    <div class="grid grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Discount %</label>
                            <input v-model="form.discount_percentage" type="number" min="0" max="100" step="0.01" class="w-full rounded-lg border-gray-300 text-sm">
                            <div v-if="form.errors.discount_percentage" class="text-red-500 text-xs mt-1">{{ form.errors.discount_percentage }}</div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Credit Limit ($)</label>
                            <input v-model="form.credit_limit" type="number" min="0" step="0.01" class="w-full rounded-lg border-gray-300 text-sm">
                            <div v-if="form.errors.credit_limit" class="text-red-500 text-xs mt-1">{{ form.errors.credit_limit }}</div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Billing Cycle</label>
                            <select v-model="form.billing_cycle" class="w-full rounded-lg border-gray-300 text-sm">
                                <option>Daily</option>
                                <option>Weekly</option>
                                <option>Monthly</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Status -->
                <div>
                    <h3 class="text-sm font-bold text-gray-500 uppercase tracking-wider mb-4 border-b pb-2">Status</h3>
                    <label class="flex items-center gap-3 cursor-pointer">
                        <input type="checkbox" v-model="form.is_active" class="rounded border-gray-300 text-purple-600 focus:ring-purple-500 w-5 h-5">
                        <span class="text-sm font-bold" :class="form.is_active ? 'text-green-600' : 'text-red-600'">
                            {{ form.is_active ? 'Active — Partner can place orders' : 'Inactive — Portal access blocked' }}
                        </span>
                    </label>
                </div>

                <!-- Actions -->
                <div class="flex justify-end gap-3 pt-4 border-t">
                    <Link :href="route('lab-partners.show', partner.id)" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg font-bold hover:bg-gray-200">Cancel</Link>
                    <button type="submit" :disabled="form.processing" class="px-6 py-2.5 bg-purple-600 text-white rounded-lg font-bold hover:bg-purple-700 transition shadow disabled:opacity-50">
                        {{ form.processing ? 'Saving...' : 'Save Changes' }}
                    </button>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
