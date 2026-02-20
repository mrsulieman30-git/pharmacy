<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import {
    CubeIcon, ArrowLeftIcon, PencilSquareIcon, TrashIcon,
    TagIcon, QrCodeIcon, BeakerIcon, CurrencyDollarIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({ item: Object });
const currencies = ['USD', 'EUR', 'SOS', 'KES'];

const form = useForm({
    _method: 'PUT',
    name: props.item.name,
    brand: props.item.brand,
    sku: props.item.sku,
    batch_number: props.item.batch_number,
    expiry_date: props.item.expiry_date,
    item_type: props.item.item_type,
    unit: props.item.unit,
    unit_cost: props.item.unit_cost,
    currency: props.item.currency || 'USD',
    quantity_in_stock: props.item.quantity_in_stock,
    reorder_level: props.item.reorder_level,
    supplier: props.item.supplier,
    description: props.item.description,
});

const submit = () => {
    form.post(route('inventory.update', props.item.id));
};

const deleteItem = () => {
    if(confirm('Are you sure you want to delete this item? This cannot be undone.')) {
        router.delete(route('inventory.destroy', props.item.id));
    }
};
</script>

<template>
    <Head title="Edit Inventory" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-gray-50 flex flex-col">

            <div class="bg-white border-b px-6 py-4 flex justify-between items-center shadow-sm sticky top-0 z-20">
                <div class="flex items-center gap-3">
                    <div class="bg-emerald-100 p-2 rounded-lg text-emerald-600">
                        <PencilSquareIcon class="w-6 h-6"/>
                    </div>
                    <div>
                        <h1 class="text-xl font-bold text-gray-900">Edit Item: {{ form.name }}</h1>
                        <p class="text-xs text-gray-500 font-mono">SKU: {{ form.sku }}</p>
                    </div>
                </div>
                <Link :href="route('pharmacy.index')" class="text-gray-500 hover:text-gray-700 font-bold text-sm flex items-center bg-gray-100 px-4 py-2 rounded-lg transition hover:bg-gray-200">
                    <ArrowLeftIcon class="w-4 h-4 mr-2"/> Back
                </Link>
            </div>

            <div class="flex-1 overflow-y-auto p-8">
                <div class="max-w-5xl mx-auto">
                    <form @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-3 gap-8">

                        <div class="lg:col-span-2 space-y-6">
                            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm">
                                <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wide mb-4 flex items-center">
                                    <TagIcon class="w-4 h-4 mr-2 text-emerald-500"/> Product Details
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div class="col-span-2">
                                        <label class="form-label">Medication Name</label>
                                        <input v-model="form.name" type="text" class="form-input" required>
                                    </div>
                                    <div>
                                        <label class="form-label">Brand</label>
                                        <input v-model="form.brand" type="text" class="form-input">
                                    </div>
                                    <div>
                                        <label class="form-label">Type</label>
                                        <select v-model="form.item_type" class="form-input">
                                            <option>Drug</option><option>Consumable</option><option>Device</option>
                                        </select>
                                    </div>
                                    <div class="col-span-2">
                                        <label class="form-label">Description</label>
                                        <textarea v-model="form.description" rows="3" class="form-input"></textarea>
                                    </div>
                                </div>
                            </div>

                            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm">
                                <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wide mb-4 flex items-center">
                                    <QrCodeIcon class="w-4 h-4 mr-2 text-emerald-500"/> Batch & Tracking
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <label class="form-label">SKU</label>
                                        <input v-model="form.sku" type="text" class="form-input font-mono bg-gray-50">
                                    </div>
                                    <div>
                                        <label class="form-label">Batch Number</label>
                                        <input v-model="form.batch_number" type="text" class="form-input font-mono uppercase">
                                    </div>
                                    <div>
                                        <label class="form-label">Expiry Date</label>
                                        <input v-model="form.expiry_date" type="date" class="form-input">
                                    </div>
                                    <div>
                                        <label class="form-label">Supplier</label>
                                        <input v-model="form.supplier" type="text" class="form-input">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-6">
                            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm">
                                <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wide mb-4 flex items-center">
                                    <BeakerIcon class="w-4 h-4 mr-2 text-emerald-500"/> Inventory
                                </h3>
                                <div class="space-y-4">
                                    <div>
                                        <label class="form-label">Current Stock</label>
                                        <input v-model="form.quantity_in_stock" type="number" class="form-input font-bold text-lg" min="0">
                                        <p class="text-[10px] text-gray-400 mt-1">Adjusting this manually updates the count.</p>
                                    </div>
                                    <div class="grid grid-cols-2 gap-4">
                                        <div><label class="form-label">Unit</label><input v-model="form.unit" type="text" class="form-input"></div>
                                        <div><label class="form-label text-orange-600">Reorder Level</label><input v-model="form.reorder_level" type="number" class="form-input"></div>
                                    </div>
                                </div>
                            </div>

                            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm">
                                <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wide mb-4 flex items-center">
                                    <CurrencyDollarIcon class="w-4 h-4 mr-2 text-emerald-500"/> Costing
                                </h3>
                                <div>
                                    <label class="form-label">Unit Cost</label>
                                    <div class="flex">
                                        <input v-model="form.unit_cost" type="number" step="0.01" class="form-input rounded-r-none border-r-0">
                                        <select v-model="form.currency" class="form-input rounded-l-none bg-gray-50 w-24"><option v-for="c in currencies" :key="c">{{ c }}</option></select>
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-col gap-3">
                                <button type="submit" :disabled="form.processing" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-3 rounded-xl shadow-md">
                                    Update Inventory
                                </button>
                                <button type="button" @click="deleteItem" class="w-full bg-white border border-red-200 text-red-600 hover:bg-red-50 font-bold py-3 rounded-xl">
                                    Delete Item
                                </button>
                            </div>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.form-label { @apply block text-xs font-bold text-gray-500 uppercase mb-1.5; }
.form-input { @apply block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm py-2.5; }
</style>
