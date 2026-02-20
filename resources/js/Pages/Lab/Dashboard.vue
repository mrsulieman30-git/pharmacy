<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import ResultInput from '@/Components/Lab/ResultInput.vue';
import ReviewReport from '@/Pages/Lab/Review.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import axios from 'axios';
import {
    BeakerIcon, ClockIcon, ClipboardDocumentCheckIcon,
    ExclamationTriangleIcon, CheckCircleIcon, MagnifyingGlassIcon,
    XMarkIcon, ArrowPathIcon, CubeIcon, PrinterIcon,
    ChevronDownIcon, EyeIcon, XCircleIcon,
    DocumentTextIcon, CheckIcon, UserIcon, CalendarIcon,
    ExclamationCircleIcon, HeartIcon
} from '@heroicons/vue/24/outline';

const props = defineProps({
    stats: { type: Object, default: () => ({}) },
    worklist: { type: Array, default: () => [] },
    collectedLabOrders: { type: Array, default: () => [] },
    resultsReadyOrders: { type: Array, default: () => [] },
    historyPatients: { type: Object, default: () => ({ data: [] }) },
});

// --- State ---
const search = ref('');
const historySearch = ref(''); // Specific search for History Tab
const activeTab = ref('collection');

// Modals
const showCollectionModal = ref(false);
const showEntryModal = ref(false);
const showRejectReasonModal = ref(false);
const showRejectActionModal = ref(false);
const showPreviewModal = ref(false);
const showHistorySidebar = ref(false);

// Data
const selectedCollectionIds = ref([]);
const selectedPatientGroup = ref(null);
const currentEntryItem = ref(null);
const itemToReject = ref(null);
const historyPatient = ref(null);
const historyOrders = ref([]);
const selectedHistoryIds = ref([]);
const historyDateFilter = ref(''); // Date filter for Sidebar
const isRefreshing = ref(false);

// Preview
const previewPatient = ref(null);
const previewData = ref({});

// Forms
const resultForm = useForm({ results: {}, notes: '' });
const rejectForm = useForm({ reason: '' });

// --- Helpers ---
const normalize = (t) => (t||'').toString().toLowerCase();

const calculateAge = (dob) => {
    if (!dob) return 0;
    return new Date().getFullYear() - new Date(dob).getFullYear();
};

const isPastDate = (dateString) => {
    const today = new Date().setHours(0,0,0,0);
    const orderDate = new Date(dateString).setHours(0,0,0,0);
    return orderDate < today;
};

// Safe Accessors
const getLabResult = (item) => item.lab_result || item.labResult;

const getRejectionMessage = (item) => {
    const res = getLabResult(item);
    if (!res || !res.notes) return null;
    if (res.notes.includes('[DOCTOR REJECTED')) {
        const match = res.notes.match(/REJECTED BY (DR\..*?):/);
        return match ? `${match[1]} Rejected` : 'Doctor Rejected';
    }
    return null;
};

// --- Filtering ---

// 1. Main Tabs
const filteredWorklist = computed(() => {
    const q = normalize(search.value);
    return props.worklist.filter(g => (g.patient && normalize(g.patient.first_name).includes(q)) || (g.patient && normalize(g.patient.uhid).includes(q)));
});

const filteredCollected = computed(() => {
    const q = normalize(search.value);
    return props.collectedLabOrders.filter(o => (o.patient && normalize(o.patient.first_name).includes(q)) || (o.patient && normalize(o.patient.uhid).includes(q)));
});

const filteredReady = computed(() => {
    const q = normalize(search.value);
    return props.resultsReadyOrders.filter(g => (g.patient && normalize(g.patient.first_name).includes(q)) || (g.patient && normalize(g.patient.uhid).includes(q)));
});

// 2. History Patient Search
const filteredHistoryPatients = computed(() => {
    const q = normalize(historySearch.value);
    if (!q) return props.historyPatients.data;

    return props.historyPatients.data.filter(p =>
        normalize(p.first_name).includes(q) ||
        normalize(p.last_name).includes(q) ||
        normalize(p.uhid).includes(q)
    );
});

// 3. Sidebar Order Date Filter
const filteredSidebarOrders = computed(() => {
    if (!historyDateFilter.value) return historyOrders.value;

    // Create comparison date (strip time)
    const filterTime = new Date(historyDateFilter.value).setHours(0,0,0,0);

    return historyOrders.value.filter(order => {
        // order.date format is "d M Y" from controller
        const orderTime = new Date(order.date).setHours(0,0,0,0);
        return orderTime === filterTime;
    });
});

// --- Actions ---

const refreshDashboard = () => {
    isRefreshing.value = true;
    router.reload({ onFinish: () => isRefreshing.value = false });
};

// 1. Collection
const openCollectionModal = (group) => {
    selectedPatientGroup.value = group;
    selectedCollectionIds.value = group.tubes_required.flatMap(t => t.item_ids);
    showCollectionModal.value = true;
};

const toggleCollectionId = (ids) => {
    const allPresent = ids.every(id => selectedCollectionIds.value.includes(id));
    if (allPresent) {
        selectedCollectionIds.value = selectedCollectionIds.value.filter(id => !ids.includes(id));
    } else {
        selectedCollectionIds.value = [...new Set([...selectedCollectionIds.value, ...ids])];
    }
};

const confirmCollection = () => {
    if (selectedCollectionIds.value.length === 0) return;
    router.put(route('lab.bulkUpdateStatus'), { ids: selectedCollectionIds.value, status: 'Sample Collected' }, {
        onSuccess: () => { showCollectionModal.value = false; }
    });
};

// 2. Result Entry
const openEntryModal = (item, order) => {
    if(item.status !== 'Sample Collected' && item.status !== 'Result Ready') return;

    currentEntryItem.value = { ...item, order: order };
    resultForm.reset();
    resultForm.errors = {};
    const res = getLabResult(item);

    if (item.is_panel && item.service.lab_test?.tests) {
        item.service.lab_test.tests.forEach(comp => {
            resultForm.results[comp.id] = '';
        });
    } else if (item.lab_definition) {
        resultForm.results[item.lab_definition.id] = res?.result_value || '';
    }

    // Strip rejection tags for clean editing
    resultForm.notes = res?.notes ? res.notes.replace(/\[.*?REJECTED.*?\]/g, '').trim() : '';
    showEntryModal.value = true;
};

const submitResult = () => {
    if (!currentEntryItem.value) return;
    const item = currentEntryItem.value;
    const payload = { results: {}, notes: resultForm.notes };

    if (item.is_panel) {
        item.service.lab_test.tests.forEach(comp => {
            payload.results[comp.id] = resultForm.results[comp.id];
        });
    } else {
        payload.results[item.lab_definition.id] = resultForm.results[item.lab_definition.id];
    }

    router.post(route('lab.storeResult', item.id), payload, {
        preserveScroll: true,
        onSuccess: () => showEntryModal.value = false
    });
};

// 3. Verification
const openRejectAction = (item) => {
    const results = item.lab_results || item.labResults;
    const resId = results?.[0]?.id;
    if(resId) {
        itemToReject.value = { result_id: resId };
        rejectForm.reset();
        showRejectActionModal.value = true;
    }
};

const confirmReject = () => {
    if (!itemToReject.value) return;
    rejectForm.post(route('lab.results.reject', itemToReject.value.result_id), {
        onSuccess: () => { showRejectActionModal.value = false; itemToReject.value = null; }
    });
};

const verifyResult = (item) => {
    const results = item.lab_results || item.labResults;
    const resultId = results?.[0]?.id;
    if (resultId) {
        router.post(route('lab.results.verify', resultId), {}, { preserveScroll: true });
    }
};

// 4. Preview
const openPreview = (patientGroup) => {
    previewPatient.value = patientGroup.patient;
    const orderId = patientGroup.id;
    const mappedResults = [];

    patientGroup.items.forEach(orderItem => {
        const results = orderItem.lab_results || orderItem.labResults;
        if (results && results.length > 0) {
            results.forEach(res => {
                mappedResults.push({
                    id: res.id,
                    test: res.test,
                    order_item: {
                        service: orderItem.service,
                        order: { appointment: { clinician: { name: 'Preview Mode' } } }
                    },
                    order_item_id: orderItem.id,
                    result_value: res.result_value,
                    flag: res.flag,
                    units: res.units,
                    reference_range: res.reference_range,
                    notes: res.notes,
                    created_at: res.created_at
                });
            });
        }
    });

    previewData.value = { [orderId]: mappedResults };
    showPreviewModal.value = true;
};

// 5. History Sidebar
const openHistory = async (patient) => {
    historyPatient.value = patient;
    showHistorySidebar.value = true;
    historyOrders.value = [];
    selectedHistoryIds.value = [];
    historyDateFilter.value = ''; // Reset filter
    try {
        const res = await axios.get(route('lab.patient.history', patient.id));
        historyOrders.value = res.data;
    } catch (e) { console.error(e); }
};

const printHistory = () => {
    if(selectedHistoryIds.value.length) {
        window.open(route('lab.review', {
            patientId: historyPatient.value.id,
            selected_ids: selectedHistoryIds.value
        }), '_blank');
    }
};
</script>

<template>
    <Head title="Lab Dashboard" />
    <AuthenticatedLayout>

        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 flex items-center">
                    <BeakerIcon class="w-6 h-6 mr-2 text-indigo-600"/> Laboratory
                </h2>
                <div class="flex gap-3">
                    <Link :href="route('blood-bank.index')" class="px-4 py-2 bg-red-50 border border-red-200 rounded-lg text-sm font-bold flex items-center shadow-sm text-red-700 hover:bg-red-100 transition">
                        <HeartIcon class="w-4 h-4 mr-2"/> Blood Bank
                    </Link>
                    <Link :href="route('lab-inventory.index')" class="px-4 py-2 bg-white border rounded-lg text-sm font-bold flex items-center shadow-sm text-gray-700 hover:bg-gray-50">
                        <CubeIcon class="w-4 h-4 mr-2"/> Inventory
                    </Link>
                    <button @click="refreshDashboard" class="p-2 hover:bg-gray-100 rounded-full border bg-white shadow-sm transition" :class="{'animate-spin': isRefreshing}">
                        <ArrowPathIcon class="w-5 h-5 text-gray-500"/>
                    </button>
                </div>
            </div>
        </template>

        <div class="py-6 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-200 flex flex-wrap gap-4 justify-between items-center">
                <div class="flex gap-6 text-sm font-medium text-gray-600">
                    <div class="flex items-center"><span class="w-2.5 h-2.5 rounded-full bg-blue-500 mr-2"></span> Collect: <b class="ml-1 text-gray-900">{{ stats.pending }}</b></div>
                    <div class="flex items-center"><span class="w-2.5 h-2.5 rounded-full bg-yellow-500 mr-2"></span> Entry: <b class="ml-1 text-gray-900">{{ stats.collected }}</b></div>
                    <div class="flex items-center"><span class="w-2.5 h-2.5 rounded-full bg-red-500 mr-2"></span> Verify: <b class="ml-1 text-gray-900">{{ stats.verify }}</b></div>
                </div>
                <div class="relative w-full md:w-80" v-if="activeTab !== 'history'">
                    <MagnifyingGlassIcon class="w-5 h-5 absolute left-3 top-2.5 text-gray-400"/>
                    <input v-model="search" type="text" placeholder="Search patient..." class="pl-10 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                </div>
            </div>

            <div class="bg-white rounded-t-2xl border-b border-gray-200 flex overflow-x-auto shadow-sm">
                <button @click="activeTab='collection'" class="tab-btn" :class="activeTab==='collection'?'active text-blue-600 border-blue-500 bg-blue-50':''">
                    <ClockIcon class="w-5 h-5"/> Pending
                </button>
                <button @click="activeTab='entry'" class="tab-btn" :class="activeTab==='entry'?'active text-yellow-600 border-yellow-500 bg-yellow-50':''">
                    <ClipboardDocumentCheckIcon class="w-5 h-5"/> Result Entry
                </button>
                <button @click="activeTab='verify'" class="tab-btn" :class="activeTab==='verify'?'active text-red-600 border-red-500 bg-red-50':''">
                    <ExclamationTriangleIcon class="w-5 h-5"/> Verification
                    <span v-if="stats.verify > 0" class="ml-2 bg-red-100 text-red-800 text-xs px-2 py-0.5 rounded-full font-bold">{{ stats.verify }}</span>
                </button>
                <button @click="activeTab='history'" class="tab-btn" :class="activeTab==='history'?'active text-green-600 border-green-500 bg-green-50':''">
                    <CheckCircleIcon class="w-5 h-5"/> History
                </button>
            </div>

            <div class="bg-white rounded-b-2xl shadow-sm border border-t-0 border-gray-200 min-h-[500px] p-6 bg-gray-50/30 relative">

                <div v-if="activeTab === 'collection'" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <div v-for="group in filteredWorklist" :key="group.id"
                         class="bg-white border rounded-xl p-5 shadow-sm hover:shadow-md flex flex-col justify-between transition group">
                        <div class="mb-3 border-b pb-2">
                            <h4 class="font-bold text-gray-900 text-lg" v-if="group.patient">{{ group.patient.first_name }} {{ group.patient.last_name }}</h4>
                            <p class="text-xs text-gray-500 font-mono mt-1" v-if="group.patient">{{ group.patient.uhid }}</p>
                        </div>
                        <div class="flex-1 space-y-2 mb-4">
                            <div v-for="(t,i) in group.tubes_required" :key="i" class="flex items-start gap-3 text-xs bg-gray-50 p-2 rounded border border-gray-100">
                                <span :class="t.color" class="block w-4 h-4 rounded-full border border-black/10 shadow-sm shrink-0" :title="t.type"></span>
                                <div><span class="font-bold text-gray-800 block mb-0.5">{{ t.type }}</span><span class="text-gray-500 leading-tight block">{{ t.tests.join(', ') }}</span></div>
                            </div>
                        </div>
                        <div class="text-center"><button @click="openCollectionModal(group)" class="w-full text-xs font-bold text-white bg-blue-600 py-2 rounded hover:bg-blue-700 transition flex justify-center items-center">Collect Samples <ArrowPathIcon class="w-3 h-3 ml-2"/></button></div>
                    </div>
                    <div v-if="filteredWorklist.length === 0" class="col-span-full text-center py-12 text-gray-400"><ClockIcon class="w-12 h-12 mb-2 opacity-20 inline-block"/> <p>No pending collections.</p></div>
                </div>

                <div v-if="activeTab === 'entry'" class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                    <div v-for="order in filteredCollected" :key="order.id" class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                        <div class="bg-gray-50 p-4 border-b border-gray-100 flex justify-between items-start">
                            <div>
                                <h4 class="font-bold text-gray-900 text-base" v-if="order.patient">{{ order.patient.first_name }} {{ order.patient.last_name }}</h4>
                                <div class="flex items-center text-xs text-gray-500 mt-1 gap-2">
                                    <span class="font-mono bg-white px-1 rounded border border-gray-200">{{ order.patient?.uhid }}</span>
                                    <span>{{ calculateAge(order.patient?.date_of_birth) }} Yrs / {{ order.patient?.gender }}</span>
                                </div>
                                <div class="text-xs text-indigo-600 mt-1 flex items-center font-medium"><UserIcon class="w-3 h-3 mr-1"/> Ref: Dr. {{ order.appointment?.clinician?.name || 'Self Request' }}</div>
                            </div>
                            <div class="flex flex-col items-end">
                                <span class="text-xs text-gray-400 font-mono">{{ new Date(order.created_at).toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'}) }}</span>
                                <span v-if="isPastDate(order.created_at)" class="mt-1 text-[10px] bg-red-100 text-red-700 px-1.5 py-0.5 rounded flex items-center font-bold"><CalendarIcon class="w-3 h-3 mr-1"/> {{ new Date(order.created_at).toLocaleDateString() }}</span>
                            </div>
                        </div>

                        <div class="p-4 grid grid-cols-2 sm:grid-cols-3 gap-3">
                            <div v-for="item in order.items" :key="item.id"
                                 @click="openEntryModal(item, order)"
                                 class="p-3 rounded-lg border text-center transition cursor-pointer flex flex-col justify-between min-h-[80px] relative overflow-hidden"
                                 :class="{
                                     'bg-white border-blue-200 hover:border-blue-400 hover:shadow-md': item.status === 'Sample Collected',
                                     'bg-yellow-50 border-yellow-200 hover:border-yellow-400': item.status === 'Result Ready',
                                     'bg-gray-100 border-gray-200 text-gray-400 cursor-not-allowed opacity-70': item.status === 'Pending',
                                     'bg-green-50 border-green-200 cursor-not-allowed opacity-80': item.status === 'Completed'
                                 }">

                                <div v-if="getLabResult(item)?.flag === 'Rejected' && !getRejectionMessage(item)" class="absolute top-1 right-1 text-red-500 animate-pulse"><ExclamationTriangleIcon class="w-4 h-4"/></div>

                                <div v-if="getRejectionMessage(item)" class="absolute top-1 right-1 text-red-600 animate-pulse bg-red-100 rounded px-1 text-[10px] font-bold border border-red-200 z-10 flex items-center shadow-sm">
                                    <ExclamationCircleIcon class="w-3 h-3 mr-1"/> {{ getRejectionMessage(item) }}
                                </div>

                                <div v-if="item.status === 'Pending'" class="flex justify-end"><ClockIcon class="w-3 h-3 text-gray-400" title="Collection Pending"/></div>
                                <span class="text-xs font-bold leading-tight" :class="item.status==='Pending'?'text-gray-500':'text-gray-800'">{{ item.service.name }}</span>
                                <div class="mt-2">
                                    <span v-if="item.status === 'Sample Collected'" class="text-[9px] uppercase font-bold text-blue-600 bg-blue-100 px-1.5 py-0.5 rounded">Enter</span>
                                    <span v-else-if="item.status === 'Result Ready'" class="text-[9px] uppercase font-bold text-yellow-700 bg-yellow-100 px-1.5 py-0.5 rounded">Edit</span>
                                    <span v-else-if="item.status === 'Pending'" class="text-[9px] uppercase font-bold text-gray-500">Wait</span>
                                    <span v-else class="text-[9px] uppercase font-bold text-green-700">Done</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div v-if="filteredCollected.length === 0" class="col-span-full text-center py-16 text-gray-400"><ClipboardDocumentCheckIcon class="w-12 h-12 mb-2 opacity-20 inline-block"/> <p>No tests pending result entry.</p></div>
                </div>

                <div v-if="activeTab === 'verify'" class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div v-for="(group, idx) in filteredReady" :key="idx" class="bg-white border border-gray-200 rounded-xl shadow-sm hover:shadow-md transition overflow-hidden">
                        <div class="bg-red-50 p-4 border-b border-red-100 flex justify-between items-center" v-if="group.patient">
                            <div><h4 class="font-bold text-gray-900 text-lg">{{ group.patient.first_name }} {{ group.patient.last_name }}</h4><div class="flex items-center gap-2 mt-0.5"><p class="text-xs text-gray-600"><span class="font-mono bg-white px-1 rounded border border-red-100">{{ group.patient.uhid }}</span></p><span v-if="group.pending_items_count > 0" class="flex items-center text-[10px] text-orange-700 font-bold bg-orange-100 px-1.5 py-0.5 rounded border border-orange-200"><ExclamationTriangleIcon class="w-3 h-3 mr-1"/> {{ group.pending_items_count }} Pending Collection</span></div></div>
                            <button @click="openPreview(group)" class="flex items-center text-xs font-bold text-gray-700 bg-white border border-gray-300 px-3 py-2 rounded-lg hover:bg-gray-50 shadow-sm"><EyeIcon class="w-4 h-4 mr-1.5 text-gray-500"/> Preview</button>
                        </div>
                        <div class="divide-y divide-gray-100 max-h-96 overflow-y-auto">
                            <div v-for="item in group.items" :key="item.id" class="p-4 flex items-center justify-between hover:bg-gray-50 transition-colors">
                                <div class="flex-1"><div class="font-bold text-gray-800 text-sm mb-1.5">{{ item.service.name }}</div><div v-if="(item.lab_results || item.labResults) && (item.lab_results || item.labResults).length > 0" class="space-y-1.5"><div v-for="res in (item.lab_results || item.labResults)" :key="res.id" class="flex justify-between items-center text-xs border-b border-dashed border-gray-100 pb-1 last:border-0"><span class="text-gray-600">{{ res.test.name }}</span><div class="flex items-center"><span class="font-bold text-gray-900 mr-2">{{ res.result_value }}</span><span v-if="res.flag && res.flag !== 'Normal'" class="px-1.5 py-0.5 rounded text-[9px] uppercase font-bold" :class="res.flag.includes('Critical') ? 'bg-red-100 text-red-800' : 'bg-orange-100 text-orange-800'">{{ res.flag }}</span></div></div></div><div v-else class="text-xs text-gray-400 italic">Processing...</div></div>
                                <div class="flex items-center gap-2 ml-4 self-start mt-1"><button @click="openRejectAction(item)" class="p-2 text-red-500 hover:bg-red-50 rounded-full transition"><XCircleIcon class="w-6 h-6"/></button><button @click="verifyResult(item)" class="p-2 text-green-500 hover:bg-green-50 rounded-full transition"><CheckCircleIcon class="w-6 h-6"/></button></div>
                            </div>
                        </div>
                    </div>
                    <div v-if="filteredReady.length === 0" class="col-span-full text-center py-16 text-gray-400"><CheckCircleIcon class="w-12 h-12 mb-2 opacity-20"/> <p>All results verified.</p></div>
                </div>

                <div v-if="activeTab === 'history'" class="bg-white border rounded-xl overflow-hidden shadow-sm">
                    <div class="p-4 border-b bg-gray-50 flex justify-between items-center">
                        <div class="relative w-full max-w-md">
                            <MagnifyingGlassIcon class="w-5 h-5 absolute left-3 top-2.5 text-gray-400"/>
                            <input v-model="historySearch" type="text" placeholder="Search history by Name or UHID..." class="pl-10 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                        <div class="text-xs text-gray-500 italic ml-4">Showing most recent test results</div>
                    </div>

                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-50 uppercase text-xs text-gray-500 border-b"><tr><th class="p-4 pl-6">Patient</th><th class="p-4 text-center">Total Completed Tests</th><th class="p-4 text-right">Latest Test Date</th><th class="p-4 text-right pr-6">Action</th></tr></thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="p in filteredHistoryPatients" :key="p.id" @click="openHistory(p)" class="hover:bg-blue-50 cursor-pointer transition group">
                                <td class="p-4 pl-6"><div class="font-bold text-gray-900">{{ p.first_name }} {{ p.last_name }}</div><div class="text-xs text-gray-500 font-mono">{{ p.uhid }}</div></td>
                                <td class="p-4 text-center"><span class="bg-green-100 text-green-800 px-3 py-1 rounded-full text-xs font-bold border border-green-200">{{ p.completed_tests_count }}</span></td>
                                <td class="p-4 text-right text-gray-500 font-mono text-xs">{{ new Date(p.latest_test_date || p.updated_at).toLocaleDateString() }}</td>
                                <td class="p-4 text-right pr-6"><span class="text-blue-600 font-bold text-xs flex justify-end items-center opacity-0 group-hover:opacity-100 transition-opacity">View History <ArrowPathIcon class="w-3 h-3 ml-1 transform -rotate-90"/></span></td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="p-4 border-t bg-gray-50 flex justify-between items-center" v-if="props.historyPatients.prev_page_url || props.historyPatients.next_page_url"><Link v-if="props.historyPatients.prev_page_url" :href="props.historyPatients.prev_page_url" class="text-xs font-bold text-gray-600">&larr; Previous</Link><div v-else></div><Link v-if="props.historyPatients.next_page_url" :href="props.historyPatients.next_page_url" class="text-xs font-bold text-gray-600">Next &rarr;</Link></div>
                </div>
            </div>
        </div>

        <Modal :show="showCollectionModal" @close="showCollectionModal=false">
            <div class="p-6"><h3 class="text-lg font-bold mb-4">Select Tubes Collected</h3><p class="text-xs text-gray-500 mb-4">Uncheck tubes not collected now.</p><div class="space-y-2 mb-6 max-h-60 overflow-y-auto border-t border-b py-2"><div v-if="selectedPatientGroup"><div v-for="(t, idx) in selectedPatientGroup.tubes_required" :key="idx" class="flex items-center p-3 border rounded-lg hover:bg-gray-50 cursor-pointer transition select-none" @click="toggleCollectionId(t.item_ids)" :class="t.item_ids.every(id => selectedCollectionIds.includes(id)) ? 'border-blue-300 bg-blue-50' : 'border-gray-200'"><input type="checkbox" :checked="t.item_ids.every(id => selectedCollectionIds.includes(id))" class="rounded border-gray-300 text-blue-600 mr-3 pointer-events-none h-5 w-5"><span :class="t.color" class="w-4 h-4 rounded-full border border-black/10 mr-3 shadow-sm flex-shrink-0"></span><div><div class="text-sm font-bold text-gray-800">{{ t.type }}</div><div class="text-xs text-gray-500">{{ t.tests.join(', ') }}</div></div></div></div></div><div class="flex justify-end gap-3"><button @click="showCollectionModal=false" class="px-4 py-2 border rounded-lg text-gray-600 hover:bg-gray-50 font-medium">Cancel</button><button @click="confirmCollection" class="px-4 py-2 bg-blue-600 text-white rounded-lg font-bold hover:bg-blue-700 shadow-sm">Confirm Selected</button></div></div>
        </Modal>

        <Modal :show="showEntryModal" @close="showEntryModal=false" maxWidth="2xl">
            <div class="p-6">
                <div class="flex justify-between items-center mb-6 border-b pb-4"><div><h3 class="text-lg font-bold text-gray-900">{{ currentEntryItem?.service?.name }}</h3><p class="text-xs text-gray-500" v-if="currentEntryItem?.is_panel">Panel Entry Mode</p></div><button @click="showEntryModal=false" class="text-gray-400 hover:text-gray-600"><XMarkIcon class="w-6 h-6"/></button></div>
                <div v-if="currentEntryItem">
                    <div v-if="currentEntryItem.is_panel && currentEntryItem.service.lab_test?.tests" class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-4">
                        <div v-for="comp in currentEntryItem.service.lab_test.tests" :key="comp.id" class="flex flex-col">
                            <label class="text-xs font-bold text-gray-500 uppercase mb-1 flex justify-between">{{ comp.name }}<span class="text-[10px] text-gray-400">{{ comp.units }}</span></label>
                            <div v-if="comp.result_type === 'select'"><select v-model="resultForm.results[comp.id]" class="w-full border-gray-300 rounded-lg text-sm shadow-sm focus:ring-indigo-500"><option value="" disabled>Select...</option><option v-for="opt in comp.result_config?.options" :key="opt" :value="opt">{{ opt }}</option></select></div>
                            <div v-else-if="comp.result_type === 'text'"><textarea v-model="resultForm.results[comp.id]" rows="1" class="w-full border-gray-300 rounded-lg text-sm shadow-sm"></textarea></div>
                            <div v-else><ResultInput v-model="resultForm.results[comp.id]" :test="comp" :patient-age="calculateAge(currentEntryItem.order.patient.date_of_birth)" :patient-gender="currentEntryItem.order.patient.gender" /></div>
                        </div>
                    </div>
                    <div v-else-if="currentEntryItem.lab_definition" class="max-w-md mx-auto">
                        <label class="text-xs font-bold text-gray-500 uppercase mb-1">Result Value</label>
                        <div v-if="currentEntryItem.lab_definition.result_type === 'select'"><select v-model="resultForm.results[currentEntryItem.lab_definition.id]" class="w-full border-gray-300 rounded-lg text-sm shadow-sm focus:ring-indigo-500"><option value="" disabled>Select Result...</option><option v-for="opt in currentEntryItem.lab_definition.result_config?.options" :key="opt" :value="opt">{{ opt }}</option></select></div>
                        <div v-else-if="currentEntryItem.lab_definition.result_type === 'text'"><textarea v-model="resultForm.results[currentEntryItem.lab_definition.id]" rows="3" class="w-full border-gray-300 rounded-lg text-sm shadow-sm"></textarea></div>
                        <div v-else><ResultInput v-model="resultForm.results[currentEntryItem.lab_definition.id]" :test="currentEntryItem.lab_definition" :patient-age="calculateAge(currentEntryItem.order.patient.date_of_birth)" :patient-gender="currentEntryItem.order.patient.gender" :autofocus="true" /></div>
                    </div>
                    <div class="mt-8 flex items-center justify-between pt-4 border-t"><input v-model="resultForm.notes" placeholder="Internal notes..." class="text-sm border-gray-300 rounded-lg w-full md:w-1/2 bg-gray-50 shadow-sm"><button @click="submitResult" class="px-6 py-2 bg-indigo-600 text-white rounded-lg text-sm font-bold hover:bg-indigo-700 shadow-sm transition flex items-center"><CheckCircleIcon class="w-5 h-5 mr-2"/> Save Results</button></div>
                </div>
            </div>
        </Modal>

        <Modal :show="showRejectActionModal" @close="showRejectActionModal=false" maxWidth="sm"> <div class="p-6"><h3 class="text-lg font-bold mb-4 text-red-600">Reject Result</h3><textarea v-model="rejectForm.reason" class="w-full border-gray-300 rounded-lg p-3" placeholder="Reason..."></textarea><div class="flex justify-end gap-3 mt-4"><button @click="showRejectActionModal=false" class="px-4 py-2 border rounded-lg">Cancel</button><button @click="confirmReject" class="px-4 py-2 bg-red-600 text-white rounded-lg">Confirm</button></div></div> </Modal>

        <Modal :show="showPreviewModal" @close="showPreviewModal=false" maxWidth="4xl"> <div class="h-[85vh] flex flex-col bg-gray-100"><div class="bg-white px-6 py-4 border-b flex justify-between items-center shadow-sm z-10"><h3 class="font-bold text-gray-800 text-lg flex items-center"><DocumentTextIcon class="w-5 h-5 mr-2 text-indigo-600"/> Preview</h3><button @click="showPreviewModal=false" class="text-gray-400 hover:text-gray-600"><XMarkIcon class="w-6 h-6"/></button></div><div class="flex-1 overflow-y-auto p-8"><div class="bg-white shadow-xl mx-auto max-w-[210mm] min-h-[297mm] transform scale-95 origin-top border border-gray-200"><ReviewReport v-if="previewPatient && previewData" :patient="previewPatient" :reportData="previewData" printMode="new"/></div></div></div> </Modal>

        <div v-if="showHistorySidebar" class="fixed inset-0 z-50 flex justify-end">
            <div class="absolute inset-0 bg-black/30 backdrop-blur-sm" @click="showHistorySidebar=false"></div>
            <div class="relative bg-white w-full max-w-lg h-full shadow-2xl p-0 flex flex-col animate-slide-in">
                <div class="bg-gray-900 text-white p-6 flex justify-between items-start"><div><h2 class="text-xl font-bold">{{ historyPatient?.first_name }} {{ historyPatient?.last_name }}</h2><p class="text-sm opacity-70 mt-1 font-mono">{{ historyPatient?.uhid }}</p></div><button @click="showHistorySidebar=false"><XMarkIcon class="w-6 h-6"/></button></div>

                <div class="p-3 bg-gray-50 border-b flex items-center justify-between">
                    <span class="text-xs font-bold text-gray-500 uppercase">Filter Date:</span>
                    <input type="date" v-model="historyDateFilter" class="text-xs border-gray-300 rounded p-1.5 focus:ring-indigo-500">
                </div>

                <div class="flex-1 overflow-y-auto p-6 space-y-6">
                    <div v-if="filteredSidebarOrders.length === 0" class="text-center text-gray-400 py-10 italic">No tests found for this date.</div>
                    <div v-for="order in filteredSidebarOrders" :key="order.id" class="border-l-2 border-gray-200 pl-4 relative">
                        <div class="absolute -left-[9px] top-0 w-4 h-4 bg-white rounded-full border-4 border-gray-300"></div>
                        <div class="mb-3 flex justify-between"><span class="font-bold text-sm bg-gray-100 px-2 py-1 rounded">{{ order.date }}</span><span class="text-xs text-gray-500 font-mono flex items-center"><ClockIcon class="w-3 h-3 mr-1"/>{{ order.time }}</span></div><div class="text-xs text-gray-400 mb-2 pl-1 flex items-center"><UserIcon class="w-3 h-3 mr-1"/> Dr. {{ order.doctor }}</div><div class="space-y-2"><div v-for="t in order.tests" :key="t.id" class="flex items-center justify-between p-3 border rounded-lg cursor-pointer hover:border-blue-400 transition" @click="!selectedHistoryIds.includes(t.id)?selectedHistoryIds.push(t.id):selectedHistoryIds=selectedHistoryIds.filter(id=>id!==t.id)" :class="selectedHistoryIds.includes(t.id) ? 'border-blue-500 bg-blue-50' : 'bg-white'"><div class="flex items-center gap-3"><input type="checkbox" :checked="selectedHistoryIds.includes(t.id)" class="rounded border-gray-300 text-blue-600 pointer-events-none"><span class="text-sm font-bold text-gray-700">{{ t.name }}</span></div><CheckIcon class="w-4 h-4 text-green-500"/></div></div>
                    </div>
                </div>
                <div class="mt-4 border-t pt-4 p-6"><button @click="printHistory" class="w-full bg-indigo-600 text-white py-3 rounded-lg font-bold hover:bg-indigo-700 shadow-sm disabled:opacity-50 flex justify-center items-center"><PrinterIcon class="w-5 h-5 mr-2"/> Print Selected</button></div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped> .tab-btn { @apply flex-1 py-4 text-sm font-medium text-center border-b-2 transition gap-2 border-transparent text-gray-500 hover:bg-gray-50 flex justify-center items-center; } .tab-btn.active { @apply font-bold bg-white border-blue-500 text-blue-600; } @keyframes slide-in { from { transform: translateX(100%); } to { transform: translateX(0); } } .animate-slide-in { animation: slide-in 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards; } </style>
