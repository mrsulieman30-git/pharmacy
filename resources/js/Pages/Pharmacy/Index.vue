<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import MedicationProfileModal from '@/Components/MedicationProfileModal.vue';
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
    billingHistory: Object,
    medicineSales: Array,
    filters: Object,
    topSelling: Array
});

const page = usePage();

// --- State Management ---
const activeTab = ref(0); // 0 = Prescription Console, 1 = Inventory Master, 2 = Billing History
const selectedPatientGroup = ref(null);
const inventorySearch = ref(props.filters.search || '');

// --- Finance/Sales State ---
const financeSubTab = ref('sales'); // 'sales' or 'receipts'
const financeSearch = ref('');
const selectedHistoryPatient = ref(null);

const filteredMedicineSales = computed(() => {
    if (!props.medicineSales) return [];
    if (!financeSearch.value) return props.medicineSales;
    const q = financeSearch.value.toLowerCase();
    return props.medicineSales.filter(s => 
        s.name.toLowerCase().includes(q) || s.category.toLowerCase().includes(q)
    );
});

const filteredBillingHistory = computed(() => {
    if (!props.billingHistory) return {};
    if (!financeSearch.value || financeSubTab.value === 'sales') return props.billingHistory;
    
    const search = financeSearch.value.toLowerCase();
    const filtered = {};
    for (const [patientName, bills] of Object.entries(props.billingHistory)) {
        if (patientName.toLowerCase().includes(search)) {
            filtered[patientName] = bills;
        }
    }
    return filtered;
});

// --- Quick Stock Adjust State ---
const adjustingStockId = ref(null);
const adjustmentAmount = ref(1);
const adjustmentType = ref('add');

const openStockAdjuster = (item, type) => {
    adjustingStockId.value = item.id;
    adjustmentType.value = type;
    adjustmentAmount.value = 1;
};

const commitStockAdjustment = (item) => {
    let newQty = item.quantity_in_stock;
    if (adjustmentType.value === 'add') {
        newQty += adjustmentAmount.value;
    } else {
        newQty -= adjustmentAmount.value;
        if (newQty < 0) newQty = 0;
    }

    router.put(route('inventory.update', item.id), {
        quantity_in_stock: newQty,
        name: item.name,
        sku: item.sku,
        batch_number: item.batch_number,
        expiry_date: item.expiry_date,
        item_type: item.item_type,
        unit: item.unit,
        reorder_level: item.reorder_level,
        unit_cost: item.unit_cost
    }, {
        preserveScroll: true,
        onSuccess: () => {
            adjustingStockId.value = null;
        }
    });
};

const cancelStockAdjustment = () => {
    adjustingStockId.value = null;
};

// --- Dispense Modal State (Prescription) ---
const showDispenseModal = ref(false);
const itemToDispense = ref(null);
const availableBatches = ref([]);
const isLoadingBatches = ref(false);

// --- Medication Profile Modal ---
const showProfileModal = ref(false);
const selectedMedicationProfile = ref(null);

const viewMedicationProfile = (medication) => {
    selectedMedicationProfile.value = medication;
    showProfileModal.value = true;
};

// --- OTC / POS Cart State ---
const showOTCModal = ref(false);
const otcSearch = ref('');
const qtyMap = ref({});
const otcCart = ref([]);
const otcCustomer = ref('');
const paymentMethod = ref(page.props.settings?.payment_methods?.[0] || 'Cash');
const printSize = ref('auto');
const receiptData = ref(null);
// Auto-compute doses (frequency x duration) and alert map
const autoComputeDoses = ref(true);
const doseAlerted = ref({});

// When OTC cart or autoCompute flag changes, update quantities or alert user
watch([otcCart, autoComputeDoses], () => {
    if (!Array.isArray(otcCart.value)) return;
    otcCart.value.forEach(item => {
        const freq = Number(item.frequency) || 0;
        const dur = Number(item.duration) || 0;
        const doses = freq * dur;
        const id = item.inventory_item_id || item.id || ('_' + (item.name || 'item'));

        if (autoComputeDoses.value) {
            if (doses > 0) {
                const target = Math.min(Number(item.max_qty) || doses, doses);
                if (Number(item.quantity) !== target) {
                    item.quantity = target;
                }
                // clear any previous alert state
                if (doseAlerted.value[id]) delete doseAlerted.value[id];
            }
        } else {
            // If auto-compute is disabled, warn if quantity is less than computed doses
            if (doses > 0 && (Number(item.quantity) || 0) < doses) {
                if (doseAlerted.value[id] !== doses) {
                    // Friendly alert; keep a simple per-item throttle so alerts aren't spammy
                    window.alert(`Computed total doses for "${item.name}" is ${doses}. The current quantity (${item.quantity}) is less than that.`);
                    doseAlerted.value[id] = doses;
                }
            } else {
                if (doseAlerted.value[id]) delete doseAlerted.value[id];
            }
        }
    });
}, { deep: true });

const printWidth = computed(() => {
    switch (printSize.value) {
        case 'a4': return '210mm';
        case 'a5': return '148mm';
        case 'thermal': return '80mm';
        default: return '80mm'; // sensible default for POS
    }
});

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
const currencySymbol = computed(() => page.props.settings?.currency_symbol || '$');
const formatCurrency = (val) => {
    const number = parseFloat(val);
    if (isNaN(number)) return `${currencySymbol.value}0.00`;
    return `${currencySymbol.value}${new Intl.NumberFormat('en-US', { minimumFractionDigits: 2 }).format(number)}`;
};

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
    if (!props.inventory || !Array.isArray(props.inventory.data)) return [];

    const q = otcSearch.value.toLowerCase();
    return props.inventory.data.filter(i => {
        if (!i || typeof i !== 'object') return false;
        const name = (typeof i.name === 'string') ? i.name : '';
        const brand = (typeof i.brand === 'string') ? i.brand : '';
        const qty = Number(i.quantity_in_stock) || 0;
        return (name.toLowerCase().includes(q) || brand.toLowerCase().includes(q)) && qty > 0;
    });
});

const addToCart = (item, quantity = 1) => {
    if (!item || typeof item !== 'object') return;
    const qty = Math.max(1, Math.min(quantity || 1, Number(item.quantity_in_stock) || 1));
    const existing = otcCart.value.find(i => i.inventory_item_id === item.id);
    if (existing) {
        existing.quantity = Math.min(Number(existing.max_qty) || 1, existing.quantity + qty);
    } else {
        const servicePrice = (item.service && item.service.price) ? Number(item.service.price) : null;
        const unitCost = (item.unit_cost !== undefined && item.unit_cost !== null) ? Number(item.unit_cost) : 0;
        const price = (servicePrice !== null && !Number.isNaN(servicePrice)) ? servicePrice : (unitCost ? unitCost * 1.5 : 0);
        otcCart.value.push({
            inventory_item_id: item.id,
            service_id: item.service_id,
            name: (typeof item.name === 'string') ? item.name : 'Unknown',
            brand: (typeof item.brand === 'string') ? item.brand : '',
            price: Number(price) || 0,
            quantity: qty,
            max_qty: Number(item.quantity_in_stock) || 1,
            dosage: (typeof item.service === 'object' && item.service) ? (item.service.units || item.service.description || '') : '',
            frequency: '1',
            duration: '1',
        });
    }

    // Reset quick-add quantity helper
    if (qtyMap.value && typeof qtyMap.value === 'object') {
        qtyMap.value[item.id] = 1;
    }
    otcSearch.value = '';
};

const cartTotal = computed(() => {
    if (!Array.isArray(otcCart.value)) return 0;
    return otcCart.value.reduce((sum, item) => {
        const price = parseFloat(item.price) || 0;
        const qty = parseFloat(item.quantity) || 0;
        return sum + (price * qty);
    }, 0);
});

const submitOTC = () => {
    if (otcCart.value.length === 0) return;

    // Prepare form and optimistic receipt data (so print view isn't blank)
    otcForm.customer_name = otcCustomer.value;
    otcForm.cart = otcCart.value;
    otcForm.payment_method = paymentMethod.value;

    const preparedReceipt = {
        hospitalName: page.props.settings?.hospital_name || 'Hospital',
        hospitalAddress: page.props.settings?.hospital_address || '',
        hospitalPhone: page.props.settings?.hospital_phone || '',
        header: 'Pharmacy Department',
        customer: otcCustomer.value || 'Guest',
        date: new Date().toLocaleString(),
        id: 'POS-' + Math.floor(Math.random() * 10000),
        method: paymentMethod.value,
        items: otcCart.value.map(item => ({
            id: item.inventory_item_id,
            name: item.name,
            quantity: Number(item.quantity) || 0,
            unit_price: Number(item.price) || 0,
            line_total: (Number(item.price) || 0) * (Number(item.quantity) || 0),
            dosage: item.dosage || '',
            frequency: item.frequency || '',
            duration: item.duration || ''
        })),
        total: Number(cartTotal.value) || 0
    };

    // Set receipt data locally so the print template has content even if network is slow
    receiptData.value = preparedReceipt;

    // Use axios instead of Inertia form post to receive JSON receipt reliably
    axios.post(route('pharmacy.direct-sale.store'), otcForm.data())
        .then(resp => {
            const data = resp.data || {};
            // Prefer server-provided receipt if available
            if (data.receipt) {
                receiptData.value = {
                    hospitalName: page.props.settings?.hospital_name || 'Hospital',
                    hospitalAddress: page.props.settings?.hospital_address || '',
                    hospitalPhone: page.props.settings?.hospital_phone || '',
                    header: 'Pharmacy Department',
                    customer: data.receipt.customer || (otcCustomer.value || 'Guest'),
                    date: data.receipt.date || new Date().toLocaleString(),
                    id: data.receipt.id || preparedReceipt.id,
                    method: data.receipt.method || paymentMethod.value,
                    items: data.receipt.items || preparedReceipt.items,
                    total: data.receipt.total ?? preparedReceipt.total
                };
            }

            // Close modal and clear cart after successful save, then print
            showOTCModal.value = false;
            otcCart.value = [];
            otcCustomer.value = '';
            otcForm.reset();

            setTimeout(() => {
                const el = document.getElementById('print-area');
                if (el) el.style.display = 'block';
                // Give browser a moment to apply styles then print
                setTimeout(() => {
                    window.print();
                    // Refresh page shortly after printing to reload server-side stats
                    setTimeout(() => window.location.reload(), 1200);
                }, 80);
            }, 500);
        })
        .catch(err => {
            // If save failed, keep optimistic receiptData so user can inspect
            console.error('Direct sale failed', err);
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
                         <p class="text-xs text-gray-500 uppercase font-bold">{{ $t ? $t('Items Dispensed') : 'Items Dispensed' }}</p>
                         <p class="text-xl font-bold text-gray-900">{{ stats.dispensed_today }}</p>
                     </div>
                </div>
                <div class="flex items-center gap-4 border-r pr-4">
                     <div class="bg-orange-100 p-3 rounded-lg text-orange-600"><ExclamationTriangleIcon class="w-6 h-6"/></div>
                     <div>
                         <p class="text-xs text-gray-500 uppercase font-bold">{{ $t ? $t('Low Stock Alerts') : 'Low Stock Alerts' }}</p>
                         <p class="text-xl font-bold text-gray-900">{{ stats.low_stock }}</p>
                     </div>
                </div>
                <div class="flex items-center gap-4 border-r pr-4">
                     <div class="bg-emerald-100 p-3 rounded-lg text-emerald-600"><CurrencyDollarIcon class="w-6 h-6"/></div>
                     <div>
                         <p class="text-xs text-gray-500 uppercase font-bold">{{ $t ? $t("Today's Revenue") : "Today's Revenue" }}</p>
                         <p class="text-xl font-bold text-gray-900">{{ formatCurrency(stats.daily_revenue || 0) }}</p>
                     </div>
                </div>
                <div class="flex items-center justify-end gap-2">
                    <a :href="route('queue.display', 'pharmacy')" target="_blank" class="flex items-center gap-1.5 px-3 py-2 text-sm font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-lg hover:bg-emerald-100 transition shadow-sm">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4"><path stroke-linecap="round" stroke-linejoin="round" d="M6 20.25h12m-7.5-3v3m3-3v3m-10.125-3h17.25c.621 0 1.125-.504 1.125-1.125V4.125c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v12c0 .621.504 1.125 1.125 1.125Z" /></svg>
                        📺 Queue
                    </a>
                    <button @click="showOTCModal = true" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg text-sm font-bold shadow flex items-center transition">
                        <ShoppingBagIcon class="w-4 h-4 mr-2"/> {{ $t ? $t('POS Sale') : 'POS Sale' }}
                    </button>
                    <Link :href="route('inventory.create')" class="bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-2 rounded-lg text-sm font-bold shadow transition flex items-center">
                        <PlusIcon class="w-4 h-4 mr-1"/> {{ $t ? $t('Add New Stock') : 'Add New Stock' }}
                    </Link>
                </div>
            </div>

            <div class="flex-1 flex overflow-hidden">

                <div class="w-1/4 bg-white border-r border-gray-200 flex flex-col shadow-[4px_0_24px_rgba(0,0,0,0.02)] z-10">
                    <div class="p-4 border-b border-gray-100 bg-gray-50/50">
                        <h3 class="text-xs font-bold text-gray-700 uppercase tracking-wider flex items-center mb-1">
                            <UserIcon class="w-4 h-4 mr-2 text-emerald-600"/> {{ $t ? $t('Patient Queue') : 'Patient Queue' }}
                        </h3>
                        <p class="text-[10px] text-gray-400">{{ $t ? $t('Patients waiting for prescriptions') : 'Patients waiting for prescriptions' }}</p>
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
                                        <BeakerIcon class="w-4 h-4 mr-2"/> {{ $t ? $t('Prescription Console') : 'Prescription Console' }}
                                    </button>
                                </Tab>
                                <Tab as="template" v-slot="{ selected }">
                                    <button :class="['px-6 py-2.5 text-sm font-bold rounded-lg transition-all outline-none flex items-center', selected ? 'bg-emerald-50 text-emerald-700 shadow-sm ring-1 ring-emerald-200' : 'text-gray-500 hover:bg-gray-50']">
                                        <CubeIcon class="w-4 h-4 mr-2"/> {{ $t ? $t('Inventory Master') : 'Inventory Master' }}
                                    </button>
                                </Tab>
                                <Tab as="template" v-slot="{ selected }">
                                    <button :class="['px-6 py-2.5 text-sm font-bold rounded-lg transition-all outline-none flex items-center', selected ? 'bg-emerald-50 text-emerald-700 shadow-sm ring-1 ring-emerald-200' : 'text-gray-500 hover:bg-gray-50']">
                                        <CurrencyDollarIcon class="w-4 h-4 mr-2"/> {{ $t ? $t('Finances & Reports') : 'Finances & Reports' }}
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

                                                <div class="flex items-start gap-4 cursor-pointer group" @click="viewMedicationProfile(item.service)">
                                                    <div class="bg-gray-100 p-2 rounded-md text-gray-500 group-hover:bg-emerald-100 group-hover:text-emerald-600 transition-colors">
                                                        <BeakerIcon class="w-6 h-6"/>
                                                    </div>
                                                    <div>
                                                        <h4 class="text-lg font-bold text-gray-800 group-hover:text-emerald-700 transition-colors">{{ item.service.name }}</h4>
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
                                                        <div class="flex items-center justify-end gap-2">
                                                            <!-- Normal Stock View -->
                                                            <div v-if="adjustingStockId !== item.id" class="flex items-center gap-2">
                                                                <div class="font-bold text-base" :class="item.quantity_in_stock <= item.reorder_level ? 'text-red-600' : 'text-gray-900'">
                                                                    {{ item.quantity_in_stock }} <span class="text-xs font-normal text-gray-500">{{ item.unit }}</span>
                                                                </div>
                                                                <div class="flex flex-col gap-1 opacity-0 group-hover:opacity-100 transition-opacity" @click.stop>
                                                                    <button @click="openStockAdjuster(item, 'add')" class="w-5 h-5 flex items-center justify-center bg-emerald-100 hover:bg-emerald-200 text-emerald-700 rounded text-xs font-bold transition">+</button>
                                                                    <button @click="openStockAdjuster(item, 'sub')" class="w-5 h-5 flex items-center justify-center bg-red-100 hover:bg-red-200 text-red-700 rounded text-xs font-bold transition">-</button>
                                                                </div>
                                                            </div>

                                                            <!-- Inline Adjuster Widget -->
                                                            <div v-else class="flex items-center gap-1 bg-white border border-gray-300 shadow-lg rounded-lg p-1 animate-in slide-in-from-right-4 relative z-20" @click.stop>
                                                                <div class="text-xs font-bold px-1" :class="adjustmentType === 'add' ? 'text-emerald-600' : 'text-red-600'">
                                                                    {{ adjustmentType === 'add' ? '+' : '-' }}
                                                                </div>

                                                                <!-- The "Wheel" / Scroller input -->
                                                                <input
                                                                    type="number"
                                                                    v-model.number="adjustmentAmount"
                                                                    min="1" max="100"
                                                                    class="w-16 h-8 text-sm font-bold text-center border-none focus:ring-0 bg-gray-50 rounded"
                                                                    @keyup.enter="commitStockAdjustment(item)"
                                                                    @keyup.escape="cancelStockAdjustment"
                                                                />

                                                                <button @click="commitStockAdjustment(item)" class="w-7 h-8 flex items-center justify-center bg-blue-600 hover:bg-blue-700 text-white rounded transition">
                                                                    <CheckCircleIcon class="w-4 h-4"/>
                                                                </button>
                                                                <button @click="cancelStockAdjustment" class="w-7 h-8 flex items-center justify-center bg-gray-100 hover:bg-gray-200 text-gray-600 rounded transition">
                                                                    &times;
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="px-6 py-4 text-right font-mono text-gray-600">
                                                        {{ formatCurrency(item.unit_cost) }}
                                                    </td>
                                                    <td class="px-6 py-4 text-center">
                                                        <span v-if="item.quantity_in_stock === 0" class="px-2 py-1 rounded text-[10px] font-bold uppercase border text-red-700 bg-red-50 border-red-200">
                                                            {{ $t ? $t('Out of Stock') : 'Out of Stock' }}
                                                        </span>
                                                        <span v-else-if="item.quantity_in_stock <= item.reorder_level" class="px-2 py-1 rounded text-[10px] font-bold uppercase border text-amber-700 bg-amber-50 border-amber-200">
                                                            {{ $t ? $t('Low Stock') : 'Low Stock' }}
                                                        </span>
                                                        <span v-else class="px-2 py-1 rounded text-[10px] font-bold uppercase border text-emerald-700 bg-emerald-50 border-emerald-200">
                                                            {{ $t ? $t('In Stock') : 'In Stock' }}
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

                                <TabPanel class="h-full flex flex-col bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden outline-none">
                                    <!-- Finance Header & Filters -->
                                    <div class="px-6 py-4 border-b border-gray-200 bg-gray-50/50 flex flex-col md:flex-row md:items-center justify-between gap-4">
                                        <div class="flex items-center gap-1 bg-white p-1 rounded-lg border shadow-sm w-fit">
                                            <button @click="financeSubTab = 'sales'" :class="financeSubTab === 'sales' ? 'bg-emerald-600 text-white shadow-sm' : 'text-gray-500 hover:bg-gray-100'" class="px-4 py-1.5 text-xs font-bold rounded-md transition-all">Sales Performance</button>
                                            <button @click="financeSubTab = 'receipts'" :class="financeSubTab === 'receipts' ? 'bg-emerald-600 text-white shadow-sm' : 'text-gray-500 hover:bg-gray-100'" class="px-4 py-1.5 text-xs font-bold rounded-md transition-all">Patient Receipts</button>
                                        </div>

                                        <div class="relative w-full md:w-72">
                                            <MagnifyingGlassIcon class="w-4 h-4 text-gray-400 absolute left-3 top-2.5" />
                                            <input v-model="financeSearch" type="text" :placeholder="financeSubTab === 'sales' ? 'Search medication...' : 'Search patient name...'"
                                                class="w-full pl-9 h-9 border-gray-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500 shadow-sm text-sm" />
                                        </div>
                                    </div>

                                    <!-- Sales Performance Sub-Tab -->
                                    <div v-if="financeSubTab === 'sales'" class="flex-1 overflow-auto flex flex-col">
                                        <div class="flex-1">
                                            <table class="w-full text-left text-sm">
                                                <thead class="bg-gray-50 text-gray-500 font-medium uppercase text-[10px] sticky top-0 z-10 border-b">
                                                    <tr>
                                                        <th class="px-6 py-3">Medication Name</th>
                                                        <th class="px-6 py-3">Category</th>
                                                        <th class="px-6 py-3 text-center">Units Sold</th>
                                                        <th class="px-6 py-3 text-right">Revenue</th>
                                                        <th class="px-6 py-3 text-right">Latest Stock</th>
                                                        <th class="px-6 py-3 text-center">Trend</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-gray-100">
                                                    <tr v-for="sale in filteredMedicineSales" :key="sale.id" class="hover:bg-gray-50/80 transition-colors">
                                                        <td class="px-6 py-4">
                                                            <div class="font-bold text-gray-900">{{ sale.name }}</div>
                                                            <div class="text-[10px] text-gray-400 font-mono">ID: SEC-{{ sale.id }}</div>
                                                        </td>
                                                        <td class="px-6 py-4">
                                                            <span class="text-xs text-gray-600">{{ sale.category }}</span>
                                                        </td>
                                                        <td class="px-6 py-4 text-center">
                                                            <div class="inline-flex flex-col items-center">
                                                                <span class="font-bold text-gray-900 border-b-2 border-emerald-100 px-2">{{ sale.units_sold }}</span>
                                                            </div>
                                                        </td>
                                                        <td class="px-6 py-4 text-right">
                                                            <div class="font-bold text-emerald-700">{{ formatCurrency(sale.revenue) }}</div>
                                                        </td>
                                                        <td class="px-6 py-4 text-right">
                                                            <div class="flex flex-col items-end">
                                                                <span :class="sale.current_stock <= 10 ? 'text-red-600 font-bold' : 'text-gray-900'" class="text-sm">
                                                                    {{ sale.current_stock }}
                                                                </span>
                                                                <span class="text-[10px] text-gray-400 uppercase font-medium">{{ sale.status }}</span>
                                                            </div>
                                                        </td>
                                                        <td class="px-6 py-4 text-center">
                                                            <div class="inline-flex items-center text-emerald-500" title="Recent performance looks good">
                                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 6l-9.5 9.5-5-5L1 18" /><path d="M17 6h6v6" /></svg>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                    <tr v-if="filteredMedicineSales.length === 0">
                                                        <td colspan="6" class="px-6 py-20 text-center text-gray-400 italic">No sale records found.</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                        <div class="p-4 bg-gray-50 border-t flex justify-between items-center text-[11px] text-gray-500">
                                            <p>Financial summaries are updated in real-time each time a POS or prescription is dispensed.</p>
                                            <p class="font-mono">REPORTS_VER_1.4</p>
                                        </div>
                                    </div>

                                    <!-- Existing Receipts Sub-Tab -->
                                    <div v-if="financeSubTab === 'receipts'" class="flex-1 flex overflow-hidden">
                                        <div class="w-1/3 border-r border-gray-200 flex flex-col bg-gray-50/30">
                                            <div class="flex-1 overflow-y-auto p-2 space-y-1">
                                                <div v-for="(bills, patientName) in filteredBillingHistory" :key="patientName"
                                                    @click="selectedHistoryPatient = { name: patientName, bills: bills }"
                                                    class="p-3 rounded-lg cursor-pointer transition-colors border shadow-sm"
                                                    :class="selectedHistoryPatient?.name === patientName ? 'bg-emerald-50 border-emerald-200' : 'bg-white border-transparent hover:border-gray-200'">
                                                    <div class="font-bold text-gray-800 text-sm">{{ patientName }}</div>
                                                    <div class="text-xs text-gray-500 mt-1">{{ bills.length }} Receipt(s)</div>
                                                </div>
                                                <div v-if="Object.keys(filteredBillingHistory).length === 0" class="text-center py-10 text-gray-400 text-sm">
                                                    No history found.
                                                </div>
                                            </div>
                                        </div>

                                        <div class="flex-1 flex flex-col bg-white">
                                            <div v-if="!selectedHistoryPatient" class="flex-1 flex flex-col items-center justify-center text-gray-400">
                                                <ArchiveBoxIcon class="w-16 h-16 mb-4 text-gray-200" />
                                                <p class="text-lg font-medium">Select a patient to view receipt history</p>
                                            </div>
                                            <div v-else class="flex flex-col h-full overflow-hidden">
                                                <div class="p-5 border-b border-gray-200 bg-gray-50/50 flex justify-between items-center">
                                                    <h2 class="text-xl font-bold text-gray-900">{{ selectedHistoryPatient.name }}'s Receipts</h2>
                                                    <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">{{ selectedHistoryPatient.bills.length }} Record(s)</span>
                                                </div>
                                                <div class="flex-1 overflow-y-auto p-6 space-y-6 bg-gray-50">
                                                    <div v-for="bill in selectedHistoryPatient.bills" :key="bill.id" class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                                                        <div class="px-5 py-3 border-b border-gray-100 flex justify-between items-center bg-gray-50/50 text-xs">
                                                            <div class="flex items-center gap-3">
                                                                <div class="font-mono font-bold text-gray-700 bg-white border px-2 py-1 rounded">#{{ bill.id }}</div>
                                                                <div class="text-gray-500"><ClockIcon class="w-3 h-3 inline mr-1 text-gray-400" />{{ bill.date }}</div>
                                                            </div>
                                                            <span :class="bill.status === 'Paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'" class="px-2 py-1 rounded-full font-bold uppercase tracking-wider">
                                                                {{ bill.status }}
                                                            </span>
                                                        </div>
                                                        <div class="p-5">
                                                            <table class="w-full text-left text-sm mb-4">
                                                                <thead class="text-xs text-gray-400 uppercase border-b border-gray-100">
                                                                    <tr>
                                                                        <th class="pb-2 font-semibold">Medication</th>
                                                                        <th class="pb-2 font-semibold text-center w-16">Qty</th>
                                                                        <th class="pb-2 font-semibold text-right w-24">Total</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody class="divide-y divide-gray-50">
                                                                    <tr v-for="item in bill.items" :key="item.id">
                                                                        <td class="py-2 text-gray-800 font-medium">{{ item.name }}</td>
                                                                        <td class="py-2 text-center text-gray-600">{{ item.quantity }}</td>
                                                                        <td class="py-2 text-right font-mono text-gray-600">{{ formatCurrency(item.total) }}</td>
                                                                    </tr>
                                                                </tbody>
                                                            </table>
                                                            <div class="flex justify-between items-center border-t border-gray-100 pt-4 mt-2">
                                                                <div class="text-xs text-gray-500">
                                                                    <span v-if="bill.discount_amount > 0" class="text-emerald-600 font-medium mr-3">Discount: -{{ formatCurrency(bill.discount_amount) }}</span>
                                                                </div>
                                                                <div class="text-sm">
                                                                    <span class="text-gray-500 mr-2">Paid Amount:</span>
                                                                    <span class="text-lg font-black text-gray-900">{{ formatCurrency(bill.paid_amount) }}</span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </TabPanel>

                            </TabPanels>
                        </TabGroup>
                    </div>
                </div>
            </div>
        </div>

        <MedicationProfileModal
            :show="showProfileModal"
            :medication="selectedMedicationProfile"
            @close="showProfileModal = false"
        />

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
                        <input v-model="otcSearch" placeholder="Search medication..." class="w-full pl-9 border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
                    </div>

                    <div class="flex-1 overflow-y-auto space-y-2 pr-1">
                        <div v-if="filteredOtcItems.length === 0" class="text-center py-10 text-gray-400">
                            Type to search for medications or adjust your query.
                        </div>

                        <div v-for="item in filteredOtcItems" :key="item.id" class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm transition hover:shadow-md">
                            <div class="flex justify-between items-start">
                                <div class="space-y-1">
                                    <div class="font-bold text-gray-800">{{ item.name }}</div>
                                    <div class="text-xs text-gray-500">{{ item.brand || 'Generic' }} • Exp: {{ item.expiry_date || 'N/A' }}</div>
                                    <div class="text-xs" :class="getStockStatus(item).class">{{ getStockStatus(item).label }}</div>
                                </div>

                                <div class="text-right">
                                    <div class="font-bold text-indigo-600">{{ formatCurrency(item.service?.price || (item.unit_cost ? item.unit_cost * 1.5 : 0)) }}</div>
                                    <div class="text-xs text-gray-400">{{ item.quantity_in_stock }} left</div>
                                </div>
                            </div>

                            <div class="mt-3 flex items-center gap-2">
                                <button
                                    @click.prevent="addToCart(item, 1)"
                                    :disabled="item.quantity_in_stock <= 0"
                                    class="flex-1 py-2 bg-indigo-600 text-white rounded-lg font-semibold hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed transition"
                                >
                                    Add to cart
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="w-1/2 p-4 flex flex-col bg-white">
                    <div class="flex justify-between items-center mb-4 border-b pb-2">
                        <h3 class="font-bold text-lg">Current Sale</h3>
                        <div class="flex items-center gap-3">
                            <label class="inline-flex items-center text-sm text-gray-600">
                                <input type="checkbox" v-model="autoComputeDoses" class="h-4 w-4 mr-2" />
                                <span>Auto qty from freq×days</span>
                            </label>
                            <select v-model="paymentMethod" class="text-sm border-gray-300 rounded focus:ring-indigo-500">
                                <option v-for="method in $page.props.settings?.payment_methods" :key="method" :value="method">
                                    {{ method }}
                                </option>
                            </select>
                        </div>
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
                                <span class="text-xs text-gray-500">x {{ formatCurrency(item.price || 0) }}</span>
                                <span class="flex-1 text-right font-bold text-gray-800">{{ formatCurrency((item.price || 0) * (item.quantity || 0)) }}</span>
                            </div>
                            <div class="mt-2 grid grid-cols-3 gap-2">
                                <input v-model="item.dosage" placeholder="Instructions (e.g. 1 tab daily)" class="col-span-2 w-full border-0 border-b border-gray-300 bg-transparent text-xs p-0 focus:ring-0 placeholder-gray-400">
                                <div class="flex gap-2">
                                    <input v-model.number="item.frequency" type="number" min="1" placeholder="/day" class="w-16 text-center border-gray-300 rounded text-sm bg-transparent" />
                                    <input v-model.number="item.duration" type="number" min="1" placeholder="days" class="w-16 text-center border-gray-300 rounded text-sm bg-transparent" />
                                </div>
                            </div>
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
                <div class="text-center mb-3">
                    <div class="text-lg font-bold">{{ receiptData.hospitalName }}</div>
                    <div class="text-xs text-gray-700">{{ receiptData.hospitalAddress }}</div>
                    <div class="text-xs text-gray-700">Tel: {{ receiptData.hospitalPhone }}</div>
                    <div class="mt-2 uppercase text-xs font-semibold">{{ receiptData.header }}</div>
                </div>
                <div class="border-b border-dashed mb-2"></div>
                <div class="flex justify-between text-xs mb-2">
                    <div>Receipt: <span class="font-bold">{{ receiptData.id }}</span></div>
                    <div>{{ receiptData.date }}</div>
                </div>
                <div class="flex justify-between text-xs mb-2">
                    <div>Customer: <span class="font-bold">{{ receiptData.customer }}</span></div>
                    <div>{{ receiptData.method }}</div>
                </div>
                <div class="border-b border-dashed my-2"></div>

                <table class="w-full text-[11px] mb-2">
                    <thead>
                        <tr class="text-left border-b">
                            <th>Item</th>
                            <th class="text-right">Qty</th>
                            <th class="text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(item, idx) in receiptData.items" :key="idx">
                            <td class="pt-1">
                                <div class="font-bold">{{ item.name }}</div>
                                <div class="text-[10px] text-gray-600">{{ item.dosage }}<span v-if="item.frequency"> • {{ item.frequency }}x/day</span><span v-if="item.duration"> • {{ item.duration }}d</span></div>
                            </td>
                            <td class="pt-1 text-right">{{ item.quantity }}</td>
                            <td class="pt-1 text-right">{{ formatCurrency(item.line_total) }}</td>
                        </tr>
                    </tbody>
                </table>

                <div class="border-t border-dashed pt-2 mb-4">
                    <div class="flex justify-between font-bold">
                        <span>TOTAL</span>
                        <span>{{ formatCurrency(receiptData.total) }}</span>
                    </div>
                </div>

                <div class="text-[10px] text-center">
                    <div>Served by: {{ $page.props.auth.user.name }}</div>
                    <div class="mt-2">Thank you for your business.</div>
                </div>
            </div>
        </div>

    </AuthenticatedLayout>
</template>

<style>
@media print {
    /* Hide everything by default using visibility so descendants can be revealed */
    body * { visibility: hidden !important; }

    /* Reveal print area and its children */
    #print-area, #print-area * { visibility: visible !important; }

    /* Position print area nicely */
    #print-area {
        position: absolute;
        left: 0;
        top: 0;
        width: 80mm;
        margin: 0;
        padding: 0;
        background: white;
        z-index: 9999;
    }
}
</style>
