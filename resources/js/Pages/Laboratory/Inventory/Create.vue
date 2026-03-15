<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    CubeIcon,
    ArrowLeftOnRectangleIcon,
    ArrowPathIcon,
    PhotoIcon
} from '@heroicons/vue/24/solid';

// Lab Categories based on your list
const labDepartments = [
    'Hematology', 'Coagulation', 'Chemistry', 'Immunoassay (Hormones)',
    'Urinalysis & Fluids', 'Bacteriology', 'Mycology', 'Parasitology',
    'Virology', 'Serology', 'PCR', 'Histopathology', 'Cytology',
    'Blood Bank', 'Phlebotomy', 'General Consumable'
];

import { usePage } from '@inertiajs/vue3';
const page = usePage();

const currencies = ['USD', 'EUR', 'SOS', 'KES', 'GBP', 'SAR', 'AED'];

const form = useForm({
    name: '',
    sku: '',
    brand: '', // New
    batch_number: '', // New
    expiry_date: '', // New
    category: 'Laboratory',
    sub_category: '', // New (Department)
    item_type: 'Reagent',
    unit: 'Box',
    sub_units: 1, // e.g. 25 kits per box, 100 tests per bottle
    unit_cost: '',
    currency: localStorage.getItem('preferred_currency') || 'USD', // New
    quantity_in_stock: 0,
    reorder_level: 5,
    supplier: '',
    description: '',
    photo: null, // New
});

const handleCurrencyChange = () => {
    localStorage.setItem('preferred_currency', form.currency);
};

const prebuiltLabItems = [
    'CBC Reagent', 'Malaria ICT', 'Typhoid IgG/IgM', 'Syringes 5ml',
    'Yellow Tips', 'Blue Tips', 'Test Tubes (Red)', 'Test Tubes (Purple)',
    'Test Tubes (Blue)', 'Glucose Strips', 'Urine Strips', 'Pregnancy Test (HCG)',
    'HBsAg Cassette', 'HCV Cassette', 'HIV 1/2 Cassette', 'VDRL Cassette',
    'Cotton Wool', 'Alcohol Swabs', 'Microscope Slides', 'Cover Slips',
    'Immersion Oil', 'Giemsa Stain', 'Field Stain', 'Gram Stain',
    'Creatinine Reagent', 'Urea Reagent', 'AST Reagent', 'ALT Reagent',
    'ALP Reagent', 'Cholesterol Reagent', 'Triglycerides Reagent',
    'Blood Grouping Antisera (A, B, D)', 'Coombs Test Reagent', 'Widal Test Antigen'
];

const prebuiltUnits = ['Box', 'Bottle', 'Bag', 'Test', 'Kit', 'Piece'];

const handlePhotoUpload = (e) => {
    form.photo = e.target.files[0];
};

const submit = () => {
    form.post(route('lab-inventory.store'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Add Lab Item" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <CubeIcon class="h-6 w-6 text-indigo-500" />
                    <div>
                        <h2 class="font-semibold text-lg text-gray-900">Add New Lab Item</h2>
                        <p class="text-sm text-gray-500">Reagents, Kits, and Consumables</p>
                    </div>
                </div>
                <Link :href="route('lab-inventory.index')" class="inline-flex items-center gap-2 px-3 py-2 bg-white border rounded-md text-sm hover:shadow transition">
                    <ArrowLeftOnRectangleIcon class="h-4 w-4" /> Back to Inventory
                </Link>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <form @submit.prevent="submit" class="bg-white shadow rounded-lg p-6 space-y-6">

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="col-span-2 md:col-span-1">
                            <label class="block text-sm font-medium text-gray-700">{{ $t ? $t('Item Name') : 'Item Name' }}</label>
                            <input type="text" v-model="form.name" list="lab-items-list" class="mt-1 block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500" required placeholder="Type or select..." />
                            <datalist id="lab-items-list">
                                <option v-for="item in prebuiltLabItems" :key="item" :value="item"></option>
                            </datalist>
                            <div v-if="form.errors.name" class="text-xs text-red-600 mt-1">{{ form.errors.name }}</div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">{{ $t ? $t('Brand / Manufacturer') : 'Brand / Manufacturer' }}</label>
                            <input type="text" v-model="form.brand" class="mt-1 block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500" placeholder="e.g. Abbott, Roche" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                         <div>
                            <label class="block text-sm font-medium text-gray-700">{{ $t ? $t('Item Type') : 'Item Type' }}</label>
                            <select v-model="form.item_type" class="mt-1 block w-full rounded-md border-gray-300">
                                <option>Reagent</option>
                                <option>Consumable</option>
                                <option>Equipment</option>
                                <option>Glassware</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">{{ $t ? $t('Lab Section (Category)') : 'Lab Section (Category)' }}</label>
                            <select v-model="form.sub_category" class="mt-1 block w-full rounded-md border-gray-300">
                                <option value="">Select Department...</option>
                                <option v-for="dept in labDepartments" :key="dept" :value="dept">{{ dept }}</option>
                            </select>
                        </div>
                        <div class="relative">
                            <label class="block text-sm font-medium text-gray-700">{{ $t ? $t('Barcode / SKU') : 'Barcode / SKU' }}</label>
                            <input type="text" v-model="form.sku" class="mt-1 block w-full rounded-md border-gray-300 pl-8 focus:ring-indigo-500 focus:border-indigo-500" placeholder="Scan or type..." autofocus />
                            <svg class="w-5 h-5 text-gray-400 absolute left-2 top-[30px]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm14 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path></svg>
                        </div>
                    </div>

                    <div class="p-4 bg-blue-50 rounded-md border border-blue-100 grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-bold text-blue-800">{{ $t ? $t('Batch / Lot Number') : 'Batch / Lot Number' }}</label>
                            <input type="text" v-model="form.batch_number" class="mt-1 block w-full rounded-md border-blue-300 focus:border-blue-500 focus:ring-blue-500" placeholder="Lot # from box" />
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-blue-800">{{ $t ? $t('Expiry Date') : 'Expiry Date' }}</label>
                            <input type="date" v-model="form.expiry_date" class="mt-1 block w-full rounded-md border-blue-300 focus:border-blue-500 focus:ring-blue-500" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">{{ $t ? $t('Initial Qty') : 'Initial Qty' }}</label>
                            <input type="number" v-model="form.quantity_in_stock" class="mt-1 block w-full rounded-md border-gray-300" required min="0" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">{{ $t ? $t('Alert Level') : 'Alert Level' }}</label>
                            <input type="number" v-model="form.reorder_level" class="mt-1 block w-full rounded-md border-gray-300" min="0" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">{{ $t ? $t('Unit') : 'Unit' }}</label>
                            <select v-model="form.unit" class="mt-1 block w-full rounded-md border-gray-300">
                                <option v-for="unit in prebuiltUnits" :key="unit" :value="unit">{{ unit }}</option>
                            </select>
                        </div>
                        <div v-if="['Box', 'Bottle', 'Kit'].includes(form.unit)">
                            <label class="block text-sm font-medium text-gray-700">Sub-Units (Tests/Pieces per {{ form.unit }})</label>
                            <input type="number" v-model="form.sub_units" class="mt-1 block w-full rounded-md border-gray-300" min="1" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">{{ $t ? $t('Cost') : 'Cost' }}</label>
                            <div class="flex">
                                <input type="number" v-model="form.unit_cost" step="0.01" class="mt-1 block w-full rounded-l-md border-gray-300" />
                                <select v-model="form.currency" @change="handleCurrencyChange" class="mt-1 border-l-0 rounded-r-md border-gray-300 bg-gray-50 text-sm w-20">
                                    <option v-for="curr in currencies" :key="curr" :value="curr">{{ curr }}</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">{{ $t ? $t('Supplier') : 'Supplier' }}</label>
                            <input type="text" v-model="form.supplier" class="mt-1 block w-full rounded-md border-gray-300" placeholder="Vendor Name" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Item Photo</label>
                            <div class="mt-1 flex items-center">
                                <span class="inline-block h-10 w-10 rounded-md overflow-hidden bg-gray-100 border border-gray-300 mr-3">
                                    <PhotoIcon class="h-full w-full text-gray-300" />
                                </span>
                                <input type="file" @change="handlePhotoUpload" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100"/>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Description</label>
                        <textarea v-model="form.description" rows="3" class="mt-1 block w-full rounded-md border-gray-300"></textarea>
                    </div>

                    <div class="flex justify-end pt-4 border-t">
                        <button type="submit" :disabled="form.processing" class="inline-flex items-center gap-2 px-6 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 transition disabled:opacity-50">
                            <ArrowPathIcon v-if="form.processing" class="animate-spin h-4 w-4"/>
                            Save Item
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
