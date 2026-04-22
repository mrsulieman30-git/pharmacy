<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import Modal from '@/Components/Modal.vue';
import { Head, useForm, router, usePage, Link } from '@inertiajs/vue3';
import { ref, computed, watch, nextTick, onMounted } from 'vue';
import axios from 'axios';
import debounce from 'lodash/debounce';
import { TabGroup, TabList, Tab, TabPanels, TabPanel } from '@headlessui/vue';
import {
    ClipboardDocumentListIcon,
    UserIcon,
    HeartIcon,
    MagnifyingGlassIcon,
    CheckCircleIcon,
    XMarkIcon,
    DocumentTextIcon,
    ArrowTopRightOnSquareIcon,
    BeakerIcon,
    CalendarDaysIcon,
    FunnelIcon,
    ChevronDownIcon,
    FlagIcon,
    ClockIcon,
    ExclamationTriangleIcon,
    ExclamationCircleIcon,
    ArrowPathRoundedSquareIcon,
    ArchiveBoxIcon,
    SparklesIcon,
    PlusIcon,
    TrashIcon,
    PencilSquareIcon
} from '@heroicons/vue/24/solid';

// ----------------------------------------------------------------------
// 1. PROPS & INITIALIZATION
// ----------------------------------------------------------------------
const props = defineProps({
    appointment: Object,
    template: Object,
    services: Object, // Kept for reference
    orderSets: Array,
    orderedServiceIds: Array,
});

const page = usePage();
const patient = props.appointment.patient;
const existingNote = props.appointment.clinical_note;

// Role checks
const userRole = computed(() => (page.props.auth.user?.role || '').toLowerCase());
const isLab = computed(() => userRole.value === 'lab');
const isDoctor = computed(() => userRole.value === 'doctor' || userRole.value === 'clinician');

// ----------------------------------------------------------------------
// 2. CLINICAL NOTE STATE & LOGIC
// ----------------------------------------------------------------------
const getInitialFieldValue = (fieldId) => {
    if (!existingNote || !existingNote.data) return '';

    // Parse if string
    let parsedData = existingNote.data;
    if (typeof parsedData === 'string') {
        try { parsedData = JSON.parse(parsedData); } catch(e){}
    }

    if (Array.isArray(parsedData)) {
        const found = parsedData.find(d => d.template_field_id == fieldId);
        return found ? found.value : '';
    }
    return '';
};

// Hydrate fields from existing note or empty
const initialFields = {};
if (props.template && props.template.fields) {
    props.template.fields.forEach(field => {
        initialFields[field.id] = getInitialFieldValue(field.id);
    });
}

// MAIN FORM: Stores Clinical Note + The New Order Basket
const noteForm = useForm({
    template_id: props.template?.id,
    fields: initialFields,
    diagnosis_text: existingNote?.provisional_diagnosis || '',
    complete_visit: false,

    // NEW STRUCTURE FOR ORDERS (Separated by Type)
    orders: {
        lab: [],
        pharmacy: [],
        general: []
    }
});

const saveNote = (complete = false) => {
    if (complete) {
        if (!confirm("Are you sure you want to finish this consultation? This will mark the appointment as Completed and send all orders.")) return;
        noteForm.complete_visit = true;
    } else {
        noteForm.complete_visit = false;
    }

    noteForm.post(route('consultation.store', props.appointment.id), {
        preserveScroll: true,
        onSuccess: () => {
            // Flash message handled by layout
            if (complete) router.visit(route('dashboard'));
        },
        onError: (errors) => {
            console.error("Submission errors:", errors);
            alert("Please check the form for errors.");
        }
    });
};

// ----------------------------------------------------------------------
// 3. NEW 3D GRID ORDERING & SEARCH LOGIC
// ----------------------------------------------------------------------
// -- MODAL & EXTERNAL ORDERS STATE --
const activeModal = ref(null); // 'lab', 'pharmacy', 'general'
const searchQuery = ref('');
const searchResults = ref([]);
const isSearching = ref(false);
const searchInput = ref(null);
const isExternalOrder = ref(false);
const customItemName = ref('');
// ------------------------------------
// -- PHARMACY DOSAGE STATE --
// ------------------------------------
const selectedDrug = ref(null);
const dosageForm = ref({
    dose: '',        // e.g. "500mg"
    frequency: 3,    // e.g. 3 (TID)
    duration: 3,     // e.g. 5 days
    instruction: ''  // e.g. "Take after food"
});

// Auto-Calculate Total Pills (Frequency * Duration)
const totalPills = computed(() => {
    const freq = parseInt(dosageForm.value.frequency) || 0;
    const dur = parseInt(dosageForm.value.duration) || 0;
    return freq * dur;
});

// -- MODAL ACTIONS --
const openModal = (type) => {
    activeModal.value = type;
    searchQuery.value = '';
    searchResults.value = [];
    selectedDrug.value = null;

    // Auto-focus the search input
    nextTick(() => {
        if (searchInput.value) searchInput.value.focus();
    });
};

const closeModal = () => {
    activeModal.value = null;
    selectedDrug.value = null;
    searchQuery.value = '';
    searchResults.value = [];
};

// -- REAL-TIME DATABASE SEARCH --
const performSearch = debounce(async () => {
    if (searchQuery.value.length < 2) {
        searchResults.value = [];
        return;
    }
    isSearching.value = true;

    // Map the button type to the Database 'Category' or 'Department'
    const categoryMap = {
        'lab': 'Laboratory',
        'pharmacy': 'Pharmacy',
        'general': 'General'
    };

    try {
        const { data } = await axios.get(route('api.services.search'), {
            params: {
                q: searchQuery.value,
                category: categoryMap[activeModal.value]
            }
        });
        searchResults.value = data;
    } catch (e) {
        console.error("Search failed:", e);
    } finally {
        isSearching.value = false;
    }
}, 300);

// -- ITEM SELECTION --
const isServiceAvailable = (item) => {
    const category = (item.category || '').toLowerCase();
    const dept = (item.department || '').toLowerCase();
    const isPharmacy = category === 'pharmacy' || category === 'drug' || category === 'medicine' || dept === 'pharmacy';

    if (isPharmacy) {
        return (item.inventory_items_sum_quantity_in_stock || 0) > 0;
    }
    return String(item.status || '').toLowerCase() === 'active';
};

const selectItem = (item) => {
    const isAvail = isServiceAvailable(item);
    if (!isAvail && !isExternalOrder.value) return;

    const finalItem = { ...item };
    if (isExternalOrder.value) finalItem.is_external = true;

    if (activeModal.value === 'pharmacy') {
        // --- Smart Allergy Checker ---
        const Allergies = props.appointment.patient?.allergies || [];
        const match = Allergies.find(all => String(all || '').toLowerCase().includes(item.name.toLowerCase()) || item.name.toLowerCase().includes(String(all || '').toLowerCase()));
        if (match && !confirm(`⚠️ ALLERGY ALERT: This patient is allergic to "${match}". Are you sure you want to prescribe "${item.name}"?`)) {
            return;
        }

        selectedDrug.value = finalItem;
        dosageForm.value = {
            dose: finalItem.description || '',
            frequency: 3,
            duration: 3,
            instruction: 'Take orally'
        };
    } else {
        addItemToBasket(activeModal.value, finalItem);
        searchQuery.value = '';
        searchResults.value = [];
    }
};

const addCustomItem = () => {
    if (!customItemName.value.trim()) return;

    const dummyItem = {
        id: 'cust_' + Date.now(),
        name: customItemName.value,
        code: 'CUSTOM',
        is_external: true,
        status: 'Active',
        department: activeModal.value === 'lab' ? 'Laboratory' : (activeModal.value === 'pharmacy' ? 'Pharmacy' : 'General')
    };

    if (activeModal.value === 'pharmacy') {
        // --- Smart Allergy Checker ---
        const Allergies = props.appointment.patient?.allergies || [];
        const match = Allergies.find(all => String(all || '').toLowerCase().includes(dummyItem.name.toLowerCase()) || dummyItem.name.toLowerCase().includes(String(all || '').toLowerCase()));
        if (match && !confirm(`⚠️ ALLERGY ALERT: Patient is allergic to "${match}". Proceed?`)) {
            return;
        }

        selectedDrug.value = dummyItem;
        dosageForm.value = { dose: '', frequency: 3, duration: 3, instruction: 'Take orally' };
    } else {
        addItemToBasket(activeModal.value, dummyItem);
    }
    customItemName.value = '';
    isExternalOrder.value = false;
    closeModal();
};

const confirmPharmacyItem = () => {
    // Convert frequency value to readable label
    const freqMap = { 1: 'OD (Once Daily)', 2: 'BID (Twice Daily)', 3: 'TID (3x Daily)', 4: 'QID (4x Daily)' };
    const freqLabel = freqMap[dosageForm.value.frequency] || dosageForm.value.frequency + 'x Daily';

    const drug = {
        ...selectedDrug.value,
        quantity: totalPills.value, // The calculated total to dispense
        dose_instruction: `${dosageForm.value.dose} | ${freqLabel} | ${dosageForm.value.duration} Days. ${dosageForm.value.instruction}`,
        // Save raw values for backend if needed
        raw_freq: dosageForm.value.frequency,
        raw_duration: dosageForm.value.duration
    };

    addItemToBasket('pharmacy', drug);
    selectedDrug.value = null; // Return to search list
    searchQuery.value = '';
};

const addItemToBasket = (category, item) => {
    // Prevent duplicates
    if (!noteForm.orders[category].find(i => i.id === item.id)) {
        noteForm.orders[category].push(item);
    }
};

const removeItem = (category, index) => {
    noteForm.orders[category].splice(index, 1);
};

// ----------------------------------------------------------------------
// 4. PREGNANCY LOGIC (Preserved)
// ----------------------------------------------------------------------
const showPregnancyWizard = ref(false);
const pregnancyForm = useForm({ lmp_date: '', edd_date: '', gestational_weeks: '' });

onMounted(() => {
    if (patient.is_pregnant && patient.gender === 'Female' && (!patient.pregnancy_details || !patient.pregnancy_details.edd)) {
        showPregnancyWizard.value = true;
    }
});

const calculateEDD = () => {
    if (pregnancyForm.lmp_date) {
        const lmp = new Date(pregnancyForm.lmp_date);
        const edd = new Date(lmp.getTime() + (280 * 24 * 60 * 60 * 1000));
        pregnancyForm.edd_date = edd.toISOString().split('T')[0];
        const now = new Date();
        const diffWeeks = Math.ceil(Math.abs(now - lmp) / (1000 * 60 * 60 * 24 * 7));
        pregnancyForm.gestational_weeks = diffWeeks;
    }
};
const savePregnancyData = () => showPregnancyWizard.value = false;

// ----------------------------------------------------------------------
// 5. TRANSFUSION LOGIC (Preserved)
// ----------------------------------------------------------------------
const showTransfusionModal = ref(false);
const transfusionForm = useForm({
    patient_id: patient.id,
    blood_group: 'Any',
    component: 'Packed RBC',
    units: 1,
    urgency: 'Routine',
    indication: ''
});
const submitTransfusionRequest = () => {
    transfusionForm.post(route('blood-bank.request.store'), {
        onSuccess: () => {
            showTransfusionModal.value = false;
            transfusionForm.reset();
        }
    });
};

// ----------------------------------------------------------------------
// 6. LAB RESULTS EXPLORER (Preserved)
// ----------------------------------------------------------------------
const showLabModal = ref(false);
const showRejectModal = ref(false);
const rejectReason = ref('');
const resultToRejectId = ref(null);
const labHistoryLoading = ref(false);
const labHistoryData = ref([]);
const labHistorySearch = ref('');
const labFilterDate = ref(new Date().toISOString().split('T')[0]);
const labFilterMode = ref('all');
const labSortBy = ref('date_desc');

const generateBarcode = () => {
    if (!window.JsBarcode) {
        const script = document.createElement('script');
        script.src = 'https://cdn.jsdelivr.net/npm/jsbarcode@3.11.0/dist/JsBarcode.all.min.js';
        script.onload = () => renderBarcode();
        document.head.appendChild(script);
    } else { renderBarcode(); }
};
const renderBarcode = () => {
    nextTick(() => {
        try {
            if (document.getElementById("patientBarcode")) {
                window.JsBarcode("#patientBarcode", patient.uhid, { format: "CODE128", displayValue: false, height: 30, width: 1.5, margin: 0, background: "transparent" });
            }
        } catch(e) {}
    });
};

const openLabExplorer = () => {
    showLabModal.value = true;
    labFilterMode.value = 'all';
    fetchLabHistory();
    generateBarcode();
};

const fetchLabHistory = async () => {
    labHistoryLoading.value = true;
    const params = { filter_type: labFilterMode.value };
    if (labFilterMode.value === 'date' || labFilterMode.value === 'today') {
        params.filter_type = 'single';
        params.date = labFilterMode.value === 'today' ? new Date().toISOString().split('T')[0] : labFilterDate.value;
    } else {
        params.days = 3650;
        params.filter_type = 'days';
    }
    try {
        const { data } = await axios.get(route('lab.patient.history', patient.id), { params });
        labHistoryData.value = data;
    } catch (e) { console.error(e); }
    finally { labHistoryLoading.value = false; }
};

const filteredLabHistory = computed(() => {
    let data = [...labHistoryData.value];
    if (labHistorySearch.value) {
        const q = labHistorySearch.value.toLowerCase();
        data = data.filter(panel => panel.panel_name.toLowerCase().includes(q) || panel.results.some(r => r.test_name.toLowerCase().includes(q)));
    }
    data.sort((a, b) => labSortBy.value === 'date_desc' ? (b.sort_time - a.sort_time) : (a.sort_time - b.sort_time)); // Simplified sort
    return data;
});

const openRejectDialog = (id) => { resultToRejectId.value = id; showRejectModal.value = true; };
const confirmDoctorReject = () => {
    router.post(route('lab.results.reject.doctor', resultToRejectId.value), { reason: rejectReason.value }, {
        onSuccess: () => { showRejectModal.value = false; fetchLabHistory(); }
    });
};
const getFlagClass = (flag) => {
    if (!flag || flag === 'Normal') return 'text-gray-900';
    if (String(flag).toLowerCase().includes('critical')) return 'text-red-600 font-bold animate-pulse';
    return 'text-yellow-600 font-bold';
};
const getFlagBadge = (flag) => {
    if (!flag || flag === 'Normal') return null;
    if (String(flag).toLowerCase().includes('critical')) return 'bg-red-100 text-red-700 border-red-200';
    return 'bg-yellow-100 text-yellow-700 border-yellow-200';
};

// ----------------------------------------------------------------------
// 7. SIDEBAR HELPERS (Vitals & History)
// ----------------------------------------------------------------------
const sortedVitals = computed(() => {
    if (!patient.vitals) return [];
    return [...patient.vitals].sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
});

const getVitalClass = (type, val) => {
    if (val === null || val === undefined) return 'text-gray-400';
    const v = parseFloat(val);
    let isAbnormal = false;
    if (type === 'bp_sys' && (v > 140 || v < 90)) isAbnormal = true;
    if (type === 'bp_dia' && (v > 90 || v < 60)) isAbnormal = true;
    if (type === 'hr' && (v > 100 || v < 60)) isAbnormal = true;
    if (type === 'temp' && (v > 37.5 || v < 36.0)) isAbnormal = true;
    if (type === 'spo2' && v < 95) isAbnormal = true;
    return isAbnormal ? 'text-red-600 font-bold animate-pulse' : 'text-green-700 font-bold';
};

const diagnosisHistory = computed(() => {
    let history = [];
    if (patient.past_medical_history) history.push(...patient.past_medical_history);
    if (patient.clinical_notes) {
        patient.clinical_notes.forEach(note => {
            if (note.provisional_diagnosis && !history.includes(note.provisional_diagnosis)) history.push(note.provisional_diagnosis);
        });
    }
    return history;
});

const formatCurrency = (val) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(val);
</script>

<template>
    <Head title="Consultation Workspace" />

    <AuthenticatedLayout>
        <div class="h-[calc(100vh-65px)] flex flex-col bg-slate-50">

            <div class="bg-white border-b px-6 py-3 flex justify-between items-center shadow-sm z-20">
                <div class="flex items-center">
                    <div class="flex-shrink-0 h-12 w-12 rounded-xl mr-4 overflow-hidden border border-slate-200">
                        <img class="h-full w-full object-cover" :src="patient.photo_url" alt="" />
                    </div>
                    <div>
                        <div class="flex items-center gap-3">
                            <h1 class="text-xl font-black text-slate-800 leading-none tracking-tight">{{ patient.first_name }} {{ patient.last_name }}</h1>
                            <Link :href="route('patients.show', patient.id)" class="text-[10px] font-bold uppercase tracking-widest bg-slate-100 hover:bg-slate-200 text-slate-600 px-2 py-0.5 rounded border border-slate-200 transition">
                                View Profile
                            </Link>
                        </div>
                        <div class="text-xs font-medium text-slate-500 mt-2 flex gap-3">
                            <span class="bg-slate-100 px-2 py-0.5 rounded border border-slate-200">UHID: {{ patient.uhid }}</span>
                            <span class="bg-blue-50 text-blue-700 px-2 py-0.5 rounded border border-blue-100">{{ patient.age_display }} / {{ patient.gender }}</span>
                            <span v-if="patient.is_pregnant" class="bg-pink-100 text-pink-700 px-2 py-0.5 rounded font-bold animate-pulse border border-pink-200">
                                <HeartIcon class="w-3 h-3 inline mr-1"/> PREGNANT
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider"
                          :class="appointment.status === 'Completed' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800'">
                        {{ appointment.status }}
                    </span>
                    <PrimaryButton @click="saveNote(true)" :disabled="noteForm.processing" class="bg-indigo-600 hover:bg-indigo-700 shadow-lg shadow-indigo-200">
                        <CheckCircleIcon class="w-4 h-4 mr-2"/> Finish Consultation
                    </PrimaryButton>
                </div>
            </div>

            <div class="flex-1 flex overflow-hidden">

                <div class="w-1/4 max-w-xs bg-white border-r border-slate-200 flex flex-col overflow-y-auto shadow-[4px_0_24px_rgba(0,0,0,0.01)] z-10">

                    <div class="p-5 border-b border-slate-100">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest flex items-center">
                                <HeartIcon class="w-4 h-4 mr-2 text-rose-500"/> Vitals
                            </h3>
                            <a :href="route('appointments.vitals.create', appointment.id)" class="text-[10px] bg-blue-50 text-blue-600 px-2 py-1 rounded-lg font-bold hover:bg-blue-100 transition border border-blue-100">+ New Record</a>
                        </div>

                        <div v-if="sortedVitals.length" class="bg-slate-50 rounded-xl p-3 border border-slate-100 shadow-inner">
                             <div class="grid grid-cols-2 gap-3 mb-3">
                                <div class="bg-white p-2 rounded-lg border border-slate-100 text-center shadow-sm">
                                    <span class="text-[10px] text-slate-400 font-bold uppercase block mb-1">BP</span>
                                    <span class="text-base" :class="getVitalClass('bp_sys', sortedVitals[0].bp_systolic)">
                                        {{ sortedVitals[0].bp_systolic }}/{{ sortedVitals[0].bp_diastolic }}
                                    </span>
                                </div>
                                <div class="bg-white p-2 rounded-lg border border-slate-100 text-center shadow-sm">
                                    <span class="text-[10px] text-slate-400 font-bold uppercase block mb-1">Pulse</span>
                                    <span class="text-base" :class="getVitalClass('hr', sortedVitals[0].heart_rate)">{{ sortedVitals[0].heart_rate }}</span>
                                </div>
                                <div class="bg-white p-2 rounded-lg border border-slate-100 text-center shadow-sm">
                                    <span class="text-[10px] text-slate-400 font-bold uppercase block mb-1">Temp</span>
                                    <span class="text-base" :class="getVitalClass('temp', sortedVitals[0].temperature_celsius)">{{ sortedVitals[0].temperature_celsius }}°</span>
                                </div>
                                <div class="bg-white p-2 rounded-lg border border-slate-100 text-center shadow-sm">
                                    <span class="text-[10px] text-slate-400 font-bold uppercase block mb-1">SpO2</span>
                                    <span class="text-base" :class="getVitalClass('spo2', sortedVitals[0].oxygen_saturation)">{{ sortedVitals[0].oxygen_saturation }}%</span>
                                </div>
                             </div>
                             <div class="text-[10px] text-slate-400 text-center pt-1 flex items-center justify-center gap-1 font-medium">
                                <ClockIcon class="w-3 h-3"/> {{ new Date(sortedVitals[0].created_at).toLocaleString() }}
                             </div>
                        </div>
                        <div v-else class="text-center py-8 text-slate-400 text-xs italic border-2 border-dashed border-slate-100 rounded-xl bg-slate-50/50">
                            No vitals recorded yet.
                        </div>
                    </div>

                    <div class="p-5 border-b border-slate-100">
                         <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest mb-3 flex items-center">
                            <ClipboardDocumentListIcon class="w-4 h-4 mr-2 text-indigo-500"/> History
                        </h3>
                         <div v-if="diagnosisHistory.length > 0" class="flex flex-wrap gap-2">
                             <span v-for="(dx, i) in diagnosisHistory" :key="i" class="bg-indigo-50 text-indigo-700 px-2 py-1 rounded-md text-xs border border-indigo-100 font-bold">
                                {{ dx }}
                             </span>
                         </div>
                         <div v-else class="text-xs text-slate-400 italic text-center py-2">No significant history.</div>
                    </div>

                    <div class="p-5 border-b border-slate-100 bg-rose-50/30">
                         <h3 class="text-xs font-black text-rose-800 uppercase tracking-widest mb-3 flex items-center">
                            <ExclamationTriangleIcon class="w-4 h-4 mr-2"/> Allergies
                        </h3>
                        <ul v-if="patient.allergies && patient.allergies.length" class="list-disc pl-4 text-xs font-bold text-rose-700 space-y-1">
                            <li v-for="(alg, idx) in patient.allergies" :key="idx">
                                {{ typeof alg === 'string' ? alg : (alg.name || alg) }}
                            </li>
                        </ul>
                        <p v-else class="text-xs text-slate-500 italic">No known allergies.</p>
                     </div>
                </div>

                <div class="flex-1 flex flex-col bg-slate-50 overflow-hidden relative">
                    <div class="flex-1 overflow-y-auto p-6 lg:p-8">

                        <TabGroup>
                            <TabList class="flex space-x-1 rounded-xl bg-white p-1.5 shadow-sm border border-slate-200 mb-6 w-fit mx-auto">
                                <Tab as="template" v-slot="{ selected }">
                                    <button :class="['px-8 py-2.5 text-sm font-bold leading-5 rounded-lg transition focus:outline-none flex items-center', selected ? 'bg-indigo-50 text-indigo-700 shadow-sm ring-1 ring-indigo-200' : 'text-slate-500 hover:text-slate-700 hover:bg-slate-50']">
                                        <DocumentTextIcon class="w-4 h-4 mr-2"/> Clinical Note
                                    </button>
                                </Tab>
                                <Tab as="template" v-slot="{ selected }">
                                    <button :class="['px-8 py-2.5 text-sm font-bold leading-5 rounded-lg transition focus:outline-none flex items-center', selected ? 'bg-emerald-50 text-emerald-700 shadow-sm ring-1 ring-emerald-200' : 'text-slate-500 hover:text-slate-700 hover:bg-slate-50']">
                                        <SparklesIcon class="w-4 h-4 mr-2"/> Orders (CPOE)
                                    </button>
                                </Tab>
                            </TabList>

                            <TabPanels>
                                <TabPanel class="bg-white rounded-3xl border border-slate-200 shadow-sm p-8 focus:outline-none max-w-4xl mx-auto">
                                    <form @submit.prevent="saveNote(false)" class="space-y-8">

                                        <div class="bg-indigo-50/50 p-6 rounded-2xl border border-indigo-100">
                                            <InputLabel value="Provisional Diagnosis" class="text-indigo-900 mb-2 font-black uppercase text-xs tracking-wider"/>
                                            <textarea v-model="noteForm.diagnosis_text" rows="2" class="w-full rounded-xl border-indigo-200 bg-white focus:ring-indigo-500 focus:border-indigo-500 text-indigo-900 font-medium placeholder:text-indigo-300" placeholder="Enter primary diagnosis..."></textarea>
                                        </div>

                                        <div v-if="props.template && props.template.fields" class="space-y-6">
                                            <div v-for="field in props.template.fields" :key="field.id">
                                                <InputLabel :for="'field_' + field.id" :value="field.label" class="mb-2 text-slate-600 font-bold uppercase text-xs tracking-wide" />

                                                <TextInput v-if="field.type === 'text'" :id="'field_' + field.id" type="text" class="block w-full rounded-xl border-slate-200 bg-slate-50 focus:bg-white" v-model="noteForm.fields[field.id]" />

                                                <textarea v-if="field.type === 'textarea'" :id="'field_' + field.id" class="block w-full rounded-xl border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" rows="3" v-model="noteForm.fields[field.id]"></textarea>

                                                <select v-if="field.type === 'dropdown'" :id="'field_' + field.id" class="block w-full rounded-xl border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" v-model="noteForm.fields[field.id]">
                                                    <option value="">Select Option...</option>
                                                    <option v-for="opt in field.options" :key="opt" :value="opt">{{ opt }}</option>
                                                </select>
                                            </div>
                                        </div>

                                        <div v-if="existingNote" class="mt-8 bg-emerald-50 border border-emerald-200 rounded-xl p-4 flex items-center gap-3">
                                            <CheckCircleIcon class="w-6 h-6 text-emerald-600" />
                                            <div>
                                                <p class="text-sm font-bold text-emerald-800">Draft Saved</p>
                                                <p class="text-xs text-emerald-600">Last updated: {{ new Date(existingNote.updated_at).toLocaleString() }}</p>
                                            </div>
                                        </div>

                                        <div class="flex justify-end pt-6 border-t border-slate-100">
                                            <button type="submit" :disabled="noteForm.processing" class="px-6 py-3 bg-white border border-slate-200 text-slate-600 font-bold rounded-xl hover:bg-slate-50 transition flex items-center shadow-sm">
                                                <PencilSquareIcon class="w-4 h-4 mr-2"/> Save Draft
                                            </button>
                                        </div>
                                    </form>
                                </TabPanel>

                                <TabPanel class="bg-white rounded-3xl border border-slate-200 shadow-sm p-8 focus:outline-none max-w-5xl mx-auto min-h-[600px]">

                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
                                        <div @click="openModal('lab')" class="group relative h-48 bg-gradient-to-br from-indigo-500 to-blue-600 rounded-3xl p-6 text-white shadow-xl shadow-indigo-500/30 cursor-pointer overflow-hidden transform transition hover:-translate-y-2 hover:shadow-2xl">
                                            <div class="absolute -right-8 -bottom-8 w-32 h-32 bg-white/20 rounded-full blur-2xl group-hover:scale-125 transition duration-500"></div>
                                            <div class="relative z-10 h-full flex flex-col justify-between">
                                                <BeakerIcon class="w-12 h-12 text-indigo-100 opacity-90"/>
                                                <div>
                                                    <h3 class="text-2xl font-black tracking-tight">Laboratory</h3>
                                                    <p class="text-indigo-100 text-sm opacity-80 mt-1 font-medium">Order tests & panels</p>
                                                </div>
                                            </div>
                                            <div v-if="noteForm.orders.lab.length" class="absolute top-6 right-6 bg-white/20 backdrop-blur-md px-3 py-1 rounded-full text-xs font-bold font-mono border border-white/30 shadow-lg">{{ noteForm.orders.lab.length }} Items</div>
                                        </div>

                                        <div @click="openModal('pharmacy')" class="group relative h-48 bg-gradient-to-br from-emerald-500 to-teal-600 rounded-3xl p-6 text-white shadow-xl shadow-emerald-500/30 cursor-pointer overflow-hidden transform transition hover:-translate-y-2 hover:shadow-2xl">
                                            <div class="absolute -right-8 -bottom-8 w-32 h-32 bg-white/20 rounded-full blur-2xl group-hover:scale-125 transition duration-500"></div>
                                            <div class="relative z-10 h-full flex flex-col justify-between">
                                                <ArchiveBoxIcon class="w-12 h-12 text-emerald-100 opacity-90"/>
                                                <div>
                                                    <h3 class="text-2xl font-black tracking-tight">Pharmacy</h3>
                                                    <p class="text-emerald-100 text-sm opacity-80 mt-1 font-medium">Prescribe & Calculate</p>
                                                </div>
                                            </div>
                                            <div v-if="noteForm.orders.pharmacy.length" class="absolute top-6 right-6 bg-white/20 backdrop-blur-md px-3 py-1 rounded-full text-xs font-bold font-mono border border-white/30 shadow-lg">{{ noteForm.orders.pharmacy.length }} Items</div>
                                        </div>

                                        <div @click="openModal('general')" class="group relative h-48 bg-gradient-to-br from-amber-500 to-orange-600 rounded-3xl p-6 text-white shadow-xl shadow-amber-500/30 cursor-pointer overflow-hidden transform transition hover:-translate-y-2 hover:shadow-2xl">
                                            <div class="absolute -right-8 -bottom-8 w-32 h-32 bg-white/20 rounded-full blur-2xl group-hover:scale-125 transition duration-500"></div>
                                            <div class="relative z-10 h-full flex flex-col justify-between">
                                                <SparklesIcon class="w-12 h-12 text-amber-100 opacity-90"/>
                                                <div>
                                                    <h3 class="text-2xl font-black tracking-tight">Services</h3>
                                                    <p class="text-amber-100 text-sm opacity-80 mt-1 font-medium">Procedures & Care</p>
                                                </div>
                                            </div>
                                            <div v-if="noteForm.orders.general.length" class="absolute top-6 right-6 bg-white/20 backdrop-blur-md px-3 py-1 rounded-full text-xs font-bold font-mono border border-white/30 shadow-lg">{{ noteForm.orders.general.length }} Items</div>
                                        </div>
                                    </div>

                                    <div class="border-t border-slate-100 pt-8">
                                        <div class="flex justify-between items-center mb-6">
                                            <h3 class="text-xl font-black text-slate-800 flex items-center">
                                                <span class="w-3 h-3 rounded-full bg-slate-800 mr-3"></span> Order Basket
                                            </h3>
                                            <div class="flex gap-3">
                                                <button @click="showTransfusionModal = true" class="text-xs bg-red-50 text-red-600 px-4 py-2 rounded-xl border border-red-200 font-bold hover:bg-red-100 flex items-center transition relative">
                                                    <HeartIcon class="w-4 h-4 mr-2"/> Request Blood
                                                    <span v-if="patient.blood_requests?.filter(r => r.status === 'Pending').length > 0" class="absolute -top-2 -right-2 bg-red-600 text-white text-[10px] w-5 h-5 flex items-center justify-center rounded-full animate-bounce">
                                                        {{ patient.blood_requests.filter(r => r.status === 'Pending').length }}
                                                    </span>
                                                </button>
                                                <button @click="openLabExplorer" class="text-xs bg-blue-50 text-blue-600 px-4 py-2 rounded-xl border border-blue-200 font-bold hover:bg-blue-100 flex items-center transition">
                                                    <BeakerIcon class="w-4 h-4 mr-2"/> Lab Results
                                                </button>
                                            </div>
                                        </div>

                                        <div class="bg-slate-50/50 rounded-2xl border border-slate-200 p-6 min-h-[250px]">
                                            <div v-if="noteForm.orders.lab.length === 0 && noteForm.orders.pharmacy.length === 0 && noteForm.orders.general.length === 0" class="text-center py-16">
                                                <ArchiveBoxIcon class="w-12 h-12 text-slate-200 mx-auto mb-3"/>
                                                <p class="text-slate-400 text-sm font-bold">Basket is empty.</p>
                                                <p class="text-slate-300 text-xs mt-1">Select a category card above to start ordering.</p>
                                            </div>

                                            <div class="space-y-4">
                                                <div v-if="noteForm.orders.pharmacy.length" class="space-y-2">
                                                    <h4 class="text-xs font-black text-emerald-600 uppercase tracking-widest pl-1 mb-2">Pharmacy</h4>
                                                    <div v-for="(item, i) in noteForm.orders.pharmacy" :key="i" class="bg-white p-4 rounded-xl border border-emerald-100 shadow-sm flex justify-between items-start group hover:border-emerald-300 transition">
                                                        <div>
                                                            <div class="font-bold text-slate-800 text-base">{{ item.name }}</div>
                                                            <div class="text-xs text-slate-500 mt-1 font-mono bg-emerald-50 inline-block px-2 py-0.5 rounded border border-emerald-50">{{ item.dose_instruction }}</div>
                                                            <div class="text-xs font-bold text-emerald-700 mt-1">Total Qty: {{ item.quantity }}</div>
                                                        </div>
                                                        <button @click="removeItem('pharmacy', i)" class="text-slate-300 hover:text-red-500 bg-slate-50 p-2 rounded-lg hover:bg-red-50 transition"><TrashIcon class="w-4 h-4"/></button>
                                                    </div>
                                                </div>

                                                <div v-if="noteForm.orders.lab.length" class="space-y-2">
                                                    <h4 class="text-xs font-black text-indigo-600 uppercase tracking-widest pl-1 mb-2">Laboratory</h4>
                                                    <div v-for="(item, i) in noteForm.orders.lab" :key="i" class="bg-white p-4 rounded-xl border border-indigo-100 shadow-sm flex justify-between items-center group hover:border-indigo-300 transition">
                                                        <span class="font-bold text-slate-800 text-sm">{{ item.name }}</span>
                                                        <button @click="removeItem('lab', i)" class="text-slate-300 hover:text-red-500 bg-slate-50 p-2 rounded-lg hover:bg-red-50 transition"><TrashIcon class="w-4 h-4"/></button>
                                                    </div>
                                                </div>

                                                 <div v-if="noteForm.orders.general.length" class="space-y-2">
                                                    <h4 class="text-xs font-black text-amber-600 uppercase tracking-widest pl-1 mb-2">Services</h4>
                                                    <div v-for="(item, i) in noteForm.orders.general" :key="i" class="bg-white p-4 rounded-xl border border-amber-100 shadow-sm flex justify-between items-center group hover:border-amber-300 transition">
                                                        <span class="font-bold text-slate-800 text-sm">{{ item.name }}</span>
                                                        <button @click="removeItem('general', i)" class="text-slate-300 hover:text-red-500 bg-slate-50 p-2 rounded-lg hover:bg-red-50 transition"><TrashIcon class="w-4 h-4"/></button>
                                                    </div>
                                                </div>

                                                <div v-if="patient.blood_requests && patient.blood_requests.length > 0" class="space-y-2">
                                                    <h4 class="text-xs font-black text-red-600 uppercase tracking-widest pl-1 mb-2">Active Blood Requests</h4>
                                                    <div v-for="req in patient.blood_requests" :key="req.id" class="bg-red-50 p-4 rounded-xl border border-red-200 shadow-sm flex justify-between items-center">
                                                        <div>
                                                            <span class="font-bold text-slate-800 text-sm">{{ req.component }} ({{ req.blood_group }}) - {{ req.units }} Unit(s)</span>
                                                            <div class="text-xs text-slate-500 mt-0.5">Requested: {{ new Date(req.created_at).toLocaleTimeString() }}</div>
                                                        </div>
                                                        <span class="text-xs font-bold px-2 py-1 rounded-full uppercase border"
                                                              :class="{
                                                                  'bg-yellow-100 text-yellow-800 border-yellow-200': req.status === 'Pending',
                                                                  'bg-blue-100 text-blue-800 border-blue-200': req.status === 'Cross-Matching',
                                                                  'bg-green-100 text-green-800 border-green-200': req.status === 'Ready',
                                                                  'bg-red-100 text-red-800 border-red-200': req.status === 'Rejected' || req.status === 'Transfused'
                                                              }">
                                                            {{ req.status }}
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="mt-8">
                                            <PrimaryButton @click="saveNote(false)" :disabled="noteForm.processing" class="w-full justify-center py-4 text-base font-bold bg-slate-900 hover:bg-slate-800 rounded-xl shadow-xl shadow-slate-300/50">
                                                <CheckCircleIcon class="w-5 h-5 mr-2"/> Save Clinical Note & Submit Orders
                                            </PrimaryButton>
                                        </div>
                                    </div>
                                </TabPanel>
                            </TabPanels>
                        </TabGroup>

                    </div>
                </div>
            </div>

            <div v-if="activeModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" @click="closeModal"></div>
                <div class="bg-white rounded-3xl w-full max-w-2xl max-h-[85vh] flex flex-col relative z-10 shadow-2xl overflow-hidden animate-in zoom-in-95 duration-200">

                    <div class="p-6 border-b border-slate-100 flex items-center gap-4 bg-white sticky top-0 z-20 shadow-sm">
                        <MagnifyingGlassIcon class="w-6 h-6 text-slate-400"/>
                        <div class="flex-1 flex flex-col">
                            <input ref="searchInput" v-model="searchQuery" @input="performSearch" type="text" class="w-full text-xl font-bold text-slate-800 placeholder:text-slate-300 border-none focus:ring-0 p-0 bg-transparent" :placeholder="`Search ${activeModal} database...`" autocomplete="off">
                            <label class="flex items-center space-x-2 text-xs text-slate-500 mt-1 cursor-pointer">
                                <input type="checkbox" v-model="isExternalOrder" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 w-3.5 h-3.5">
                                <span>Item not available / provided in hospital</span>
                            </label>
                        </div>
                        <button @click="closeModal" class="p-2 bg-slate-100 rounded-full text-slate-500 hover:bg-slate-200 transition"><XMarkIcon class="w-6 h-6"/></button>
                    </div>

                    <div class="flex-1 overflow-y-auto p-4 bg-slate-50/50">
                        <div v-if="selectedDrug && activeModal === 'pharmacy'" class="bg-white rounded-2xl shadow-lg border border-emerald-100 p-6 animate-in slide-in-from-right-4 duration-300">
                            <div class="flex justify-between items-start mb-6 border-b border-slate-50 pb-4">
                                <div>
                                    <h3 class="font-black text-emerald-900 text-xl">{{ selectedDrug.name }}</h3>
                                    <p class="text-emerald-600 text-xs font-bold uppercase mt-1 tracking-wide">{{ selectedDrug.code }} • Stock: {{ selectedDrug.stock || 'N/A' }}</p>
                                </div>
                                <button @click="selectedDrug = null" class="text-xs font-bold text-slate-400 underline hover:text-slate-600">Change Drug</button>
                            </div>

                            <div class="grid grid-cols-2 gap-5 mb-6">
                                <div class="col-span-2 md:col-span-1">
                                    <label class="text-xs font-bold text-slate-500 uppercase mb-2 block">Dose / Strength</label>
                                    <input v-model="dosageForm.dose" class="w-full rounded-xl border-slate-200 text-sm font-bold focus:ring-emerald-500 focus:border-emerald-500 bg-slate-50 focus:bg-white" placeholder="e.g. 500mg">
                                </div>
                                <div class="col-span-2 md:col-span-1">
                                    <label class="text-xs font-bold text-slate-500 uppercase mb-2 block">Frequency</label>
                                    <select v-model="dosageForm.frequency" class="w-full rounded-xl border-slate-200 text-sm font-bold focus:ring-emerald-500 focus:border-emerald-500 bg-white">
                                        <option :value="1">OD (1x Daily)</option>
                                        <option :value="2">BID (2x Daily)</option>
                                        <option :value="3">TID (3x Daily)</option>
                                        <option :value="4">QID (4x Daily)</option>
                                    </select>
                                </div>
                                <div class="col-span-2 md:col-span-1">
                                    <label class="text-xs font-bold text-slate-500 uppercase mb-2 block">Duration (Days)</label>
                                    <input type="number" v-model="dosageForm.duration" class="w-full rounded-xl border-slate-200 text-sm font-bold focus:ring-emerald-500 focus:border-emerald-500 bg-slate-50 focus:bg-white">
                                </div>
                                <div class="col-span-2">
                                    <label class="text-xs font-bold text-slate-500 uppercase mb-2 block">Instructions</label>
                                    <input v-model="dosageForm.instruction" class="w-full rounded-xl border-slate-200 text-sm font-bold focus:ring-emerald-500 focus:border-emerald-500 bg-slate-50 focus:bg-white" placeholder="e.g. Take with food">
                                </div>
                            </div>

                            <div class="flex justify-between items-center bg-emerald-50 p-5 rounded-2xl border border-emerald-100 mt-2">
                                <div>
                                    <p class="text-[10px] text-emerald-600 font-bold uppercase tracking-widest mb-1">Total Dispense Qty</p>
                                    <p class="text-4xl font-black text-emerald-800">{{ totalPills }} <span class="text-sm font-medium text-emerald-600/60">units</span></p>
                                </div>
                                <button @click="confirmPharmacyItem" class="bg-emerald-600 text-white px-8 py-4 rounded-xl font-bold shadow-lg shadow-emerald-500/30 hover:bg-emerald-700 transition transform active:scale-95 flex items-center">
                                    <PlusIcon class="w-5 h-5 mr-2"/> Add to Basket
                                </button>
                            </div>
                         </div>

                         <div v-else class="space-y-3">
                             <!-- Custom Item Formulation for External Ordering -->
                             <div v-if="isExternalOrder" class="bg-indigo-50/50 p-4 rounded-2xl border border-indigo-100 mb-4 animate-in slide-in-from-top-2">
                                 <p class="text-[10px] font-black uppercase text-indigo-800 tracking-wider mb-2">Order Custom / External Item</p>
                                 <div class="flex gap-2">
                                     <input v-model="customItemName" type="text" class="flex-1 rounded-xl border-indigo-200 text-sm font-bold focus:ring-indigo-500 focus:border-indigo-500 bg-white" :placeholder="`Type custom ${activeModal} item...`">
                                     <button @click="addCustomItem" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold p-3 rounded-xl shadow-md transition">
                                         <PlusIcon class="w-5 h-5"/>
                                     </button>
                                 </div>
                             </div>

                             <div v-if="isSearching" class="text-center py-16">
                                 <div class="animate-spin rounded-full h-10 w-10 border-b-2 border-slate-300 mx-auto"></div>
                             </div>

                             <div v-else-if="searchResults.length" v-for="item in searchResults" :key="item.id" 
                                  @click="isServiceAvailable(item) || isExternalOrder ? selectItem(item) : null" 
                                  class="flex justify-between items-center p-4 bg-white rounded-2xl border transition group shadow-sm"
                                  :class="isServiceAvailable(item) ? 'hover:border-blue-300 cursor-pointer hover:shadow-md' : (isExternalOrder ? 'hover:border-indigo-300 cursor-pointer hover:shadow-md bg-indigo-50/20' : 'opacity-40 grayscale pointer-events-none border-slate-100 bg-slate-50')">
                                <div>
                                    <div class="font-bold text-slate-700 text-lg flex items-center">
                                        {{ item.name }}
                                        <span v-if="String(item.status || '').toLowerCase() !== 'active'" class="ml-3 bg-red-100 text-red-600 text-[10px] px-2 py-0.5 rounded font-bold uppercase tracking-widest">Inactive</span>
                                        <span v-else-if="!isServiceAvailable(item)" class="ml-3 bg-amber-100 text-amber-700 text-[10px] px-2 py-0.5 rounded font-bold uppercase tracking-widest border border-amber-200 flex items-center"><ExclamationTriangleIcon class="w-3 h-3 mr-1"/> Out of Stock</span>
                                    </div>
                                    <div class="text-xs text-slate-400 mt-1 font-mono uppercase bg-slate-50 inline-block px-2 py-0.5 rounded">{{ item.code }}</div>
                                </div>
                                <button class="w-10 h-10 rounded-full bg-slate-50 text-slate-300 flex items-center justify-center transition"
                                        :class="isServiceAvailable(item) ? 'group-hover:bg-blue-500 group-hover:text-white' : ''">
                                    <PlusIcon class="w-6 h-6"/>
                                </button>
                             </div>

                             <div v-else-if="searchQuery.length > 2" class="text-center py-20 text-slate-400">
                                <MagnifyingGlassIcon class="w-16 h-16 mx-auto text-slate-200 mb-4"/>
                                <p class="font-bold text-lg text-slate-500">No results found.</p>
                                <p class="text-xs text-slate-400 mt-1">Try a different keyword.</p>
                             </div>

                             <div v-else class="text-center py-32 opacity-40">
                                <p class="text-slate-400 text-base font-medium">Type above to search {{ activeModal }} database...</p>
                             </div>
                         </div>
                    </div>
                </div>
             </div>

             <Modal :show="showLabModal" @close="showLabModal = false" maxWidth="6xl">
                 <div class="flex flex-col h-[90vh] bg-white rounded-xl overflow-hidden">
                    <div class="bg-slate-50 p-6 border-b flex justify-between items-center shadow-sm z-10">
                        <div class="flex items-center gap-4">
                            <div class="bg-white p-2 rounded-lg border shadow-sm"><svg id="patientBarcode" class="h-10 w-32"></svg></div>
                            <div>
                                <h2 class="text-2xl font-bold text-slate-800">{{ patient.first_name }}</h2>
                                <div class="text-sm text-slate-500">{{ patient.uhid }}</div>
                            </div>
                        </div>
                        <button @click="showLabModal = false"><XMarkIcon class="w-8 h-8 text-slate-400 hover:text-slate-600"/></button>
                    </div>
                    <div class="flex-1 overflow-y-auto p-8 bg-slate-50">
                        <div v-if="filteredLabHistory.length === 0" class="text-center py-20 text-slate-400">
                            <BeakerIcon class="w-16 h-16 mx-auto mb-4 text-slate-300"/>
                            No lab history found.
                        </div>
                        <div v-else v-for="panel in filteredLabHistory" :key="panel.order_item_id" class="mb-8 bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                            <div class="px-6 py-4 bg-slate-50/50 border-b flex justify-between items-center">
                                <h3 class="font-bold text-slate-800 text-lg">{{ panel.panel_name }}</h3>
                                <span class="text-sm font-bold text-slate-500 bg-white px-3 py-1 rounded border">{{ panel.verified_at }}</span>
                            </div>
                            <table class="w-full text-sm">
                                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                                    <tr class="text-left">
                                        <th class="px-6 py-3 font-bold">Test</th>
                                        <th class="px-6 py-3 font-bold">Result</th>
                                        <th class="px-6 py-3 font-bold">Ref Range</th>
                                        <th class="px-6 py-3 font-bold text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="res in panel.results" :key="res.id" class="hover:bg-slate-50">
                                        <td class="px-6 py-4 font-medium text-slate-700">{{ res.test_name }}</td>
                                        <td class="px-6 py-4 font-mono font-bold text-base" :class="getFlagClass(res.flag)">
                                            {{ res.result_value }}
                                            <span class="text-xs font-normal text-slate-400 ml-1">{{ res.units }}</span>
                                            <span v-if="getFlagBadge(res.flag)" :class="['ml-2 px-2 py-0.5 rounded text-[10px] uppercase', getFlagBadge(res.flag)]">{{ res.flag }}</span>
                                        </td>
                                        <td class="px-6 py-4 text-slate-500 text-xs">{{ res.reference_range }}</td>
                                        <td class="px-6 py-4 text-right">
                                            <button @click="openRejectDialog(res.id)" class="text-xs text-red-500 font-bold hover:underline">Reject/Repeat</button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                 </div>
             </Modal>

             <Modal :show="showRejectModal" @close="showRejectModal = false" maxWidth="sm">
                <div class="p-6">
                    <h3 class="text-lg font-bold text-red-600 mb-2">Reject Result</h3>
                    <p class="text-sm text-slate-600 mb-4">Reason for rejection (sent to Lab):</p>
                    <textarea v-model="rejectReason" class="w-full border-slate-300 rounded-lg p-3 text-sm focus:ring-red-500 focus:border-red-500" rows="3"></textarea>
                    <div class="flex justify-end gap-3 mt-6">
                        <button @click="showRejectModal = false" class="px-4 py-2 border rounded-lg text-slate-600 hover:bg-slate-50 font-bold">Cancel</button>
                        <button @click="confirmDoctorReject" class="bg-red-600 text-white px-4 py-2 rounded-lg font-bold shadow hover:bg-red-700">Confirm Reject</button>
                    </div>
                </div>
             </Modal>

             <Modal :show="showTransfusionModal" @close="showTransfusionModal = false" maxWidth="md">
                <div class="p-6">
                    <div class="flex items-center mb-6 text-red-600 border-b border-red-100 pb-4">
                        <HeartIcon class="w-8 h-8 mr-3"/>
                        <h3 class="text-xl font-black">Request Blood</h3>
                    </div>
                    <div class="space-y-5">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="text-xs font-bold text-slate-500 uppercase mb-1 block">Component</label>
                                <select v-model="transfusionForm.component" class="w-full rounded-xl border-slate-300"><option>Packed RBC</option><option>Whole Blood</option><option>Plasma</option></select>
                            </div>
                            <div>
                                <label class="text-xs font-bold text-slate-500 uppercase mb-1 block">Group</label>
                                <select v-model="transfusionForm.blood_group" class="w-full rounded-xl border-slate-300"><option>Any</option><option>O+</option><option>O-</option><option>A+</option><option>B+</option></select>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="text-xs font-bold text-slate-500 uppercase mb-1 block">Units</label>
                                <input type="number" v-model="transfusionForm.units" class="w-full rounded-xl border-slate-300">
                            </div>
                            <div>
                                <label class="text-xs font-bold text-slate-500 uppercase mb-1 block">Urgency</label>
                                <select v-model="transfusionForm.urgency" class="w-full rounded-xl border-slate-300"><option>Routine</option><option class="text-red-600 font-bold">Urgent</option><option class="text-red-900 font-black">Critical</option></select>
                            </div>
                        </div>
                        <button @click="submitTransfusionRequest" class="w-full bg-red-600 text-white py-3 rounded-xl font-bold shadow-lg shadow-red-200 hover:bg-red-700 transition transform active:scale-95">Send Request</button>
                    </div>
                </div>
             </Modal>

             <Modal :show="showPregnancyWizard" @close="showPregnancyWizard = false" maxWidth="sm">
                <div class="p-6 bg-pink-50">
                    <h2 class="text-xl font-black text-pink-700 mb-2">Pregnancy Alert</h2>
                    <p class="text-sm text-pink-600/80 mb-6">Patient flagged as pregnant. Please confirm tracking.</p>
                    <div class="space-y-4">
                        <div><label class="text-xs font-bold text-pink-400 uppercase mb-1 block">LMP Date</label><input type="date" v-model="pregnancyForm.lmp_date" @change="calculateEDD" class="w-full rounded-xl border-pink-200"></div>
                        <div><label class="text-xs font-bold text-pink-400 uppercase mb-1 block">EDD (Auto)</label><input v-model="pregnancyForm.edd_date" class="w-full rounded-xl border-pink-200 bg-white" readonly></div>
                    </div>
                    <div class="flex justify-end gap-3 mt-8">
                        <button @click="showPregnancyWizard=false" class="text-pink-400 hover:text-pink-600 font-bold text-sm">Dismiss</button>
                        <button @click="savePregnancyData" class="bg-pink-600 text-white px-6 py-2 rounded-xl font-bold shadow-lg hover:bg-pink-700">Confirm</button>
                    </div>
                </div>
             </Modal>

        </div>
    </AuthenticatedLayout>
</template>
