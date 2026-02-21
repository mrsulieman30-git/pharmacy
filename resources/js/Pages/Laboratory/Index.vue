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
  EyeIcon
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
const rejectTemplates = [
    'Hemolyzed Sample',
    'Clotted Sample',
    'Insufficient Quantity (QNS)',
    'Wrong Tube Type',
    'Label Error / Mismatch',
    'Contaminated Sample'
];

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
const labSortBy = ref('date_desc');

// --- SECURE DRAFT LOGIC (Prevents Cross-Patient Leakage) ---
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
                tubesMap[key] = {
                    key,
                    type: testDef.tube_type||'Generic',
                    color: testDef.tube_color||'Unknown',
                    tests: []
                };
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
    if (index !== -1 && index < inputs.length - 1) {
        inputs[index + 1].focus();
    }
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
        chemical: {
            reaction_ph: '6.0', specific_gravity: '1.015',
            protein: 'Nil', glucose: 'Nil', ketone: 'Nil', bilirubin: 'Nil',
            blood: 'Nil', nitrite: 'Negative', urobilinogen: 'Normal', leukocyte: 'Nil'
        },
        microscopic: {
            pus_cells: '0-2', rbcs: '0-1', epithelial_cells: 'Few',
            casts: 'Nil', crystals: 'Nil', others: []
        },
        notes: ''
    };

    if (formValues.value[item.id]?.value && formValues.value[item.id].value.startsWith('{')) {
        try {
            const parsed = JSON.parse(formValues.value[item.id].value);
            if (parsed.macroscopic) urineForm.value = parsed;
        } catch(e) {
            console.error("Error parsing urine data", e);
        }
    }
    showUrineModal.value = true;
};

const addUrineOther = () => {
    urineForm.value.microscopic.others.push({ name: '', density: '+' });
};

const removeUrineOther = (idx) => {
    urineForm.value.microscopic.others.splice(idx, 1);
};

const saveUrineResult = () => {
    const resultString = JSON.stringify(urineForm.value);
    formValues.value[activeUrineItem.value.id] = {
        value: resultString,
        flag: 'Normal',
        notes: urineForm.value.notes
    };
    showUrineModal.value = false;
    showFlash('Urine analysis staged for saving.');
};

// --- Collection Actions ---

const openCollectionModal = () => {
    if (aggregatedTubes.value.length === 0) {
        alert("No pending samples to collect.");
        return;
    }
    selectedTubeKeys.value = aggregatedTubes.value.map(t => t.key);
    expandedTubeKeys.value = [];
    showCollectionModal.value = true;
};

const toggleTubeSelection = (key) => {
    if (selectedTubeKeys.value.includes(key)) {
        selectedTubeKeys.value = selectedTubeKeys.value.filter(k => k !== key);
    } else {
        selectedTubeKeys.value.push(key);
    }
};

const toggleTubeExpand = (key) => {
    if (expandedTubeKeys.value.includes(key)) {
        expandedTubeKeys.value = expandedTubeKeys.value.filter(k => k !== key);
    } else {
        expandedTubeKeys.value.push(key);
    }
};

const confirmCollection = () => {
    const ids = activePatientGroup.value.orders
        .filter(o => o.status === 'Pending')
        .map(o => o.id);

    if (ids.length === 0) return;

    router.put(route('lab.bulkUpdateStatus'), {
        ids: ids,
        status: 'Sample Collected'
    }, {
        preserveScroll: true,
        onSuccess: () => {
            showCollectionModal.value = false;
            showFlash('Samples Collected Successfully');
        }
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
                payload.push({
                    order_item_id: item.id,
                    value: input.value,
                    flag: calculateFlag(input.value, item),
                    notes: input.notes,
                    lab_test_id: null
                });
                keysSaved.push(item.id);
            }
        }
        else if (item.is_panel && item.panel_components) {
            item.panel_components.forEach(comp => {
                const key = `panel-${item.id}-${comp.id}`;
                const input = formValues.value[key];
                if (input && input.value) {
                    payload.push({
                        order_item_id: item.id,
                        lab_test_id: comp.id,
                        value: input.value,
                        flag: calculateFlag(input.value, item, comp),
                        notes: input.notes
                    });
                    keysSaved.push(key);
                }
            });
        }
    });

    if (payload.length === 0) {
        alert("No results entered to save.");
        return;
    }

    router.post(route('lab.results.bulk'), { results: payload }, {
        preserveScroll: true,
        onSuccess: () => {
            showPatientModal.value = false;
            showPanelModal.value = false;
            showUrineModal.value = false;
            clearDrafts(keysSaved);
            showFlash('Results Saved Successfully');
        }
    });
};

// --- Verification & Rejection ---

const toggleVerifyExpand = (itemId) => {
    if (expandedVerifyIds.value.includes(itemId)) {
        expandedVerifyIds.value = expandedVerifyIds.value.filter(id => id !== itemId);
    } else {
        expandedVerifyIds.value.push(itemId);
    }
};

const verifyOrder = (orderItem) => {
    router.post(route('lab.orders.verify', orderItem.id), {}, {
        preserveScroll: true,
        onSuccess: () => showFlash('Panel Verified Successfully', 'success')
    });
};

const openRejectModal = (id) => {
    rejectItemId.value = id;
    rejectReason.value = '';
    showRejectModal.value = true;
};

const confirmReject = () => {
    if (!rejectReason.value) { alert('Please provide a reason.'); return; }
    router.post(route('lab.results.reject', rejectItemId.value), { reason: rejectReason.value }, {
        preserveScroll: true,
        onSuccess: () => {
            showRejectModal.value = false;
            showFlash('Result Rejected', 'error');
        }
    });
};

// --- Printing & Preview Logic ---

const selectPrintPatient = async (patient) => {
    selectedPrintPatient.value = patient;
    printLoading.value = true;
    showPrintModal.value = true;
    try {
        const res = await axios.get(route('lab.getPrintableResults', patient.id));
        printDetails.value = res.data;
    } catch (e) {
        console.error(e);
    } finally {
        printLoading.value = false;
    }
};

const printReport = (patientId) => {
    const win = window.open(route('lab.review', { patient: patientId, mode: 'new' }), '_blank');

    if (win) {
        const timer = setInterval(() => {
            if (win.closed) {
                clearInterval(timer);
                if(confirm("Did the report print successfully? Click OK to mark as completed and remove from queue.")) {
                     axios.post(route('lab.markPrinted'), { patient_id: patientId }).then(() => {
                        showPrintModal.value = false;
                        router.reload({ only: ['printingQueue', 'historyPatients'] });
                    });
                }
            }
        }, 1000);
    }
};

// --- History Tab Logic ---

const toggleHistoryExpand = (orderItemId) => {
    if (expandedHistoryIds.value.includes(orderItemId)) {
        expandedHistoryIds.value = expandedHistoryIds.value.filter(id => id !== orderItemId);
    } else {
        expandedHistoryIds.value.push(orderItemId);
    }
};

const fetchHistory = async () => {
    if (!selectedHistoryPatient.value) return;
    historyLoading.value = true;
    const params = { filter_type: historyMode.value };
    if (historyMode.value === 'days') params.days = historyDays.value;
    else if (historyMode.value === 'single') params.date = historySingleDate.value;
    else if (historyMode.value === 'range') {
        params.start_date = historyStartDate.value;
        params.end_date = historyEndDate.value;
    }

    try {
        const response = await axios.get(route('lab.patient.history', selectedHistoryPatient.value.id), { params });
        historyDetails.value = response.data;
    } catch (e) {
        console.error(e);
    } finally {
        historyLoading.value = false;
    }
};

const selectHistoryPatient = (patient) => {
    selectedHistoryPatient.value = patient;
    historyMode.value = 'today';
    fetchHistory();
};

const toggleHistorySelection = (panel) => {
    const allSelected = panel.results.every(r => selectedHistoryIds.value.includes(r.id));
    panel.results.forEach(r => {
        if (allSelected) {
            selectedHistoryIds.value = selectedHistoryIds.value.filter(id => id !== r.id);
        } else {
            if (!selectedHistoryIds.value.includes(r.id)) {
                selectedHistoryIds.value.push(r.id);
            }
        }
    });
};

const printSelectedHistory = () => {
    if (selectedHistoryIds.value.length > 0) {
        window.open(route('lab.review', {
            patient: selectedHistoryPatient.value.id,
            mode: 'all',
            ids: selectedHistoryIds.value.join(',')
        }), '_blank');
    }
};

const printHistoryToday = () => {
    if (selectedHistoryPatient.value) {
        window.open(route('lab.review', {
            patient: selectedHistoryPatient.value.id,
            mode: 'today'
        }), '_blank');
    }
};

const refresh = () => router.reload();

const toggleRangeInputs = () => {
    showRangeInputs.value = !showRangeInputs.value;
    if(!showRangeInputs.value) {
        historyMode.value = 'days';
        fetchHistory();
    } else {
        historyMode.value = 'range';
    }
};

const performSearch = debounce(() => {
    router.get(route('lab.index'), { search: searchTerm.value }, {
        preserveState: true,
        preserveScroll: true,
        only: ['historyPatients', 'patientQueue', 'resultsReadyOrders', 'printingQueue']
    });
}, 500);

watch(searchTerm, performSearch);

// --- Lab Explorer Modal (From History) ---
const openLabExplorer = () => {
    showLabModal.value = true;
    labFilterMode.value = 'today';
    labFilterDate.value = new Date().toISOString().split('T')[0];
    fetchLabHistoryModal();
};

const fetchLabHistoryModal = async () => {
    labHistoryLoading.value = true;
    const params = { filter_type: labFilterMode.value };
    if (labFilterMode.value === 'date') { params.filter_type = 'single'; params.date = labFilterDate.value; }
    else if (labFilterMode.value === 'all') { params.days = 3650; params.filter_type = 'days'; }

    try {
        const pid = activePatientGroup.value?.patient?.id || selectedHistoryPatient.value?.id;
        if (!pid) return;

        const response = await axios.get(route('lab.patient.history', pid), { params });
        labHistoryData.value = response.data;
    } catch (e) {
        console.error(e);
    } finally {
        labHistoryLoading.value = false;
    }
};

const filteredLabHistory = computed(() => {
    let data = [...labHistoryData.value];
    if (labHistorySearch.value) {
        const q = labHistorySearch.value.toLowerCase();
        data = data.filter(panel =>
            (panel.panel_name || '').toLowerCase().includes(q) ||
            (panel.category || '').toLowerCase().includes(q)
        );
    }
    return data.sort((a, b) => b.sort_time - a.sort_time);
});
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
             <h2 class="text-2xl font-bold text-gray-800 flex items-center"><BeakerIcon class="w-7 h-7 text-indigo-600 mr-2"/> Laboratory</h2>
             <Link :href="route('blood-bank.index')" class="bg-red-50 text-red-700 px-3 py-1 rounded-lg text-sm font-bold border border-red-200 hover:bg-red-100 transition flex items-center">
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
            <button @click="refresh" class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-indigo-700 flex items-center shadow-sm">
                <ArrowPathIcon class="w-4 h-4 mr-2"/> Refresh
            </button>
        </div>
      </div>

      <div class="border-b border-gray-200 mb-4 px-2">
        <nav class="-mb-px flex space-x-8">
          <button @click="activeTab='worklist'" :class="activeTab==='worklist' ? 'border-indigo-600 text-indigo-600 border-b-2' : 'text-gray-500 hover:text-gray-700'" class="py-3 px-1 font-medium transition">Worklist ({{ patientQueue.data ? patientQueue.data.length : 0 }})</button>
          <button @click="activeTab='verify'" :class="activeTab==='verify' ? 'border-indigo-600 text-indigo-600 border-b-2' : 'text-gray-500 hover:text-gray-700'" class="py-3 px-1 font-medium transition">Verify ({{ resultsReadyOrders.length }})</button>
          <button @click="activeTab='printing'" :class="activeTab==='printing' ? 'border-indigo-600 text-indigo-600 border-b-2' : 'text-gray-500 hover:text-gray-700'" class="py-3 px-1 font-medium transition">Ready to Print ({{ printingQueue.length }})</button>
          <button @click="activeTab='history'" :class="activeTab==='history' ? 'border-indigo-600 text-indigo-600 border-b-2' : 'text-gray-500 hover:text-gray-700'" class="py-3 px-1 font-medium transition">History</button>
        </nav>
      </div>

      <div v-if="activeTab === 'worklist'">
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 px-2">
            <div v-for="group in patientQueue.data" :key="group.patient.id" @click="openPatientModal(group)"
                 class="bg-white rounded-xl shadow-sm hover:shadow-lg cursor-pointer border border-gray-200 p-5 relative overflow-hidden transition transform hover:-translate-y-1"
                 :class="group.is_urgent ? 'ring-2 ring-red-500' : ''">

                <div class="absolute left-0 top-0 bottom-0 w-1.5" :class="group.status_summary === 'Pending' ? 'bg-yellow-400' : 'bg-blue-500'"></div>

                <div v-if="group.is_urgent" class="absolute top-0 right-0 bg-red-600 text-white px-2 py-0.5 text-[10px] font-black uppercase rounded-bl-lg flex items-center z-10 shadow-sm">
                    <FireIcon class="w-3 h-3 mr-1"/> URGENT
                </div>

                <div v-else-if="group.lab_partner" class="absolute top-2 right-2 bg-purple-100 text-purple-700 px-2 py-0.5 rounded text-[10px] font-bold border border-purple-200 flex items-center">
                     <BuildingOfficeIcon class="w-3 h-3 mr-1"/> {{ group.lab_partner.name }}
                </div>

                <div v-else-if="group.insurance_name" class="absolute top-2 right-2 bg-blue-50 text-blue-700 px-2 py-0.5 rounded text-[10px] font-bold border border-blue-100 truncate max-w-[120px]" :title="group.insurance_name">
                     {{ group.insurance_name }}
                </div>

                <div class="pl-2 mt-2">
                    <h3 class="text-lg font-bold text-gray-900">{{ group.patient.first_name }} {{ group.patient.last_name }}</h3>
                    <p class="text-xs text-gray-500 font-mono mt-0.5">{{ group.patient.uhid }}</p>

                    <div v-if="group.orders.some(o => o.is_delayed)" class="mt-2 flex items-center text-red-600 text-xs font-bold animate-pulse" title="Samples not collected within 24h">
                        <ExclamationTriangleIcon class="w-4 h-4 mr-1"/> Collection Delayed
                    </div>

                    <div class="mt-3 bg-gray-50 p-2 rounded text-sm text-gray-600 font-medium border border-gray-100 flex justify-between items-center">
                        <span>Requested Tests</span>
                        <span class="bg-gray-200 text-gray-700 px-2 py-0.5 rounded-full text-xs font-bold">{{ group.orders.length }}</span>
                    </div>
                </div>
            </div>
          </div>

          <div class="mt-6 px-2" v-if="props.patientQueue.links && props.patientQueue.links.length > 3">
             <Pagination :links="props.patientQueue.links" />
          </div>

          <div v-if="!patientQueue.data || patientQueue.data.length === 0" class="text-center py-20 bg-white rounded-xl border-2 border-dashed border-gray-300 mx-2 mt-4">
             <BeakerIcon class="w-12 h-12 text-gray-300 mx-auto mb-3"/>
             <p class="text-gray-500 font-medium">No pending patients found in worklist.</p>
          </div>
      </div>

      <div v-if="activeTab === 'verify'" class="bg-white shadow-md rounded-lg overflow-hidden border border-gray-200 h-[82vh] flex flex-col mx-2">
        <div class="overflow-y-auto flex-1">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50 sticky top-0 z-10 shadow-sm">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">UHID</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Patient</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Test / Panel</th>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Result</th>
                        <th class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <template v-for="item in resultsReadyOrders" :key="item.id">
                        <tr class="hover:bg-gray-50 cursor-pointer transition-colors" @click="toggleVerifyExpand(item.id)">
                            <td class="px-6 py-4 text-sm font-mono text-gray-500">{{ item.order.patient.uhid }}</td>
                            <td class="px-6 py-4 text-sm font-bold text-gray-900">{{ item.order.patient.first_name }} {{ item.order.patient.last_name }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600 flex items-center">
                                <ChevronRightIcon class="w-4 h-4 mr-2 transition-transform duration-200" :class="{'rotate-90': expandedVerifyIds.includes(item.id)}"/>
                                {{ item.service.name }}
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <span v-if="item.lab_results?.length > 1" class="bg-blue-100 text-blue-800 px-2 py-1 rounded-full text-xs font-medium">{{ item.lab_results.length }} Components</span>
                                <span v-else class="font-mono font-bold">
                                    {{ item.lab_results?.[0]?.result_value ?? '-' }}
                                    <span class="text-xs font-normal text-gray-400 ml-1">{{ item.lab_results?.[0]?.units }}</span>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right flex justify-end gap-2">
                                <button @click.stop="verifyOrder(item)" class="text-green-700 bg-green-100 border border-green-200 px-3 py-1.5 rounded-md text-xs font-bold hover:bg-green-200 transition shadow-sm">Verify Panel</button>
                                <button @click.stop="openRejectModal(item.lab_results?.[0]?.id)" class="text-red-700 bg-red-100 border border-red-200 px-3 py-1.5 rounded-md text-xs font-bold hover:bg-red-200 transition shadow-sm">Reject</button>
                            </td>
                        </tr>
                        <tr v-if="expandedVerifyIds.includes(item.id)" class="bg-gray-50">
                            <td colspan="5" class="px-6 py-4">
                                <div class="bg-white rounded-lg border border-gray-200 overflow-hidden shadow-inner">
                                    <table class="w-full text-xs">
                                        <thead class="bg-gray-100 text-gray-500"><tr><th class="px-4 py-2 text-left">Component</th><th class="px-4 py-2 text-left">Result</th><th class="px-4 py-2 text-left w-12">Flag</th><th class="px-4 py-2 text-left">Normal Range</th></tr></thead>
                                        <tbody>
                                            <tr v-for="res in item.lab_results" :key="res.id" class="border-b last:border-0 hover:bg-gray-50">
                                                <td class="px-4 py-2 font-medium text-gray-700">{{ res.test?.name || 'Main Result' }}</td>
                                                <td class="px-4 py-2 font-mono font-bold">{{ res.result_value }} <span class="text-gray-400 font-normal">{{ res.units }}</span></td>
                                                <td class="px-4 py-2"><FlagIcon v-if="res.flag !== 'Normal'" class="w-4 h-4 inline" :class="getFlagIconClass(res.flag)"/></td>
                                                <td class="px-4 py-2 text-gray-500">{{ res.reference_range || '-' }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <tr v-if="resultsReadyOrders.length === 0"><td colspan="5" class="text-center py-20 text-gray-400 flex flex-col items-center"><CheckCircleIcon class="w-12 h-12 mb-2 opacity-20"/>No results waiting verification.</td></tr>
                </tbody>
            </table>
        </div>
      </div>

      <div v-if="activeTab === 'printing'" class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden mx-2 min-h-[500px] flex">
          <div class="w-1/3 border-r bg-gray-50 overflow-y-auto">
              <div v-for="p in printingQueue" :key="p.id" @click="selectPrintPatient(p)" class="p-4 border-b cursor-pointer hover:bg-white" :class="selectedPrintPatient?.id===p.id?'bg-white border-l-4 border-l-indigo-600':''">
                  <div class="font-bold text-gray-900">{{ p.first_name }} {{ p.last_name }}</div>
                  <div class="text-xs text-gray-500 font-mono">{{ p.uhid }}</div>
                  <div class="text-xs bg-blue-100 text-blue-800 px-2 py-0.5 rounded inline-block mt-1" v-if="p.ready_items">{{ (p.ready_items || []).length }} Reports Ready</div>
              </div>
              <div v-if="printingQueue.length === 0" class="p-8 text-center text-gray-400">No pending prints.</div>
          </div>
          <div class="w-2/3 bg-white flex flex-col p-6">
              <div v-if="selectedPrintPatient" class="flex-1 flex flex-col">
                  <div class="flex justify-between items-center mb-4">
                      <h3 class="font-bold text-lg">Print Preview: {{ selectedPrintPatient.first_name }}</h3>
                      <button @click="printReport(selectedPrintPatient.id)" class="bg-gray-900 text-white px-4 py-2 rounded-lg text-sm font-bold flex items-center shadow hover:bg-black"><PrinterIcon class="w-5 h-5 mr-2"/> Print & Archive</button>
                  </div>
                  <div class="space-y-2 overflow-y-auto flex-1">
                      <div v-if="printLoading" class="text-center py-10">Loading details...</div>
                      <div v-else v-for="(grp, idx) in printDetails" :key="idx" class="border rounded p-3 shadow-sm">
                          <div class="font-bold border-b pb-1 mb-2 flex justify-between">
                              <span>{{ grp.service_name }}</span>
                              <span class="text-xs text-gray-400">{{ grp.verified_at }}</span>
                          </div>
                          <div v-for="res in grp.results" :key="res.id" class="text-sm flex justify-between py-1">
                              <span>{{ res.test_name }}</span><span class="font-mono font-bold" :class="getFlagColor(res.flag).includes('red') ? 'text-red-600' : 'text-gray-900'">{{ res.result_value }} {{ res.units }}</span>
                          </div>
                      </div>
                  </div>
              </div>
              <div v-else class="flex-1 flex items-center justify-center text-gray-400 flex-col">
                  <PrinterIcon class="w-16 h-16 mb-4 opacity-10"/>
                  <p>Select a patient to preview & print.</p>
              </div>
          </div>
      </div>

      <div v-if="activeTab === 'history'" class="flex h-[82vh] bg-white rounded-lg shadow-md overflow-hidden border border-gray-200 mx-2">
          <div class="w-1/3 border-r border-gray-200 flex flex-col bg-white">
            <div class="p-4 border-b bg-gray-50 flex justify-between items-center">
                <div><h3 class="font-bold text-gray-800">Patient History</h3><p class="text-xs text-gray-500">Verified results</p></div>
                <span class="bg-blue-100 text-blue-800 text-xs px-2 py-1 rounded-full">{{ props.historyPatients.data ? props.historyPatients.data.length : 0 }}</span>
            </div>
            <div class="overflow-y-auto flex-1">
                <div v-for="p in props.historyPatients.data" :key="p.id" @click="selectHistoryPatient(p)" class="p-4 border-b cursor-pointer hover:bg-blue-50 transition-colors duration-150" :class="selectedHistoryPatient?.id === p.id ? 'bg-blue-50 border-l-4 border-l-blue-500' : 'border-l-4 border-l-transparent'">
                    <div class="font-bold text-gray-800">{{ p.first_name }} {{ p.last_name }}</div>
                    <div class="text-xs text-gray-500 flex justify-between mt-1 font-mono"><span>{{ p.uhid }}</span></div>
                </div>
            </div>
          </div>

          <div class="w-2/3 flex flex-col bg-white">
              <div v-if="!selectedHistoryPatient" class="flex-1 flex items-center justify-center text-gray-400 flex-col"><CalendarDaysIcon class="w-16 h-16 mb-4 opacity-10"/><p class="font-medium">Select a patient to view history details.</p></div>
              <div v-else class="flex flex-col h-full">
                  <div class="p-4 border-b flex justify-between items-center bg-white shadow-sm z-10">
                      <div class="flex items-center gap-2 bg-gray-100 rounded-lg p-1">
                          <button @click="historyMode='today'; fetchHistory()" :class="historyMode==='today'?'bg-white shadow text-indigo-600':'text-gray-500'" class="px-3 py-1.5 rounded-md text-xs font-bold transition">Today</button>
                          <button @click="historyMode='days'; historyDays=30; fetchHistory()" :class="historyMode==='days'?'bg-white shadow text-indigo-600':'text-gray-500'" class="px-3 py-1.5 rounded-md text-xs font-bold transition">Last 30 Days</button>
                          <div class="h-4 w-px bg-gray-300 mx-1"></div>
                          <input type="date" id="historySingleDate" name="historySingleDate" v-model="historySingleDate" @change="historyMode='single'; fetchHistory()" class="border-0 bg-transparent text-xs font-bold p-1 h-7 w-32 cursor-pointer focus:ring-0" :class="historyMode==='single'?'text-indigo-600':''">
                          <button @click="toggleRangeInputs" :class="historyMode==='range'||showRangeInputs?'bg-white shadow text-indigo-600':'text-gray-500'" class="px-3 py-1.5 rounded-md text-xs font-bold flex items-center transition">Range <ChevronDownIcon class="w-3 h-3 ml-1"/></button>
                      </div>
                      <div class="flex gap-2">
                          <button @click="printHistoryToday" class="bg-white border border-gray-300 text-gray-700 px-3 py-2 rounded-lg text-xs font-bold hover:bg-gray-50 transition flex items-center shadow-sm"><PrinterIcon class="w-4 h-4 mr-2 text-gray-500"/> Print Today</button>
                          <button @click="printSelectedHistory" :disabled="selectedHistoryIds.length === 0" class="bg-indigo-600 text-white px-3 py-2 rounded-lg text-xs font-bold hover:bg-indigo-700 disabled:opacity-50 flex items-center shadow-sm transition"><PrinterIcon class="w-4 h-4 mr-2"/> Print Selected ({{ selectedHistoryIds.length }})</button>
                      </div>
                  </div>
                  <div v-if="showRangeInputs" class="flex items-center gap-3 p-3 bg-gray-50 border-b animate-fade-in-down">
                      <span class="text-xs text-gray-600 font-bold uppercase">From:</span>
                      <input type="date" id="historyStartDate" name="historyStartDate" v-model="historyStartDate" class="border-gray-300 rounded px-2 py-1 text-xs shadow-sm">
                      <span class="text-xs text-gray-600 font-bold uppercase">To:</span>
                      <input type="date" id="historyEndDate" name="historyEndDate" v-model="historyEndDate" class="border-gray-300 rounded px-2 py-1 text-xs shadow-sm">
                      <button @click="fetchHistory" class="ml-auto bg-indigo-600 text-white px-4 py-1 rounded-md text-xs font-bold shadow hover:bg-indigo-700">Apply Filter</button>
                  </div>
                  <div class="flex-1 overflow-y-auto p-5 bg-gray-50/50">
                      <div v-if="historyDetails && historyDetails.length > 0" class="space-y-4">
                          <div v-for="panel in historyDetails" :key="panel.order_item_id" class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden transition hover:shadow-md">
                              <div class="p-4 flex items-center justify-between bg-white cursor-pointer" @click="toggleHistoryExpand(panel.order_item_id)">
                                  <div class="flex items-center gap-4">
                                      <input type="checkbox" :id="'history_cb_'+panel.order_item_id" :name="'history_cb_'+panel.order_item_id" :checked="panel.results.every(r => selectedHistoryIds.includes(r.id))" @change.stop="toggleHistorySelection(panel)" class="rounded text-indigo-600 focus:ring-indigo-500 h-5 w-5 cursor-pointer border-gray-300">
                                      <div><div class="font-bold text-gray-800 text-base">{{ panel.panel_name }}</div><div class="text-xs text-gray-400 mt-0.5 uppercase tracking-wider">{{ panel.category }}</div></div>
                                  </div>
                                  <div class="flex items-center gap-3">
                                      <span class="text-xs text-gray-400 font-mono bg-gray-100 px-2 py-1 rounded">{{ panel.verified_at }}</span>
                                      <div class="p-1 rounded-full hover:bg-gray-100 transition"><ChevronRightIcon class="w-5 h-5 text-gray-400 transition-transform duration-200" :class="{'rotate-90': expandedHistoryIds.includes(panel.order_item_id)}"/></div>
                                  </div>
                              </div>
                              <div v-if="expandedHistoryIds.includes(panel.order_item_id)" class="border-t border-gray-100 p-3 bg-gray-50/30">
                                  <table class="w-full text-xs text-left">
                                      <thead class="text-gray-400 uppercase tracking-wider"><tr><th class="p-2 font-bold">Test</th><th class="p-2 font-bold">Result</th><th class="p-2 font-bold w-10">Flag</th><th class="p-2 font-bold">Ref Range</th><th class="p-2 font-bold text-right">Status</th></tr></thead>
                                      <tbody class="text-gray-700">
                                          <tr v-for="res in panel.results" :key="res.id" class="border-b border-gray-100 last:border-0 hover:bg-white transition">
                                              <td class="p-2 font-medium">{{ res.test_name }}</td>
                                              <td class="p-2 font-mono text-sm font-bold">{{ res.result_value }} <span class="text-gray-400 text-[10px] font-normal">{{ res.units }}</span></td>
                                              <td class="p-2"><FlagIcon v-if="res.flag !== 'Normal'" class="w-4 h-4 inline" :class="getFlagIconClass(res.flag)"/></td>
                                              <td class="p-2 text-gray-500">{{ res.reference_range || '-' }}</td>
                                              <td class="p-2 text-right text-gray-400"><span v-if="res.printed_at" class="bg-green-100 text-green-700 px-1.5 py-0.5 rounded text-[10px] font-bold">Printed</span><span v-else class="bg-gray-200 text-gray-600 px-1.5 py-0.5 rounded text-[10px]">New</span></td>
                                          </tr>
                                      </tbody>
                                  </table>
                              </div>
                          </div>
                      </div>
                      <div v-else-if="!historyLoading" class="text-center py-20 text-gray-400 flex flex-col items-center"><DocumentTextIcon class="w-16 h-16 mb-4 opacity-10"/><p class="text-lg font-medium text-gray-500">No history found</p><p class="text-sm">Try adjusting the date filters.</p></div>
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
                         <h3 class="text-2xl font-bold text-gray-900">{{ activePatientGroup.patient.first_name }} {{ activePatientGroup.patient.last_name }}</h3>
                         <div class="text-sm text-gray-500 flex items-center gap-2">
                             <span class="font-mono bg-gray-100 px-2 rounded">{{ activePatientGroup.patient.uhid }}</span>
                             <span v-if="activePatientGroup.lab_partner" class="bg-purple-100 text-purple-800 px-2 rounded text-xs font-bold border border-purple-200">
                                 Referral: {{ activePatientGroup.lab_partner.name }}
                             </span>
                             <span v-else>• Internal Patient</span>
                         </div>
                     </div>
                 </div>
                 <button @click="showPatientModal = false" class="text-gray-400 hover:text-gray-600 p-2 hover:bg-gray-100 rounded-full transition"><XMarkIcon class="w-6 h-6 text-gray-400"/></button>
             </div>

             <div class="flex-1 overflow-y-auto p-8 bg-gray-50 space-y-4">
                 <div v-if="activePatientGroup.orders.some(o => o.status === 'Pending')" class="bg-yellow-50 border-l-4 border-yellow-400 p-5 mb-6 flex justify-between items-center rounded-r-lg shadow-sm">
                     <div>
                         <h4 class="text-yellow-800 font-bold text-lg flex items-center"><ExclamationTriangleIcon class="w-5 h-5 mr-2"/> Pending Sample Collection</h4>
                         <p class="text-sm text-yellow-700 mt-1">
                             {{ activePatientGroup.lab_partner ? 'This is an EXTERNAL sample. Please verify receipt of physical specimen.' : 'This patient has tests waiting for sample collection.' }}
                         </p>
                     </div>
                     <button @click="openCollectionModal" class="bg-yellow-500 text-white px-6 py-2.5 rounded-lg shadow-lg text-sm font-bold hover:bg-yellow-600 animate-pulse transition transform hover:scale-105">
                         {{ activePatientGroup.lab_partner ? 'Confirm Receipt' : 'Collect All Samples' }}
                     </button>
                 </div>

                 <div class="space-y-4">
                     <div v-for="item in activePatientGroup.orders.filter(o => o.status !== 'Pending')" :key="item.id" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 transition hover:shadow-md">
                         <div class="flex justify-between mb-4 items-center border-b border-gray-100 pb-3">
                             <div class="flex items-center gap-3">
                                 <span class="font-bold text-xl text-gray-800">{{ item.service.name }}</span>
                                 <span v-if="item.is_panel" class="text-[10px] font-bold uppercase bg-purple-100 text-purple-700 px-2 py-0.5 rounded border border-purple-200">Panel</span>
                                 <span v-if="item.rejection_reason" class="bg-red-100 text-red-700 text-xs px-2 py-1 rounded border border-red-200 flex items-center gap-1 group relative cursor-help">
                                     <XCircleIcon class="w-3 h-3"/> Rejected
                                     <div class="absolute bottom-full mb-2 hidden group-hover:block w-48 bg-gray-800 text-white text-xs rounded p-2 z-50">
                                         {{ item.rejection_reason }}
                                     </div>
                                 </span>
                             </div>
                             <span class="text-xs font-bold uppercase px-2.5 py-1 rounded-full bg-green-100 text-green-700 border border-green-200">{{ item.status }}</span>
                         </div>

                         <div v-if="item.template_layout === 'urine'">
                            <button @click="openUrineModal(item)" class="w-full bg-yellow-50 border-2 border-dashed border-yellow-200 text-yellow-800 py-3 rounded-lg font-bold flex items-center justify-center hover:bg-yellow-100 transition">
                                <BeakerIcon class="w-5 h-5 mr-2 text-yellow-600"/> Enter Urine Analysis
                            </button>
                            <div v-if="formValues[item.id]?.value" class="mt-2 text-xs text-green-700 bg-green-50 px-2 py-1 rounded border border-green-100 text-center font-bold">
                                Data Saved
                            </div>
                         </div>

                         <div v-else-if="item.is_panel">
                             <div class="flex justify-between items-center">
                                 <div class="text-sm text-gray-500">
                                     {{ item.panel_components?.length || 0 }} components defined.
                                 </div>
                                 <button @click="openPanelModal(item)" class="bg-indigo-50 border border-indigo-200 text-indigo-700 px-5 py-2.5 rounded-lg flex items-center hover:bg-indigo-100 transition group shadow-sm">
                                     <span class="font-bold group-hover:text-indigo-900 mr-2">Enter Results</span>
                                     <DocumentTextIcon class="w-5 h-5 group-hover:scale-110 transition-transform"/>
                                 </button>
                             </div>
                             <div class="mt-3 flex gap-2 flex-wrap">
                                 <div v-for="comp in item.panel_components" :key="comp.id">
                                     <span v-if="formValues[`panel-${item.id}-${comp.id}`]?.value" class="text-xs bg-gray-100 border px-2 py-1 rounded text-gray-600 font-mono">
                                         {{ comp.name }}: <b class="text-indigo-600">{{ formValues[`panel-${item.id}-${comp.id}`].value }}</b>
                                     </span>
                                 </div>
                             </div>
                         </div>

                         <div v-else class="grid grid-cols-12 gap-6 items-start">
                             <div class="col-span-12 md:col-span-4">
                                 <label :for="'result_' + item.id" class="text-xs font-bold text-gray-500 mb-1 block uppercase tracking-wide">Result <span v-if="item.service.units" class="normal-case font-normal text-gray-400">({{ item.service.units }})</span></label>

                                 <template v-if="getInputType(item.service.lab_test) === 'select'">
                                     <select :id="'result_' + item.id" :name="'result_' + item.id" :ref="el => inputRefs.push(el)" @keydown.enter.prevent="focusNextInput" @keydown.down.prevent="focusNextInput" v-model="formValues[item.id].value" class="w-full border-gray-300 rounded-lg p-2.5 text-sm focus:ring-indigo-500 focus:border-indigo-500 shadow-sm">
                                         <option value="">Select Option...</option>
                                         <option v-for="opt in (item.service.lab_test.result_config?.options || [])" :key="opt" :value="opt">{{ opt }}</option>
                                     </select>
                                 </template>
                                 <template v-else-if="getInputType(item.service.lab_test) === 'text'">
                                     <textarea :id="'result_' + item.id" :name="'result_' + item.id" :ref="el => inputRefs.push(el)" v-model="formValues[item.id].value" rows="2" class="w-full border-gray-300 rounded-lg p-2.5 text-sm focus:ring-indigo-500 focus:border-indigo-500 shadow-sm"></textarea>
                                 </template>
                                 <template v-else>
                                     <input :id="'result_' + item.id" :name="'result_' + item.id" :ref="el => inputRefs.push(el)" @keydown.enter.prevent="focusNextInput" @keydown.down.prevent="focusNextInput" v-model="formValues[item.id].value" type="number" :step="item.service.lab_test?.result_config?.decimals ? '0.01' : '1'" class="w-full border-gray-300 rounded-lg p-2.5 font-mono text-lg focus:ring-indigo-500 focus:border-indigo-500 shadow-sm" placeholder="0.0">
                                 </template>
                             </div>

                             <div class="col-span-12 md:col-span-3">
                                 <label class="text-xs font-bold text-gray-500 mb-1 block uppercase tracking-wide">Interpretation</label>
                                 <div class="h-[42px] flex items-center justify-center rounded-lg border font-bold text-sm transition-all duration-300 shadow-sm"
                                      :class="getFlagColor(calculateFlag(formValues[item.id].value, item))">
                                     {{ calculateFlag(formValues[item.id].value, item) }}
                                 </div>
                             </div>

                             <div class="col-span-12 md:col-span-5">
                                 <label :for="'notes_' + item.id" class="text-xs font-bold text-gray-500 mb-1 block uppercase tracking-wide">Notes</label>
                                 <input :id="'notes_' + item.id" :name="'notes_' + item.id" :ref="el => inputRefs.push(el)" @keydown.enter.prevent="focusNextInput" @keydown.down.prevent="focusNextInput" v-model="formValues[item.id].notes" type="text" class="w-full border-gray-300 rounded-lg p-2.5 text-sm focus:ring-indigo-500 focus:border-indigo-500 shadow-sm" placeholder="Optional comments...">
                             </div>
                         </div>
                     </div>
                 </div>
             </div>

             <div class="px-6 py-4 border-t flex justify-between items-center bg-white sticky bottom-0 z-10 shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.05)]">
                 <div class="flex gap-3 ml-auto">
                     <button @click="showPatientModal = false" class="px-5 py-2.5 text-gray-600 font-medium hover:bg-gray-100 rounded-lg transition">Cancel</button>
                     <button @click="saveAllResults" class="bg-indigo-600 text-white px-8 py-2.5 rounded-lg font-bold hover:bg-indigo-700 shadow-lg hover:shadow-xl transition transform hover:-translate-y-0.5 flex items-center">
                         <CheckCircleIcon class="w-5 h-5 mr-2"/> Save Results
                     </button>
                 </div>
             </div>
         </div>
      </Modal>

      <Modal :show="showPanelModal" @close="showPanelModal = false" maxWidth="3xl">
         <div v-if="activePanelItem" class="p-6 h-[70vh] flex flex-col">
             <h3 class="text-xl font-bold mb-4">{{ activePanelItem.service.name }}</h3>
             <div class="flex-1 overflow-y-auto space-y-2">
                 <div v-for="comp in activePanelItem.panel_components" :key="comp.id" class="grid grid-cols-2 gap-4">
                     <div class="text-sm font-bold"><label :for="'panel_' + activePanelItem.id + '_' + comp.id">{{ comp.name }}</label></div>
                     <input :id="'panel_' + activePanelItem.id + '_' + comp.id" :name="'panel_' + activePanelItem.id + '_' + comp.id" v-model="formValues[`panel-${activePanelItem.id}-${comp.id}`].value" class="border rounded p-1">
                 </div>
             </div>
             <div class="mt-4 flex justify-end">
                 <button @click="closePanelModal" class="bg-indigo-600 text-white px-4 py-2 rounded">Done</button>
             </div>
         </div>
      </Modal>

      <Modal :show="showUrineModal" @close="showUrineModal = false" maxWidth="5xl">
           <div class="flex flex-col h-[90vh] bg-white rounded-lg">
               <div class="bg-yellow-50 p-6 border-b border-yellow-200 flex justify-between"><h2 class="text-2xl font-black text-yellow-800">Urine Analysis</h2><button @click="showUrineModal=false"><XMarkIcon class="w-6 h-6 text-gray-400"/></button></div>
               <div class="flex-1 overflow-y-auto p-8 bg-gray-50 space-y-8">
                   <section><h3 class="text-sm font-black text-gray-500 uppercase tracking-widest mb-4 border-b pb-1">Physical</h3><div class="grid grid-cols-3 gap-6 bg-white p-5 rounded shadow-sm"><div><label for="urineColor" class="text-xs font-bold uppercase">Color</label><select id="urineColor" name="urineColor" v-model="urineForm.macroscopic.color" class="w-full border rounded p-2 text-sm"><option v-for="c in urineColors" :key="c">{{ c }}</option></select></div><div><label for="urineApp" class="text-xs font-bold uppercase">Appearance</label><select id="urineApp" name="urineApp" v-model="urineForm.macroscopic.appearance" class="w-full border rounded p-2 text-sm"><option v-for="a in urineAppearances" :key="a">{{ a }}</option></select></div><div><label for="urineDep" class="text-xs font-bold uppercase">Deposit</label><input id="urineDep" name="urineDep" v-model="urineForm.macroscopic.deposit" class="w-full border rounded p-2 text-sm"></div></div></section>
                   <section><h3 class="text-sm font-black text-gray-500 uppercase tracking-widest mb-4 border-b pb-1">Chemical</h3><div class="bg-white p-6 rounded shadow-sm grid grid-cols-5 gap-6"><div class="col-span-5 grid grid-cols-2 gap-6 mb-2 pb-4 border-b border-dashed"><div><label for="urinePH" class="text-xs font-bold uppercase">pH</label><select id="urinePH" name="urinePH" v-model="urineForm.chemical.reaction_ph" class="w-full border rounded text-sm"><option v-for="p in ['5.0', '6.0', '7.0', '8.0']" :key="p">{{ p }}</option></select></div><div><label for="urineSG" class="text-xs font-bold uppercase">S.G</label><select id="urineSG" name="urineSG" v-model="urineForm.chemical.specific_gravity" class="w-full border rounded text-sm"><option v-for="s in ['1.005', '1.010', '1.020']" :key="s">{{ s }}</option></select></div></div><div v-for="strip in urineStrips" :key="strip"><label :for="'strip_' + strip" class="text-xs font-bold capitalize">{{ strip }}</label><select :id="'strip_' + strip" :name="'strip_' + strip" v-model="urineForm.chemical[strip]" class="w-full border rounded text-sm font-bold" :class="{'text-blue-600': urineForm.chemical[strip].includes('+')}"><option v-for="opt in urineStripOptions" :key="opt">{{ opt }}</option></select><div class="h-1.5 w-full bg-gray-100 mt-1 rounded-full overflow-hidden"><div class="h-full transition-all duration-500" :class="{'w-0': urineForm.chemical[strip]==='Nil','w-1/4 bg-yellow-200':urineForm.chemical[strip]==='Trace','w-1/2 bg-yellow-400':urineForm.chemical[strip]==='+','w-full bg-red-600':urineForm.chemical[strip].length>=3}"></div></div></div></div></section>
                   <section><h3 class="text-sm font-black text-gray-500 uppercase tracking-widest mb-4 border-b pb-1">Microscopic</h3><div class="bg-white p-6 rounded shadow-sm space-y-6"><div class="grid grid-cols-3 gap-6"><div><label for="pusCells" class="text-xs font-bold uppercase">Pus Cells</label><select id="pusCells" name="pusCells" v-model="urineForm.microscopic.pus_cells" class="w-full border rounded text-sm"><option>Nil</option><option>0-1</option><option>2-3</option><option>> 50</option></select></div><div><label for="rbcs" class="text-xs font-bold uppercase">RBCs</label><select id="rbcs" name="rbcs" v-model="urineForm.microscopic.rbcs" class="w-full border rounded text-sm"><option>Nil</option><option>0-1</option><option>> 50</option></select></div><div><label for="epiCells" class="text-xs font-bold uppercase">Epithelial</label><select id="epiCells" name="epiCells" v-model="urineForm.microscopic.epithelial_cells" class="w-full border rounded text-sm"><option>Nil</option><option>Few</option><option>Many</option></select></div></div><div class="border-t border-dashed pt-4"><label class="text-xs font-bold uppercase mb-2">Others</label><div v-for="(other, idx) in urineForm.microscopic.others" :key="idx" class="flex gap-2 mb-2"><select :id="'otherName_' + idx" :name="'otherName_' + idx" v-model="other.name" class="w-1/2 border rounded text-sm"><option>Bacteria</option><option>Yeast Cells</option></select><select :id="'otherDensity_' + idx" :name="'otherDensity_' + idx" v-model="other.density" class="w-1/3 border rounded text-sm"><option>+</option><option>++</option></select><button @click="removeUrineOther(idx)" class="text-red-500 font-bold px-2">×</button></div><button @click="addUrineOther" class="text-xs font-bold text-indigo-600 flex items-center mt-2"><PlusCircleIcon class="w-4 h-4 mr-1"/> Add Finding</button></div></div></section>
               </div>
               <div class="p-6 border-t bg-white flex justify-end gap-3"><button @click="showUrineModal=false" class="px-6 py-2 text-gray-600 font-bold">Cancel</button><button @click="saveUrineResult" class="bg-yellow-500 text-white px-8 py-2 rounded font-bold shadow">Save Urinalysis</button></div>
           </div>
      </Modal>

      <Modal :show="showPrintModal" @close="showPrintModal = false" maxWidth="4xl">
          <div v-if="selectedPrintPatient" class="flex flex-col h-[80vh] bg-white rounded-lg"><div class="p-4 border-b flex justify-between bg-gray-50"><h3 class="font-bold">Print Preview</h3><button @click="printReport(selectedPrintPatient.id)" class="bg-gray-900 text-white px-4 py-2 rounded font-bold shadow flex items-center"><PrinterIcon class="w-4 h-4 mr-2"/> Print</button></div><div class="flex-1 overflow-y-auto p-8 bg-gray-100"><div class="bg-white shadow p-8 max-w-2xl mx-auto min-h-[500px]"><div v-for="(grp, idx) in printDetails" :key="idx" class="mb-4"><div class="font-bold border-b mb-2">{{ grp.service_name }}</div><table class="w-full text-sm"><tr v-for="res in grp.results" :key="res.id"><td class="py-1">{{ res.test_name }}</td><td class="py-1 font-bold text-right">{{ res.result_value }} {{ res.units }}</td></tr></table></div></div></div></div>
      </Modal>

      <Modal :show="showCollectionModal" @close="showCollectionModal=false" maxWidth="md"><div class="p-6 text-center"><h3 class="text-lg font-bold mb-4">Confirm Collection</h3><button @click="confirmCollection" class="bg-green-600 text-white px-6 py-2 rounded font-bold">Confirm</button></div></Modal>

      <Modal :show="showRejectModal" @close="showRejectModal=false" maxWidth="md"><div class="p-6"><h3 class="font-bold text-red-800 mb-4"><label for="rejectReason">Reject Result</label></h3><textarea id="rejectReason" name="rejectReason" v-model="rejectReason" class="w-full border rounded p-2 mb-4"></textarea><button @click="confirmReject" class="bg-red-600 text-white px-4 py-2 rounded">Confirm</button></div></Modal>

      <Modal :show="showLabModal" @close="showLabModal = false" maxWidth="6xl">
          <div class="flex flex-col h-[90vh] bg-white rounded-lg overflow-hidden">
              <div class="bg-gray-50 p-6 border-b flex justify-between items-center"><h2 class="text-2xl font-bold text-gray-800">Lab Results</h2><button @click="showLabModal = false"><XMarkIcon class="w-6 h-6 text-gray-400"/></button></div>
              <div class="flex-1 overflow-y-auto p-6">
                   <div v-for="panel in filteredLabHistory" :key="panel.order_item_id" class="bg-white border rounded-xl mb-4 overflow-hidden shadow-sm">
                        <div class="bg-gray-50 px-4 py-2 border-b font-bold text-gray-700">{{ panel.panel_name }} <span class="text-xs float-right">{{ panel.verified_at }}</span></div>
                        <table class="w-full text-sm"><tr v-for="res in panel.results" :key="res.id" class="border-b"><td class="p-3">{{ res.test_name }}</td><td class="p-3 font-bold">{{ res.result_value }} {{ res.units }}</td><td class="p-3 text-gray-500">{{ res.reference_range }}</td></tr></table>
                   </div>
              </div>
          </div>
      </Modal>

    </div>
  </AuthenticatedLayout>
</template>

<style scoped>
/* Transitions */
</style>
