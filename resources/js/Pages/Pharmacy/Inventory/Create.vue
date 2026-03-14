<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { debounce } from 'lodash';
import axios from 'axios';
import {
    CubeIcon, ArrowLeftIcon, CheckCircleIcon,
    TagIcon, BeakerIcon, CurrencyDollarIcon,
    QrCodeIcon, MagnifyingGlassIcon
} from '@heroicons/vue/24/solid';

const currencies = ['USD', 'EUR', 'SOS', 'KES'];

const form = useForm({
    service_id: null, // The critical link ID
    name: '',
    brand: '',
    sku: '',
    batch_number: '',
    expiry_date: '',
    category: 'Pharmacy',
    item_type: 'Drug',
    unit: 'Tablet',
    unit_cost: '',
    currency: 'USD',
    quantity_in_stock: 0,
    reorder_level: 20,
    supplier: '',
    description: '',
    drug_info: '',
    diseases_treated: [],
    image: null,
});

const imagePreview = ref(null);

const handleImageUpload = (e) => {
    const file = e.target.files[0];
    if (file) {
        form.image = file;
        const reader = new FileReader();
        reader.onload = e => imagePreview.value = e.target.result;
        reader.readAsDataURL(file);
    }
};

const newDisease = ref('');
const addDisease = () => {
    if (newDisease.value.trim() && !form.diseases_treated.includes(newDisease.value.trim())) {
        form.diseases_treated.push(newDisease.value.trim());
        newDisease.value = '';
    }
};
const removeDisease = (idx) => {
    form.diseases_treated.splice(idx, 1);
};

const commonDiseases = ['Malaria', 'Typhoid', 'Diabetes', 'Hypertension', 'Asthma', 'Infection', 'Pain/Fever'];
const selectCommonDisease = (d) => {
    if (!form.diseases_treated.includes(d)) {
        form.diseases_treated.push(d);
    }
};

// --- Service Search Logic ---
const serviceSearch = ref('');
const serviceResults = ref([]);
const showResults = ref(false);
const isSearching = ref(false);

const searchServices = debounce(async (e) => {
    const query = e.target.value;
    if (!query) {
        serviceResults.value = [];
        showResults.value = false;
        return;
    }

    isSearching.value = true;
    try {
        // Calls the API route we defined in Step 4
        const res = await axios.get(route('api.services.search'), { params: { q: query } });
        serviceResults.value = res.data;
        showResults.value = true;
    } catch (error) {
        console.error("Search failed", error);
    } finally {
        isSearching.value = false;
    }
}, 300);

const selectService = (service) => {
    // 1. Link the IDs
    form.service_id = service.id;

    // 2. Auto-fill fields for convenience
    form.name = service.name;
    form.unit = service.units || 'Tablet';
    if(service.drug_info) form.drug_info = service.drug_info;
    if(service.diseases_treated) {
        try {
            form.diseases_treated = typeof service.diseases_treated === 'string' ? JSON.parse(service.diseases_treated) : service.diseases_treated;
        } catch(e) {}
    }
    if(service.image_path) imagePreview.value = service.image_path;

    // 3. UI cleanup
    serviceSearch.value = service.name;
    showResults.value = false;
};

// If user manually types over the name, break the link to avoid confusion
const handleNameInput = () => {
    if (form.service_id) {
        // Optional: You can choose to keep the link or break it.
        // Breaking it is safer if they are changing the drug entirely.
        form.service_id = null;
    }
};

const submit = () => {
    form.post(route('inventory.store'));
};
</script>

<template>
    <Head title="Add Inventory" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-gray-50 flex flex-col">

            <div class="bg-white border-b px-6 py-4 flex justify-between items-center shadow-sm sticky top-0 z-20">
                <div class="flex items-center gap-3">
                    <div class="bg-emerald-100 p-2 rounded-lg text-emerald-600">
                        <CubeIcon class="w-6 h-6"/>
                    </div>
                    <div>
                        <h1 class="text-xl font-bold text-gray-900">Add Inventory Stock</h1>
                        <p class="text-xs text-gray-500">Register physical batches linked to Master Formulary</p>
                    </div>
                </div>
                <Link :href="route('pharmacy.index')" class="text-gray-500 hover:text-gray-700 font-bold text-sm flex items-center bg-gray-100 px-4 py-2 rounded-lg transition hover:bg-gray-200">
                    <ArrowLeftIcon class="w-4 h-4 mr-2"/> Back to Dashboard
                </Link>
            </div>

            <div class="flex-1 overflow-y-auto p-8">
                <div class="max-w-5xl mx-auto">
                    <form @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-3 gap-8">

                        <div class="lg:col-span-2 space-y-6">
                            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm relative z-10">
                                <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wide mb-4 flex items-center">
                                    <TagIcon class="w-4 h-4 mr-2 text-emerald-500"/> Product Identification
                                </h3>

                                <div class="space-y-6">
                                    <div class="relative bg-emerald-50/50 p-4 rounded-lg border border-emerald-100">
                                        <label class="block text-xs font-bold text-emerald-700 uppercase mb-2">
                                            Step 1: Link to Master Formulary
                                        </label>
                                        <div class="relative">
                                            <MagnifyingGlassIcon class="w-5 h-5 absolute left-3 top-2.5 text-gray-400"/>
                                            <input type="text" v-model="serviceSearch" @input="searchServices"
                                                   class="block w-full pl-10 rounded-lg border-emerald-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm py-2.5"
                                                   placeholder="Search for drug name (e.g. Paracetamol)..." autocomplete="off">

                                            <div v-if="isSearching" class="absolute right-3 top-3">
                                                <div class="animate-spin h-4 w-4 border-2 border-emerald-500 border-t-transparent rounded-full"></div>
                                            </div>
                                        </div>

                                        <div v-if="showResults && serviceResults.length > 0" class="absolute left-0 right-0 z-20 bg-white shadow-xl rounded-lg border border-gray-200 mt-1 max-h-60 overflow-y-auto mx-4">
                                            <div v-for="svc in serviceResults" :key="svc.id" @click="selectService(svc)"
                                                 class="p-3 hover:bg-emerald-50 cursor-pointer border-b last:border-0 transition-colors">
                                                <div class="font-bold text-sm text-gray-900">{{ svc.name }}</div>
                                                <div class="text-xs text-gray-500 flex justify-between mt-1">
                                                    <span class="bg-gray-100 px-2 py-0.5 rounded">{{ svc.formulary_status || 'Standard' }}</span>
                                                    <span>Unit: {{ svc.units || 'N/A' }}</span>
                                                </div>
                                            </div>
                                        </div>

                                        <div v-if="form.service_id" class="mt-2 flex items-center text-xs text-emerald-700 font-bold bg-white px-3 py-1.5 rounded border border-emerald-200 w-fit">
                                            <CheckCircleIcon class="w-4 h-4 mr-1.5"/> Linked to Master ID: {{ form.service_id }}
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                        <div class="col-span-2">
                                            <label class="form-label">Item Name <span class="text-red-500">*</span></label>
                                            <input v-model="form.name" @input="handleNameInput" type="text" class="form-input" :class="{'bg-gray-50': form.service_id}" required>
                                        </div>

                                        <div>
                                            <label class="form-label">Brand / Manufacturer</label>
                                            <input v-model="form.brand" type="text" class="form-input" placeholder="e.g. GSK, Pfizer">
                                        </div>

                                        <div>
                                            <label class="form-label">Type</label>
                                            <select v-model="form.item_type" class="form-input">
                                                <option>Drug</option>
                                                <option>Consumable</option>
                                                <option>Device</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm">
                                <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wide mb-4 flex items-center">
                                    <QrCodeIcon class="w-4 h-4 mr-2 text-emerald-500"/> Batch & Tracking
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <label class="form-label">Batch / Lot Number <span class="text-red-500">*</span></label>
                                        <input v-model="form.batch_number" type="text" class="form-input font-mono uppercase" required>
                                    </div>
                                    <div>
                                        <label class="form-label">Expiry Date <span class="text-red-500">*</span></label>
                                        <input v-model="form.expiry_date" type="date" class="form-input" required>
                                    </div>
                                    <div>
                                        <label class="form-label">SKU / Barcode</label>
                                        <input v-model="form.sku" type="text" class="form-input font-mono" placeholder="Leave empty to auto-generate">
                                    </div>
                                    <div>
                                        <label class="form-label">Supplier</label>
                                        <input v-model="form.supplier" type="text" class="form-input">
                                    </div>
                                </div>
                            </div>

                            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm">
                                <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wide mb-4 flex items-center">
                                    <TagIcon class="w-4 h-4 mr-2 text-emerald-500"/> Drug Information
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div class="md:col-span-2">
                                        <label class="form-label">Purpose of Use & Description</label>
                                        <textarea v-model="form.drug_info" class="form-input" rows="2" placeholder="Brief info about the medication..."></textarea>
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="form-label">Medication Image</label>
                                        <input type="file" @change="handleImageUpload" accept="image/*" class="form-input" />
                                        <img v-if="imagePreview" :src="imagePreview" class="mt-2 h-20 w-20 object-cover rounded-lg border border-gray-200" />
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="form-label">Diseases Treated</label>
                                        <div class="flex flex-wrap gap-2 mb-2">
                                            <span v-for="(disease, idx) in form.diseases_treated" :key="idx" class="px-2 py-1 bg-emerald-100 text-emerald-800 text-xs rounded-full flex items-center">
                                                {{ disease }}
                                                <button type="button" @click="removeDisease(idx)" class="ml-1 text-emerald-500 hover:text-emerald-700">×</button>
                                            </span>
                                        </div>
                                        <div class="flex gap-2 mb-2">
                                            <input v-model="newDisease" @keyup.enter="addDisease" type="text" class="form-input flex-1" placeholder="Type disease and press enter or add...">
                                            <button type="button" @click="addDisease" class="px-3 py-2 bg-slate-100 text-slate-700 rounded-lg hover:bg-slate-200 text-sm">Add</button>
                                        </div>
                                        <div class="flex flex-wrap gap-1 mt-1">
                                            <button type="button" v-for="d in commonDiseases" :key="d" @click="selectCommonDisease(d)"
                                                class="text-xs px-2 py-0.5 border border-slate-200 rounded-full text-slate-500 hover:bg-slate-50">
                                                + {{ d }}
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-6">
                            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm">
                                <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wide mb-4 flex items-center">
                                    <BeakerIcon class="w-4 h-4 mr-2 text-emerald-500"/> Stock Level
                                </h3>
                                <div class="space-y-4">
                                    <div>
                                        <label class="form-label">Opening Quantity <span class="text-red-500">*</span></label>
                                        <input v-model="form.quantity_in_stock" type="number" class="form-input font-bold text-lg" min="0">
                                    </div>
                                    <div class="grid grid-cols-2 gap-4">
                                        <div>
                                            <label class="form-label">Unit</label>
                                            <input v-model="form.unit" type="text" class="form-input" list="unit-options">
                                            <datalist id="unit-options"><option>Tablet</option><option>Capsule</option><option>Bottle</option><option>Box</option><option>Vial</option></datalist>
                                        </div>
                                        <div>
                                            <label class="form-label text-orange-600">Reorder Level</label>
                                            <input v-model="form.reorder_level" type="number" class="form-input border-orange-200 focus:ring-orange-500">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm">
                                <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wide mb-4 flex items-center">
                                    <CurrencyDollarIcon class="w-4 h-4 mr-2 text-emerald-500"/> Financials
                                </h3>
                                <div>
                                    <label class="form-label">Unit Cost</label>
                                    <div class="flex">
                                        <input v-model="form.unit_cost" type="number" step="0.01" class="form-input rounded-r-none border-r-0" placeholder="0.00">
                                        <select v-model="form.currency" class="form-input rounded-l-none bg-gray-50 w-24">
                                            <option v-for="c in currencies" :key="c">{{ c }}</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" :disabled="form.processing"
                                    class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-4 rounded-xl shadow-lg transition transform active:scale-95 flex justify-center items-center">
                                <CheckCircleIcon v-if="!form.processing" class="w-6 h-6 mr-2"/>
                                <span v-else class="animate-spin h-5 w-5 border-2 border-white border-t-transparent rounded-full mr-2"></span>
                                {{ form.processing ? 'Saving...' : 'Save Stock' }}
                            </button>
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
