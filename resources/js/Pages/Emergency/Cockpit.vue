<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import axios from 'axios'; // Ensure axios is available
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
    services: Array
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
// 1. Clinical Notes Form
const noteForm = useForm({
    doctor_notes: props.visit.doctor_notes || '',
    assigned_doctor_id: props.visit.assigned_doctor_id || ''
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
        doctor: props.visit.doctor?.name || 'Duty Doctor',
        content: props.visit.doctor_notes
    };
    showNoteModal.value = true;
};

// View Result Report (Updated to fetch data)
const viewReport = async (item) => {
    activeReport.value = null; // Clear previous
    showReportModal.value = true;

    // Check if we have the result data attached (unlikely in list view) or need to fetch
    try {
        // We use the endpoint defined in LabController to get the structured result object
        const response = await axios.get(route('lab.report.data', item.id));
        activeReport.value = response.data; // This contains { ...item, lab_result: { ... } }
    } catch (error) {
        console.error("Failed to fetch report", error);
        // Fallback or error state handling
        activeReport.value = item; // Show basic info even if fetch fails
    }
};

// Print Report
const printReport = () => {
    window.print();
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
                            <select v-model="noteForm.assigned_doctor_id" class="w-full mb-3 border-gray-200 rounded-[8px] text-sm bg-gray-50 focus:ring-slate-500 focus:border-slate-500">
                                <option value="" disabled>Select Attending Doctor...</option>
                                <option v-for="doc in doctors" :key="doc.id" :value="doc.id">Dr. {{ doc.name }}</option>
                            </select>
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
                                    <div class="text-xs font-bold text-slate-800 uppercase">{{ visit.doctor?.name || 'Duty Doctor' }}</div>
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
                        <button class="w-full py-4 bg-red-600 hover:bg-red-700 text-white font-bold rounded-[8px] shadow-lg mb-3 flex items-center justify-center transition transform active:scale-[0.98] group">
                            <ArrowRightOnRectangleIcon class="w-5 h-5 mr-2 group-hover:translate-x-1 transition"/> Admit Patient
                        </button>
                        <div class="grid grid-cols-2 gap-3">
                            <button class="py-3 border border-gray-300 rounded-[8px] font-bold text-gray-600 text-xs uppercase hover:bg-gray-50 transition">Discharge</button>
                            <button class="py-3 border border-gray-300 rounded-[8px] font-bold text-gray-600 text-xs uppercase hover:bg-gray-50 transition">Transfer</button>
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
                            <span class="text-slate-500 font-bold">Status:</span>
                            <span class="font-bold uppercase" :class="visit.bill?.status === 'Paid' ? 'text-green-600' : 'text-red-500'">
                                {{ visit.bill?.status || 'Unpaid' }}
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
                             class="flex justify-between items-center p-3 rounded-[8px] hover:bg-slate-50 cursor-pointer border border-transparent hover:border-slate-200 transition group"
                             @click="addToCart(service)">
                            <div>
                                <div class="font-bold text-slate-800 text-sm">{{ service.name }}</div>
                                <div class="text-[10px] text-slate-400 font-mono">{{ service.code }}</div>
                            </div>
                            <div class="flex items-center gap-3">
                                <span v-if="canSeePrices" class="text-xs font-mono font-bold text-slate-600">${{ service.price }}</span>
                                <div class="w-8 h-8 rounded-full bg-gray-100 flex items-center justify-center group-hover:bg-slate-900 group-hover:text-white transition">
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

        <div v-if="showReportModal && activeReport" class="fixed inset-0 bg-white z-[100] overflow-y-auto animate-fade-in">
            <div class="max-w-[210mm] mx-auto bg-white min-h-[297mm] flex flex-col print-container relative shadow-2xl print:shadow-none print:m-0 print:w-full">

                <div class="px-10 pt-10 pb-4 relative z-10 flex-1">
                    <!-- Header -->
                    <header class="border-b-2 border-gray-900 pb-4 mb-6 relative">
                        <div class="text-center flex flex-col items-center justify-center mb-4">
                            <h1 class="text-3xl font-black text-gray-900 uppercase tracking-tighter leading-none">City General Hospital</h1>
                            <div class="text-xs font-bold text-indigo-900 uppercase tracking-widest mt-1">Department of Pathology & Laboratory Medicine</div>
                            <p class="text-[10px] text-gray-500 mt-1">123 Health Avenue, Medical District • +1 (555) 012-3456</p>
                        </div>
                    </header>

                    <!-- Patient Info -->
                    <div class="bg-gray-50 rounded-lg p-3 border-l-4 border-gray-900 print:bg-transparent print:border-gray-300 mb-8">
                        <div class="grid grid-cols-2 gap-x-8 gap-y-1 text-sm">
                            <div class="flex justify-between border-b border-gray-200 pb-0.5 print:border-gray-100">
                                <span class="text-[10px] uppercase font-bold text-gray-500">Patient Name</span>
                                <span class="font-bold text-gray-900">{{ visit.patient.first_name }} {{ visit.patient.last_name }}</span>
                            </div>
                            <div class="flex justify-between border-b border-gray-200 pb-0.5 print:border-gray-100">
                                <span class="text-[10px] uppercase font-bold text-gray-500">Lab Ref / ID</span>
                                <span class="font-bold text-gray-900 font-mono">{{ activeReport.lab_result?.id || activeReport.id }}</span>
                            </div>
                            <div class="flex justify-between border-b border-gray-200 pb-0.5 print:border-gray-100">
                                <span class="text-[10px] uppercase font-bold text-gray-500">Age / Gender</span>
                                <span class="font-bold text-gray-900">{{ visit.patient.age }} / {{ visit.patient.gender }}</span>
                            </div>
                            <div class="flex justify-between border-b border-gray-200 pb-0.5 print:border-gray-100">
                                <span class="text-[10px] uppercase font-bold text-gray-500">Collection Date</span>
                                <span class="font-bold text-gray-900">{{ new Date(activeReport.date || activeReport.created_at).toLocaleString() }}</span>
                            </div>
                            <div class="flex justify-between border-b border-gray-200 pb-0.5 print:border-gray-100">
                                <span class="text-[10px] uppercase font-bold text-gray-500">Referring Dr.</span>
                                <span class="font-bold text-gray-900">{{ activeReport.doctor || 'Duty Doctor' }}</span>
                            </div>
                            <div class="flex justify-between border-b border-gray-200 pb-0.5 print:border-gray-100">
                                <span class="text-[10px] uppercase font-bold text-gray-500">UHID</span>
                                <span class="font-bold text-gray-900">{{ visit.patient.uhid }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Results Table -->
                    <div class="mb-4">
                        <div class="mb-1 pl-2 border-l-4 border-indigo-600 bg-indigo-50/30 print:bg-transparent print:border-l-2 print:border-black">
                            <h4 class="text-sm font-bold text-indigo-900 uppercase tracking-wide print:text-black">{{ activeReport.service?.name }}</h4>
                        </div>

                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="border-b-2 border-gray-300 text-[10px] text-gray-500 font-bold uppercase">
                                    <th class="py-1 pl-2 w-[45%]">Test Name</th>
                                    <th class="py-1 text-center w-[20%]">Result</th>
                                    <th class="py-1 w-[15%] pl-2">Unit</th>
                                    <th class="py-1 w-[20%] pl-2">Ref. Range</th>
                                </tr>
                            </thead>
                            <tbody class="font-mono text-gray-700 text-sm">
                                <template v-if="activeReport.lab_result?.items && activeReport.lab_result.items.length">
                                    <tr v-for="res in activeReport.lab_result.items" :key="res.id" class="border-b border-gray-100 last:border-0">
                                        <td class="py-2 pl-2 align-top font-sans font-medium text-gray-800">
                                            {{ res.parameter_name }}
                                        </td>
                                        <td class="py-2 align-top text-center whitespace-nowrap">
                                            <div class="flex items-center justify-center gap-1.5">
                                                <span v-if="res.is_abnormal" class="text-[9px] font-sans font-bold uppercase tracking-tighter px-1 rounded-sm border bg-red-100 text-red-800 border-red-200 print:border-black print:text-black leading-none py-0.5">
                                                    Flag
                                                </span>
                                                <span class="font-bold text-gray-900 text-sm">{{ res.result_value }}</span>
                                            </div>
                                        </td>
                                        <td class="py-2 align-top text-gray-600 text-xs pl-2 pt-2 font-sans">{{ res.unit }}</td>
                                        <td class="py-2 align-top text-gray-600 text-[10px] pl-2 pt-2">{{ res.reference_range || '-' }}</td>
                                    </tr>
                                </template>
                                <template v-else-if="activeReport.lab_result">
                                     <tr class="border-b border-gray-100 last:border-0">
                                        <td class="py-2 pl-2 align-top font-sans font-medium text-gray-800">
                                            {{ activeReport.service?.name }}
                                        </td>
                                        <td class="py-2 align-top text-center whitespace-nowrap">
                                             <span class="font-bold text-gray-900 text-sm">{{ activeReport.lab_result.result_value || 'N/A' }}</span>
                                        </td>
                                        <td class="py-2 align-top text-gray-600 text-xs pl-2 pt-2 font-sans">{{ activeReport.lab_result.unit }}</td>
                                        <td class="py-2 align-top text-gray-600 text-[10px] pl-2 pt-2">{{ activeReport.lab_result.reference_range || '-' }}</td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>

                         <div v-if="activeReport.lab_result?.comments" class="mt-4 pt-2 border-t border-gray-100">
                            <span class="block text-[10px] font-bold text-gray-400 uppercase">Comments</span>
                            <p class="text-xs text-gray-600 italic font-sans">{{ activeReport.lab_result.comments }}</p>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="px-10 pb-10 pt-4 mt-auto">
                    <div class="border-t-2 border-gray-200 pt-2 flex justify-between items-end print:border-gray-400">
                        <div class="text-[9px] text-gray-400 print:text-black w-1/3">
                            <p class="uppercase font-bold text-gray-600 mb-0.5 print:text-black">End of Report</p>
                            <p>Printed: {{ new Date().toLocaleString() }}</p>
                        </div>
                        <div class="text-center w-1/3">
                            <p class="text-[10px] italic">Electronically validated.</p>
                        </div>
                        <div class="text-right w-1/3">
                            <p class="text-[9px] uppercase font-bold text-gray-500 print:text-black">Authorized Signature</p>
                            <div class="h-8 mt-1 font-bold text-xs text-gray-800">{{ activeReport.lab_result?.verifier?.name || 'Lab Admin' }}</div>
                        </div>
                    </div>
                </div>

                <div class="fixed top-8 right-8 flex flex-col gap-2 print:hidden z-50">
                    <button @click="printReport" class="px-4 py-3 bg-gray-900 text-white rounded-xl shadow-2xl font-bold hover:bg-black flex items-center justify-center uppercase text-xs tracking-wider transition transform hover:-translate-y-1">
                        <PrinterIcon class="w-5 h-5 mr-2"/> Print
                    </button>
                    <button @click="showReportModal = false" class="px-4 py-2 bg-white border border-gray-200 rounded-xl shadow-lg font-bold text-gray-600 hover:bg-gray-50 uppercase text-xs tracking-wider transition text-center">
                        Close
                    </button>
                </div>
            </div>
        </div>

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
