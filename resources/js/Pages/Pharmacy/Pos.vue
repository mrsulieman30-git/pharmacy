<script setup>
import { ref, computed, watch } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ServiceSelector from '@/Components/ServiceSelector.vue';
import OrderCart from '@/Components/OrderCart.vue';
import ReceiptModal from '@/Components/ReceiptModal.vue';
import SearchPatient from '@/Components/SearchPatient.vue';
import MedicationProfileModal from '@/Components/MedicationProfileModal.vue';
import { ShoppingBagIcon, ArrowLeftIcon, UserCircleIcon, XMarkIcon } from '@heroicons/vue/24/solid';

const page = usePage();
const cartItems = ref([]);
const customerName = ref('');
const selectedPatient = ref(null);
const patientId = ref(null);
const applyLoyalty = ref(false);
const couponCode = ref('');
const paymentMethod = ref('Cash');
const splitPayments = ref([
    { method: 'Cash', amount: 0 },
    { method: 'Card', amount: 0 }
]);
const showReceipt = ref(false);
const lastSale = ref(null);

const showProfileModal = ref(false);
const selectedMedicationProfile = ref(null);

const viewMedicationProfile = (medication) => {
    selectedMedicationProfile.value = medication;
    showProfileModal.value = true;
};

const selectPatient = (patient) => {
    selectedPatient.value = patient;
    patientId.value = patient.id;
    customerName.value = patient.full_name || patient.first_name + ' ' + patient.last_name;
};

const clearPatient = () => {
    selectedPatient.value = null;
    patientId.value = null;
    customerName.value = '';
    applyLoyalty.value = false;
};

import axios from 'axios';
const barcodeInput = ref('');
const isScanning = ref(false);

const handleBarcodeScan = async () => {
    if (!barcodeInput.value || barcodeInput.value.length < 2) return;

    isScanning.value = true;
    try {
        const { data } = await axios.get(route('api.services.search'), {
            params: { q: barcodeInput.value, category: 'Pharmacy' }
        });

        if (data && data.length > 0) {
            // Assume the first match is the exact SKU/Barcode match
            addToCart(data[0]);
            // Optional: Play a beep sound here if desired
        } else {
            alert('Item not found for barcode: ' + barcodeInput.value);
        }
    } catch (e) {
        console.error("Barcode scan failed", e);
    } finally {
        barcodeInput.value = '';
        isScanning.value = false;
    }
};

const addToCart = (item) => {
    // Check stock if available in item
    // ServiceSelector returns item from search.
    // If it's a Service, it might not have 'id' of inventory item.
    // For POS, we need to map Service ID to Inventory Logic.
    // We'll pass service_id and let backend handle batch picking.

    const existing = cartItems.value.find(i => i.id === item.id);
    if (existing) {
        existing.quantity++;
    } else {
        cartItems.value.push({
            ...item,
            quantity: 1,
            type: 'Pharmacy',
            // Defaults
            dose: '',
            frequency: '1',
            duration: '1'
        });
    }
};

const form = useForm({
    customer_name: '',
    patient_id: null,
    apply_loyalty: false,
    coupon_code: '',
    payment_method: 'Cash',
    split_payments: [],
    cart: []
});

const submitSale = () => {
    if (cartItems.value.length === 0) return;

    form.customer_name = customerName.value || 'Walk-in Customer';
    form.patient_id = patientId.value;
    form.apply_loyalty = applyLoyalty.value;
    form.coupon_code = couponCode.value;
    form.payment_method = paymentMethod.value;
    form.split_payments = paymentMethod.value === 'Split' ? splitPayments.value : [];
    form.cart = cartItems.value.map(item => ({
        service_id: item.id,
        name: item.name,
        quantity: item.quantity,
        dosage: `${item.dose || ''} ${item.frequency || ''} ${item.duration ? 'x'+item.duration+'days' : ''}`.trim(),
        instructions: item.instructions || ''
    }));

    form.post(route('pharmacy.direct-sale.store'), {
        onSuccess: (page) => {
            // Extract sale data from flash or props for Receipt
            // Ideally backend returns the sale object in flash or we assume success
            // Let's mock the receipt data from frontend state for immediate feedback + timestamp
            lastSale.value = {
                id: 'POS-' + Date.now().toString().slice(-6),
                customer: form.customer_name,
                cashier: page.props.auth.user.name,
                date: new Date().toLocaleString(),
                total: cartItems.value.reduce((s, i) => s + (i.price * i.quantity), 0).toFixed(2),
                items: cartItems.value.map(i => ({
                    id: i.id,
                    name: i.name,
                    quantity: i.quantity,
                    total: (i.price * i.quantity).toFixed(2),
                    dosage: `${i.dose || ''} ${i.frequency || ''}`,
                    instructions: i.instructions
                }))
            };

            showReceipt.value = true;
            cartItems.value = [];
            customerName.value = '';
            paymentMethod.value = 'Cash';
        },
        onError: (e) => {
            alert('Sale failed. Check stock or inputs.');
            console.error(e);
        }
    });
};
</script>

<template>
    <ReceiptModal
        :show="showReceipt"
        :sale-data="lastSale"
        :hospital-name="$page.props.hospital_name || 'HMS Hospital'"
        @close="showReceipt = false"
    />
    <Head title="Pharmacy POS" />

    <MedicationProfileModal
        :show="showProfileModal"
        :medication="selectedMedicationProfile"
        @close="showProfileModal = false"
    />

    <AuthenticatedLayout>
        <div class="h-[calc(100vh-65px)] flex flex-col bg-slate-50 font-sans">

            <!-- Header -->
            <div class="bg-white border-b px-6 py-4 flex justify-between items-center shadow-sm z-20">
                <div class="flex items-center gap-4">
                    <Link :href="route('pharmacy.index')" class="p-2 rounded-lg hover:bg-slate-100 transition text-slate-500">
                        <ArrowLeftIcon class="w-5 h-5"/>
                    </Link>
                    <div>
                        <h1 class="text-xl font-black text-slate-800 tracking-tight flex items-center">
                            <ShoppingBagIcon class="w-6 h-6 mr-2 text-emerald-600"/>
                            Point of Sale
                        </h1>
                        <p class="text-slate-500 text-sm font-medium">Direct Dispense & Bill</p>
                    </div>
                </div>

                <div class="flex items-center gap-4 relative">
                    <!-- Barcode Scanner Input -->
                    <div class="relative w-48 mr-4">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm14 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path></svg>
                        </div>
                        <input
                            v-model="barcodeInput"
                            @keyup.enter="handleBarcodeScan"
                            type="text"
                            placeholder="Scan Barcode..."
                            class="w-full pl-10 pr-3 py-1.5 border-emerald-200 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500 bg-white"
                            :disabled="isScanning"
                        >
                        <div v-if="isScanning" class="absolute right-2 top-2">
                            <span class="animate-spin h-4 w-4 border-2 border-emerald-500 border-t-transparent rounded-full inline-block"></span>
                        </div>
                    </div>

                    <div v-if="!selectedPatient" class="w-64 relative">
                        <SearchPatient @selected="selectPatient" placeholder="Search Patient..." />
                    </div>
                    <div v-else class="flex items-center bg-emerald-50 text-emerald-800 rounded-lg py-1 px-3 border border-emerald-200 shadow-sm relative">
                        <UserCircleIcon class="w-5 h-5 mr-2 text-emerald-500" />
                        <span class="text-sm font-bold mr-3">{{ selectedPatient.first_name }} {{ selectedPatient.last_name }}</span>
                        <div class="text-[10px] bg-emerald-200 text-emerald-800 px-1.5 py-0.5 rounded-full font-bold mr-3" title="Loyalty Points">
                            ★ {{ selectedPatient.loyalty_points || 0 }}
                        </div>
                        <button @click="clearPatient" class="p-1 hover:bg-emerald-200 rounded-full transition"><XMarkIcon class="w-4 h-4" /></button>
                    </div>

                    <div v-if="!selectedPatient" class="flex items-center bg-slate-100 rounded-lg p-1">
                        <input v-model="customerName" placeholder="Guest Name" class="bg-transparent border-none text-sm w-32 focus:ring-0">
                    </div>

                    <select v-model="paymentMethod" class="rounded-lg border-emerald-200 text-sm font-bold bg-emerald-50 text-emerald-800 focus:ring-emerald-500 focus:border-emerald-500">
                        <option>Cash</option>
                        <option>Card</option>
                        <option>Mobile</option>
                        <option>Insurance</option>
                        <option>Split</option>
                    </select>
                </div>
            </div>

            <div class="flex-1 flex overflow-hidden">
                <!-- Left: Catalog -->
                <div class="w-full md:w-2/3 p-6 border-r border-slate-200 bg-white flex flex-col">
                    <ServiceSelector
                        :allowed-categories="['Pharmacy']"
                        @add-to-cart="addToCart"
                        @view-profile="viewMedicationProfile"
                    />
                </div>

                <!-- Right: Cart -->
                <div class="w-full md:w-1/3 p-6 bg-emerald-50/30 flex flex-col shadow-inner border-l border-emerald-100">
                    <div class="mb-4 bg-white p-4 rounded-xl shadow-sm border border-emerald-100">
                        <div class="flex items-center gap-2 mb-3">
                            <input type="checkbox" id="loyalty" v-model="applyLoyalty" :disabled="!selectedPatient" class="rounded text-emerald-600 focus:ring-emerald-500 disabled:opacity-50">
                            <label for="loyalty" class="text-sm font-medium text-slate-700" :class="{'opacity-50': !selectedPatient}">Apply Loyalty Points</label>
                        </div>
                        <div class="flex items-center gap-2 mb-3">
                            <input type="text" v-model="couponCode" placeholder="Coupon Code (e.g. HEALTH10)" class="text-sm w-full rounded-lg border-slate-200 focus:ring-emerald-500 focus:border-emerald-500">
                        </div>

                        <div v-if="paymentMethod === 'Split'" class="p-3 bg-slate-50 border border-slate-200 rounded-lg space-y-2 mt-2">
                            <div class="text-xs font-bold text-slate-500 mb-2 uppercase tracking-wide">Split Payment Amounts</div>
                            <div v-for="(split, index) in splitPayments" :key="index" class="flex items-center gap-2">
                                <select v-model="split.method" class="text-sm border-slate-300 rounded-md py-1">
                                    <option>Cash</option>
                                    <option>Card</option>
                                    <option>Mobile</option>
                                    <option>Insurance</option>
                                </select>
                                <div class="relative flex-1">
                                    <span class="absolute inset-y-0 left-0 pl-2 flex items-center text-slate-400 text-sm">{{ $page.props.settings?.currency_symbol || '$' }}</span>
                                    <input type="number" step="0.01" v-model.number="split.amount" class="text-sm border-slate-300 rounded-md py-1 pl-6 w-full text-right font-mono" placeholder="0.00">
                                </div>
                                <button v-if="index > 1" @click="splitPayments.splice(index, 1)" class="text-red-500 hover:text-red-700">
                                    <XMarkIcon class="w-4 h-4"/>
                                </button>
                            </div>
                            <button @click="splitPayments.push({method: 'Cash', amount: 0})" class="text-xs font-bold text-blue-600 hover:text-blue-800 mt-2 flex items-center">
                                + Add Split
                            </button>
                        </div>
                    </div>

                    <OrderCart
                        v-model:items="cartItems"
                        @checkout="submitSale"
                    />
                </div>
            </div>

        </div>
    </AuthenticatedLayout>
</template>
