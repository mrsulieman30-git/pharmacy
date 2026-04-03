<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import { Head, useForm, usePage, router, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import axios from 'axios';
import ReviewReport from '@/Pages/Lab/Review.vue'; // IMPORT LAB PRINT LOGIC
import {
    UserIcon, HeartIcon, ClipboardDocumentCheckIcon,
    ArrowRightOnRectangleIcon, XMarkIcon, BeakerIcon,
    ShoppingBagIcon, FilmIcon, PlusIcon, TrashIcon,
    CheckBadgeIcon, ExclamationTriangleIcon, ClockIcon,
    Bars3CenterLeftIcon, DocumentChartBarIcon, PrinterIcon,
    MagnifyingGlassIcon, CalendarDaysIcon
} from '@heroicons/vue/24/solid';

// --- PROPS ---
const props = defineProps({
    visit: Object,
    doctors: Array,
    services: Array,
    clinics: { type: Array, default: () => [] },
    checklist: { type: Object, default: () => ({ unpaid_bills: 0, pending_orders: 0 }) },
    news2: { type: Object, default: null }
});

// --- PERMISSIONS ---
const page = usePage();
const userRole = computed(() => page.props.auth?.user?.role || 'Guest');
// Only Admin, Accountant, Clerk can see financial totals
const canSeePrices = computed(() => ['Admin', 'Accountant', 'Clerk'].includes(userRole.value));

// --- TABS STATE ---
const activeTab = ref('overview'); // Options: 'overview', 'orders', 'results', 'vitals'

// --- CART & ORDERING STATE ---
const cart = ref([]);
const showReviewModal = ref(false);
const searchQuery = ref('');
const activeOrderType = ref('Laboratory'); // Options: 'Laboratory', 'Pharmacy', 'Radiology'

// --- MODALS STATE ---
const showNoteModal = ref(false);
const activeNote = ref(null);
const showReportModal = ref(false);
const activeReport = ref(null);

// --- FORMS ---
const noteForm = useForm({
    doctor_notes: props.visit.doctor_notes || '',
});

// 2. Vitals Form
const vitalsForm = useForm({
    bp_systolic: props.visit.bp_systolic,
    bp_diastolic: props.visit.bp_diastolic,
    heart_rate: props.visit.heart_rate,
    temperature: props.visit.temperature,
    spo2: props.visit.spo2,
    weight: props.visit.weight
});

// 3. Order Form (Bulk Submission)
const orderForm = useForm({ items: [] });

// --- COMPUTED: SERVICE CATALOG FILTER ---
const filteredServices = computed(() => {
    const query = (searchQuery.value || '').toLowerCase();
    const type = activeOrderType.value;

    return props.services.filter(s => {
        let matchDept = false;
        const dept = (s.department || '').toLowerCase();

        // Match specific department based on selected tab
        if (type === 'Laboratory') matchDept = dept.includes('lab');
        else if (type === 'Pharmacy') matchDept = dept.includes('pharm') || dept.includes('med');
        else if (type === 'Radiology') matchDept = dept.includes('radio') || dept.includes('x-ray') || dept.includes('scan');
        else matchDept = true;

        // Match search text (Name or Code)
        let matchText = true;
        if (query.length > 0) {
            matchText = s.name.toLowerCase().includes(query) || (s.code && s.code.toLowerCase().includes(query));
        }
        return matchDept && matchText;
    }).slice(0, 50); // Limit results for performance
});

// --- COMPUTED: CART TOTAL ---
const cartTotal = computed(() => {
    return cart.value.reduce((sum, item) => sum + (item.price * item.quantity), 0);
});

// --- COMPUTED: RESULTS TAB DATA ---
// Flattens the nested order structure to show a linear list of items
const allOrderedItems = computed(() => {
    if (!props.visit.patient.orders) return [];
    return props.visit.patient.orders.flatMap(order =>
        order.items.map(item => ({
            ...item,
            doctor: order.doctor?.name,
            date: order.created_at,
            order_id: order.id
        }))
    ).sort((a, b) => new Date(b.date) - new Date(a.date)); // Sort Newest First
});

// --- ACTIONS ---

// Save Clinical Notes
const saveNotes = () => {
    noteForm.put(route('emergency.update', props.visit.id), {
        preserveScroll: true,
        onSuccess: () => { /* Success handled by global toaster */ }
    });
};

// Save Vitals
const saveVitals = () => {
    vitalsForm.post(route('emergency.vitals.store', props.visit.id), {
        preserveScroll: true,
        onSuccess: () => vitalsForm.reset()
    });
};

// Add Item to Cart
const addToCart = (service) => {
    // Prevent inactive or out-of-stock services
    if (!isServiceAvailable(service)) return;

    // Prevent duplicates
    if (cart.value.find(i => i.service_id === service.id)) return;

    cart.value.push({
        service_id: service.id,
        name: service.name,
        price: service.price,
        department: service.department,
        quantity: 1,
        // Pharmacy Fields (Empty by default)
        dose: '',
        frequency: '',
        duration: ''
    });
};

// Remove Item from Cart
const removeFromCart = (index) => cart.value.splice(index, 1);

// Submit Order (Checkout)
const submitOrder = () => {
    orderForm.items = cart.value;
    orderForm.post(route('emergency.order.store', props.visit.id), {
        preserveScroll: true,
        onSuccess: () => {
            showReviewModal.value = false;
            cart.value = [];
            activeTab.value = 'results'; // Switch to results to show pending items
        }
    });
};

// View Detailed Note
const viewNote = () => {
    if(!props.visit.doctor_notes) return;
    activeNote.value = {
        date: props.visit.updated_at,
        doctor: props.visit.doctor?.name || props.visit.patient?.doctor?.name || page.props.auth.user.name,
        content: props.visit.doctor_notes
    };
    showNoteModal.value = true;
};

const reportDataMap = ref(null); // Used for passing into Lab/Review.vue

// View Result Report (Updated to fetch data and use Lab Review Component)
const viewReport = async (item) => {
    activeReport.value = null;
    reportDataMap.value = null;
    showReportModal.value = true;

    try {
        const response = await axios.get(route('lab.results.report.data', item.id));
        activeReport.value = response.data;

        // The endpoint returns data already structured for ReviewReport component
        // which expects: { [orderId]: [ resultObjects ] }
        reportDataMap.value = response.data;

        // Return early since the new endpoint returns mapped data.
        return;

    } catch (error) {
        console.error("Failed to fetch report", error);
    }
};

// --- HELPERS ---
const getServiceIcon = (dept) => {
    if(!dept) return ClipboardDocumentCheckIcon;
    const d = dept.toLowerCase();
    if(d.includes('lab')) return BeakerIcon;
    if(d.includes('pharm')) return ShoppingBagIcon;
    if(d.includes('radio')) return FilmIcon;
    return ClipboardDocumentCheckIcon;
};

const getStatusColor = (status) => {
    switch(status) {
        case 'Pending Payment': return 'bg-red-100 text-red-700 border-red-200';
        case 'Pending': return 'bg-yellow-100 text-yellow-700 border-yellow-200';
        case 'Sample Collected': return 'bg-blue-100 text-blue-700 border-blue-200';
        case 'In-Progress': return 'bg-indigo-100 text-indigo-700 border-indigo-200';
        case 'Complete':
        case 'Result Ready':
        case 'Verified': return 'bg-emerald-100 text-emerald-700 border-emerald-200';
        case 'Prescribed': return 'bg-teal-100 text-teal-700 border-teal-200';
        default: return 'bg-gray-100 text-gray-600 border-gray-200';
    }
};

const isServiceEnabled = (service) => {
    const status = (service.status || 'active').toLowerCase();
    return status === 'active' || status === '1' || status === 'enabled';
};

const isServiceAvailable = (service) => {
    if (!isServiceEnabled(service)) return false;
    
    if (service.department === 'Pharmacy') {
        return (service.inventory_items_sum_quantity_in_stock || 0) > 0;
    }
    return true;
};

// Disposition actions
const showAdmitModal = ref(false);
const availableWards = ref([]);
const admitForm = useForm({
    ward_name: ''
});

const openAdmitModal = async () => {
    showAdmitModal.value = true;
    try {
        const { data } = await axios.get(route('emergency.beds.available'));
        availableWards.value = data;
    } catch (e) {
        console.error("Failed to load wards", e);
    }
};

const admitPatient = () => {
    admitForm.post(route('emergency.admit', props.visit.id), {
        onSuccess: () => {
            showAdmitModal.value = false;
            admitForm.reset();
        }
    });
};

const showDischargeModal = ref(false);
const dischargeForm = useForm({ instructions: '' });

const confirmDischarge = () => {
    dischargeForm.post(route('emergency.discharge', props.visit.id), {
        preserveScroll: true,
        onSuccess: () => {
            showDischargeModal.value = false;
            dischargeForm.reset();
        }
    });
};

const showTransferModal = ref(false);
const transferForm = useForm({
    transfer_type: 'external',
    destination: '',
    internal_clinic_id: '',
    internal_clinician_id: ''
});

const availableTransferDoctors = computed(() => {
    if (!transferForm.internal_clinic_id) return [];
    const clinic = props.clinics.find(c => c.id === transferForm.internal_clinic_id);
    return clinic ? clinic.users : [];
});

const confirmTransfer = () => {
    transferForm.post(route('emergency.transfer', props.visit.id), {
        preserveScroll: true,
        onSuccess: () => {
            showTransferModal.value = false;
            transferForm.reset();
        }
    });
};
</script>

<template>
    <Head :title="`ER: ${visit.patient.last_name}`" />
    <AuthenticatedLayout>

        <div class="bg-slate-900 text-white shadow-xl sticky top-0 z-40 border-b-4 border-red-600">
            <div class="max-w-[98%] mx-auto p-4 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">

                <div class="flex items-center gap-5">
                    <div class="relative group cursor-help">
                        <div class="w-16 h-16 rounded-[11px] bg-slate-800 border border-slate-600 flex items-center justify-center text-3xl font-black font-mono shadow-inner transition-colors duration-300"
                             :class="visit.triage_level <= 2 ? 'text-red-500 border-red-500 animate-pulse' : 'text-slate-400'">
                            {{ visit.triage_level }}
                        </div>
                        <div class="absolute -top-2 -right-2 bg-red-600 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-md uppercase tracking-wider shadow-sm">ESI</div>
                    </div>

                    <img class="h-14 w-14 rounded-[11px] object-cover border border-slate-700 shadow-md flex-shrink-0" :src="visit.patient.photo_url" alt="" />

                    <div>
                        <div class="flex items-center gap-3">
                            <h1 class="text-2xl md:text-3xl font-black uppercase tracking-tight text-white">{{ visit.patient.last_name }}, <span class="text-slate-400">{{ visit.patient.first_name }}</span></h1>
                            <span class="bg-slate-800 text-slate-300 text-xs font-bold px-2 py-1 rounded-[6px] border border-slate-700">{{ visit.patient.gender }}</span>
                        </div>
                        <div class="flex flex-wrap gap-4 mt-1 text-sm font-mono text-slate-400">
                            <span>AGE: <b class="text-white">{{ visit.patient.age }}</b></span>
                            <span>UHID: <b class="text-amber-400">{{ visit.patient.uhid }}</b></span>
                            <span v-if="visit.bill?.status === 'Unpaid'" class="text-red-400 font-bold flex items-center px-2 py-0.5 bg-red-900/30 rounded border border-red-900/50">
                                <ExclamationTriangleIcon class="w-3 h-3 mr-1"/> BILL OPEN
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex gap-1 md:gap-4 bg-slate-800/50 p-2 rounded-[11px] border border-slate-700 backdrop-blur-sm shadow-inner">
                    <div class="text-center px-4 border-r border-slate-700 last:border-0">
                        <div class="text-[9px] text-slate-500 font-black uppercase tracking-widest">BP</div>
                        <div class="text-2xl font-black font-mono text-white">{{ visit.bp_systolic || '--' }}/{{ visit.bp_diastolic || '--' }}</div>
                    </div>
                    <div class="text-center px-4 border-r border-slate-700 last:border-0">
                        <div class="text-[9px] text-slate-500 font-black uppercase tracking-widest">HR</div>
                        <div class="text-2xl font-black font-mono text-red-500">{{ visit.heart_rate || '--' }}</div>
                    </div>
                    <div class="text-center px-4 last:border-0">
                        <div class="text-[9px] text-slate-500 font-black uppercase tracking-widest">SpO2</div>
                        <div class="text-2xl font-black font-mono text-cyan-400">{{ visit.spo2 || '--' }}%</div>
                    </div>
                    <div v-if="news2" class="text-center px-6 border-l border-slate-700 bg-black/20 py-1 rounded-r-[11px] group cursor-help relative">
                        <div class="text-[9px] text-slate-500 font-black uppercase tracking-widest">NEWS2</div>
                        <div class="text-2xl font-black font-mono" :style="{ color: news2.level_color || '#fff' }">{{ news2.score }}</div>
                        
                        <!-- Tooltip -->
                        <div class="absolute top-full right-0 mt-2 w-48 bg-slate-800 border border-slate-700 rounded-lg p-3 shadow-2xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all z-50">
                            <div class="text-[10px] font-black uppercase text-slate-400 mb-1">Clinical Risk</div>
                            <div class="text-sm font-bold text-white mb-2">{{ news2.level }} Risk</div>
                            <div class="text-[10px] text-slate-300 leading-tight italic">{{ news2.action }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="max-w-[98%] mx-auto mt-2 flex gap-1 overflow-x-auto scrollbar-hide">
                <button v-for="tab in ['overview', 'orders', 'results', 'vitals']" :key="tab"
                    @click="activeTab = tab"
                    class="px-6 py-3 text-xs font-bold uppercase tracking-wider rounded-t-[11px] transition-colors flex items-center gap-2"
                    :class="activeTab === tab ? 'bg-gray-100 text-slate-900 shadow-sm border-t-2 border-red-600' : 'text-slate-400 hover:text-white hover:bg-white/5'">
                    <span class="capitalize">{{ tab }}</span>
                    <span v-if="tab === 'orders' && cart.length" class="bg-red-600 text-white text-[9px] px-1.5 rounded-full shadow-sm">{{ cart.length }}</span>
                </button>
            </div>
        </div>

        <div class="max-w-[98%] mx-auto p-6 bg-gray-100 min-h-[calc(100vh-200px)]">

            <div v-if="activeTab === 'overview'" class="grid grid-cols-1 lg:grid-cols-3 gap-6 animate-fade-in">

                <div class="lg:col-span-2 flex flex-col gap-6">
                    <div class="bg-white border border-gray-200 rounded-[11px] shadow-sm overflow-hidden flex flex-col">
                        <div class="bg-slate-50 px-4 py-3 border-b border-gray-200 flex justify-between items-center">
                            <h3 class="font-bold text-sm text-slate-800 uppercase tracking-wider flex items-center">
                                <ClipboardDocumentCheckIcon class="w-5 h-5 mr-2 text-slate-500"/> Current Assessment
                            </h3>
                            <button @click="saveNotes" :disabled="noteForm.processing" class="text-xs bg-slate-900 text-white px-4 py-2 rounded-[6px] font-bold hover:bg-slate-700 transition flex items-center">
                                <span v-if="noteForm.processing" class="animate-spin w-3 h-3 mr-2 border-2 border-white/30 border-t-white rounded-full"></span>
                                {{ noteForm.processing ? 'Saving...' : 'Save Draft' }}
                            </button>
                        </div>
                        <div class="p-4">

                            <textarea v-model="noteForm.doctor_notes" rows="8"
                                class="w-full border-gray-200 rounded-[8px] focus:ring-slate-500 focus:border-slate-500 text-sm leading-relaxed p-4 resize-none"
                                placeholder="Patient history, examination, diagnosis, plan..."></textarea>
                        </div>
                    </div>

                    <div>
                        <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-3 ml-1">Clinical Notes History</h4>

                        <div v-if="!visit.doctor_notes" class="text-sm text-gray-400 italic bg-white p-6 rounded-[11px] border border-dashed border-gray-300 text-center">
                            No clinical notes recorded yet.
                        </div>

                        <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div @click="viewNote" class="bg-white p-4 rounded-[11px] border border-gray-200 shadow-sm hover:shadow-md hover:border-slate-400 transition cursor-pointer group relative overflow-hidden">
                                <div class="absolute top-0 left-0 w-1 h-full bg-slate-900 group-hover:bg-red-600 transition-colors"></div>
                                <div class="flex justify-between items-start mb-2">
                                    <div class="text-xs font-bold text-slate-800 uppercase">{{ visit.doctor?.name || visit.patient?.doctor?.name || page.props.auth.user.name }}</div>
                                    <div class="text-[10px] text-slate-400 font-mono">{{ new Date(visit.updated_at).toLocaleDateString() }}</div>
                                </div>
                                <p class="text-sm text-gray-600 line-clamp-3 font-serif leading-relaxed">{{ visit.doctor_notes }}</p>
                                <div class="mt-3 text-[10px] font-bold text-slate-400 group-hover:text-slate-800 uppercase tracking-wider flex items-center transition-colors">
                                    Read Full Note <ArrowRightOnRectangleIcon class="w-3 h-3 ml-1"/>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="space-y-6">
                    <div class="bg-white border border-gray-200 rounded-[11px] shadow-sm p-6">
                        <h3 class="font-bold text-slate-800 mb-4 uppercase text-xs tracking-wider border-b border-gray-100 pb-2">Disposition</h3>
                        <button @click="openAdmitModal" class="w-full py-4 bg-red-600 hover:bg-red-700 text-white font-bold rounded-[8px] shadow-lg mb-3 flex items-center justify-center transition transform active:scale-[0.98] group">
                            <ArrowRightOnRectangleIcon class="w-5 h-5 mr-2 group-hover:translate-x-1 transition"/> Send IPD Request
                        </button>
                        <div class="grid grid-cols-2 gap-3">
                            <button @click="showDischargeModal = true" class="py-3 border border-gray-300 rounded-[8px] font-bold text-gray-600 text-xs uppercase hover:bg-gray-50 transition">Discharge</button>
                            <button @click="showTransferModal = true" class="py-3 border border-gray-300 rounded-[8px] font-bold text-gray-600 text-xs uppercase hover:bg-gray-50 transition">Transfer</button>
                        </div>
                    </div>

                    <div class="bg-white border border-gray-200 rounded-[11px] shadow-sm p-6">
                        <h3 class="font-bold text-slate-800 mb-2 uppercase text-xs tracking-wider">Financial Overview</h3>
                        <div v-if="canSeePrices">
                            <div class="text-3xl font-black font-mono text-slate-900 tracking-tight">${{ visit.bill?.total_amount || '0.00' }}</div>
                            <div class="text-xs text-slate-400 mt-1 uppercase font-bold">Total Charges</div>
                        </div>
                        <div v-else class="text-xs text-slate-400 italic py-2">Financials Restricted</div>

                        <div class="mt-4 pt-4 border-t border-gray-100 flex items-center justify-between text-xs">
                            <span class="text-slate-500 font-bold">Current Bill Status:</span>
                            <span class="font-bold uppercase" :class="visit.bill?.status === 'Paid' ? 'text-green-600' : 'text-red-500'">
                                {{ visit.bill?.status || 'Unpaid' }}
                            </span>
                        </div>
                        <div class="mt-2 pt-2 border-t border-gray-100 flex items-center justify-between text-xs">
                            <span class="text-slate-500 font-bold">Historical Unpaid Bills:</span>
                            <span class="font-bold uppercase" :class="visit.patient?.bills?.filter(b => b.status === 'Unpaid' && b.id !== visit.bill?.id).length ? 'text-red-500' : 'text-green-600'">
                                {{ visit.patient?.bills?.filter(b => b.status === 'Unpaid' && b.id !== visit.bill?.id).length || 0 }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div v-if="activeTab === 'orders'" class="grid grid-cols-1 lg:grid-cols-3 gap-6 animate-fade-in h-[calc(100vh-220px)]">

                <div class="lg:col-span-2 bg-white border border-gray-200 rounded-[11px] flex flex-col shadow-sm overflow-hidden">
                    <div class="flex border-b border-gray-200">
                        <button v-for="type in ['Laboratory', 'Pharmacy', 'Radiology']" :key="type"
                            @click="activeOrderType = type; searchQuery = ''"
                            class="flex-1 py-4 text-xs font-bold uppercase tracking-wider flex items-center justify-center gap-2 transition hover:bg-gray-50 border-r border-gray-200 last:border-0"
                            :class="activeOrderType === type ? 'bg-slate-50 text-slate-900 border-b-2 border-b-slate-900' : 'text-gray-400'">
                            <component :is="getServiceIcon(type)" class="w-4 h-4"/> {{ type }}
                        </button>
                    </div>

                    <div class="p-3 bg-gray-50 border-b border-gray-200">
                        <div class="relative">
                            <MagnifyingGlassIcon class="w-4 h-4 absolute left-3 top-3 text-gray-400"/>
                            <input v-model="searchQuery" type="text" :placeholder="`Search ${activeOrderType}...`"
                                class="w-full pl-9 border-gray-300 rounded-[8px] text-sm focus:ring-slate-500 focus:border-slate-500 shadow-sm h-10">
                        </div>
                    </div>

                    <div class="flex-1 overflow-y-auto p-2 bg-white space-y-1">
                        <div v-for="service in filteredServices" :key="service.id"
                             class="flex justify-between items-center p-3 rounded-[8px] border border-transparent transition group"
                             :class="isServiceAvailable(service) ? 'hover:bg-slate-50 hover:border-slate-200 cursor-pointer' : 'opacity-40 grayscale pointer-events-none bg-gray-50/50'"
                             @click="isServiceAvailable(service) ? addToCart(service) : null">
                            <div>
                                <div class="font-bold text-slate-800 text-sm flex items-center">
                                    {{ service.name }}
                                    <span v-if="!isServiceEnabled(service)" class="ml-2 bg-red-100 text-red-600 text-[9px] px-1.5 py-0.5 rounded font-bold uppercase tracking-widest">Inactive</span>
                                    <span v-else-if="service.department === 'Pharmacy' && (service.inventory_items_sum_quantity_in_stock || 0) <= 0" class="ml-2 bg-amber-100 text-amber-700 text-[9px] px-1.5 py-0.5 rounded font-bold uppercase tracking-widest border border-amber-200 flex items-center"><ExclamationTriangleIcon class="w-3 h-3 mr-1"/> Out of Stock</span>
                                </div>
                                <div class="text-[10px] text-slate-400 font-mono">{{ service.code }}</div>
                            </div>
                            <div class="flex items-center gap-3">
                                <span v-if="canSeePrices" class="text-xs font-mono font-bold text-slate-600">${{ service.price }}</span>
                                <div class="w-8 h-8 rounded-full bg-gray-100 flex items-center justify-center transition"
                                     :class="isServiceAvailable(service) ? 'group-hover:bg-slate-900 group-hover:text-white' : 'text-gray-300'">
                                    <PlusIcon class="w-5 h-5"/>
                                </div>
                            </div>
                        </div>
                        <div v-if="filteredServices.length === 0" class="text-center py-12 text-gray-400 text-xs uppercase tracking-widest font-bold">
                            No matching items found.
                        </div>
                    </div>
                </div>

                <div class="bg-white border border-gray-200 rounded-[11px] flex flex-col shadow-sm overflow-hidden">
                    <div class="bg-slate-900 text-white px-4 py-3 flex justify-between items-center">
                        <h3 class="font-bold text-sm uppercase tracking-wider flex items-center">
                            <ShoppingBagIcon class="w-4 h-4 mr-2 text-red-500"/> Order Cart
                        </h3>
                        <span class="bg-red-600 text-[10px] font-bold px-2 py-0.5 rounded-full">{{ cart.length }}</span>
                    </div>

                    <div class="flex-1 overflow-y-auto p-4 space-y-3 bg-gray-50">
                        <div v-if="cart.length === 0" class="h-full flex flex-col items-center justify-center text-gray-400 border-2 border-dashed border-gray-200 rounded-[8px] m-2">
                            <ShoppingBagIcon class="w-8 h-8 mb-2 opacity-20"/>
                            <span class="text-xs font-bold uppercase tracking-wider">Cart Empty</span>
                        </div>

                        <div v-else v-for="(item, index) in cart" :key="index" class="bg-white border border-gray-200 p-3 rounded-[8px] shadow-sm relative group">
                            <button @click="removeFromCart(index)" class="absolute top-2 right-2 text-gray-300 hover:text-red-500 transition"><XMarkIcon class="w-4 h-4"/></button>
                            <div class="font-bold text-slate-900 text-sm pr-6">{{ item.name }}</div>
                            <div class="text-[10px] text-slate-500 font-bold uppercase mb-2">{{ item.department }}</div>

                            <div v-if="item.department === 'Pharmacy'" class="grid grid-cols-3 gap-2 mb-2 p-2 bg-yellow-50 rounded border border-yellow-100">
                                <input v-model="item.dose" placeholder="Dose" class="cart-input">
                                <input v-model="item.frequency" placeholder="Freq" class="cart-input">
                                <input v-model="item.duration" placeholder="Days" class="cart-input">
                            </div>

                            <div class="flex justify-between items-center border-t border-gray-100 pt-2 mt-1">
                                <div class="flex items-center gap-2">
                                    <span class="text-[10px] font-bold text-slate-400 uppercase">QTY</span>
                                    <input v-model="item.quantity" type="number" min="1" class="w-12 h-6 text-xs border-gray-300 rounded-[4px] text-center focus:ring-slate-500 focus:border-slate-500">
                                </div>
                                <span v-if="canSeePrices" class="text-xs font-mono font-bold text-slate-700">${{ (item.price * item.quantity).toFixed(2) }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="p-4 bg-white border-t border-gray-200">
                        <div v-if="canSeePrices && cart.length > 0" class="flex justify-between items-center mb-3 text-xs uppercase font-bold text-slate-500">
                            <span>Total</span>
                            <span class="text-lg text-slate-900 font-mono">${{ cartTotal.toFixed(2) }}</span>
                        </div>
                        <button @click="showReviewModal = true" :disabled="cart.length === 0" class="w-full bg-slate-900 text-white font-bold py-3 rounded-[8px] uppercase text-xs tracking-wider shadow-lg hover:bg-black disabled:opacity-50 disabled:cursor-not-allowed transition">
                            Review & Sign Order
                        </button>
                    </div>
                </div>
            </div>

            <div v-if="activeTab === 'results'" class="bg-white border border-gray-200 rounded-[11px] shadow-sm p-6 animate-fade-in min-h-[500px]">
                <h3 class="font-bold text-slate-800 mb-6 uppercase text-xs tracking-wider flex items-center border-b border-gray-100 pb-4">
                    <DocumentChartBarIcon class="w-5 h-5 mr-2 text-slate-500"/> Order Status & Reports
                </h3>

                <table class="w-full text-sm text-left">
                    <thead class="text-xs text-slate-400 uppercase bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-4 py-3 font-bold">Ordered</th>
                            <th class="px-4 py-3 font-bold">Service / Test</th>
                            <th class="px-4 py-3 font-bold">Dept</th>
                            <th class="px-4 py-3 font-bold">Status</th>
                            <th class="px-4 py-3 font-bold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="item in allOrderedItems" :key="item.id" class="hover:bg-slate-50 transition">
                            <td class="px-4 py-3 font-mono text-slate-500">{{ new Date(item.date).toLocaleDateString() }}</td>
                            <td class="px-4 py-3 font-bold text-slate-800">{{ item.service?.name }}</td>
                            <td class="px-4 py-3 text-xs text-slate-500 uppercase font-bold">{{ item.service?.department }}</td>

                            <td class="px-4 py-3">
                                <span class="px-2 py-1 rounded-[6px] text-[10px] font-bold uppercase border flex w-fit items-center shadow-sm"
                                    :class="getStatusColor(item.status)">
                                    <span class="w-1.5 h-1.5 rounded-full mr-1.5"
                                        :class="{
                                            'bg-red-500 animate-pulse': item.status === 'Pending Payment',
                                            'bg-yellow-500': item.status === 'Pending',
                                            'bg-green-500': item.status === 'Complete' || item.status === 'Result Ready'
                                        }"></span>
                                    {{ item.status || 'Unpaid' }}
                                </span>
                            </td>

                            <td class="px-4 py-3 text-right">
                                <button v-if="['Completed', 'Complete', 'Verified', 'Result Ready'].includes(item.status)"
                                    @click="viewReport(item)"
                                    class="text-xs bg-slate-900 text-white px-3 py-1.5 rounded-[6px] font-bold hover:bg-black transition inline-flex items-center shadow-sm">
                                    <PrinterIcon class="w-3 h-3 mr-1"/> Result
                                </button>

                                <span v-else-if="item.status === 'Pending Payment'" class="text-[10px] font-bold text-red-400 uppercase tracking-wider flex items-center justify-end">
                                    <ExclamationTriangleIcon class="w-3 h-3 mr-1"/> Unpaid
                                </span>

                                <span v-else class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                                    {{ item.status }}
                                </span>
                            </td>
                        </tr>
                        <tr v-if="allOrderedItems.length === 0">
                            <td colspan="5" class="px-4 py-12 text-center text-slate-400 italic">No orders found for this patient.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="activeTab === 'vitals'" class="grid grid-cols-1 lg:grid-cols-3 gap-6 animate-fade-in">
                <div class="bg-white border border-gray-200 rounded-[11px] shadow-sm p-6 h-fit">
                    <h3 class="font-bold text-slate-800 mb-4 uppercase text-xs tracking-wider border-b border-gray-100 pb-2">Record New Vitals</h3>
                    <div class="grid grid-cols-2 gap-4 mb-6">
                        <div><label class="vitals-label">Systolic</label><input v-model="vitalsForm.bp_systolic" class="vitals-input" placeholder="120"></div>
                        <div><label class="vitals-label">Diastolic</label><input v-model="vitalsForm.bp_diastolic" class="vitals-input" placeholder="80"></div>
                        <div><label class="vitals-label">Heart Rate</label><input v-model="vitalsForm.heart_rate" class="vitals-input text-red-600" placeholder="BPM"></div>
                        <div><label class="vitals-label">SpO2 %</label><input v-model="vitalsForm.spo2" class="vitals-input text-cyan-600" placeholder="%"></div>
                        <div><label class="vitals-label">Temp °C</label><input v-model="vitalsForm.temperature" class="vitals-input text-amber-600" placeholder="°C"></div>
                        <div><label class="vitals-label">Weight (kg)</label><input v-model="vitalsForm.weight" class="vitals-input" placeholder="kg"></div>
                    </div>
                    <button @click="saveVitals" :disabled="vitalsForm.processing" class="w-full bg-slate-900 text-white font-bold py-3 rounded-[8px] shadow-md hover:bg-black transition uppercase text-xs tracking-wider">
                        Update Vitals Log
                    </button>
                </div>

                <div class="lg:col-span-2 bg-white border border-gray-200 rounded-[11px] shadow-sm p-6">
                    <h3 class="font-bold text-slate-800 mb-4 uppercase text-xs tracking-wider border-b border-gray-100 pb-2">Vitals Timeline</h3>
                    <table class="w-full text-sm text-left">
                        <thead class="text-xs text-slate-400 uppercase bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th class="px-3 py-3">Time</th>
                                <th class="px-3 py-3">BP</th>
                                <th class="px-3 py-3">HR</th>
                                <th class="px-3 py-3">SpO2</th>
                                <th class="px-3 py-3">Temp</th>
                                <th class="px-3 py-3">By</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 font-mono">
                            <tr v-for="vital in visit.patient.vitals" :key="vital.id" class="hover:bg-slate-50 transition">
                                <td class="px-3 py-3 text-slate-500">{{ new Date(vital.created_at).toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'}) }}</td>
                                <td class="px-3 py-3 font-bold text-slate-800">{{ vital.bp_systolic }}/{{ vital.bp_diastolic }}</td>
                                <td class="px-3 py-3 text-red-600 font-bold">{{ vital.heart_rate }}</td>
                                <td class="px-3 py-3 text-cyan-600 font-bold">{{ vital.oxygen_saturation || vital.spo2 }}%</td>
                                <td class="px-3 py-3 text-amber-600 font-bold">{{ vital.temperature_celsius || vital.temperature }}°</td>
                                <td class="px-3 py-3 text-xs text-slate-500 font-sans">{{ vital.user?.name || 'Unknown' }}</td>
                            </tr>
                            <tr v-if="!visit.patient.vitals?.length"><td colspan="6" class="p-4 text-center text-slate-400 italic">No history.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        <div v-if="showReviewModal" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-[60] flex items-center justify-center p-4 animate-fade-in">
            <div class="bg-white w-full max-w-lg rounded-[11px] shadow-2xl overflow-hidden border-t-4 border-red-600">
                <div class="p-6 bg-slate-50 border-b border-gray-200 flex justify-between items-center">
                    <h3 class="font-black text-xl text-slate-900 uppercase">Sign Orders</h3>
                    <button @click="showReviewModal = false"><XMarkIcon class="w-6 h-6 text-gray-400 hover:text-slate-900"/></button>
                </div>
                <div class="p-6 max-h-[50vh] overflow-y-auto bg-white">
                    <div class="space-y-4">
                        <div v-for="(item, i) in cart" :key="i" class="flex justify-between items-start pb-4 border-b border-dashed border-gray-200 last:border-0">
                            <div>
                                <div class="font-bold text-slate-900">{{ item.name }} <span class="text-gray-400 text-xs ml-1">x{{ item.quantity }}</span></div>
                                <div class="text-[10px] text-slate-500 uppercase font-bold">{{ item.department }}</div>
                                <div v-if="item.department === 'Pharmacy'" class="text-xs text-blue-600 mt-1 font-mono bg-blue-50 px-2 py-1 inline-block rounded">
                                    {{ item.dose || 'STD' }} - {{ item.frequency || 'OD' }} - {{ item.duration || 'STAT' }}
                                </div>
                            </div>
                            <div v-if="canSeePrices" class="font-mono font-bold text-slate-700">${{ (item.price * item.quantity).toFixed(2) }}</div>
                        </div>
                    </div>
                    <div v-if="canSeePrices" class="mt-6 flex justify-between items-center pt-4 border-t-2 border-slate-900">
                        <span class="font-bold text-slate-500 uppercase text-xs">Total Estimated</span>
                        <span class="font-black text-3xl text-slate-900">${{ cartTotal.toFixed(2) }}</span>
                    </div>
                </div>
                <div class="p-4 bg-gray-50 border-t border-gray-200 flex justify-end gap-3">
                    <button @click="showReviewModal = false" class="px-6 py-3 text-slate-600 font-bold text-sm uppercase hover:bg-white rounded-[8px] transition">Back</button>
                    <button @click="submitOrder" :disabled="orderForm.processing" class="px-8 py-3 bg-red-600 text-white font-black rounded-[8px] text-sm uppercase tracking-wider hover:bg-red-700 shadow-lg transition flex items-center">
                        <span v-if="orderForm.processing" class="animate-spin w-4 h-4 mr-2 border-2 border-white/30 border-t-white rounded-full"></span>
                        Confirm & Sign
                    </button>
                </div>
            </div>
        </div>

        <div v-if="showNoteModal && activeNote" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-[70] flex items-center justify-center p-4 animate-fade-in" @click.self="showNoteModal = false">
            <div class="bg-[#fdfbf7] w-full max-w-2xl h-[80vh] shadow-2xl relative rounded-[2px] overflow-hidden flex flex-col note-paper-shadow">
                <div class="h-16 border-b border-red-200 bg-white flex justify-between items-center px-8 relative z-10">
                    <div>
                        <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Clinical Note</div>
                        <div class="font-serif font-bold text-slate-800 text-lg">{{ activeNote.doctor }}</div>
                    </div>
                    <div class="text-right">
                        <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Date</div>
                        <div class="font-mono text-slate-600">{{ new Date(activeNote.date).toLocaleDateString() }}</div>
                    </div>
                    <button @click="showNoteModal = false" class="absolute top-4 right-4 text-gray-300 hover:text-red-500"><XMarkIcon class="w-6 h-6"/></button>
                </div>

                <div class="flex-1 overflow-y-auto p-8 relative note-paper-bg">
                    <div class="absolute top-0 bottom-0 left-12 w-px bg-red-300 z-0"></div>
                    <div class="relative z-10 pl-8 font-serif text-lg text-slate-800 leading-[3rem] whitespace-pre-wrap note-content">
                        {{ activeNote.content }}
                    </div>
                </div>
            </div>
        </div>

        <Modal :show="showReportModal" @close="showReportModal=false" maxWidth="4xl">
            <div class="h-[85vh] flex flex-col bg-gray-100">
                <div class="bg-white px-6 py-4 border-b flex justify-between items-center shadow-sm z-10 print:hidden">
                    <h3 class="font-bold text-gray-800 text-lg flex items-center">
                        <DocumentChartBarIcon class="w-5 h-5 mr-2 text-indigo-600"/> Lab Report Preview
                    </h3>
                    <button @click="showReportModal=false" class="text-gray-400 hover:text-gray-600"><XMarkIcon class="w-6 h-6"/></button>
                </div>
                <div class="flex-1 overflow-y-auto p-8 print:p-0">
                    <div class="bg-white shadow-xl mx-auto max-w-[210mm] min-h-[297mm] transform scale-95 origin-top border border-gray-200 print:transform-none print:shadow-none print:border-none">
                        <ReviewReport
                            v-if="reportDataMap && visit.patient"
                            :patient="visit.patient"
                            :reportData="reportDataMap"
                            printMode="new"
                        />
                    </div>
                </div>
            </div>
        </Modal>
        <!-- ADMIT MODAL (Ward Selection) -->
        <Modal :show="showAdmitModal" @close="showAdmitModal=false" maxWidth="md">
            <div class="bg-white rounded-[11px] overflow-hidden">
                <div class="p-6 bg-red-600 text-white flex justify-between items-center">
                    <h3 class="font-black text-xl uppercase tracking-wider flex items-center">
                        <ArrowRightOnRectangleIcon class="w-6 h-6 mr-3"/> Admit Patient
                    </h3>
                    <button @click="showAdmitModal = false"><XMarkIcon class="w-6 h-6 text-red-200 hover:text-white"/></button>
                </div>
                <div class="p-8">
                    <p class="text-sm text-slate-600 mb-6 leading-relaxed">
                        Send an IPD request for <span class="font-bold text-slate-900">{{ visit.patient.first_name }} {{ visit.patient.last_name }}</span>. Select the appropriate ward destination. IPD nursing staff will assign the actual bed.
                    </p>
                    
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Target Ward <span class="text-red-500">*</span></label>
                    <select v-model="admitForm.ward_name" class="w-full border-gray-300 rounded-[8px] font-bold text-slate-800 focus:ring-red-500 focus:border-red-500 shadow-sm transition h-12" required>
                        <option value="" disabled>Select Ward...</option>
                        <option v-for="ward in availableWards" :key="ward" :value="ward">{{ ward }}</option>
                    </select>

                    <div class="mt-8 flex justify-end gap-3">
                        <button @click="showAdmitModal = false" type="button" class="px-6 py-3 font-bold text-sm text-slate-500 hover:bg-slate-50 rounded-[8px] transition">Cancel</button>
                        <button @click="admitPatient" :disabled="!admitForm.ward_name || admitForm.processing" class="px-8 py-3 bg-red-600 text-white font-black text-sm uppercase rounded-[8px] shadow-lg hover:bg-red-700 transition disabled:opacity-50 disabled:cursor-not-allowed">
                            {{ admitForm.processing ? 'Sending...' : 'Send Request' }}
                        </button>
                    </div>
                </div>
            </div>
        </Modal>

        <!-- DISCHARGE MODAL -->
        <Modal :show="showDischargeModal" @close="showDischargeModal=false" maxWidth="md">
            <div class="bg-white rounded-[11px] overflow-hidden">
                <div class="p-6 bg-slate-800 text-white flex justify-between items-center">
                    <h3 class="font-black text-xl uppercase tracking-wider flex items-center">
                        <ArrowRightOnRectangleIcon class="w-6 h-6 mr-3"/> Discharge Patient
                    </h3>
                    <button @click="showDischargeModal = false"><XMarkIcon class="w-6 h-6 text-slate-400 hover:text-white"/></button>
                </div>
                <div class="p-8">
                    <p class="text-sm text-slate-600 mb-6 leading-relaxed border-b border-gray-100 pb-4">
                        You are about to discharge <span class="font-bold text-slate-900">{{ visit.patient.first_name }} {{ visit.patient.last_name }}</span>.
                    </p>

                    <!-- Safety Checklist -->
                    <div class="space-y-3 mb-6">
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Safety & Finance Checklist</label>
                        
                        <!-- Bills -->
                        <div class="flex items-center justify-between p-3 rounded-xl border" :class="(checklist?.unpaid_bills || 0) > 0 ? 'bg-amber-50 border-amber-200' : 'bg-emerald-50 border-emerald-200'">
                            <div class="flex items-center gap-2">
                                <CheckBadgeIcon class="w-4 h-4" :class="(checklist?.unpaid_bills || 0) > 0 ? 'text-amber-600' : 'text-emerald-600'"/>
                                <div>
                                    <div class="text-xs font-bold text-slate-800">Financial Settlement</div>
                                    <div class="text-[10px] text-slate-500">{{ (checklist?.unpaid_bills || 0) > 0 ? 'ER Bill remains unpaid' : 'All ER fees cleared' }}</div>
                                </div>
                            </div>
                            <span v-if="(checklist?.unpaid_bills || 0) === 0" class="text-emerald-600"><CheckBadgeIcon class="w-5 h-5" /></span>
                            <span v-else class="text-amber-600"><ExclamationTriangleIcon class="w-5 h-5" /></span>
                        </div>

                        <!-- Orders -->
                        <div class="flex items-center justify-between p-3 rounded-xl border" :class="(checklist?.pending_orders || 0) > 0 ? 'bg-amber-50 border-amber-200' : 'bg-emerald-50 border-emerald-200'">
                            <div class="flex items-center gap-2">
                                <BeakerIcon class="w-4 h-4" :class="(checklist?.pending_orders || 0) > 0 ? 'text-amber-600' : 'text-emerald-600'"/>
                                <div>
                                    <div class="text-xs font-bold text-slate-800">Clinical Clearance</div>
                                    <div class="text-[10px] text-slate-500">{{ (checklist?.pending_orders || 0) > 0 ? `${checklist.pending_orders} active orders remaining` : 'No active orders' }}</div>
                                </div>
                            </div>
                            <span v-if="(checklist?.pending_orders || 0) === 0" class="text-emerald-600"><CheckBadgeIcon class="w-5 h-5" /></span>
                            <span v-else class="text-amber-600"><ExclamationTriangleIcon class="w-5 h-5" /></span>
                        </div>
                    </div>

                    <div v-if="page.props.errors.discharge" class="p-3 bg-red-50 border border-red-200 rounded-xl text-red-700 text-xs font-bold mb-4">
                        {{ page.props.errors.discharge }}
                    </div>

                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Discharge Instructions</label>
                    <textarea v-model="dischargeForm.instructions" rows="4" class="w-full border-gray-300 rounded-[8px] font-bold text-slate-800 focus:ring-slate-500 focus:border-slate-500 shadow-sm transition" placeholder="e.g. Rest for 3 days, drink lots of fluids..."></textarea>
                    
                    <div class="mt-8 flex justify-end gap-3">
                        <button @click="showDischargeModal = false" type="button" class="px-6 py-3 font-bold text-sm text-slate-500 hover:bg-slate-50 rounded-[8px] transition">Cancel</button>
                        <button @click="confirmDischarge" :disabled="dischargeForm.processing || (checklist?.unpaid_bills || 0) > 0 || (checklist?.pending_orders || 0) > 0" class="px-8 py-3 bg-slate-800 text-white font-black text-sm uppercase rounded-[8px] shadow-lg hover:bg-slate-900 transition disabled:opacity-50 disabled:cursor-not-allowed">
                            {{ dischargeForm.processing ? 'Discharging...' : 'Confirm Discharge' }}
                        </button>
                    </div>
                </div>
            </div>
        </Modal>

        <!-- TRANSFER MODAL -->
        <Modal :show="showTransferModal" @close="showTransferModal=false" maxWidth="md">
            <div class="bg-white rounded-[11px] overflow-hidden">
                <div class="p-6 bg-blue-600 text-white flex justify-between items-center">
                    <h3 class="font-black text-xl uppercase tracking-wider flex items-center">
                        <ArrowRightOnRectangleIcon class="w-6 h-6 mr-3"/> Transfer Patient
                    </h3>
                    <button @click="showTransferModal = false"><XMarkIcon class="w-6 h-6 text-blue-200 hover:text-white"/></button>
                </div>
                <div class="p-8">
                    <p class="text-sm text-slate-600 mb-6 leading-relaxed">
                        Specify how <span class="font-bold text-slate-900">{{ visit.patient.first_name }} {{ visit.patient.last_name }}</span> will be transferred. Internal transfers automatically create a calendar appointment.
                    </p>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Transfer Type <span class="text-blue-500">*</span></label>
                            <select v-model="transferForm.transfer_type" class="w-full border-gray-300 rounded-[8px] font-bold text-slate-800 focus:ring-blue-500 focus:border-blue-500 shadow-sm transition h-12">
                                <option value="external">Outside the Hospital (External)</option>
                                <option value="internal">Clinic within the Hospital (Internal)</option>
                            </select>
                        </div>

                        <!-- External UI -->
                        <div v-if="transferForm.transfer_type === 'external'">
                            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Destination Facility <span class="text-blue-500">*</span></label>
                            <input type="text" v-model="transferForm.destination" class="w-full border-gray-300 rounded-[8px] font-bold text-slate-800 focus:ring-blue-500 focus:border-blue-500 shadow-sm transition h-12" placeholder="e.g. City General Hospital, Cardiology Dept." :required="transferForm.transfer_type === 'external'" />
                        </div>

                        <!-- Internal UI -->
                        <div v-if="transferForm.transfer_type === 'internal'" class="space-y-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Destination Clinic / Department <span class="text-blue-500">*</span></label>
                                <select v-model="transferForm.internal_clinic_id" class="w-full border-gray-300 rounded-[8px] font-bold text-slate-800 focus:ring-blue-500 focus:border-blue-500 shadow-sm transition h-12" @change="transferForm.internal_clinician_id = ''">
                                    <option value="" disabled>Select a clinic...</option>
                                    <option v-for="clinic in clinics" :key="clinic.id" :value="clinic.id">{{ clinic.name }}</option>
                                </select>
                            </div>

                            <div v-if="transferForm.internal_clinic_id">
                                <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Receiving Doctor <span class="text-blue-500">*</span></label>
                                <select v-model="transferForm.internal_clinician_id" class="w-full border-gray-300 rounded-[8px] font-bold text-slate-800 focus:ring-blue-500 focus:border-blue-500 shadow-sm transition h-12">
                                    <option value="" disabled>Select a doctor...</option>
                                    <option v-for="doc in availableTransferDoctors" :key="doc.id" :value="doc.id">Dr. {{ doc.name }}</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-8 flex justify-end gap-3 z-10 relative">
                        <button @click="showTransferModal = false" type="button" class="px-6 py-3 font-bold text-sm text-slate-500 hover:bg-slate-50 rounded-[8px] transition">Cancel</button>
                        <button @click="confirmTransfer" :disabled="transferForm.processing || (transferForm.transfer_type === 'external' && !transferForm.destination) || (transferForm.transfer_type === 'internal' && (!transferForm.internal_clinic_id || !transferForm.internal_clinician_id))" class="px-8 py-3 bg-blue-600 text-white font-black text-sm uppercase rounded-[8px] shadow-lg hover:bg-blue-700 transition disabled:opacity-50">
                            {{ transferForm.processing ? 'Transferring...' : 'Confirm Transfer' }}
                        </button>
                    </div>
                </div>
            </div>
        </Modal>

    </AuthenticatedLayout>
</template>

<style scoped>
/* --- UTILITIES --- */
.cart-input {
    @apply w-full border-gray-200 bg-white text-[10px] font-bold text-slate-700 h-6 px-2 rounded-[4px] focus:ring-0 focus:border-slate-500;
}
.vitals-label {
    @apply block text-[10px] font-black text-slate-400 uppercase mb-1 tracking-wider;
}
.vitals-input {
    @apply w-full border-gray-200 h-10 font-mono font-bold text-lg text-slate-900 px-3 focus:ring-slate-900 focus:border-slate-900 rounded-[8px];
}
.animate-fade-in {
    animation: fadeIn 0.3s ease-out;
}

/* --- LINED PAPER NOTE EFFECT --- */
.note-paper-bg {
    background-color: #fdfbf7;
    background-image: linear-gradient(#e5e7eb 1px, transparent 1px);
    background-size: 100% 3rem;
    background-position: 0 1.5rem;
}
.note-content {
    line-height: 3rem; /* Matches grid size */
}
.note-content:hover { cursor: text; }
::selection { background: #fef08a; }

/* --- PRINT --- */
@media print {
    @page { margin: 0; }
    .print-container { width: 100%; max-width: none; box-shadow: none; padding: 2cm; }
    .print\:hidden { display: none; }
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>
