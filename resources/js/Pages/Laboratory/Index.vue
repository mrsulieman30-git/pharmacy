<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import Pagination from '@/Components/Pagination.vue';
import TubeIcon from '@/Components/Lab/TubeIcon.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, computed, watch, onMounted, nextTick } from 'vue';
import axios from 'axios';
import { debounce } from 'lodash';
import {
  BeakerIcon,
  ClipboardDocumentCheckIcon,
  CheckCircleIcon,
  ExclamationTriangleIcon,
  PrinterIcon,
  XMarkIcon,
  CubeIcon,
  ArrowPathIcon,
  DocumentTextIcon,
  CalendarDaysIcon,
  ChevronRightIcon,
  MagnifyingGlassIcon,
  ChevronDownIcon,
  FlagIcon,
  XCircleIcon,
  QuestionMarkCircleIcon,
  BuildingOfficeIcon,
  FireIcon,
  ClockIcon,
  UserIcon,
  HeartIcon,
  PlusCircleIcon,
  EyeIcon,
  DocumentMagnifyingGlassIcon
} from '@heroicons/vue/24/solid';

// --- Props Definition ---
const props = defineProps({
  patientQueue: { type: Object, default: () => ({ data: [], links: [] }) },
  resultsReadyOrders: { type: Array, default: () => [] },
  printingQueue: { type: Array, default: () => [] },
  historyPatients: { type: Object, default: () => ({ data: [] }) },
  filters: { type: Object, default: () => ({}) }
});

// --- UI State Management ---
const activeTab = ref('worklist');
const showPatientModal = ref(false);
const showPanelModal = ref(false);
const showUrineModal = ref(false);
const showCollectionModal = ref(false);
const showRejectModal = ref(false);
const showPrintModal = ref(false);
const showLabModal = ref(false);
const searchTerm = ref(props.filters.search || '');

// Flash Message State
const flashMessage = ref(null);
const flashType = ref('success');

// Rejection Logic State
const rejectItemId = ref(null);
const rejectReason = ref('');

// Keyboard Navigation Refs
const inputRefs = ref([]);

// Active Patient Context (Worklist)
const activePatientId = ref(null);
const activePatientGroup = computed(() => {
    if (!activePatientId.value || !props.patientQueue.data) return null;
    return props.patientQueue.data.find(g => g.patient.id === activePatientId.value) || null;
});

// Panel Entry Context
const activePanelItem = ref(null);
const formValues = ref({});

// UI Expansion States
const expandedVerifyIds = ref([]);
const expandedHistoryIds = ref([]);

// Sample Collection Selection State
const selectedTubeKeys = ref([]);
const expandedTubeKeys = ref([]);

// --- Urine Analysis State ---
const activeUrineItem = ref(null);
const urineForm = ref({
    macroscopic: { color: 'Yellow', appearance: 'Clear', deposit: 'Nil' },
    chemical: { reaction_ph: '6.0', specific_gravity: '1.015', protein: 'Nil', glucose: 'Nil', ketone: 'Nil', bilirubin: 'Nil', blood: 'Nil', nitrite: 'Negative', urobilinogen: 'Normal', leukocyte: 'Nil' },
    microscopic: { pus_cells: '0-2', rbcs: '0-1', epithelial_cells: 'Few', casts: 'Nil', crystals: 'Nil', others: [] },
    notes: ''
});

// Static Urine Data Options
const urineColors = ['Colorless', 'Straw', 'Yellow', 'Amber', 'Red', 'Brown', 'Orange'];
const urineAppearances = ['Clear', 'Hazy', 'Cloudy', 'Turbid', 'Bloody'];
const urineStrips = ['protein', 'glucose', 'ketone', 'bilirubin', 'blood', 'nitrite', 'leukocyte'];
const urineStripOptions = ['Nil', 'Trace', '+', '++', '+++', '++++'];

// --- Print & History State ---
const selectedPrintPatient = ref(null);
const printDetails = ref([]);
const printLoading = ref(false);

const historyDetails = ref(null);
const historyLoading = ref(false);
const selectedHistoryIds = ref([]);
const selectedHistoryPatient = ref(null);
const historyMode = ref('today');
const historyDays = ref(30);
const historySingleDate = ref(new Date().toISOString().split('T')[0]);
const historyStartDate = ref('');
const historyEndDate = ref('');
const showRangeInputs = ref(false);

// --- Lab Explorer Modal State ---
const labHistoryLoading = ref(false);
const labHistoryData = ref([]);
const labHistorySearch = ref('');
const labFilterDate = ref(new Date().toISOString().split('T')[0]);
const labFilterMode = ref('today');

// --- SECURE DRAFT LOGIC ---
const getStorageKey = () => activePatientId.value ? `lab_results_draft_${activePatientId.value}` : null;

const loadDrafts = () => {
    const key = getStorageKey();
    if (!key) return;
    const saved = localStorage.getItem(key);
    if (saved) {
        try {
            const drafts = JSON.parse(saved);
            Object.keys(drafts).forEach(k => { formValues.value[k] = drafts[k]; });
        } catch (e) { console.error("Draft error", e); }
    }
};

watch(formValues, (newVal) => {
    const key = getStorageKey();
    if (key) localStorage.setItem(key, JSON.stringify(newVal));
}, { deep: true });

const clearDrafts = (keysToRemove) => {
    const key = getStorageKey();
    if (!key) return;
    const currentDrafts = JSON.parse(localStorage.getItem(key) || '{}');
    if(keysToRemove) keysToRemove.forEach(k => delete currentDrafts[k]);
    localStorage.setItem(key, JSON.stringify(currentDrafts));
};

// --- Utilities & Calculations ---
const showFlash = (msg, type='success') => {
    flashMessage.value = msg;
    flashType.value = type;
    setTimeout(() => { flashMessage.value = null; }, 3000);
};

const getPatientAge = (dob) => {
    if (!dob) return 0;
    return Math.abs(new Date(Date.now() - new Date(dob).getTime()).getUTCFullYear() - 1970);
};

const formatTimeAgo = (dateString) => {
    if (!dateString) return '';
    const date = new Date(dateString);
    const now = new Date();
    const seconds = Math.floor((now - date) / 1000);

    if (seconds < 60) return 'just now';
    const minutes = Math.floor(seconds / 60);
    if (minutes < 60) return `${minutes}m ago`;
    const hours = Math.floor(seconds / 3600);
    if (hours < 24) return `${hours}h ago`;
    const days = Math.floor(seconds / 86400);
    if (days < 7) return `${days}d ago`;
    return date.toLocaleDateString();
};

const formatDateTime = (dateString) => {
    if (!dateString) return '';
    return new Date(dateString).toLocaleString('en-US', {
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        hour12: true
    });
};

const findRange = (item, componentTest = null) => {
    if (!item || !item.order || !item.order.patient) return null;
    const patient = item.order.patient;
    const age = getPatientAge(patient.date_of_birth);
    const gender = patient.gender;

    let ranges = [];
    if (componentTest) {
        ranges = componentTest.reference_ranges || componentTest.referenceRanges || [];
    } else {
        if (item.service && (item.service.lab_test || item.service.labTest)) {
            const testDef = item.service.lab_test || item.service.labTest;
            ranges = testDef.reference_ranges || testDef.referenceRanges || [];
        }
    }

    if (!ranges || ranges.length === 0) return null;

    return ranges.find(r => {
        const min = parseFloat(r.age_min);
        const max = parseFloat(r.age_max);
        const g = r.gender;
        return age >= min && age <= max && (g === 'All' || g === gender);
    });
};

const calculateFlag = (value, item, componentTest = null) => {
    if (!value || isNaN(value)) return 'Normal';
    const val = parseFloat(value);
    const match = findRange(item, componentTest);
    if (!match) return 'Normal';

    if (match.critical_low && val <= parseFloat(match.critical_low)) return 'Critical Low';
    if (match.critical_high && val >= parseFloat(match.critical_high)) return 'Critical High';
    if (match.range_low && val < parseFloat(match.range_low)) return 'Low';
    if (match.range_high && val > parseFloat(match.range_high)) return 'High';
    return 'Normal';
};

const getFlagColor = (flag) => {
    if (!flag || flag === 'Normal') return 'text-gray-700 bg-gray-100';
    if (String(flag).toLowerCase().includes('critical')) return 'text-red-700 bg-red-100 font-bold animate-pulse';
    if (['High', 'Low'].includes(flag)) return 'text-yellow-700 bg-yellow-100 font-bold';
    return 'text-green-700 bg-green-50';
};

const getFlagIconClass = (flag) => {
    if (!flag || flag === 'Normal') return 'hidden';
    const f = String(flag).toLowerCase();
    if (f.includes('critical')) return 'text-red-600';
    if (f === 'high' || f === 'low') return 'text-yellow-500';
    return 'hidden';
};

const aggregatedTubes = computed(() => {
    if (!activePatientGroup.value) return [];
    const tubesMap = {};
    activePatientGroup.value.orders.forEach(item => {
        if (item.status === 'Pending') {
            const testDef = item.service.lab_test || {};
            const key = `${testDef.tube_type || 'Generic'}-${testDef.tube_color || 'Unknown'}`;
            if (!tubesMap[key]) {
                tubesMap[key] = { key, type: testDef.tube_type||'Generic', color: testDef.tube_color||'Unknown', tests: [] };
            }
            tubesMap[key].tests.push(item.service.name);
        }
    });
    return Object.values(tubesMap);
});

const getInputType = (testDef) => {
    if (!testDef) return 'text';
    return testDef.result_type || 'text';
};

const focusNextInput = (event) => {
    const inputs = Array.from(document.querySelectorAll('input:not([disabled]), select:not([disabled]), textarea:not([disabled])'));
    const index = inputs.indexOf(event.target);
    if (index !== -1 && index < inputs.length - 1) inputs[index + 1].focus();
};

// --- Worklist Modal Actions ---
const openPatientModal = (group) => {
    activePatientId.value = group.patient.id;
    formValues.value = {};
    loadDrafts();
    group.orders.forEach(item => {
        if (!item.is_panel && !formValues.value[item.id]) {
            formValues.value[item.id] = { value: '', notes: '', flag: 'Normal' };
        }
    });
    showPatientModal.value = true;
    inputRefs.value = [];
};

const openPanelModal = (item) => {
    activePanelItem.value = item;
    if (item.panel_components) {
        item.panel_components.forEach(comp => {
            const key = `panel-${item.id}-${comp.id}`;
            if (!formValues.value[key]) {
                formValues.value[key] = { value: '', notes: '', flag: 'Normal', lab_test_id: comp.id, order_item_id: item.id };
            }
        });
    }
    showPanelModal.value = true;
    inputRefs.value = [];
};

const closePanelModal = () => showPanelModal.value = false;

// --- Urine Analysis Modal Logic ---
const openUrineModal = (item) => {
    activeUrineItem.value = item;
    urineForm.value = {
        macroscopic: { color: 'Yellow', appearance: 'Clear', deposit: 'Nil' },
        chemical: { reaction_ph: '6.0', specific_gravity: '1.015', protein: 'Nil', glucose: 'Nil', ketone: 'Nil', bilirubin: 'Nil', blood: 'Nil', nitrite: 'Negative', urobilinogen: 'Normal', leukocyte: 'Nil' },
        microscopic: { pus_cells: '0-2', rbcs: '0-1', epithelial_cells: 'Few', casts: 'Nil', crystals: 'Nil', others: [] },
        notes: ''
    };

    if (formValues.value[item.id]?.value && formValues.value[item.id].value.startsWith('{')) {
        try {
            const parsed = JSON.parse(formValues.value[item.id].value);
            if (parsed.macroscopic) urineForm.value = parsed;
        } catch(e) { console.error("Error parsing urine data", e); }
    }
    showUrineModal.value = true;
};

const addUrineOther = () => urineForm.value.microscopic.others.push({ name: '', density: '+' });
const removeUrineOther = (idx) => urineForm.value.microscopic.others.splice(idx, 1);

const saveUrineResult = () => {
    const resultString = JSON.stringify(urineForm.value);
    formValues.value[activeUrineItem.value.id] = { value: resultString, flag: 'Normal', notes: urineForm.value.notes };
    showUrineModal.value = false;
    showFlash('Urine analysis staged for saving.');
};

// --- Collection Actions ---
const openCollectionModal = () => {
    if (aggregatedTubes.value.length === 0) { alert("No pending samples to collect."); return; }
    selectedTubeKeys.value = aggregatedTubes.value.map(t => t.key);
    expandedTubeKeys.value = [];
    showCollectionModal.value = true;
};

const confirmCollection = () => {
    const ids = activePatientGroup.value.orders.filter(o => o.status === 'Pending').map(o => o.id);
    if (ids.length === 0) return;

    router.put(route('lab.bulkUpdateStatus'), { ids: ids, status: 'Sample Collected' }, {
        preserveScroll: true,
        onSuccess: () => { showCollectionModal.value = false; showFlash('Samples Collected Successfully'); }
    });
};

// --- Save All Results (Commit to DB) ---
const saveAllResults = () => {
    if (!activePatientGroup.value) return;
    const payload = [];
    const keysSaved = [];

    activePatientGroup.value.orders.forEach(item => {
        if (!item.is_panel) {
            const input = formValues.value[item.id];
            if (input && input.value) {
                payload.push({ order_item_id: item.id, value: input.value, flag: calculateFlag(input.value, item), notes: input.notes, lab_test_id: null });
                keysSaved.push(item.id);
            }
        } else if (item.is_panel && item.panel_components) {
            item.panel_components.forEach(comp => {
                const key = `panel-${item.id}-${comp.id}`;
                const input = formValues.value[key];
                if (input && input.value) {
                    payload.push({ order_item_id: item.id, lab_test_id: comp.id, value: input.value, flag: calculateFlag(input.value, item, comp), notes: input.notes });
                    keysSaved.push(key);
                }
            });
        }
    });

    if (payload.length === 0) { alert("No results entered to save."); return; }

    router.post(route('lab.results.bulk'), { results: payload }, {
        preserveScroll: true,
        onSuccess: () => { showPatientModal.value = false; showPanelModal.value = false; showUrineModal.value = false; clearDrafts(keysSaved); showFlash('Results Saved Successfully'); }
    });
};

// --- Verification & Rejection ---
const toggleVerifyExpand = (itemId) => {
    if (expandedVerifyIds.value.includes(itemId)) expandedVerifyIds.value = expandedVerifyIds.value.filter(id => id !== itemId);
    else expandedVerifyIds.value.push(itemId);
};

const verifyOrder = (orderItem) => {
    router.post(route('lab.orders.verify', orderItem.id), {}, { preserveScroll: true, onSuccess: () => showFlash('Panel Verified Successfully', 'success') });
};

const openRejectModal = (id) => { rejectItemId.value = id; rejectReason.value = ''; showRejectModal.value = true; };
const confirmReject = () => {
    if (!rejectReason.value) { alert('Please provide a reason.'); return; }
    router.post(route('lab.results.reject', rejectItemId.value), { reason: rejectReason.value }, { preserveScroll: true, onSuccess: () => { showRejectModal.value = false; showFlash('Result Rejected', 'error'); }});
};

// --- Printing & Preview Logic ---
const selectPrintPatient = async (patient) => {
    selectedPrintPatient.value = patient;
    printLoading.value = true;
    try {
        const res = await axios.get(route('lab.getPrintableResults', patient.id));
        printDetails.value = res.data;
    } catch (e) { console.error(e); } finally { printLoading.value = false; }
};

const printReport = (patientId) => {
    // CRITICAL FIX: Changed parameter to patientId for Ziggy routing
    const win = window.open(route('lab.review', { patientId: patientId, mode: 'new' }), '_blank');
    if (win) {
        const timer = setInterval(() => {
            if (win.closed) {
                clearInterval(timer);
                if(confirm("Did the report print successfully? Click OK to mark as completed and remove from queue.")) {
                     axios.post(route('lab.markPrinted'), { patient_id: patientId }).then(() => {
                        selectedPrintPatient.value = null; // Clear view
                        router.reload({ only: ['printingQueue', 'historyPatients'] });
                    });
                }
            }
        }, 1000);
    }
};

// --- History Tab Logic ---
const toggleHistoryExpand = (orderItemId) => {
    if (expandedHistoryIds.value.includes(orderItemId)) expandedHistoryIds.value = expandedHistoryIds.value.filter(id => id !== orderItemId);
    else expandedHistoryIds.value.push(orderItemId);
};

const fetchHistory = async () => {
    if (!selectedHistoryPatient.value) return;
    historyLoading.value = true;
    const params = { filter_type: historyMode.value };
    if (historyMode.value === 'days') params.days = historyDays.value;
    else if (historyMode.value === 'single') params.date = historySingleDate.value;
    else if (historyMode.value === 'range') { params.start_date = historyStartDate.value; params.end_date = historyEndDate.value; }

    try {
        const response = await axios.get(route('lab.patient.history', selectedHistoryPatient.value.id), { params });
        historyDetails.value = response.data;
    } catch (e) { console.error(e); } finally { historyLoading.value = false; }
};

const selectHistoryPatient = (patient) => {
    selectedHistoryPatient.value = patient;
    historyMode.value = 'today';
    fetchHistory();
};

const toggleHistorySelection = (panel) => {
    const allSelected = panel.results.every(r => selectedHistoryIds.value.includes(r.id));
    panel.results.forEach(r => {
        if (allSelected) selectedHistoryIds.value = selectedHistoryIds.value.filter(id => id !== r.id);
        else { if (!selectedHistoryIds.value.includes(r.id)) selectedHistoryIds.value.push(r.id); }
    });
};

const printSelectedHistory = () => {
    if (selectedHistoryIds.value.length > 0) {
        // CRITICAL FIX: Changed parameter to patientId for Ziggy routing
        window.open(route('lab.review', { patientId: selectedHistoryPatient.value.id, mode: 'all', ids: selectedHistoryIds.value.join(',') }), '_blank');
    }
};

const printHistoryToday = () => {
    if (selectedHistoryPatient.value) {
        // CRITICAL FIX: Changed parameter to patientId for Ziggy routing
        window.open(route('lab.review', { patientId: selectedHistoryPatient.value.id, mode: 'today' }), '_blank');
    }
};

const refresh = () => router.reload();

const toggleRangeInputs = () => {
    showRangeInputs.value = !showRangeInputs.value;
    if(!showRangeInputs.value) { historyMode.value = 'days'; fetchHistory(); }
    else { historyMode.value = 'range'; }
};

const performSearch = debounce(() => {
    router.get(route('lab.index'), { search: searchTerm.value }, { preserveState: true, preserveScroll: true, only: ['historyPatients', 'patientQueue', 'resultsReadyOrders', 'printingQueue'] });
}, 500);

watch(searchTerm, performSearch);
</script>

<template>
  <Head title="Laboratory Worklist" />
  <AuthenticatedLayout>
    <div v-if="flashMessage" class="fixed top-4 right-4 z-[10000] px-6 py-3 rounded-lg shadow-xl font-bold text-white transform transition-all duration-500 ease-out animate-slide-in"
         :class="flashType === 'success' ? 'bg-green-600' : 'bg-red-600'">
        <div class="flex items-center">
            <CheckCircleIcon v-if="flashType === 'success'" class="w-5 h-5 mr-2"/>
            <XCircleIcon v-else class="w-5 h-5 mr-2"/>
            {{ flashMessage }}
        </div>
    </div>

    <div class="py-4 max-w-[98%] mx-auto">

      <div class="flex flex-col md:flex-row justify-between items-center mb-4 gap-4 px-2">
        <div class="flex items-center gap-4">
             <h2 class="text-2xl font-bold text-gray-800 flex items-center"><BeakerIcon class="w-7 h-7 text-indigo-600 mr-2"/> Laboratory Operations</h2>
             <Link :href="route('blood-bank.index')" class="bg-red-50 text-red-700 px-3 py-1 rounded-lg text-sm font-bold border border-red-200 hover:bg-red-100 transition flex items-center shadow-sm">
                <PlusCircleIcon class="w-4 h-4 mr-2"/> Blood Bank
             </Link>
        </div>
        <div class="flex items-center gap-3">
            <div class="relative">
                <input v-model="searchTerm" id="globalSearch" name="globalSearch" type="text" placeholder="Search Patient / Test / UHID..." class="pl-9 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 text-sm w-64 shadow-sm">
                <div class="absolute left-3 top-2.5 text-gray-400"><MagnifyingGlassIcon class="w-5 h-5" /></div>
            </div>
            <Link :href="route('lab-inventory.index')" class="bg-white border border-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium flex items-center hover:bg-gray-50 shadow-sm">
                <CubeIcon class="w-4 h-4 mr-2"/> Inventory
            </Link>
            <button @click="refresh" class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-indigo-700 flex items-center shadow-sm transition">
                <ArrowPathIcon class="w-4 h-4 mr-2"/> Refresh
            </button>
        </div>
      </div>

      <div class="border-b border-gray-200 mb-4 px-2">
        <nav class="-mb-px flex space-x-8">
          <button @click="activeTab='worklist'" :class="activeTab==='worklist' ? 'border-indigo-600 text-indigo-600 border-b-2' : 'text-gray-500 hover:text-gray-700'" class="py-3 px-1 font-bold transition flex items-center"><ClipboardDocumentCheckIcon class="w-5 h-5 mr-1"/> Worklist ({{ patientQueue.data ? patientQueue.data.length : 0 }})</button>
          <button @click="activeTab='verify'" :class="activeTab==='verify' ? 'border-indigo-600 text-indigo-600 border-b-2' : 'text-gray-500 hover:text-gray-700'" class="py-3 px-1 font-bold transition flex items-center"><CheckCircleIcon class="w-5 h-5 mr-1"/> Verify ({{ resultsReadyOrders.length }})</button>
          <button @click="activeTab='printing'" :class="activeTab==='printing' ? 'border-indigo-600 text-indigo-600 border-b-2' : 'text-gray-500 hover:text-gray-700'" class="py-3 px-1 font-bold transition flex items-center"><PrinterIcon class="w-5 h-5 mr-1"/> Print Queue ({{ printingQueue.length }})</button>
          <button @click="activeTab='history'" :class="activeTab==='history' ? 'border-indigo-600 text-indigo-600 border-b-2' : 'text-gray-500 hover:text-gray-700'" class="py-3 px-1 font-bold transition flex items-center"><CalendarDaysIcon class="w-5 h-5 mr-1"/> History Repository</button>
        </nav>
      </div>

      <div v-if="activeTab === 'worklist'">
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 px-2">
            <div v-for="group in patientQueue.data" :key="group.patient.id" @click="openPatientModal(group)"
                 class="bg-white rounded-xl shadow-sm hover:shadow-xl cursor-pointer border border-gray-200 p-5 relative overflow-hidden transition transform hover:-translate-y-1"
                 :class="group.is_urgent ? 'ring-2 ring-red-500' : ''">

                <div class="absolute left-0 top-0 bottom-0 w-1.5" :class="group.status_summary === 'Pending' ? 'bg-amber-400' : 'bg-indigo-500'"></div>

                <div v-if="group.is_urgent" class="absolute top-0 right-0 bg-red-600 text-white px-2 py-0.5 text-[10px] font-black uppercase rounded-bl-lg flex items-center z-10 shadow-sm">
                    <FireIcon class="w-3 h-3 mr-1"/> URGENT
                </div>

                <div class="pl-2 mt-2">
                <div class="flex-1 min-w-0 flex justify-between items-start">
                    <div>
                        <h3 class="text-lg font-black text-gray-900 tracking-tight">{{ group.patient.first_name }} {{ group.patient.last_name }}</h3>
                        <p class="text-xs text-gray-500 font-mono mt-0.5">{{ group.patient.uhid }}</p>
                    </div>
                    <div class="text-right flex flex-col items-end shrink-0" v-if="group.created_at">
                        <span class="text-[10px] font-black uppercase text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded-full mb-1 flex items-center">
                            <ClockIcon class="w-2.5 h-2.5 mr-1" /> {{ formatTimeAgo(group.created_at) }}
                        </span>
                        <span class="text-[9px] text-gray-400 font-semibold tracking-tight">{{ formatDateTime(group.created_at) }}</span>
                    </div>
                </div>

                    <div v-if="group.orders.some(o => o.is_delayed)" class="mt-2 flex items-center text-red-600 text-xs font-bold animate-pulse">
                        <ExclamationTriangleIcon class="w-4 h-4 mr-1"/> Collection Delayed
                    </div>

                    <div class="mt-4 bg-gray-50 p-2.5 rounded-lg text-sm text-gray-600 font-medium border border-gray-100 flex justify-between items-center">
                        <span class="font-bold">Requested Tests</span>
                        <span class="bg-white shadow-sm border border-gray-200 text-gray-800 px-2.5 py-0.5 rounded-full text-xs font-black">{{ group.orders.length }}</span>
                    </div>
                </div>
            </div>
          </div>

          <div class="mt-6 px-2" v-if="props.patientQueue.links && props.patientQueue.links.length > 3">
             <Pagination :links="props.patientQueue.links" />
          </div>

          <div v-if="!patientQueue.data || patientQueue.data.length === 0" class="text-center py-32 bg-white rounded-2xl border border-dashed border-gray-300 mx-2 shadow-sm">
             <BeakerIcon class="w-16 h-16 text-gray-200 mx-auto mb-4"/>
             <p class="text-gray-500 font-bold text-lg">No pending patients found in worklist.</p>
             <p class="text-gray-400 text-sm mt-1">Take a break or check the inventory.</p>
          </div>
      </div>

      <div v-if="activeTab === 'verify'" class="bg-white shadow-sm rounded-2xl overflow-hidden border border-gray-200 h-[82vh] flex flex-col mx-2">
        <div class="overflow-y-auto flex-1">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50 sticky top-0 z-10 shadow-sm">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-black text-gray-500 uppercase tracking-widest">Patient / UHID</th>
                        <th class="px-6 py-4 text-left text-xs font-black text-gray-500 uppercase tracking-widest">Test / Panel</th>
                        <th class="px-6 py-4 text-left text-xs font-black text-gray-500 uppercase tracking-widest">Primary Result</th>
                        <th class="px-6 py-4 text-right text-xs font-black text-gray-500 uppercase tracking-widest">Pathologist Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <template v-for="item in resultsReadyOrders" :key="item.id">
                        <tr class="hover:bg-slate-50 cursor-pointer transition-colors group" @click="toggleVerifyExpand(item.id)">
                            <td class="px-6 py-4">
                                <div class="text-sm font-black text-gray-900">{{ item.order.patient.first_name }} {{ item.order.patient.last_name }}</div>
                                <div class="text-xs font-mono text-gray-500 mt-0.5">{{ item.order.patient.uhid }}</div>
                            </td>
                            <td class="px-6 py-4 text-sm font-bold text-gray-700 flex items-center h-full mt-2">
                                <ChevronRightIcon class="w-4 h-4 mr-2 text-gray-400 group-hover:text-indigo-600 transition-transform duration-200" :class="{'rotate-90 text-indigo-600': expandedVerifyIds.includes(item.id)}"/>
                                {{ item.service.name }}
                            </td>
                            <td class="px-6 py-4">
                                <span v-if="item.lab_results?.length > 1" class="bg-indigo-50 border border-indigo-100 text-indigo-700 px-3 py-1 rounded-lg text-xs font-bold shadow-sm">
                                    {{ item.lab_results.length }} Components (Click to View)
                                </span>
                                <span v-else class="font-mono font-black text-lg text-gray-800">
                                    {{ item.lab_results?.[0]?.result_value ?? '-' }}
                                    <span class="text-xs font-bold text-gray-400 ml-1">{{ item.lab_results?.[0]?.units }}</span>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right flex justify-end gap-2">
                                <button @click.stop="verifyOrder(item)" class="bg-green-600 text-white px-4 py-2 rounded-lg text-sm font-bold hover:bg-green-700 transition shadow-sm flex items-center">
                                    <CheckCircleIcon class="w-4 h-4 mr-1.5"/> Verify
                                </button>
                                <button @click.stop="openRejectModal(item.lab_results?.[0]?.id)" class="bg-white border border-red-200 text-red-600 px-4 py-2 rounded-lg text-sm font-bold hover:bg-red-50 transition shadow-sm">Reject</button>
                            </td>
                        </tr>
                        <tr v-if="expandedVerifyIds.includes(item.id)" class="bg-slate-50/50">
                            <td colspan="4" class="px-6 py-4 border-l-4 border-l-indigo-500">
                                <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm">
                                    <table class="w-full text-sm">
                                        <thead class="bg-slate-100 border-b border-slate-200 text-slate-500"><tr><th class="px-5 py-3 text-left font-bold uppercase tracking-wider text-xs">Component</th><th class="px-5 py-3 text-left font-bold uppercase tracking-wider text-xs">Result</th><th class="px-5 py-3 text-left font-bold uppercase tracking-wider text-xs w-24">Flag</th><th class="px-5 py-3 text-left font-bold uppercase tracking-wider text-xs">Normal Range</th></tr></thead>
                                        <tbody class="divide-y divide-slate-100">
                                            <tr v-for="res in item.lab_results" :key="res.id" class="hover:bg-slate-50 transition">
                                                <td class="px-5 py-3 font-bold text-gray-800">{{ res.test?.name || 'Main Result' }}</td>
                                                <td class="px-5 py-3 font-mono font-black text-gray-900">{{ res.result_value }} <span class="text-gray-400 font-medium text-xs">{{ res.units }}</span></td>
                                                <td class="px-5 py-3">
                                                    <span class="px-2.5 py-1 rounded font-black text-[10px] uppercase tracking-wider border shadow-sm" :class="getFlagColor(res.flag)">{{ res.flag }}</span>
                                                </td>
                                                <td class="px-5 py-3 text-gray-500 font-medium">{{ res.reference_range || '-' }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <tr v-if="resultsReadyOrders.length === 0"><td colspan="4" class="text-center py-32 text-gray-400 flex flex-col items-center"><CheckCircleIcon class="w-16 h-16 mb-4 text-gray-200"/><span class="text-lg font-bold text-gray-500">All caught up!</span><span class="text-sm mt-1">No results waiting for verification.</span></td></tr>
                </tbody>
            </table>
        </div>
      </div>

      <div v-if="activeTab === 'printing'" class="bg-gray-100 rounded-2xl shadow-sm border border-gray-200 overflow-hidden mx-2 flex h-[82vh]">
          <div class="w-1/4 min-w-[300px] border-r bg-white flex flex-col">
              <div class="p-5 border-b bg-gray-50">
                  <h3 class="font-black text-gray-800 uppercase tracking-widest text-sm flex items-center"><PrinterIcon class="w-5 h-5 mr-2 text-indigo-600"/> Print Queue</h3>
              </div>
              <div class="overflow-y-auto flex-1 p-2 space-y-1">
                  <div v-for="p in printingQueue" :key="p.id" @click="selectPrintPatient(p)"
                       class="p-4 rounded-xl cursor-pointer transition-all duration-200 flex items-center gap-4"
                       :class="selectedPrintPatient?.id===p.id ? 'bg-indigo-600 text-white shadow-md' : 'hover:bg-indigo-50 bg-white border border-transparent hover:border-indigo-100 text-gray-800'">
                      <div class="h-10 w-10 rounded-full flex items-center justify-center font-black text-lg shadow-sm" :class="selectedPrintPatient?.id===p.id ? 'bg-white text-indigo-600' : 'bg-indigo-100 text-indigo-700'">
                          {{ p.first_name.charAt(0) }}
                      </div>
                      <div>
                          <div class="font-bold">{{ p.first_name }} {{ p.last_name }}</div>
                          <div class="text-[10px] font-mono opacity-80">{{ p.uhid }}</div>
                      </div>
                  </div>
                  <div v-if="printingQueue.length === 0" class="p-8 text-center text-gray-400 font-bold mt-10">
                      Queue is completely clear.
                  </div>
              </div>
          </div>

          <div class="flex-1 bg-slate-200/50 flex flex-col relative overflow-hidden">
              <div v-if="selectedPrintPatient" class="absolute top-0 left-0 right-0 p-4 bg-white/80 backdrop-blur border-b z-10 flex justify-between items-center shadow-sm">
                  <div>
                      <span class="text-xs font-black text-gray-500 uppercase tracking-widest">Document Status</span>
                      <div class="font-bold text-green-600 flex items-center mt-0.5"><CheckCircleIcon class="w-4 h-4 mr-1"/> Verified & Ready</div>
                  </div>
                  <button @click="printReport(selectedPrintPatient.id)" class="bg-gray-900 text-white px-6 py-2.5 rounded-xl text-sm font-bold flex items-center shadow-lg hover:bg-black hover:scale-105 transition-transform duration-200">
                      <PrinterIcon class="w-5 h-5 mr-2"/> Print Official Report
                  </button>
              </div>

              <div class="flex-1 overflow-y-auto p-10 pt-28 pb-20 flex justify-center custom-scrollbar">
                  <div class="bg-white shadow-2xl rounded-sm w-full max-w-[800px] min-h-[1131px] p-12 relative flex flex-col border border-gray-200">

                      <div class="border-b-4 border-gray-900 pb-6 mb-8 flex justify-between items-start">
                          <div>
                              <h1 class="text-3xl font-black text-gray-900 tracking-tighter uppercase">Laboratory Report</h1>
                              <p class="text-sm font-bold text-gray-500 mt-1 uppercase tracking-widest">Confidential Medical Record</p>
                          </div>
                          <div class="text-right">
                              <h2 class="text-xl font-black text-indigo-700 uppercase">Hospital Medical Center</h2>
                              <p class="text-xs text-gray-500 font-medium">123 Health Ave, Medical District<br>Contact: +1 800 123 4567</p>
                          </div>
                      </div>

                      <div class="grid grid-cols-2 gap-4 bg-gray-50 border border-gray-200 p-5 rounded-lg mb-8">
                          <div>
                              <p class="text-[10px] uppercase font-black text-gray-400 tracking-wider">Patient Name</p>
                              <p class="text-base font-bold text-gray-900">{{ selectedPrintPatient.first_name }} {{ selectedPrintPatient.last_name }}</p>
                          </div>
                          <div>
                              <p class="text-[10px] uppercase font-black text-gray-400 tracking-wider">MRN / UHID</p>
                              <p class="text-base font-mono font-bold text-gray-900">{{ selectedPrintPatient.uhid }}</p>
                          </div>
                          <div>
                              <p class="text-[10px] uppercase font-black text-gray-400 tracking-wider">Report Date</p>
                              <p class="text-sm font-medium text-gray-700">{{ new Date().toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' }) }}</p>
                          </div>
                      </div>

                      <div v-if="printLoading" class="flex-1 flex items-center justify-center text-gray-400 animate-pulse font-bold">Loading Data...</div>
                      <div v-else class="flex-1">
                          <div v-for="(grp, idx) in printDetails" :key="idx" class="mb-8">
                              <div class="bg-gray-800 text-white px-4 py-2 font-black uppercase tracking-widest text-sm flex justify-between items-center rounded-t-lg">
                                  <span>{{ grp.service_name }}</span>
                                  <span class="text-[10px] text-gray-300 font-mono font-normal">Verified: {{ grp.verified_at }}</span>
                              </div>
                              <table class="w-full text-sm border-x border-b border-gray-200">
                                  <thead class="bg-gray-100 text-xs text-gray-500 uppercase font-black">
                                      <tr><th class="px-4 py-2 text-left">Test Name</th><th class="px-4 py-2 text-left">Result</th><th class="px-4 py-2 text-left w-20">Flag</th><th class="px-4 py-2 text-right">Normal Range</th></tr>
                                  </thead>
                                  <tbody class="divide-y divide-gray-100">
                                      <tr v-for="res in grp.results" :key="res.id" class="hover:bg-gray-50">
                                          <td class="px-4 py-3 font-bold text-gray-800">{{ res.test_name }}</td>
                                          <td class="px-4 py-3 font-mono font-black" :class="getFlagColor(res.flag).includes('red') ? 'text-red-600' : 'text-gray-900'">
                                              {{ res.result_value }} <span class="text-xs font-medium text-gray-500">{{ res.units }}</span>
                                          </td>
                                          <td class="px-4 py-3">
                                              <span v-if="res.flag !== 'Normal'" class="font-black text-[10px] uppercase tracking-wider px-2 py-0.5 rounded border" :class="getFlagColor(res.flag)">{{ res.flag }}</span>
                                          </td>
                                          <td class="px-4 py-3 text-right text-gray-500 text-xs">{{ res.reference_range || '-' }}</td>
                                      </tr>
                                  </tbody>
                              </table>
                          </div>
                      </div>

                      <div class="mt-auto pt-16 grid grid-cols-3 gap-8">
                          <div class="border-t border-gray-400 pt-2 text-center text-xs font-bold text-gray-600">Lab Technician</div>
                          <div class="border-t border-gray-400 pt-2 text-center text-xs font-bold text-gray-600">Pathologist Verification</div>
                          <div class="text-center"><div class="inline-block border-2 border-indigo-600 text-indigo-600 px-4 py-1 rounded text-[10px] font-black uppercase tracking-widest transform -rotate-12 opacity-80">Electronically Verified</div></div>
                      </div>
                  </div>
              </div>
          </div>
          <div v-if="!selectedPrintPatient" class="flex-1 flex flex-col items-center justify-center text-gray-400 bg-slate-50">
              <DocumentMagnifyingGlassIcon class="w-24 h-24 mb-4 text-gray-300"/>
              <p class="text-xl font-bold text-gray-500">Select a patient to generate official report.</p>
          </div>
      </div>

      <div v-if="activeTab === 'history'" class="flex h-[82vh] bg-gray-100 rounded-2xl shadow-sm border border-gray-200 overflow-hidden mx-2">
          <div class="w-1/4 min-w-[320px] border-r bg-white flex flex-col z-10 shadow-sm">
            <div class="p-5 border-b bg-gray-50 flex justify-between items-center">
                <div>
                    <h3 class="font-black text-gray-800 uppercase tracking-widest text-sm flex items-center"><CalendarDaysIcon class="w-5 h-5 mr-2 text-indigo-600"/> Record Archive</h3>
                </div>
                <span class="bg-indigo-100 text-indigo-800 text-xs px-2.5 py-1 rounded-full font-black border border-indigo-200">{{ props.historyPatients.data ? props.historyPatients.data.length : 0 }}</span>
            </div>
            <div class="overflow-y-auto flex-1 p-3 space-y-1">
                <div v-for="p in props.historyPatients.data" :key="p.id" @click="selectHistoryPatient(p)"
                     class="p-4 rounded-xl cursor-pointer transition-all duration-200 border"
                     :class="selectedHistoryPatient?.id === p.id ? 'bg-indigo-50 border-indigo-200 shadow-sm' : 'bg-white border-transparent hover:border-gray-200 hover:bg-gray-50'">
                    <div class="font-black text-gray-900 text-lg">{{ p.first_name }} {{ p.last_name }}</div>
                    <div class="text-xs text-gray-500 flex justify-between mt-1 items-center">
                        <span class="font-mono bg-gray-100 px-2 py-0.5 rounded text-[10px] font-bold">{{ p.uhid }}</span>
                        <span class="font-medium"><ClockIcon class="w-3 h-3 inline mr-0.5"/> {{ new Date(p.last_visit || p.created_at).toLocaleDateString() }}</span>
                    </div>
                </div>
            </div>
          </div>

          <div class="flex-1 flex flex-col bg-slate-50">
              <div v-if="!selectedHistoryPatient" class="flex-1 flex items-center justify-center text-gray-400 flex-col">
                  <DocumentTextIcon class="w-24 h-24 mb-4 text-gray-300"/>
                  <p class="text-xl font-bold text-gray-500">Archive Explorer</p>
                  <p class="text-sm mt-2">Select a patient from the list to view their laboratory history.</p>
              </div>
              <div v-else class="flex flex-col h-full relative">

                  <div class="bg-white px-8 py-6 border-b flex justify-between items-center shadow-sm z-10">
                      <div>
                          <h2 class="text-2xl font-black text-gray-900">{{ selectedHistoryPatient.first_name }} {{ selectedHistoryPatient.last_name }}</h2>
                          <p class="text-sm font-mono text-gray-500 mt-1">UHID: {{ selectedHistoryPatient.uhid }}</p>
                      </div>
                      <button @click="printSelectedHistory" :disabled="selectedHistoryIds.length === 0" class="bg-indigo-600 text-white px-6 py-2.5 rounded-xl text-sm font-bold shadow-lg hover:bg-indigo-700 disabled:opacity-50 disabled:shadow-none transition-all flex items-center">
                          <PrinterIcon class="w-5 h-5 mr-2"/> Print Selected ({{ selectedHistoryIds.length }})
                      </button>
                  </div>

                  <div class="bg-white/60 backdrop-blur p-4 border-b flex items-center justify-between z-10">
                      <div class="flex items-center bg-gray-200/80 p-1 rounded-lg">
                          <button @click="historyMode='today'; fetchHistory()" :class="historyMode==='today'?'bg-white shadow text-indigo-700':'text-gray-600 hover:text-gray-900'" class="px-5 py-2 rounded-md text-xs font-black uppercase tracking-wider transition">Today</button>
                          <button @click="historyMode='days'; historyDays=30; fetchHistory()" :class="historyMode==='days'?'bg-white shadow text-indigo-700':'text-gray-600 hover:text-gray-900'" class="px-5 py-2 rounded-md text-xs font-black uppercase tracking-wider transition">30 Days</button>
                          <button @click="historyMode='days'; historyDays=180; fetchHistory()" :class="historyMode==='days' && historyDays===180 ?'bg-white shadow text-indigo-700':'text-gray-600 hover:text-gray-900'" class="px-5 py-2 rounded-md text-xs font-black uppercase tracking-wider transition">6 Months</button>
                          <div class="h-5 w-px bg-gray-300 mx-2"></div>
                          <button @click="toggleRangeInputs" :class="historyMode==='range'||showRangeInputs?'bg-white shadow text-indigo-700':'text-gray-600 hover:text-gray-900'" class="px-5 py-2 rounded-md text-xs font-black uppercase tracking-wider flex items-center transition">Custom Date <ChevronDownIcon class="w-4 h-4 ml-1"/></button>
                      </div>
                  </div>

                  <div v-if="showRangeInputs" class="bg-white p-4 border-b flex gap-4 items-end shadow-sm animate-fade-in-down absolute w-full z-20 top-[146px]">
                      <div><label for="historyStartDate" class="block text-[10px] font-black uppercase text-gray-500 tracking-wider mb-1">From Date</label><input type="date" id="historyStartDate" name="historyStartDate" v-model="historyStartDate" class="border-gray-300 rounded-lg text-sm font-bold shadow-sm focus:ring-indigo-500"></div>
                      <div><label for="historyEndDate" class="block text-[10px] font-black uppercase text-gray-500 tracking-wider mb-1">To Date</label><input type="date" id="historyEndDate" name="historyEndDate" v-model="historyEndDate" class="border-gray-300 rounded-lg text-sm font-bold shadow-sm focus:ring-indigo-500"></div>
                      <button @click="fetchHistory" class="bg-gray-900 text-white px-6 py-2 rounded-lg text-sm font-bold shadow hover:bg-black">Apply Filter</button>
                  </div>

                  <div class="flex-1 overflow-y-auto p-8 relative z-0">
                      <div v-if="historyLoading" class="absolute inset-0 bg-slate-50/80 backdrop-blur flex items-center justify-center z-10">
                          <ArrowPathIcon class="w-8 h-8 text-indigo-600 animate-spin"/>
                      </div>

                      <div v-if="historyDetails && historyDetails.length > 0" class="max-w-4xl mx-auto space-y-6">
                          <div v-for="panel in historyDetails" :key="panel.order_item_id" class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden transition-all hover:shadow-md">

                              <div class="p-5 flex items-center justify-between cursor-pointer group" @click="toggleHistoryExpand(panel.order_item_id)">
                                  <div class="flex items-center gap-5">
                                      <div class="p-2 hover:bg-gray-100 rounded-lg transition" @click.stop>
                                          <input type="checkbox" :id="'history_cb_'+panel.order_item_id" :name="'history_cb_'+panel.order_item_id" :checked="panel.results.every(r => selectedHistoryIds.includes(r.id))" @change="toggleHistorySelection(panel)" class="rounded text-indigo-600 focus:ring-indigo-500 h-6 w-6 cursor-pointer border-gray-300 shadow-sm">
                                      </div>
                                      <div>
                                          <div class="font-black text-gray-900 text-xl">{{ panel.panel_name }}</div>
                                          <div class="text-[10px] text-indigo-600 font-bold uppercase tracking-widest mt-1">{{ panel.category }}</div>
                                      </div>
                                  </div>
                                  <div class="flex items-center gap-6">
                                      <div class="text-right">
                                          <div class="text-sm font-bold text-gray-700">{{ panel.verified_at.split(' ')[0] }} {{ panel.verified_at.split(' ')[1] }} {{ panel.verified_at.split(' ')[2] }}</div>
                                          <div class="text-xs text-gray-400 font-medium">{{ panel.verified_at.split(' ')[3] }} {{ panel.verified_at.split(' ')[4] }}</div>
                                      </div>
                                      <div class="bg-gray-50 p-2 rounded-full border border-gray-200 group-hover:bg-indigo-50 transition">
                                          <ChevronRightIcon class="w-6 h-6 text-gray-400 group-hover:text-indigo-600 transition-transform duration-300" :class="{'rotate-90': expandedHistoryIds.includes(panel.order_item_id)}"/>
                                      </div>
                                  </div>
                              </div>

                              <div v-if="expandedHistoryIds.includes(panel.order_item_id)" class="border-t border-gray-100 bg-slate-50/50">
                                  <table class="w-full text-sm text-left">
                                      <thead class="bg-slate-100/50 text-slate-500 uppercase tracking-widest text-[10px] font-black border-b border-slate-200">
                                          <tr><th class="px-6 py-3">Test</th><th class="px-6 py-3">Result</th><th class="px-6 py-3 w-24">Flag</th><th class="px-6 py-3">Ref Range</th><th class="px-6 py-3 text-right">Status</th></tr>
                                      </thead>
                                      <tbody class="divide-y divide-slate-100 text-gray-800">
                                          <tr v-for="res in panel.results" :key="res.id" class="hover:bg-white transition-colors">
                                              <td class="px-6 py-3.5 font-bold">{{ res.test_name }}</td>
                                              <td class="px-6 py-3.5 font-mono font-black text-base">{{ res.result_value }} <span class="text-gray-400 text-xs font-medium">{{ res.units }}</span></td>
                                              <td class="px-6 py-3.5"><span v-if="res.flag !== 'Normal'" class="px-2.5 py-1 border rounded text-[10px] font-black uppercase tracking-wider shadow-sm" :class="getFlagColor(res.flag)">{{ res.flag }}</span></td>
                                              <td class="px-6 py-3.5 text-gray-500 font-medium text-xs">{{ res.reference_range || '-' }}</td>
                                              <td class="px-6 py-3.5 text-right">
                                                  <span v-if="res.printed_at" class="bg-green-50 border border-green-200 text-green-700 px-2 py-1 rounded text-[10px] font-bold uppercase tracking-wider flex items-center justify-end w-max ml-auto"><CheckCircleIcon class="w-3 h-3 mr-1"/> Printed</span>
                                                  <span v-else class="bg-amber-50 border border-amber-200 text-amber-700 px-2 py-1 rounded text-[10px] font-bold uppercase tracking-wider flex items-center justify-end w-max ml-auto">New</span>
                                              </td>
                                          </tr>
                                      </tbody>
                                  </table>
                              </div>
                          </div>
                      </div>
                      <div v-else-if="!historyLoading" class="text-center py-32 text-gray-400 flex flex-col items-center">
                          <DocumentMagnifyingGlassIcon class="w-16 h-16 mb-4 opacity-20"/>
                          <p class="text-xl font-bold text-gray-500 tracking-tight">No records found</p>
                          <p class="text-sm mt-1 font-medium">Try adjusting your date filters above.</p>
                      </div>
                  </div>
              </div>
          </div>
      </div>

      <Modal :show="showPatientModal" @close="showPatientModal = false" maxWidth="5xl">
         <div v-if="activePatientGroup" class="flex flex-col h-[85vh]">
             <div class="px-6 py-5 border-b flex justify-between items-center bg-white sticky top-0 z-10">
                 <div class="flex items-center gap-4">
                     <div class="h-12 w-12 rounded-full flex items-center justify-center text-xl font-bold border shadow-sm"
                          :class="activePatientGroup.lab_partner ? 'bg-purple-100 text-purple-600 border-purple-200' : 'bg-indigo-100 text-indigo-600 border-indigo-200'">
                         <BuildingOfficeIcon v-if="activePatientGroup.lab_partner" class="w-6 h-6"/>
                         <span v-else>{{ activePatientGroup.patient.first_name.charAt(0) }}</span>
                     </div>
                     <div>
                         <h3 class="text-2xl font-black text-gray-900 tracking-tight">{{ activePatientGroup.patient.first_name }} {{ activePatientGroup.patient.last_name }}</h3>
                         <div class="text-sm text-gray-500 flex items-center gap-2 mt-0.5">
                             <span class="font-mono bg-gray-100 px-2 py-0.5 rounded font-bold">{{ activePatientGroup.patient.uhid }}</span>
                             <span v-if="activePatientGroup.lab_partner" class="bg-purple-100 text-purple-800 px-2 py-0.5 rounded text-xs font-bold border border-purple-200 flex items-center">
                                 <BuildingOfficeIcon class="w-3 h-3 mr-1"/> Referral: {{ activePatientGroup.lab_partner.name }}
                             </span>
                             <span v-else class="text-xs font-bold">• Internal Patient</span>
                         </div>
                     </div>
                 </div>
                 <button @click="showPatientModal = false" class="text-gray-400 hover:text-gray-800 p-2 hover:bg-gray-100 rounded-full transition"><XMarkIcon class="w-6 h-6"/></button>
             </div>

             <div class="flex-1 overflow-y-auto p-8 bg-slate-50 space-y-6">
                 <div v-if="activePatientGroup.orders.some(o => o.status === 'Pending')" class="bg-amber-50 border border-amber-200 p-5 flex justify-between items-center rounded-xl shadow-sm">
                     <div>
                         <h4 class="text-amber-800 font-black text-lg flex items-center tracking-tight"><ExclamationTriangleIcon class="w-6 h-6 mr-2"/> Pending Sample Collection</h4>
                         <p class="text-sm text-amber-700 mt-1 font-medium">
                             {{ activePatientGroup.lab_partner ? 'This is an EXTERNAL sample. Please verify receipt of physical specimen.' : 'This patient has tests waiting for sample collection.' }}
                         </p>
                     </div>
                     <button @click="openCollectionModal" class="bg-amber-500 text-white px-6 py-3 rounded-xl shadow-lg text-sm font-bold hover:bg-amber-600 animate-pulse transition transform hover:scale-105">
                         {{ activePatientGroup.lab_partner ? 'Confirm Receipt' : 'Collect All Samples' }}
                     </button>
                 </div>

                 <div class="space-y-4">
                     <div v-for="item in activePatientGroup.orders.filter(o => o.status !== 'Pending')" :key="item.id" class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6 transition hover:shadow-md">
                         <div class="flex justify-between mb-5 items-center border-b border-gray-100 pb-4">
                             <div class="flex items-center gap-3">
                                 <span class="font-black text-xl text-gray-900">{{ item.service.name }}</span>
                                 <span v-if="item.is_panel" class="text-[10px] font-black uppercase tracking-widest bg-purple-100 text-purple-700 px-2.5 py-1 rounded border border-purple-200">Panel</span>
                                 <span v-if="item.rejection_reason" class="bg-red-100 text-red-700 text-xs font-bold px-2 py-1 rounded border border-red-200 flex items-center gap-1 group relative cursor-help">
                                     <XCircleIcon class="w-4 h-4"/> Rejected
                                     <div class="absolute bottom-full mb-2 hidden group-hover:block w-48 bg-gray-900 text-white text-xs rounded-lg p-3 z-50 shadow-xl">
                                         {{ item.rejection_reason }}
                                     </div>
                                 </span>
                             </div>
                             <span class="text-[10px] font-black uppercase tracking-widest px-3 py-1.5 rounded border shadow-sm" :class="item.status === 'Result Ready' ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : 'bg-green-50 text-green-700 border-green-200'">{{ item.status }}</span>
                         </div>

                         <div v-if="item.template_layout === 'urine'">
                            <button @click="openUrineModal(item)" class="w-full bg-amber-50 border-2 border-dashed border-amber-200 text-amber-800 py-4 rounded-xl font-black flex items-center justify-center hover:bg-amber-100 hover:border-amber-300 transition text-lg shadow-sm">
                                <BeakerIcon class="w-6 h-6 mr-2 text-amber-600"/> Enter Urine Analysis Matrix
                            </button>
                            <div v-if="formValues[item.id]?.value" class="mt-3 text-sm text-green-700 bg-green-50 px-3 py-2 rounded-lg border border-green-200 text-center font-bold flex items-center justify-center shadow-sm">
                                <CheckCircleIcon class="w-5 h-5 mr-2"/> Draft Data Saved - Ready to Submit
                            </div>
                         </div>

                         <div v-else-if="item.is_panel">
                             <div class="flex justify-between items-center bg-slate-50 p-4 rounded-xl border border-slate-200">
                                 <div class="text-sm font-bold text-gray-700 flex items-center">
                                     <DocumentTextIcon class="w-5 h-5 mr-2 text-indigo-500"/>
                                     {{ item.panel_components?.length || 0 }} components required for this panel.
                                 </div>
                                 <button @click="openPanelModal(item)" class="bg-white border border-indigo-200 text-indigo-700 px-6 py-2.5 rounded-xl flex items-center hover:bg-indigo-50 transition group shadow-sm">
                                     <span class="font-bold mr-2">Open Panel Entry</span>
                                     <ChevronRightIcon class="w-5 h-5 group-hover:translate-x-1 transition-transform"/>
                                 </button>
                             </div>
                             <div class="mt-4 flex gap-2 flex-wrap">
                                 <div v-for="comp in item.panel_components" :key="comp.id">
                                     <span v-if="formValues[`panel-${item.id}-${comp.id}`]?.value" class="text-xs bg-white shadow-sm border border-gray-200 px-3 py-1.5 rounded-lg text-gray-600 font-bold flex items-center">
                                         {{ comp.name }}: <span class="font-mono text-indigo-600 font-black ml-2 bg-indigo-50 px-2 rounded">{{ formValues[`panel-${item.id}-${comp.id}`].value }}</span>
                                     </span>
                                 </div>
                             </div>
                         </div>

                         <div v-else class="grid grid-cols-12 gap-6 items-start">
                             <div class="col-span-12 md:col-span-4">
                                 <label :for="'result_' + item.id" class="text-[10px] font-black text-gray-500 mb-1.5 block uppercase tracking-widest">Result <span v-if="item.service.units" class="normal-case text-indigo-600">({{ item.service.units }})</span></label>

                                 <template v-if="getInputType(item.service.lab_test) === 'select'">
                                     <select :id="'result_' + item.id" :name="'result_' + item.id" :ref="el => inputRefs.push(el)" @keydown.enter.prevent="focusNextInput" @keydown.down.prevent="focusNextInput" v-model="formValues[item.id].value" class="w-full border-gray-300 rounded-xl p-3 text-sm font-bold focus:ring-indigo-500 focus:border-indigo-500 shadow-sm bg-slate-50">
                                         <option value="">Select Option...</option>
                                         <option v-for="opt in (item.service.lab_test.result_config?.options || [])" :key="opt" :value="opt">{{ opt }}</option>
                                     </select>
                                 </template>
                                 <template v-else-if="getInputType(item.service.lab_test) === 'text'">
                                     <textarea :id="'result_' + item.id" :name="'result_' + item.id" :ref="el => inputRefs.push(el)" v-model="formValues[item.id].value" rows="2" class="w-full border-gray-300 rounded-xl p-3 text-sm focus:ring-indigo-500 focus:border-indigo-500 shadow-sm bg-slate-50"></textarea>
                                 </template>
                                 <template v-else>
                                     <input :id="'result_' + item.id" :name="'result_' + item.id" :ref="el => inputRefs.push(el)" @keydown.enter.prevent="focusNextInput" @keydown.down.prevent="focusNextInput" v-model="formValues[item.id].value" type="number" :step="item.service.lab_test?.result_config?.decimals ? '0.01' : '1'" class="w-full border-gray-300 rounded-xl p-3 font-mono text-xl font-black focus:ring-indigo-500 focus:border-indigo-500 shadow-sm bg-slate-50" placeholder="0.0">
                                 </template>
                             </div>

                             <div class="col-span-12 md:col-span-3">
                                 <label class="text-[10px] font-black text-gray-500 mb-1.5 block uppercase tracking-widest">Interpretation</label>
                                 <div class="h-[52px] flex items-center justify-center rounded-xl border-2 font-black text-sm transition-all duration-300 shadow-sm uppercase tracking-wider"
                                      :class="getFlagColor(calculateFlag(formValues[item.id].value, item))">
                                     {{ calculateFlag(formValues[item.id].value, item) }}
                                 </div>
                             </div>

                             <div class="col-span-12 md:col-span-5">
                                 <label :for="'notes_' + item.id" class="text-[10px] font-black text-gray-500 mb-1.5 block uppercase tracking-widest">Technician Notes</label>
                                 <input :id="'notes_' + item.id" :name="'notes_' + item.id" :ref="el => inputRefs.push(el)" @keydown.enter.prevent="focusNextInput" @keydown.down.prevent="focusNextInput" v-model="formValues[item.id].notes" type="text" class="w-full border-gray-300 rounded-xl p-3 text-sm font-medium focus:ring-indigo-500 focus:border-indigo-500 shadow-sm bg-slate-50" placeholder="Optional comments...">
                             </div>
                         </div>
                     </div>
                 </div>
             </div>

             <div class="px-8 py-5 border-t flex justify-between items-center bg-white sticky bottom-0 z-10 shadow-[0_-4px_20px_-1px_rgba(0,0,0,0.05)]">
                 <div class="flex gap-4 ml-auto">
                     <button @click="showPatientModal = false" class="px-6 py-3 text-gray-600 font-bold hover:bg-gray-100 rounded-xl transition">Cancel</button>
                     <button @click="saveAllResults" class="bg-indigo-600 text-white px-10 py-3 rounded-xl font-black hover:bg-indigo-700 shadow-xl shadow-indigo-500/30 transition transform hover:-translate-y-1 flex items-center text-lg">
                         <CheckCircleIcon class="w-6 h-6 mr-2"/> Submit to Verification
                     </button>
                 </div>
             </div>
         </div>
      </Modal>

      <Modal :show="showPanelModal" @close="showPanelModal = false" maxWidth="3xl">
         <div v-if="activePanelItem" class="p-8 h-[80vh] flex flex-col bg-slate-50">
             <div class="mb-6 border-b border-gray-200 pb-4">
                 <h3 class="text-2xl font-black text-gray-900 tracking-tight">{{ activePanelItem.service.name }}</h3>
                 <p class="text-sm text-gray-500 font-bold mt-1">Multi-Component Panel Entry</p>
             </div>
             <div class="flex-1 overflow-y-auto space-y-3 pr-2 custom-scrollbar">
                 <div v-for="comp in activePanelItem.panel_components" :key="comp.id" class="grid grid-cols-12 gap-4 bg-white p-4 rounded-xl shadow-sm border border-gray-200 items-center">
                     <div class="col-span-5 text-sm font-bold text-gray-800"><label :for="'panel_' + activePanelItem.id + '_' + comp.id">{{ comp.name }}</label></div>
                     <div class="col-span-7">
                         <input :id="'panel_' + activePanelItem.id + '_' + comp.id" :name="'panel_' + activePanelItem.id + '_' + comp.id" v-model="formValues[`panel-${activePanelItem.id}-${comp.id}`].value" class="w-full border-gray-300 rounded-lg p-2.5 font-mono font-bold focus:ring-indigo-500 focus:border-indigo-500 bg-slate-50 shadow-inner" placeholder="0.0">
                     </div>
                 </div>
             </div>
             <div class="mt-6 pt-4 border-t border-gray-200 flex justify-end">
                 <button @click="closePanelModal" class="bg-indigo-600 text-white px-8 py-3 rounded-xl font-black shadow-lg hover:bg-indigo-700 transition">Save Panel Draft</button>
             </div>
         </div>
      </Modal>

      <Modal :show="showUrineModal" @close="showUrineModal = false" maxWidth="5xl">
           <div class="flex flex-col h-[90vh] bg-slate-50 rounded-lg">
               <div class="bg-amber-400 p-6 border-b border-amber-500 flex justify-between items-center">
                   <h2 class="text-2xl font-black text-amber-950 flex items-center tracking-tight"><BeakerIcon class="w-8 h-8 mr-2 text-amber-800"/> Complete Urine Analysis</h2>
                   <button @click="showUrineModal=false" class="bg-amber-500 p-1.5 rounded-full hover:bg-amber-600 transition"><XMarkIcon class="w-6 h-6 text-amber-950"/></button>
               </div>
               <div class="flex-1 overflow-y-auto p-8 space-y-8">
                   <section class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
                       <h3 class="text-sm font-black text-indigo-600 uppercase tracking-widest mb-6 flex items-center"><span class="bg-indigo-100 p-1.5 rounded mr-2"><CubeIcon class="w-4 h-4"/></span> Physical Properties</h3>
                       <div class="grid grid-cols-3 gap-8">
                           <div><label for="urineColor" class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1.5 block">Color</label><select id="urineColor" name="urineColor" v-model="urineForm.macroscopic.color" class="w-full border-gray-300 rounded-xl p-3 text-sm font-bold bg-slate-50 shadow-sm focus:ring-amber-500"><option v-for="c in urineColors" :key="c">{{ c }}</option></select></div>
                           <div><label for="urineApp" class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1.5 block">Appearance</label><select id="urineApp" name="urineApp" v-model="urineForm.macroscopic.appearance" class="w-full border-gray-300 rounded-xl p-3 text-sm font-bold bg-slate-50 shadow-sm focus:ring-amber-500"><option v-for="a in urineAppearances" :key="a">{{ a }}</option></select></div>
                           <div><label for="urineDep" class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1.5 block">Deposit</label><input id="urineDep" name="urineDep" v-model="urineForm.macroscopic.deposit" class="w-full border-gray-300 rounded-xl p-3 text-sm font-bold bg-slate-50 shadow-sm focus:ring-amber-500"></div>
                       </div>
                   </section>

                   <section class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
                       <h3 class="text-sm font-black text-indigo-600 uppercase tracking-widest mb-6 flex items-center"><span class="bg-indigo-100 p-1.5 rounded mr-2"><BeakerIcon class="w-4 h-4"/></span> Chemical Analysis (Dipstick)</h3>
                       <div class="grid grid-cols-5 gap-8">
                           <div class="col-span-5 grid grid-cols-2 gap-8 mb-4 pb-6 border-b-2 border-dashed border-gray-200">
                               <div><label for="urinePH" class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1.5 block">Reaction (pH)</label><select id="urinePH" name="urinePH" v-model="urineForm.chemical.reaction_ph" class="w-full border-gray-300 rounded-xl p-3 text-sm font-bold bg-slate-50 shadow-sm focus:ring-amber-500"><option v-for="p in ['5.0', '6.0', '7.0', '8.0']" :key="p">{{ p }}</option></select></div>
                               <div><label for="urineSG" class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1.5 block">Specific Gravity</label><select id="urineSG" name="urineSG" v-model="urineForm.chemical.specific_gravity" class="w-full border-gray-300 rounded-xl p-3 text-sm font-bold bg-slate-50 shadow-sm focus:ring-amber-500"><option v-for="s in ['1.005', '1.010', '1.020']" :key="s">{{ s }}</option></select></div>
                           </div>
                           <div v-for="strip in urineStrips" :key="strip">
                               <label :for="'strip_' + strip" class="text-[10px] font-black text-gray-600 uppercase tracking-widest mb-1.5 block">{{ strip }}</label>
                               <select :id="'strip_' + strip" :name="'strip_' + strip" v-model="urineForm.chemical[strip]" class="w-full border-gray-300 rounded-xl p-3 text-sm font-bold shadow-sm focus:ring-amber-500 transition-colors" :class="urineForm.chemical[strip].includes('+') ? 'bg-amber-100 text-amber-900 border-amber-300' : 'bg-slate-50 text-gray-700'">
                                   <option v-for="opt in urineStripOptions" :key="opt">{{ opt }}</option>
                               </select>
                               <div class="h-2 w-full bg-gray-200 mt-2 rounded-full overflow-hidden shadow-inner">
                                   <div class="h-full transition-all duration-500 rounded-full"
                                        :class="{'w-0': urineForm.chemical[strip]==='Nil', 'w-1/4 bg-yellow-400':urineForm.chemical[strip]==='Trace', 'w-1/2 bg-orange-400':urineForm.chemical[strip]==='+', 'w-3/4 bg-red-500':urineForm.chemical[strip]==='++', 'w-full bg-red-700':urineForm.chemical[strip].length>=3}">
                                   </div>
                               </div>
                           </div>
                       </div>
                   </section>

                   <section class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
                       <h3 class="text-sm font-black text-indigo-600 uppercase tracking-widest mb-6 flex items-center"><span class="bg-indigo-100 p-1.5 rounded mr-2"><EyeIcon class="w-4 h-4"/></span> Microscopic Examination</h3>
                       <div class="grid grid-cols-3 gap-8 mb-6">
                           <div><label for="pusCells" class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1.5 block">Pus Cells (WBCs)</label><select id="pusCells" name="pusCells" v-model="urineForm.microscopic.pus_cells" class="w-full border-gray-300 rounded-xl p-3 text-sm font-bold bg-slate-50 shadow-sm focus:ring-amber-500"><option>Nil</option><option>0-1</option><option>2-3</option><option>> 50</option></select></div>
                           <div><label for="rbcs" class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1.5 block">RBCs</label><select id="rbcs" name="rbcs" v-model="urineForm.microscopic.rbcs" class="w-full border-gray-300 rounded-xl p-3 text-sm font-bold bg-slate-50 shadow-sm focus:ring-amber-500"><option>Nil</option><option>0-1</option><option>> 50</option></select></div>
                           <div><label for="epiCells" class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1.5 block">Epithelial Cells</label><select id="epiCells" name="epiCells" v-model="urineForm.microscopic.epithelial_cells" class="w-full border-gray-300 rounded-xl p-3 text-sm font-bold bg-slate-50 shadow-sm focus:ring-amber-500"><option>Nil</option><option>Few</option><option>Many</option></select></div>
                       </div>
                       <div class="border-t-2 border-dashed border-gray-200 pt-6">
                           <label class="text-xs font-black text-gray-800 uppercase tracking-widest mb-3 block">Additional Findings (Casts, Crystals, Bacteria)</label>
                           <div v-for="(other, idx) in urineForm.microscopic.others" :key="idx" class="flex gap-4 mb-3 items-center">
                               <select :id="'otherName_' + idx" :name="'otherName_' + idx" v-model="other.name" class="w-1/2 border-gray-300 rounded-lg text-sm font-bold bg-slate-50 shadow-sm"><option>Bacteria</option><option>Yeast Cells</option><option>Hyaline Casts</option><option>Calcium Oxalate Crystals</option></select>
                               <select :id="'otherDensity_' + idx" :name="'otherDensity_' + idx" v-model="other.density" class="w-1/3 border-gray-300 rounded-lg text-sm font-bold bg-slate-50 shadow-sm"><option>+</option><option>++</option><option>+++</option></select>
                               <button @click="removeUrineOther(idx)" class="text-red-500 bg-red-50 hover:bg-red-100 p-2 rounded-lg transition"><XMarkIcon class="w-5 h-5"/></button>
                           </div>
                           <button @click="addUrineOther" class="text-xs font-black text-indigo-700 bg-indigo-50 border border-indigo-200 px-4 py-2 rounded-lg flex items-center mt-2 hover:bg-indigo-100 transition shadow-sm"><PlusCircleIcon class="w-4 h-4 mr-1.5"/> Add Finding</button>
                       </div>
                   </section>
               </div>
               <div class="p-6 border-t bg-white flex justify-end gap-4 shadow-[0_-4px_15px_-1px_rgba(0,0,0,0.05)] z-10">
                   <button @click="showUrineModal=false" class="px-6 py-3 text-gray-600 font-bold hover:bg-gray-100 rounded-xl transition">Cancel</button>
                   <button @click="saveUrineResult" class="bg-amber-500 text-white px-10 py-3 rounded-xl font-black text-lg shadow-xl shadow-amber-500/30 hover:bg-amber-600 transition transform hover:-translate-y-1">Save Urinalysis Draft</button>
               </div>
           </div>
      </Modal>

      <Modal :show="showCollectionModal" @close="showCollectionModal=false" maxWidth="md">
          <div class="p-8 text-center">
              <div class="mx-auto w-16 h-16 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center mb-4 shadow-inner">
                  <BeakerIcon class="w-8 h-8"/>
              </div>
              <h3 class="text-2xl font-black text-gray-900 mb-2 tracking-tight">Confirm Collection</h3>
              <p class="text-gray-500 text-sm mb-8">Are you sure you want to mark all pending samples for this patient as officially collected?</p>
              <div class="flex gap-3">
                  <button @click="showCollectionModal=false" class="flex-1 bg-gray-100 text-gray-700 py-3 rounded-xl font-bold hover:bg-gray-200 transition">Cancel</button>
                  <button @click="confirmCollection" class="flex-1 bg-blue-600 text-white py-3 rounded-xl font-black shadow-lg shadow-blue-500/30 hover:bg-blue-700 transition">Confirm</button>
              </div>
          </div>
      </Modal>

      <Modal :show="showRejectModal" @close="showRejectModal=false" maxWidth="md">
          <div class="p-8">
              <h3 class="text-xl font-black text-red-700 mb-4 flex items-center tracking-tight"><XCircleIcon class="w-6 h-6 mr-2"/> Reject Sample</h3>
              <p class="text-sm text-gray-600 mb-4 font-medium">Please provide a reason for rejecting this sample. The test will be sent back to the collection queue.</p>
              <label for="rejectReason" class="block text-[10px] font-black uppercase text-gray-500 tracking-widest mb-2">Rejection Reason</label>
              <textarea id="rejectReason" name="rejectReason" v-model="rejectReason" class="w-full border-gray-300 rounded-xl p-3 shadow-sm focus:ring-red-500 focus:border-red-500 mb-6 bg-slate-50" rows="3" placeholder="e.g. Hemolyzed sample..."></textarea>
              <div class="flex gap-3">
                  <button @click="showRejectModal=false" class="flex-1 bg-gray-100 text-gray-700 py-3 rounded-xl font-bold hover:bg-gray-200 transition">Cancel</button>
                  <button @click="confirmReject" class="flex-1 bg-red-600 text-white py-3 rounded-xl font-black shadow-lg shadow-red-500/30 hover:bg-red-700 transition">Confirm Rejection</button>
              </div>
          </div>
      </Modal>

      <Modal :show="showLabModal" @close="showLabModal = false" maxWidth="6xl">
          <div class="flex flex-col h-[90vh] bg-slate-50 rounded-lg overflow-hidden">
              <div class="bg-white p-6 border-b flex justify-between items-center shadow-sm">
                  <h2 class="text-2xl font-black text-gray-900 tracking-tight flex items-center"><DocumentTextIcon class="w-7 h-7 mr-2 text-indigo-600"/> Lab Results Explorer</h2>
                  <button @click="showLabModal = false" class="p-2 hover:bg-gray-100 rounded-full transition"><XMarkIcon class="w-6 h-6 text-gray-400"/></button>
              </div>
              <div class="flex-1 overflow-y-auto p-8 custom-scrollbar">
                   <div v-for="panel in filteredLabHistory" :key="panel.order_item_id" class="bg-white border border-gray-200 rounded-2xl mb-6 overflow-hidden shadow-sm hover:shadow-md transition">
                        <div class="bg-slate-50 px-6 py-4 border-b flex justify-between items-center">
                            <span class="font-black text-gray-800 text-lg">{{ panel.panel_name }}</span>
                            <span class="text-xs font-mono font-bold bg-white border px-3 py-1 rounded-lg text-gray-500 shadow-sm">{{ panel.verified_at }}</span>
                        </div>
                        <table class="w-full text-sm text-left">
                            <thead class="text-[10px] font-black uppercase tracking-widest text-gray-400 bg-white border-b">
                                <tr><th class="px-6 py-3">Parameter</th><th class="px-6 py-3">Result</th><th class="px-6 py-3 text-right">Reference Range</th></tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="res in panel.results" :key="res.id" class="hover:bg-slate-50 transition">
                                    <td class="px-6 py-4 font-bold text-gray-700">{{ res.test_name }}</td>
                                    <td class="px-6 py-4 font-mono font-black text-base text-gray-900">{{ res.result_value }} <span class="text-xs font-medium text-gray-400 ml-1">{{ res.units }}</span></td>
                                    <td class="px-6 py-4 text-right text-gray-500 font-medium text-xs">{{ res.reference_range }}</td>
                                </tr>
                            </tbody>
                        </table>
                   </div>
              </div>
          </div>
      </Modal>

    </div>
  </AuthenticatedLayout>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
    width: 6px;
}
.custom-scrollbar::-webkit-scrollbar-track {
    background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background-color: #cbd5e1;
    border-radius: 10px;
}
</style>
