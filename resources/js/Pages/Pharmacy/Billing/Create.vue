<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import {
    CalculatorIcon, BanknotesIcon, ArrowLeftIcon,
    CheckBadgeIcon, ExclamationTriangleIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    order: Object,
    items: Array,
    patient: Object
});

// Prepare form data structure
const form = useForm({
    order_id: props.order.id,
    payment_method: 'Cash',
    discount: 0,
    items: props.items.map(item => {
        // Find best batch (First Expiring)
        const bestBatch = item.service.inventory_items?.[0] || null;
        return {
            order_item_id: item.id,
            service_name: item.service.name,
            requested_qty: item.quantity,
            // Pharmacist Inputs:
            selected: true,
            inventory_item_id: bestBatch?.id || '',
            quantity: item.quantity,
            price: Number(item.service.price),
            batches: item.service.inventory_items || []
        };
    })
});

const activeItems = computed(() => form.items.filter(item => item.selected));

const subtotal = computed(() => {
    return activeItems.value.reduce((sum, item) => sum + (item.price * item.quantity), 0);
});

const finalTotal = computed(() => {
    return Math.max(0, subtotal.value - form.discount);
});

const submitPayment = () => {
    if(!confirm(`Confirm payment of ${currencySymbol.value}${finalTotal.value}?`)) return;

    // Create a copy of the form and only send the selected items to the backend
    const submissionForm = useForm({
        order_id: form.order_id,
        payment_method: form.payment_method,
        discount: form.discount,
        items: activeItems.value
    });

    submissionForm.post(route('pharmacy.billing.store'));
};

import { usePage } from '@inertiajs/vue3';
const page = usePage();
const currencySymbol = computed(() => page.props.settings?.currency_symbol || '$');

const formatCurrency = (val) => {
    return `${currencySymbol.value}${Number(val).toFixed(2)}`;
};
</script>

<template>
    <Head title="Pharmacy Checkout" />
    <AuthenticatedLayout>
        <div class="max-w-5xl mx-auto py-8 px-4">

            <div class="flex justify-between items-center mb-6">
                <div class="flex items-center gap-4">
                    <Link :href="route('pharmacy.index')" class="p-2 bg-white rounded-full shadow hover:bg-gray-50 text-gray-600">
                        <ArrowLeftIcon class="w-5 h-5"/>
                    </Link>
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">Pharmacy Checkout</h1>
                        <p class="text-sm text-gray-500">Patient: {{ patient.first_name }} {{ patient.last_name }} ({{ patient.uhid }})</p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

                <div class="lg:col-span-2 space-y-6">
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                        <div class="px-6 py-4 border-b bg-gray-50 font-bold text-gray-700">Requested Medications</div>

                        <div class="p-6 space-y-6">
                            <div v-for="(item, index) in form.items" :key="item.order_item_id" class="flex flex-col gap-3 pb-6 border-b last:border-0 last:pb-0">

                                <div class="flex items-center gap-3">
                                    <!-- Selection Checkbox -->
                                    <input
                                        type="checkbox"
                                        v-model="item.selected"
                                        class="w-5 h-5 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500 cursor-pointer"
                                        :id="`select-${item.order_item_id}`"
                                    >
                                    <div class="flex-1 flex justify-between items-center" :class="{ 'opacity-50': !item.selected }">
                                        <label :for="`select-${item.order_item_id}`" class="font-bold text-lg text-gray-800 cursor-pointer select-none flex items-center">
                                            {{ item.service_name }}
                                            <span v-if="!item.selected" class="ml-2 text-xs font-semibold px-2 py-0.5 rounded-full bg-gray-200 text-gray-600 uppercase">Skipped</span>
                                        </label>
                                        <div class="text-sm text-gray-500">Doc Requested: {{ item.requested_qty }}</div>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4" v-show="item.selected">
                                    <div>
                                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Select Batch</label>
                                        <select v-model="item.inventory_item_id" class="w-full border-gray-300 rounded-lg text-sm">
                                            <option value="" disabled>Select Stock...</option>
                                            <option v-for="batch in item.batches" :key="batch.id" :value="batch.id">
                                                {{ item.service_name }} (Exp: {{ batch.expiry_date }}) - Stock: {{ batch.quantity_in_stock }}
                                            </option>
                                        </select>
                                        <div v-if="!item.inventory_item_id" class="text-xs text-red-500 mt-1 flex items-center">
                                            <ExclamationTriangleIcon class="w-3 h-3 mr-1"/> Stock Selection Required
                                        </div>
                                    </div>

                                    <div class="flex gap-4">
                                        <div class="w-1/2">
                                            <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Dispense Qty</label>
                                            <input type="number" v-model="item.quantity" min="1" class="w-full border-gray-300 rounded-lg text-sm font-bold">
                                        </div>
                                        <div class="w-1/2 text-right">
                                            <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Line Total</label>
                                            <div class="text-lg font-mono text-gray-900 mt-2">{{ formatCurrency(item.quantity * item.price) }}</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-1">
                    <div class="bg-white rounded-xl shadow-lg border border-gray-200 p-6 sticky top-6">
                        <h3 class="font-bold text-lg text-gray-900 mb-6 flex items-center">
                            <CalculatorIcon class="w-5 h-5 mr-2 text-indigo-600"/> Payment Details
                        </h3>

                        <div class="space-y-4 mb-6">
                            <div class="flex justify-between text-gray-600">
                                <span>Subtotal</span>
                                <span>{{ formatCurrency(subtotal) }}</span>
                            </div>

                            <div class="flex justify-between items-center">
                                <span class="text-gray-600">Discount</span>
                                <input type="number" v-model="form.discount" class="w-20 text-right border-gray-300 rounded text-sm p-1">
                            </div>

                            <div class="pt-4 border-t flex justify-between items-center font-black text-2xl text-indigo-900">
                                <span>Total</span>
                                <span>{{ formatCurrency(finalTotal) }}</span>
                            </div>
                        </div>

                        <div class="mb-6">
                            <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Payment Method</label>
                            <select v-model="form.payment_method" class="w-full border-gray-300 rounded-lg">
                                <option>Cash</option>
                                <option>Credit Card</option>
                                <option>Insurance</option>
                                <option>Mobile Money</option>
                            </select>
                        </div>

                        <button @click="submitPayment" :disabled="form.processing || activeItems.length === 0 || !activeItems.every(i => i.inventory_item_id)"
                                class="w-full py-4 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold text-lg shadow-lg flex justify-center items-center disabled:opacity-50 disabled:cursor-not-allowed transition">
                            <BanknotesIcon class="w-6 h-6 mr-2"/> Confirm & Dispense
                        </button>
                        <div v-if="activeItems.length === 0" class="text-xs text-red-500 text-center mt-3 font-bold">
                            Select at least one medication to dispense.
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
