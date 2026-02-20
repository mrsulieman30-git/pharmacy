<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import {
    CubeIcon,
    ArrowLeftOnRectangleIcon,
    TrashIcon,
    PencilSquareIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({ item: Object });

const labDepartments = [
    'Hematology', 'Coagulation', 'Chemistry', 'Immunoassay (Hormones)',
    'Urinalysis & Fluids', 'Bacteriology', 'Mycology', 'Parasitology',
    'Virology', 'Serology', 'PCR', 'Histopathology', 'Cytology',
    'Blood Bank', 'Phlebotomy', 'General Consumable'
];
const currencies = ['USD', 'EUR', 'SOS', 'KES'];

// Pre-fill form with existing item data
const form = useForm({
    _method: 'PUT', // Needed for file upload on update
    name: props.item.name,
    sku: props.item.sku,
    brand: props.item.brand,
    batch_number: props.item.batch_number,
    expiry_date: props.item.expiry_date,
    category: 'Laboratory',
    sub_category: props.item.sub_category,
    item_type: props.item.item_type,
    unit: props.item.unit,
    unit_cost: props.item.unit_cost,
    currency: props.item.currency || 'USD',
    quantity_in_stock: props.item.quantity_in_stock,
    reorder_level: props.item.reorder_level,
    supplier: props.item.supplier,
    description: props.item.description,
    photo: null,
});

const submit = () => {
    // We use post with _method: PUT to handle potential file uploads in Inertia
    form.post(route('lab-inventory.update', props.item.id));
};

const deleteItem = () => {
    if(confirm('Are you sure? This cannot be undone.')) {
        router.delete(route('lab-inventory.destroy', props.item.id));
    }
};
</script>

<template>
    <Head title="Edit Lab Item" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <CubeIcon class="h-6 w-6 text-indigo-500" />
                    <div>
                        <h2 class="font-semibold text-lg text-gray-900">Edit: {{ item.name }}</h2>
                    </div>
                </div>
                <Link :href="route('lab-inventory.index')" class="inline-flex items-center gap-2 px-3 py-2 bg-white border rounded-md text-sm hover:shadow transition">
                    <ArrowLeftOnRectangleIcon class="h-4 w-4" /> Back
                </Link>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <form @submit.prevent="submit" class="bg-white shadow rounded-lg p-6 space-y-6">

                    <div class="flex items-center gap-4 mb-4" v-if="item.photo_url">
                        <img :src="item.photo_url" class="h-16 w-16 rounded-md object-cover border" />
                        <span class="text-sm text-gray-500">Current Image</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="col-span-2 md:col-span-1">
                            <label class="block text-sm font-medium text-gray-700">Item Name</label>
                            <input type="text" v-model="form.name" class="mt-1 block w-full rounded-md border-gray-300" required />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Brand</label>
                            <input type="text" v-model="form.brand" class="mt-1 block w-full rounded-md border-gray-300" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                         <div>
                            <label class="block text-sm font-medium text-gray-700">Item Type</label>
                            <select v-model="form.item_type" class="mt-1 block w-full rounded-md border-gray-300">
                                <option>Reagent</option><option>Consumable</option><option>Equipment</option><option>Glassware</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Lab Section</label>
                            <select v-model="form.sub_category" class="mt-1 block w-full rounded-md border-gray-300">
                                <option v-for="dept in labDepartments" :key="dept" :value="dept">{{ dept }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Barcode / SKU</label>
                            <input type="text" v-model="form.sku" class="mt-1 block w-full rounded-md border-gray-300" />
                        </div>
                    </div>

                    <div class="p-4 bg-yellow-50 rounded-md border border-yellow-200 grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-bold text-yellow-800">Batch / Lot Number</label>
                            <input type="text" v-model="form.batch_number" class="mt-1 block w-full rounded-md border-yellow-300" />
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-yellow-800">Expiry Date</label>
                            <input type="date" v-model="form.expiry_date" class="mt-1 block w-full rounded-md border-yellow-300" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Current Qty</label>
                            <input type="number" v-model="form.quantity_in_stock" class="mt-1 block w-full rounded-md border-gray-300 font-bold" required />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Alert Level</label>
                            <input type="number" v-model="form.reorder_level" class="mt-1 block w-full rounded-md border-gray-300" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Unit</label>
                            <input type="text" v-model="form.unit" class="mt-1 block w-full rounded-md border-gray-300" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Cost</label>
                            <div class="flex">
                                <input type="number" v-model="form.unit_cost" step="0.01" class="mt-1 block w-full rounded-l-md border-gray-300" />
                                <select v-model="form.currency" class="mt-1 border-l-0 rounded-r-md border-gray-300 bg-gray-50 text-sm">
                                    <option v-for="curr in currencies" :key="curr">{{ curr }}</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Supplier</label>
                        <input type="text" v-model="form.supplier" class="mt-1 block w-full rounded-md border-gray-300" />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Description</label>
                        <textarea v-model="form.description" rows="3" class="mt-1 block w-full rounded-md border-gray-300"></textarea>
                    </div>

                    <div class="flex justify-between pt-4 border-t">
                        <button type="button" @click="deleteItem" class="text-red-600 hover:text-red-800 flex items-center gap-1">
                            <TrashIcon class="w-4 h-4"/> Delete Item
                        </button>

                        <div class="flex gap-3">
                            <Link :href="route('lab-inventory.index')" class="px-4 py-2 text-gray-600 border rounded hover:bg-gray-50">Cancel</Link>
                            <button type="submit" :disabled="form.processing" class="px-6 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700 flex items-center gap-2">
                                <PencilSquareIcon class="w-4 h-4"/> Update Item
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
