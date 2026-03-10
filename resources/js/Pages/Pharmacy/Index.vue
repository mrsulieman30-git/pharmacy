<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import { Head, useForm, router, Link, usePage } from '@inertiajs/vue3';
import { ref, watch, computed } from 'vue';
import { debounce } from 'lodash';
import axios from 'axios';
import { TabGroup, TabList, Tab, TabPanels, TabPanel } from '@headlessui/vue';
import {
    CubeIcon, UserIcon, MagnifyingGlassIcon, CheckCircleIcon,
    ExclamationTriangleIcon, ClockIcon, ArchiveBoxIcon, QrCodeIcon,
    BeakerIcon, ArrowPathIcon, CurrencyDollarIcon, ShoppingBagIcon,
    TrashIcon, ShieldCheckIcon, TruckIcon, PrinterIcon, CreditCardIcon,
    PlusIcon, PencilSquareIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    patientQueue: Array,
    stats: Object,
    inventory: Object,
    filters: Object,
    topSelling: Array
});

const page = usePage();

// --- State Management ---
const activeTab = ref(0); // 0 = Prescription Console, 1 = Inventory Master
const selectedPatientGroup = ref(null);
const inventorySearch = ref(props.filters.search || '');

// --- Dispense Modal State (Prescription) ---
const showDispenseModal = ref(false);
const itemToDispense = ref(null);
const availableBatches = ref([]);
const isLoadingBatches = ref(false);

// --- OTC / POS Cart State ---
const showOTCModal = ref(false);
const otcSearch = ref('');
const otcCart = ref([]);
const otcCustomer = ref('');
const paymentMethod = ref('Cash');
const receiptData = ref(null);

// --- Forms ---
const dispenseForm = useForm({
    inventory_item_id: '',
    quantity_dispensed: 1,
    verifier_email: '',
    verifier_password: ''
});

const otcForm = useForm({
    customer_name: '',
    cart: [],
    payment_method: 'Cash'
});

// --- Helpers ---
const formatCurrency = (val) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(val);

const getStockStatus = (item) => {
    if (!item.expiry_date) return { label: 'UNKNOWN', class: 'bg-gray-100 text-gray-800' };
    if (new Date(item.expiry_date) < new Date()) return { label: 'EXPIRED', class: 'bg-red-100 text-red-800 border-red-200' };
    if (item.quantity_in_stock <= 0) return { label: 'OUT OF STOCK', class: 'bg-gray-100 text-gray-800 border-gray-200' };
    if (item.quantity_in_stock <= item.reorder_level) return { label: 'LOW STOCK', class: 'bg-orange-100 text-orange-800 border-orange-200' };
    return { label: 'GOOD', class: 'bg-emerald-100 text-emerald-800 border-emerald-200' };
};

// --- Logic: Queue & Tabs ---
const selectPatient = (group) => {
    selectedPatientGroup.value = group;
    if (activeTab.value === 1) activeTab.value = 0;
};

// --- Logic: Redirect to Billing ---
const processOrder = (orderId) => {
    router.get(route('pharmacy.billing.create', orderId));
};

// --- Logic: Inventory Filtering ---
watch(inventorySearch, debounce((val) => {
    router.get(
        route('pharmacy.index'),
        { search: val },
        { preserveState: true, preserveScroll: true, replace: true }
    );
}, 300));

// --- Logic: Auto-Print from Flash ---
watch(() => page.props.flash?.receipt, (newReceipt) => {
    if (newReceipt) {
        receiptData.value = newReceipt;
        setTimeout(() => window.print(), 500);
    }
}, { immediate: true });

// --- Logic: OTC / POS System ---
const filteredOtcItems = computed(() => {
    if (!otcSearch.value) return [];
    if (!props.inventory || !props.inventory.data) return [];

    const q = otcSearch.value.toLowerCase();
    return props.inventory.data.filter(i =>
        (i.name.toLowerCase().includes(q) || (i.brand && i.brand.toLowerCase().includes(q))) &&
        i.quantity_in_stock > 0
    );
});

const addToCart = (item) => {
    const existing = otcCart.value.find(i => i.inventory_item_id === item.id);
    if (existing) {
        if (existing.quantity < item.quantity_in_stock) existing.quantity++;
    } else {
        otcCart.value.push({
            inventory_item_id: item.id,
            service_id: item.service_id,
            name: item.name,
            brand: item.brand,
            price: parseFloat(item.service?.price || item.unit_cost * 1.5),
            quantity: 1,
            max_qty: item.quantity_in_stock,
            dosage: '',
        });
    }
    otcSearch.value = '';
};

const cartTotal = computed(() => otcCart.value.reduce((sum, item) => sum + (item.price * item.quantity), 0));

const submitOTC = () => {
    if (otcCart.value.length === 0) return;

    otcForm.customer_name = otcCustomer.value;
    otcForm.cart = otcCart.value;
    otcForm.payment_method = paymentMethod.value;

    otcForm.post(route('pharmacy.direct-sale.store'), {
        preserveScroll: true,
        onSuccess: () => {
            receiptData.value = {
                customer: otcCustomer.value || 'Guest',
                date: new Date().toLocaleString(),
                id: 'POS-' + Math.floor(Math.random() * 10000),
                items: JSON.parse(JSON.stringify(otcCart.value)),
                total: cartTotal.value,
                method: paymentMethod.value
            };

            showOTCModal.value = false;
            otcCart.value = [];
            otcCustomer.value = '';
            otcForm.reset();

            setTimeout(() => window.print(), 500);
        }
    });
};

// --- Logic: Prescription Dispensing ---
const openDispenseModal = async (orderItem) => {
    itemToDispense.value = orderItem;
    dispenseForm.reset();
    dispenseForm.clearErrors();
    dispenseForm.quantity_dispensed = orderItem.quantity || 1;
    availableBatches.value = [];
    isLoadingBatches.value = true;
    showDispenseModal.value = true;

    try {
        const response = await axios.get(route('pharmacy.batches', orderItem.service_id));
        availableBatches.value = response.data;
        if (availableBatches.value.length > 0) {
            dispenseForm.inventory_item_id = availableBatches.value[0].id;
        }
    } catch (error) {
        console.error("Failed to load batches:", error);
    } finally {
        isLoadingBatches.value = false;
    }
};

const submitDispense = () => {
    if (!itemToDispense.value) return;

    dispenseForm.post(route('pharmacy.dispense.store', itemToDispense.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            showDispenseModal.value = false;
            itemToDispense.value = null;
        }
    });
};

const editItem = (id) => {
    router.get(route('inventory.edit', id));
};

const deleteItem = (id) => {
    if (confirm('Are you sure you want to remove this batch from inventory? This action cannot be undone.')) {
        router.delete(route('inventory.destroy', id), {
            preserveScroll: true,
            preserveState: true,
        });
    }
};
</script>

<template>
    <Head title="Pharmacy Workspace" />

    <AuthenticatedLayout>
        <div class="h-[calc(100vh-65px)] flex flex-col bg-gray-50">

            <div class="bg-white px-6 py-4 border-b border-gray-200 grid grid-cols-1 md:grid-cols-4 gap-4 z-20 shadow-sm">
                <div class="flex items-center gap-4 border-r pr-4">
                     <div class="bg-emerald-100 p-3 rounded-lg text-emerald-600"><CurrencyDollarIcon class="w-6 h-6"/></div>
                     <div>
                         <p class="text-xs text-gray-500 uppercase font-bold">Today's Revenue</p>
                         <p class="text-xl font-bold text-gray-900">{{ formatCurrency(stats.daily_revenue || 0) }}</p>
                     </div>
                </div>
                <div class="flex items-center gap-4 border-r pr-4">
                     <div class="bg-blue-100 p-3 rounded-lg text-blue-600"><CheckCircleIcon class="w-6 h-6"/></div>
                     <div>
                         <p class="text-xs text-gray-500 uppercase font-bold">Items Dispensed</p>
                         <p class="text-xl font-bold text-gray-900">{{ stats.dispensed_today }}</p>
                     </div>
                </div>
                <div class="flex items-center gap-4 border-r pr-4">
                     <div class="bg-orange-100 p-3 rounded-lg text-orange-600"><ExclamationTriangleIcon class="w-6 h-6"/></div>
                     <div>
                         <p class="text-xs text-gray-500 uppercase font-bold">Low Stock Alerts</p>
                         <p class="text-xl font-bold text-gray-900">{{ stats.low_stock }}</p>
                     </div>
                </div>
                <div class="flex items-center justify-end gap-2">
                    <Link :href="route('pharmacy.pos')" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg text-sm font-bold shadow flex items-center transition">
                        <ShoppingBagIcon class="w-4 h-4 mr-2"/> POS Sale
                    </Link>
                    <Link :href="route('inventory.create')" class="bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-2 rounded-lg text-sm font-bold shadow transition flex items-center">
                        <PlusIcon class="w-4 h-4 mr-1"/> Add New Stock
                    </Link>
                </div>
            </div>

            <div class="flex-1 flex overflow-hidden">

                <div class="w-1/4 bg-white border-r border-gray-200 flex flex-col shadow-[4px_0_24px_rgba(0,0,0,0.02)] z-10">
                    <div class="p-4 border-b border-gray-100 bg-gray-50/50">
                        <h3 class="text-xs font-bold text-gray-700 uppercase tracking-wider flex items-center mb-1">
                            <UserIcon class="w-4 h-4 mr-2 text-emerald-600"/> Patient Queue
                        </h3>
                        <p class="text-[10px] text-gray-400">Patients waiting for prescriptions</p>
                    </div>

                    <div class="flex-1 overflow-y-auto p-2 space-y-2">
                        <div v-if="patientQueue.length === 0" class="text-center py-10 text-gray-400 flex flex-col items-center">
                            <ArchiveBoxIcon class="w-10 h-10 mb-2 opacity-20"/>
                            <span class="text-sm">Queue is empty</span>
                        </div>

                        <div v-for="order in patientQueue" :key="order.order_id"
                             @click="selectPatient(order)"
                             class="p-3 rounded-xl border cursor-pointer transition-all duration-200 group relative"
                             :class="selectedPatientGroup?.order_id === order.order_id ? 'bg-emerald-50 border-emerald-500 shadow-sm ring-1 ring-emerald-200' : 'bg-white border-gray-200 hover:border-emerald-300 hover:shadow-sm'">

                            <div class="flex justify-between items-start mb-2">
                                <div class="font-bold text-gray-800 text-sm">{{ order.patient.first_name }} {{ order.patient.last_name }}</div>
                                <span class="text-[10px] font-mono bg-gray-100 px-1.5 py-0.5 rounded text-gray-600">{{ order.patient.uhid }}</span>
                            </div>

                            <div class="flex justify-between items-end">
                                <div class="text-xs text-gray-500">
                                    <span class="block">{{ order.items.length }} Items</span>
                                    <span class="flex items-center mt-1 text-orange-600 font-medium"><ClockIcon class="w-3 h-3 mr-1"/> {{ order.wait_time }}</span>
                                </div>

                                <button @click.stop="processOrder(order.order_id)" class="bg-indigo-600 text-white px-3 py-1 rounded text-xs font-bold shadow hover:bg-indigo-700 transition">
                                    Process & Bill
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex-1 flex flex-col bg-gray-50 overflow-hidden">
                    <div class="p-6 h-full flex flex-col">

                        <TabGroup :selectedIndex="activeTab" @change="activeTab = $event">
                            <TabList class="flex space-x-2 rounded-xl bg-white p-1 shadow-sm border border-gray-200 mb-6 w-fit">
                                <Tab as="template" v-slot="{ selected }">
                                    <button :class="['px-6 py-2.5 text-sm font-bold rounded-lg transition-all outline-none flex items-center', selected ? 'bg-emerald-50 text-emerald-700 shadow-sm ring-1 ring-emerald-200' : 'text-gray-500 hover:bg-gray-50']">
                                        <BeakerIcon class="w-4 h-4 mr-2"/> Prescription Console
                                    </button>
                                </Tab>
                                <Tab as="template" v-slot="{ selected }">
                                    <button :class="['px-6 py-2.5 text-sm font-bold rounded-lg transition-all outline-none flex items-center', selected ? 'bg-emerald-50 text-emerald-700 shadow-sm ring-1 ring-emerald-200' : 'text-gray-500 hover:bg-gray-50']">
                                        <CubeIcon class="w-4 h-4 mr-2"/> Inventory Master
                                    </button>
                                </Tab>
                            </TabList>

                            <TabPanels class="flex-1 overflow-hidden">

                                <TabPanel class="h-full flex flex-col bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden outline-none">
                                    <div v-if="!selectedPatientGroup" class="h-full flex flex-col items-center justify-center text-gray-400">
                                        <UserIcon class="w-16 h-16 mb-4 text-gray-200"/>
                                        <p class="text-lg font-medium">Select a patient from the queue to start dispensing.</p>
                                    </div>

                                    <div v-else class="flex flex-col h-full">
                                        <div class="bg-emerald-50/50 p-4 border-b border-emerald-100 flex justify-between items-center">
                                            <div>
                                                <h2 class="text-xl font-bold text-gray-900">{{ selectedPatientGroup.patient.first_name }} {{ selectedPatientGroup.patient.last_name }}</h2>
                                                <div class="text-sm text-gray-600 flex gap-4 mt-1">
                                                    <span>{{ selectedPatientGroup.patient.gender }}</span>
                                                    <span>{{ selectedPatientGroup.patient.age_display }}</span>
                                                    <span class="font-mono bg-white px-2 rounded border border-emerald-100">{{ selectedPatientGroup.patient.uhid }}</span>
                                                </div>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <div class="text-right mr-2">
                                                    <div class="text-xs text-gray-500 uppercase font-bold tracking-wider">Order ID</div>
                                                    <div class="font-medium text-gray-800 font-mono">#{{ selectedPatientGroup.order_id }}</div>
                                                </div>
                                                <button @click="processOrder(selectedPatientGroup.order_id)"
                                                        class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-lg font-bold text-sm shadow flex items-center transition">
                                                    <TruckIcon class="w-4 h-4 mr-2"/> Process & Bill
                                                </button>
                                            </div>
                                        </div>

                                        <div class="flex-1 overflow-y-auto p-6 space-y-4">
                                            <div v-for="item in selectedPatientGroup.items" :key="item.id"
                                                 class="flex items-center justify-between p-4 rounded-lg border border-gray-200 hover:border-emerald-300 transition-colors bg-white shadow-sm">

                                                <div class="flex items-start gap-4">
                                                    <div class="bg-gray-100 p-2 rounded-md text-gray-500">
                                                        <BeakerIcon class="w-6 h-6"/>
                                                    </div>
                                                    <div>
                                                        <h4 class="text-lg font-bold text-gray-800">{{ item.service.name }}</h4>
                                                        <div class="flex flex-wrap gap-2 mt-1">
                                                            <span v-if="item.service.is_controlled_substance" class="text-[10px] bg-red-100 text-red-700 px-2 py-0.5 rounded font-bold uppercase tracking-wide border border-red-200">Controlled</span>
                                                            <span class="text-xs bg-gray-100 text-gray-600 px-2 py-0.5 rounded border border-gray-200">
                                                                Ordered Qty: <strong>{{ item.quantity || 1 }}</strong>
                                                            </span>
                                                        </div>
                                                    </div>
                                                </div>

                                                <button @click="openDispenseModal(item)"
                                                        class="bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 rounded-lg text-sm font-bold shadow-sm transition flex items-center">
                                                    <TruckIcon class="w-4 h-4 mr-2"/> Dispense
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </TabPanel>

                                <TabPanel class="h-full flex flex-col bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden outline-none">
                                    <div class="p-4 border-b border-gray-200 flex justify-between items-center bg-gray-50/50">
                                        <div class="relative w-96">
                                            <MagnifyingGlassIcon class="w-5 h-5 text-gray-400 absolute left-3 top-2.5"/>
                                            <input v-model="inventorySearch" type="text" placeholder="Search Brand, Generic, SKU or Batch..."
                                                   class="w-full pl-10 border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500 shadow-sm text-sm">
                                        </div>
                                    </div>

                                    <div class="flex-1 overflow-auto">
                                        <table class="w-full text-left text-sm">
                                            <thead class="bg-gray-50 text-gray-500 font-medium uppercase text-xs sticky top-0 z-10 border-b">
                                                <tr>
                                                    <th class="px-6 py-3">Item Details</th>
                                                    <th class="px-6 py-3">Brand / Manufacturer</th>
                                                    <th class="px-6 py-3">Batch Info</th>
                                                    <th class="px-6 py-3 text-right">Stock Level</th>
                                                    <th class="px-6 py-3 text-right">Cost</th>
                                                    <th class="px-6 py-3 text-center">Status</th>
                                                    <th class="px-6 py-3 text-center">Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-gray-100">
                                                <tr v-for="item in inventory.data" :key="item.id"
                                                    class="hover:bg-emerald-50/50 transition-colors cursor-pointer group"
                                                    @click="editItem(item.id)">
                                                    <td class="px-6 py-4">
                                                        <div class="font-bold text-gray-900 group-hover:text-emerald-700">{{ item.name }}</div>
                                                        <div class="text-xs text-gray-500 flex items-center mt-0.5">
                                                            <QrCodeIcon class="w-3 h-3 mr-1"/> {{ item.sku || 'N/A' }}
                                                        </div>
                                                    </td>
                                                    <td class="px-6 py-4 text-gray-600">{{ item.brand || '-' }}</td>
                                                    <td class="px-6 py-4">
                                                        <div class="font-mono text-xs text-gray-700 bg-gray-100 px-2 py-1 rounded w-fit mb-1">{{ item.batch_number }}</div>
                                                        <div class="text-xs" :class="new Date(item.expiry_date) < new Date() ? 'text-red-600 font-bold' : 'text-gray-500'">
                                                            Exp: {{ item.expiry_date }}
                                                        </div>
                                                    </td>
                                                    <td class="px-6 py-4 text-right">
                                                        <div class="font-bold text-base" :class="item.quantity_in_stock <= item.reorder_level ? 'text-red-600' : 'text-gray-900'">
                                                            {{ item.quantity_in_stock }} <span class="text-xs font-normal text-gray-500">{{ item.unit }}</span>
                                                        </div>
                                                    </td>
                                                    <td class="px-6 py-4 text-right font-mono text-gray-600">
                                                        {{ formatCurrency(item.unit_cost) }}
                                                    </td>
                                                    <td class="px-6 py-4 text-center">
                                                        <span :class="['px-2 py-1 rounded text-[10px] font-bold uppercase border', getStockStatus(item).class]">
                                                            {{ getStockStatus(item).label }}
                                                        </span>
                                                    </td>
                                                    <td class="px-6 py-4 text-center" @click.stop>
                                                        <div class="flex items-center justify-center gap-2">
                                                            <button @click="editItem(item.id)" class="text-gray-400 hover:text-emerald-600 p-1 rounded-md hover:bg-emerald-50 transition" title="Edit Item">
                                                                <PencilSquareIcon class="w-5 h-5"/>
                                                            </button>
                                                            <button @click="deleteItem(item.id)" class="text-gray-400 hover:text-red-600 p-1 rounded-md hover:bg-red-50 transition" title="Delete Item">
                                                                <TrashIcon class="w-5 h-5"/>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                                <tr v-if="inventory.data.length === 0">
                                                    <td colspan="6" class="px-6 py-10 text-center text-gray-500 italic">
                                                        No inventory found. Try adjusting filters or add new stock.
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="p-4 border-t border-gray-200 bg-gray-50 flex justify-end">
                                        <span class="text-xs text-gray-500 italic">Showing 15 items per page</span>
                                    </div>
                                </TabPanel>

                            </TabPanels>
                        </TabGroup>
                    </div>
                </div>
            </div>
        </div>

        <Modal :show="showDispenseModal" @close="showDispenseModal = false" maxWidth="md">
            <div class="p-6">
                <div class="flex items-center gap-3 mb-6 border-b pb-4">
                    <div class="bg-emerald-100 p-2 rounded-full text-emerald-600"><BeakerIcon class="w-6 h-6"/></div>
                    <div>
                        <h3 class="text-lg font-bold text-gray-900">Dispense Medication</h3>
                        <p class="text-sm text-gray-500">{{ itemToDispense?.service?.name }}</p>
                    </div>
                </div>

                <div class="space-y-5">
                    <div v-if="itemToDispense?.service?.is_controlled_substance" class="bg-red-50 border border-red-200 p-3 rounded-lg flex gap-3">
                        <ShieldCheckIcon class="w-5 h-5 text-red-600 flex-shrink-0"/>
                        <div>
                            <p class="text-xs text-red-800 font-bold uppercase mb-1">Controlled Substance</p>
                            <p class="text-xs text-red-700">Dual verification required. Please enter witness credentials.</p>
                        </div>
                    </div>

                    <div>
                        <label class="text-xs font-bold text-gray-500 uppercase mb-1 block">Batch Selection <span class="text-red-500">*</span></label>

                        <div v-if="isLoadingBatches" class="flex items-center text-sm text-gray-500 italic py-2">
                            <div class="animate-spin h-4 w-4 border-2 border-emerald-500 border-t-transparent rounded-full mr-2"></div>
                            Checking stock...
                        </div>

                        <div v-else-if="availableBatches.length === 0" class="p-3 bg-red-50 border border-red-200 rounded text-sm text-red-700">
                            <strong>Out of Stock.</strong> No active batches found for this drug.
                        </div>

                        <select v-else v-model="dispenseForm.inventory_item_id" class="w-full border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500">
                            <option value="" disabled>Select Stock Batch (FEFO Recommended)</option>
                            <option v-for="batch in availableBatches" :key="batch.id" :value="batch.id">
                                {{ batch.brand || 'Generic' }} ({{ batch.batch_number }}) | Exp: {{ batch.expiry_date }} | Qty: {{ batch.quantity_in_stock }}
                            </option>
                        </select>
                        <div v-if="dispenseForm.errors.inventory_item_id" class="text-xs text-red-500 mt-1 font-bold">
                            {{ dispenseForm.errors.inventory_item_id }}
                        </div>
                    </div>

                    <div>
                        <label class="text-xs font-bold text-gray-500 uppercase mb-1 block">Quantity</label>
                        <input type="number" v-model="dispenseForm.quantity_dispensed" class="w-full border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500 font-bold">
                        <div v-if="dispenseForm.errors.quantity_dispensed" class="text-xs text-red-500 mt-1 font-bold">
                            {{ dispenseForm.errors.quantity_dispensed }}
                        </div>
                    </div>

                    <div v-if="itemToDispense?.service?.is_controlled_substance" class="pt-4 border-t border-gray-100 space-y-3">
                        <h4 class="text-sm font-bold text-gray-800">Witness Verification</h4>
                        <div>
                            <input type="email" v-model="dispenseForm.verifier_email" placeholder="Witness Email" class="w-full border-gray-300 rounded-lg text-sm focus:ring-red-500 focus:border-red-500">
                        </div>
                        <div>
                            <input type="password" v-model="dispenseForm.verifier_password" placeholder="Witness Password" class="w-full border-gray-300 rounded-lg text-sm focus:ring-red-500 focus:border-red-500">
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3 border-t pt-4">
                    <button @click="showDispenseModal=false" class="px-4 py-2 border rounded-lg text-gray-600 hover:bg-gray-50 transition">Cancel</button>
                    <button @click="submitDispense"
                            :disabled="dispenseForm.processing || availableBatches.length === 0"
                            class="px-6 py-2 bg-emerald-600 text-white rounded-lg font-bold shadow-sm hover:bg-emerald-700 flex items-center disabled:opacity-50 disabled:cursor-not-allowed transition">
                        <CheckCircleIcon v-if="!dispenseForm.processing" class="w-4 h-4 mr-2"/>
                        <span v-else class="animate-spin h-4 w-4 border-2 border-white border-t-transparent rounded-full mr-2"></span>
                        {{ dispenseForm.processing ? 'Dispensing...' : 'Confirm Dispense' }}
                    </button>
                </div>
            </div>
        </Modal>

        <Modal :show="showOTCModal" @close="showOTCModal = false" maxWidth="4xl">
            <div class="flex h-[80vh]">
                <div class="w-1/2 p-4 border-r bg-gray-50 flex flex-col">
                    <h3 class="font-bold text-lg mb-3 flex items-center">
                        <ShoppingBagIcon class="w-5 h-5 mr-2 text-indigo-600"/> Add to Cart
                    </h3>
                    <div class="relative mb-2">
                        <MagnifyingGlassIcon class="w-4 h-4 absolute left-3 top-3 text-gray-400"/>
                        <input v-model="otcSearch" placeholder="Search medication..." class="w-full pl-9 border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500" autofocus>
                    </div>

                    <div class="flex-1 overflow-y-auto space-y-2 pr-1">
                        <div v-for="item in filteredOtcItems" :key="item.id" @click="addToCart(item)"
                             class="bg-white p-3 rounded shadow-sm border cursor-pointer hover:border-indigo-500 flex justify-between group transition">
                            <div>
                                <div class="font-bold text-gray-800">{{ item.name }}</div>
                                <div class="text-xs text-gray-500">{{ item.brand }} | {{ item.expiry_date }}</div>
                            </div>
                            <div class="text-right">
                                <div class="font-bold text-indigo-600">{{ formatCurrency(item.service?.price || item.unit_cost * 1.5) }}</div>
                                <div class="text-xs" :class="getStockStatus(item).class">{{ item.quantity_in_stock }} left</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="w-1/2 p-4 flex flex-col bg-white">
                    <div class="flex justify-between items-center mb-4 border-b pb-2">
                        <h3 class="font-bold text-lg">Current Sale</h3>
                        <select v-model="paymentMethod" class="text-sm border-gray-300 rounded focus:ring-indigo-500">
                            <option>Cash</option>
                            <option>Card</option>
                            <option>Mobile Money</option>
                        </select>
                    </div>

                    <input v-model="otcCustomer" placeholder="Customer Name (Optional)" class="w-full border-gray-300 rounded-lg mb-4 text-sm focus:ring-indigo-500">

                    <div class="flex-1 overflow-y-auto space-y-2 pr-1">
                        <div v-if="otcCart.length === 0" class="text-center text-gray-400 mt-10 flex flex-col items-center">
                            <ShoppingBagIcon class="w-12 h-12 opacity-20 mb-2"/>
                            Cart is empty
                        </div>
                        <div v-for="(item, idx) in otcCart" :key="idx" class="p-3 bg-gray-50 rounded border border-gray-200">
                            <div class="flex justify-between">
                                <span class="font-bold text-sm text-gray-800">{{ item.name }}</span>
                                <button @click="otcCart.splice(idx, 1)" class="text-red-400 hover:text-red-600"><TrashIcon class="w-4 h-4"/></button>
                            </div>
                            <div class="flex items-center gap-2 mt-2">
                                <input type="number" v-model="item.quantity" min="1" :max="item.max_qty" class="w-16 border-gray-300 rounded text-center font-bold h-8 text-sm focus:ring-indigo-500">
                                <span class="text-xs text-gray-500">x {{ formatCurrency(item.price) }}</span>
                                <span class="flex-1 text-right font-bold text-gray-800">{{ formatCurrency(item.price * item.quantity) }}</span>
                            </div>
                            <input v-model="item.dosage" placeholder="Instructions (e.g. 1 tab daily)" class="w-full mt-2 border-0 border-b border-gray-300 bg-transparent text-xs p-0 focus:ring-0 placeholder-gray-400">
                        </div>
                    </div>

                    <div class="border-t pt-4 mt-4 bg-gray-50 -mx-4 -mb-4 p-4">
                        <div class="flex justify-between text-xl font-bold mb-4 text-gray-900">
                            <span>Total</span>
                            <span>{{ formatCurrency(cartTotal) }}</span>
                        </div>
                        <div class="flex gap-2">
                            <button @click="showOTCModal=false" class="w-1/3 py-2 border rounded-lg font-bold text-gray-600 hover:bg-white transition">Cancel</button>
                            <button @click="submitOTC" :disabled="otcForm.processing || otcCart.length===0" class="w-2/3 py-2 bg-indigo-600 text-white rounded-lg font-bold shadow hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed flex justify-center items-center transition">
                                <span v-if="otcForm.processing" class="animate-spin h-4 w-4 border-2 border-white border-t-transparent rounded-full mr-2"></span>
                                {{ otcForm.processing ? 'Processing...' : 'Pay & Print' }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </Modal>

        <div id="print-area" v-if="receiptData" class="hidden print:block absolute top-0 left-0 bg-white z-50">
            <div class="w-[80mm] p-2 text-[12px] font-mono leading-tight">
                <div class="text-center mb-4">
                    <h2 class="text-lg font-bold">CITY HOSPITAL</h2>
                    <p>Pharmacy Department</p>
                    <p>{{ receiptData.date }}</p>
                </div>
                <div class="border-b border-dashed mb-2"></div>
                <div class="flex justify-between mb-2">
                    <span>Receipt: {{ receiptData.id }}</span>
                    <span>{{ receiptData.method }}</span>
                </div>
                <div class="mb-4">To: {{ receiptData.customer }}</div>

                <table class="w-full mb-4">
                    <thead><tr class="text-left border-b"><th class="w-1/2">Item</th><th>Qty</th><th class="text-right">Price</th></tr></thead>
                    <tbody>
                        <tr v-for="item in receiptData.items" :key="item.id">
                            <td class="pt-2">
                                <div class="font-bold">{{ item.name }}</div>
                                <div class="italic text-[10px]">{{ item.dosage }}</div>
                            </td>
                            <td class="pt-2 align-top">{{ item.quantity }}</td>
                            <td class="pt-2 text-right align-top">{{ formatCurrency(item.price * item.quantity) }}</td>
                        </tr>
                    </tbody>
                </table>

                <div class="border-t border-dashed pt-2 mb-6">
                    <div class="flex justify-between text-lg font-bold">
                        <span>TOTAL</span>
                        <span>{{ formatCurrency(receiptData.total) }}</span>
                    </div>
                </div>

                <div class="text-center text-[10px]">
                    <p>Served by: {{ $page.props.auth.user.name }}</p>
                    <p class="mt-2">Get Well Soon!</p>
                </div>
            </div>
        </div>

    </AuthenticatedLayout>
</template>

<style>
@media print {
    /* Hide everything by default */
    body > * { display: none !important; }

    /* Only show the print area */
    #print-area {
        display: block !important;
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        margin: 0;
        padding: 0;
        background: white;
        z-index: 9999;
    }

    /* Ensure visibility of children */
    #print-area * { visibility: visible !important; }
}
</style>
