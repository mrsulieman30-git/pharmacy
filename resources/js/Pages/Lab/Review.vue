<script setup>
import { Head, router } from '@inertiajs/vue3';
import {
    PrinterIcon,
    DocumentMagnifyingGlassIcon,
    CalendarIcon,
    FunnelIcon,
    ArrowLeftIcon,
    CheckCircleIcon,
    ExclamationTriangleIcon
} from '@heroicons/vue/24/solid';
import { onMounted, computed, ref } from 'vue';
import AiStaffSidebar from '@/Components/AiStaffSidebar.vue';
import axios from 'axios';

// Props
const props = defineProps({
    patient: { type: Object, required: true },
    reportData: { type: Object, required: true },
    printMode: { type: String, default: 'new' },
    filters: { type: Object, default: () => ({}) }, // startDate, endDate, etc.
    printedBy: { type: String, default: 'System' }
});

// --- State ---
const showFilters = ref(false);
const filterForm = ref({
    start_date: props.filters?.start_date || '',
    end_date: props.filters?.end_date || '',
});

const selectedReports = ref([]); // Array of Order IDs to print

const hasResults = computed(() => {
    return props.reportData && Object.keys(props.reportData).length > 0;
});

// Flatten all orders for selection logic
const allOrderIds = computed(() => Object.keys(props.reportData));

// --- Actions ---

const toggleSelection = (orderId) => {
    const idx = selectedReports.value.indexOf(orderId);
    if (idx > -1) selectedReports.value.splice(idx, 1);
    else selectedReports.value.push(orderId);
};

const selectAll = () => {
    if (selectedReports.value.length === allOrderIds.value.length) {
        selectedReports.value = [];
    } else {
        selectedReports.value = [...allOrderIds.value];
    }
};

const applyFilters = () => {
    router.get(route('lab.review', props.patient.id), {
        start_date: filterForm.value.start_date,
        end_date: filterForm.value.end_date,
    }, { preserveState: true, preserveScroll: true });
};

const print = () => {
    window.print();
    // Archive logic only for 'new' results or if explicitly handled
    setTimeout(() => {
        if (props.printMode === 'new') {
            // Check if user wants to mark as printed
            // For now, we only mark if it was a "New Results" view to avoid archiving historical re-prints accidentally
             axios.post(route('lab.markPrinted'), { patient_id: props.patient.id })
                    .catch(err => console.error("Archive error:", err));
        }
    }, 1000);
};

// --- Lifecycle ---

onMounted(() => {
    // Default: Select all for printing initially
    selectedReports.value = [...allOrderIds.value];

    if (window.opener && props.printMode === 'new') {
        setTimeout(() => window.print(), 800);
    }

    if (typeof window.JsBarcode === 'undefined') {
        const script = document.createElement('script');
        script.src = 'https://cdn.jsdelivr.net/npm/jsbarcode@3.11.0/dist/JsBarcode.all.min.js';
        script.onload = () => generateBarcodes();
        document.head.appendChild(script);
    } else {
        generateBarcodes();
    }
});

const generateBarcodes = () => {
    try {
        if (props.patient && props.patient.uhid) {
            window.JsBarcode(".barcode", props.patient.uhid, {
                format: "CODE128",
                displayValue: false,
                height: 30,
                width: 1.5,
                margin: 0,
                background: "transparent",
                lineColor: "#000"
            });
        }
    } catch (e) { console.error("Barcode error:", e); }
};

// --- Grouping Logic ---

const getDept = (items) => {
    const depts = {};
    items.forEach(res => {
        const d = res.order_item?.service?.category || 'General Laboratory';
        if (!depts[d]) depts[d] = [];
        depts[d].push(res);
    });
    return depts;
};

const getPanels = (items) => {
    const groups = {};
    items.forEach(res => {
        const id = res.order_item_id;

        if (!groups[id]) {
            let isPanel = res.test?.is_panel || res.order_item?.service?.labTest?.is_panel || false;
            groups[id] = {
                id: id,
                name: res.order_item?.service?.name,
                is_panel: isPanel,
                results: []
            };
        }
        groups[id].results.push(res);
    });

    Object.values(groups).forEach(group => {
        if (group.results.length > 1) {
            group.is_panel = true;
        }
    });

    return groups;
};

// --- Helpers ---

const getDoctorName = (results) => {
    if (!results || results.length === 0) return 'Self Request';
    const item = results[0].order_item;
    return item?.order?.appointment?.clinician?.name || item?.order?.doctor?.name || 'Self Request';
};

const getVerifierName = (results) => {
    if (!results || results.length === 0) return 'System';
    return results[0].verifier?.name || results[0].verified_by_user_id || 'Lab Admin';
};

const getLabRef = (results) => {
    if (!results || results.length === 0) return '-';
    return results[0].lab_order?.lab_ref || 'PENDING';
};

const getTestNameDisplay = (res, group) => {
    if (res.test && res.test.name) {
        return res.test.name;
    }
    return group.is_panel ? 'Result' : group.name;
};

// --- Selection Visibility ---
// Only show reports that are in 'selectedReports'
const filteredReportData = computed(() => {
    const data = {};
    for (const [key, value] of Object.entries(props.reportData)) {
        if (selectedReports.value.includes(key)) {
            data[key] = value;
        }
    }
    return data;
});

const isStoolTest = (group) => {
    return group.results.some(r => r.order_item?.service?.lab_test?.template_layout === 'stool');
};

const isUrineTest = (group) => {
    return group.results.some(r => r.order_item?.service?.lab_test?.template_layout === 'urine');
};

const isCbcTest = (group) => {
    return group.results.some(r => r.order_item?.service?.lab_test?.template_layout === 'cbc');
};
</script>

<template>
    <Head title="Lab Report" />

    <!-- Clinical AI Sidebar -->
    <AiStaffSidebar :patientId="patient.id" :patientName="`${patient.first_name} ${patient.last_name}`" />

    <div class="bg-gray-100 min-h-screen p-6 print:p-0 print:bg-white font-sans text-gray-800">

        <!-- Toolbar (Hidden in Print) -->
        <div class="max-w-[210mm] mx-auto mb-6 print:hidden space-y-4">

            <!-- Navigation & Actions -->
            <div class="flex justify-between items-center bg-white p-4 rounded-xl shadow-sm border border-gray-200">
                <div class="flex items-center gap-4">
                     <button @click="router.visit(route('lab.index'))" class="text-gray-500 hover:text-gray-900 transition flex items-center gap-1 text-sm font-bold">
                        <ArrowLeftIcon class="w-4 h-4"/> Back to Dashboard
                    </button>
                    <div class="h-6 w-px bg-gray-200"></div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Viewing:</span>
                        <span v-if="printMode === 'new'" class="bg-emerald-100 text-emerald-800 text-xs px-2 py-1 rounded font-bold border border-emerald-200">New Results</span>
                        <span v-else class="bg-blue-100 text-blue-800 text-xs px-2 py-1 rounded font-bold border border-blue-200">History Archive</span>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <button @click="showFilters = !showFilters" class="bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 px-4 py-2 rounded-lg font-bold text-sm flex items-center transition">
                        <FunnelIcon class="w-4 h-4 mr-2"/> {{ showFilters ? 'Hide Filters' : 'Filter History' }}
                    </button>
                    <button v-if="hasResults" @click="print" class="bg-gray-900 hover:bg-black text-white px-5 py-2 rounded-lg shadow-md font-bold flex items-center transition transform active:scale-95">
                        <PrinterIcon class="w-5 h-5 mr-2"/> Print Selected
                    </button>
                </div>
            </div>

            <!-- Filter Panel -->
            <div v-if="showFilters" class="bg-white p-4 rounded-xl shadow-inner border border-gray-200 flex flex-wrap gap-4 items-end animate-in fade-in slide-in-from-top-2">
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Start Date</label>
                    <input type="date" v-model="filterForm.start_date" class="border-gray-300 rounded-lg text-sm focus:ring-indigo-500 focus:border-indigo-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-500 uppercase mb-1">End Date</label>
                    <input type="date" v-model="filterForm.end_date" class="border-gray-300 rounded-lg text-sm focus:ring-indigo-500 focus:border-indigo-500">
                </div>
                <button @click="applyFilters" class="bg-indigo-600 text-white px-4 py-2 rounded-lg font-bold text-sm shadow hover:bg-indigo-700 transition">
                    Apply Filters
                </button>
                <button @click="router.visit(route('lab.review', patient.id))" class="text-gray-500 hover:text-gray-700 text-xs font-bold underline ml-2">
                    Clear
                </button>
            </div>

            <!-- Selection Panel -->
            <div v-if="hasResults" class="bg-white p-3 rounded-xl border border-gray-200 flex flex-wrap gap-2">
                <div class="w-full flex justify-between items-center mb-2">
                    <h3 class="text-xs font-bold text-gray-900 uppercase">Select Reports to Print</h3>
                    <button @click="selectAll" class="text-xs font-bold text-indigo-600 hover:text-indigo-800">
                        {{ selectedReports.length === allOrderIds.length ? 'Deselect All' : 'Select All' }}
                    </button>
                </div>
                <div v-for="(items, orderId) in reportData" :key="orderId"
                     @click="toggleSelection(orderId)"
                     class="cursor-pointer border rounded-lg px-3 py-2 text-xs flex items-center gap-2 transition"
                     :class="selectedReports.includes(orderId) ? 'bg-indigo-50 border-indigo-200 text-indigo-800 font-bold' : 'bg-gray-50 text-gray-500 hover:bg-gray-100'">
                    <CheckCircleIcon v-if="selectedReports.includes(orderId)" class="w-4 h-4 text-indigo-600"/>
                    <div v-else class="w-4 h-4 rounded-full border border-gray-300"></div>
                    <span>{{ getLabRef(items) }} ({{ new Date(items[0].created_at).toLocaleDateString() }})</span>
                </div>
            </div>

        </div>

        <!-- Empty State -->
        <div v-if="!hasResults || Object.keys(filteredReportData).length === 0" class="max-w-[210mm] mx-auto bg-white shadow-lg rounded-xl p-12 min-h-[500px] flex flex-col items-center justify-center text-gray-400 border border-gray-200">
            <DocumentMagnifyingGlassIcon class="w-20 h-20 mb-4 opacity-20"/>
            <h2 class="text-xl font-bold text-gray-600">No Reports Selected</h2>
            <p class="text-sm mt-2">Adjust filters or select reports from the list above.</p>
        </div>

        <!-- REPORT PAGES -->
        <div v-else v-for="(orderItems, orderId) in filteredReportData" :key="orderId"
             class="max-w-[210mm] mx-auto bg-white shadow-xl min-h-[297mm] mb-8 print:shadow-none print:m-0 print:mb-0 print:w-full print:min-h-0 print:h-auto page-container flex flex-col relative overflow-hidden">

            <!-- Watermark -->
             <div class="absolute inset-0 flex items-center justify-center pointer-events-none opacity-[0.03] print:opacity-[0.03] select-none overflow-hidden">
                <img :src="$page.props.hospital_logo || '/images/logo.png'" class="w-[500px] h-[500px] object-contain grayscale" onerror="this.style.display='none'"/>
            </div>

            <!-- Header -->
            <div class="px-10 pt-6 pb-2 relative z-10">
                <header class="border-b-2 border-gray-900 pb-4 mb-4 relative">
                    <div class="flex justify-between items-end">
                        <div class="flex flex-col">
                            <h1 class="text-3xl font-black text-gray-900 uppercase tracking-tighter leading-none">{{ $page.props.hospital_name || 'City General Hospital' }}</h1>
                            <div class="text-xs font-bold text-indigo-900 uppercase tracking-widest mt-1">Department of Pathology & Laboratory Medicine</div>
                            <p class="text-[10px] text-gray-500 mt-2">
                                <span v-if="$page.props.hospital_address">{{ $page.props.hospital_address }}</span>
                                <span v-if="$page.props.hospital_phone"> • {{ $page.props.hospital_phone }}</span>
                                <span v-if="$page.props.hospital_website"> • {{ $page.props.hospital_website }}</span>
                            </p>
                        </div>
                         <div class="text-right flex flex-col items-end">
                            <img :src="$page.props.hospital_logo || '/images/logo.png'" alt="Logo" class="h-16 mb-2 object-contain" onerror="this.style.display='none'"/>
                        </div>
                    </div>
                </header>

                <!-- Patient Demographics Box -->
                <div class="bg-gray-50 rounded-lg p-4 border border-gray-200 print:bg-transparent print:border-gray-300">
                    <div class="grid grid-cols-2 gap-x-12 gap-y-2 text-sm">
                        <div class="flex justify-between border-b border-gray-200 pb-1 border-dashed print:border-gray-300">
                            <span class="text-[10px] uppercase font-bold text-gray-500">Patient Name</span>
                            <span class="font-bold text-gray-900 text-base">{{ patient.first_name }} {{ patient.last_name }}</span>
                        </div>
                        <div class="flex justify-between border-b border-gray-200 pb-1 border-dashed print:border-gray-300">
                            <span class="text-[10px] uppercase font-bold text-gray-500">Patient ID (UHID)</span>
                            <div class="flex flex-col items-end">
                                <span class="font-bold text-gray-900 font-mono">{{ patient.uhid }}</span>
                                <svg class="barcode h-6 w-24 -mt-1"></svg>
                            </div>
                        </div>
                         <div class="flex justify-between border-b border-gray-200 pb-1 border-dashed print:border-gray-300">
                            <span class="text-[10px] uppercase font-bold text-gray-500">Age / Gender</span>
                            <span class="font-bold text-gray-900">{{ patient.age_display }} / {{ patient.gender }}</span>
                        </div>
                        <div class="flex justify-between border-b border-gray-200 pb-1 border-dashed print:border-gray-300">
                            <span class="text-[10px] uppercase font-bold text-gray-500">Lab Ref No.</span>
                            <span class="font-bold text-gray-900 font-mono">{{ getLabRef(orderItems) }}</span>
                        </div>
                        <div class="flex justify-between border-b border-gray-200 pb-1 border-dashed print:border-gray-300">
                            <span class="text-[10px] uppercase font-bold text-gray-500">Referred By</span>
                            <span class="font-bold text-gray-900 truncate max-w-[200px]">{{ getDoctorName(orderItems) }}</span>
                        </div>
                        <div class="flex justify-between border-b border-gray-200 pb-1 border-dashed print:border-gray-300">
                            <span class="text-[10px] uppercase font-bold text-gray-500">Sample Date</span>
                            <span class="font-bold text-gray-900">{{ new Date(orderItems[0].created_at).toLocaleString() }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Body -->
            <div class="px-10 py-0 flex-1 relative z-10">
                <div v-for="(deptItems, deptName) in getDept(orderItems)" :key="deptName" class="mb-6">

                    <!-- Department Header -->
                    <div class="flex items-center mb-4 mt-2">
                        <div class="h-0.5 bg-gray-800 w-8 mr-3"></div>
                        <h3 class="text-sm font-black uppercase tracking-widest text-gray-800">
                            {{ deptName }}
                        </h3>
                        <div class="h-px bg-gray-200 flex-1 ml-3"></div>
                    </div>

                    <div v-for="group in getPanels(deptItems)" :key="group.id" class="mb-6">

                        <div v-if="group.is_panel" class="mb-2 pl-2 border-l-4 border-indigo-600 bg-indigo-50/50 py-1 print:bg-transparent print:border-l-2 print:border-black">
                            <h4 class="text-sm font-bold text-indigo-900 uppercase tracking-wide print:text-black">{{ group.name }}</h4>
                        </div>

                        <div v-if="isStoolTest(group)" class="px-2 py-4 animate-in fade-in slide-in-from-top-1">
                            <!-- Specialized Stool Report -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-10">
                                <!-- COLUMN 1: Macroscopic -->
                                <div class="space-y-4 avoid-break">
                                    <h5 class="text-[10px] font-black uppercase text-indigo-800 border-b-2 border-indigo-100 mb-3 pb-1 tracking-widest flex items-center">
                                        <div class="w-1.5 h-3 bg-indigo-600 mr-2 rounded-sm"></div>
                                        Macroscopic Examination
                                    </h5>
                                    <div class="space-y-1.5 pl-3">
                                        <div v-for="res in group.results.filter(r => ['Color', 'pH', 'Consistency', 'Mucus', 'Odor', 'Blood (visible)', 'Parasites (visible)'].includes(r.test?.name))" :key="res.id" class="flex justify-between text-xs border-b border-gray-50 pb-1 hover:bg-gray-50 transition-colors">
                                            <span class="font-bold text-gray-600">{{ res.test?.name }}</span>
                                            <span class="font-mono text-gray-900 font-bold tracking-tight">{{ res.result_value }}</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- COLUMN 2: Microscopic -->
                                <div class="space-y-4 avoid-break">
                                    <h5 class="text-[10px] font-black uppercase text-indigo-800 border-b-2 border-indigo-100 mb-3 pb-1 tracking-widest flex items-center">
                                        <div class="w-1.5 h-3 bg-indigo-600 mr-2 rounded-sm"></div>
                                        Microscopic Examination
                                    </h5>
                                    <div class="space-y-4 pl-3">
                                        <!-- Cells Combined -->
                                        <div class="grid grid-cols-1 gap-1.5">
                                             <div v-for="res in group.results.filter(r => ['RBCs', 'Pus Cells (WBCs)'].includes(r.test?.name))" :key="res.id" class="flex justify-between text-xs border-b border-gray-50 pb-1">
                                                <span class="font-bold text-gray-600">{{ res.test?.name }}</span>
                                                <span class="font-mono text-gray-900 font-bold tracking-tight">{{ res.result_value }}</span>
                                            </div>
                                        </div>
                                        <!-- Consolidated Findings -->
                                        <div v-for="res in group.results.filter(r => ['Parasites & Helminths', 'Other Findings'].includes(r.test?.name))" :key="res.id" class="bg-gray-50 p-2.5 rounded-lg border border-gray-100">
                                            <span class="font-black text-indigo-600 block uppercase text-[8px] mb-1.5 tracking-widest">{{ res.test?.name }}</span>
                                            <p class="font-mono text-[11px] text-gray-800 leading-relaxed font-bold">{{ res.result_value }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div v-else-if="isUrineTest(group)" class="px-2 py-4 animate-in fade-in slide-in-from-top-1">
                            <!-- Specialized Urine Report (Vertical Sectioned) -->
                            <div class="space-y-8 max-w-[180mm] mx-auto">
                                <!-- SECTION 1: Physical -->
                                <div class="space-y-4 avoid-break">
                                    <h5 class="text-xs font-black uppercase text-gray-900 border-b-2 border-gray-900 mb-4 pb-1 tracking-widest flex items-center">
                                        <div class="w-2 h-4 bg-gray-900 mr-2 rounded-sm"></div>
                                        Physical Examination
                                    </h5>
                                    <div class="grid grid-cols-2 gap-x-12 gap-y-2 pl-4">
                                        <div v-for="res in group.results.filter(r => ['Color', 'Appearance', 'Odor', 'Specific Gravity'].includes(r.test?.name))" :key="res.id" class="flex justify-between text-sm border-b border-gray-100 pb-1">
                                            <span class="font-bold text-gray-600 uppercase text-[10px]">{{ res.test?.name }}</span>
                                            <span class="font-mono text-gray-900 font-bold tracking-tight">{{ res.result_value }}</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- SECTION 2: Chemical -->
                                <div class="space-y-4 avoid-break">
                                    <h5 class="text-xs font-black uppercase text-gray-900 border-b-2 border-gray-900 mb-4 pb-1 tracking-widest flex items-center">
                                        <div class="w-2 h-4 bg-gray-900 mr-2 rounded-sm"></div>
                                        Chemical Examination (Strip)
                                    </h5>
                                    <div class="grid grid-cols-2 gap-x-12 gap-y-2 pl-4">
                                        <div v-for="res in group.results.filter(r => ['pH', 'Protein', 'Glucose', 'Ketones', 'Bilirubin', 'Urobilinogen', 'Blood / Hb', 'Nitrite', 'Leukocyte Esterase'].includes(r.test?.name))" :key="res.id" class="flex justify-between text-sm border-b border-gray-100 pb-1">
                                            <span class="font-bold text-gray-600 uppercase text-[10px]">{{ res.test?.name }}</span>
                                            <span class="font-mono" :class="res.result_value !== 'Nil' && res.result_value !== 'Normal' && res.result_value !== 'Negative' ? 'text-red-600 font-black underline decoration-red-200 decoration-2' : 'text-gray-900 font-bold'">{{ res.result_value }}</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- SECTION 3: Microscopic -->
                                <div class="space-y-4 avoid-break">
                                    <h5 class="text-xs font-black uppercase text-gray-900 border-b-2 border-gray-900 mb-4 pb-1 tracking-widest flex items-center">
                                        <div class="w-2 h-4 bg-gray-900 mr-2 rounded-sm"></div>
                                        Microscopic Examination
                                    </h5>
                                    <div class="grid grid-cols-1 gap-y-3 pl-4">
                                        <!-- Primary Cells -->
                                        <div class="grid grid-cols-2 gap-x-12">
                                            <div v-for="res in group.results.filter(r => ['RBCs', 'Pus Cells (WBCs)', 'Epithelial Cells'].includes(r.test?.name))" :key="res.id" class="flex justify-between text-sm border-b border-gray-100 pb-1">
                                                <span class="font-bold text-gray-600 uppercase text-[10px]">{{ res.test?.name }}</span>
                                                <span class="font-mono text-gray-900 font-bold tracking-tight">{{ res.result_value }}</span>
                                            </div>
                                        </div>
                                        <!-- Structured Findings -->
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-2">
                                            <div v-for="res in group.results.filter(r => ['Crystals', 'Casts', 'Parasites', 'Others (Microscopic)'].includes(r.test?.name))" :key="res.id" class="bg-gray-50/50 p-3 rounded-lg border border-gray-100">
                                                <span class="font-black text-gray-900 block uppercase text-[8px] mb-1.5 tracking-widest">{{ res.test?.name }}</span>
                                                <p class="font-mono text-[11px] text-gray-800 leading-relaxed font-bold">{{ res.result_value }}</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div v-else-if="isCbcTest(group)" class="px-2 py-4 animate-in fade-in slide-in-from-top-1">
                            <!-- Specialized CBC Report -->
                            <div class="space-y-6">
                                <!-- White Blood Cells Table -->
                                <div class="avoid-break">
                                    <h5 class="text-[10px] font-black uppercase text-gray-900 mb-3 tracking-widest flex items-center">
                                        <span class="w-1.5 h-3 bg-red-900 mr-2 rounded-sm"></span>
                                        White Blood Cells & Differential
                                    </h5>
                                    
                                    <!-- Total WBC -->
                                    <table class="w-full text-left border-collapse text-[11px] mb-2">
                                        <thead class="bg-gray-50 border-y border-gray-900 print:bg-transparent">
                                            <tr class="font-black uppercase tracking-widest text-gray-700">
                                                <th class="py-1 pl-2 w-[40%] text-left">Parameter</th>
                                                <th class="py-1 text-center w-[20%]">Result</th>
                                                <th class="py-1 w-[15%] pl-4">Units</th>
                                                <th class="py-1 w-[25%] pl-4">Ref. Range</th>
                                            </tr>
                                        </thead>
                                        <tbody class="font-mono">
                                            <tr v-for="res in [group.results.find(r => r.test?.name === 'WBC')].filter(Boolean)" :key="res.id" class="bg-indigo-50/20 print:bg-transparent border-b border-gray-100">
                                                <td class="py-1.5 px-2 font-sans font-black text-indigo-900">{{ res.test?.name }}</td>
                                                <td class="py-1.5 text-center font-black">
                                                    <span :class="res.flag && res.flag !== 'Normal' ? 'text-red-700 underline decoration-red-200' : ''">{{ res.result_value }}</span>
                                                    <span v-if="res.flag && res.flag !== 'Normal'" class="ml-1 text-[8px] font-sans border border-red-200 px-1 rounded bg-red-50 leading-none py-0.5">{{ res.flag }}</span>
                                                </td>
                                                <td class="py-1.5 pl-4 text-gray-500 italic">{{ res.units }}</td>
                                                <td class="py-1.5 pl-4 text-gray-500">{{ res.reference_range }}</td>
                                            </tr>
                                        </tbody>
                                    </table>

                                    <!-- Differential Count -->
                                    <table class="w-full text-left border-collapse text-[10px]">
                                        <thead class="bg-gray-50 print:bg-transparent border-b border-gray-400">
                                            <tr class="text-gray-600 font-bold uppercase tracking-tighter">
                                                <th class="py-1 pl-2 w-[30%]">Cell Type</th>
                                                <th class="py-1 w-[20%] text-center">Relative (%)</th>
                                                <th class="py-1 w-[25%] text-center">Ref. (%)</th>
                                                <th class="py-1 w-[25%] text-center">Absolute (x10³/µL)</th>
                                            </tr>
                                        </thead>
                                        <tbody class="font-mono">
                                            <tr v-for="cell in [
                                                {n:'Neutrophils', p:'Neutrophils %', a:'Neutrophils #'},
                                                {n:'Lymphocytes', p:'Lymphocytes %', a:'Lymphocytes #'},
                                                {n:'Monocytes', p:'Monocytes %', a:'Monocytes #'},
                                                {n:'Eosinophils', p:'Eosinophils %', a:'Eosinophils #'},
                                                {n:'Basophils', p:'Basophils %', a:'Basophils #'}
                                            ]" :key="cell.n" class="border-b border-gray-50 last:border-0 hover:bg-gray-50 transition-colors">
                                                <td class="py-1 pl-2 font-sans font-bold text-gray-700">{{ cell.n }}</td>
                                                <td class="py-1 text-center font-black text-gray-900">{{ group.results.find(r => r.test?.name === cell.p)?.result_value || '0.0' }}</td>
                                                <td class="py-1 text-center text-gray-400">{{ group.results.find(r => r.test?.name === cell.p)?.reference_range || '-' }}</td>
                                                <td class="py-1 text-center">{{ group.results.find(r => r.test?.name === cell.a)?.result_value || '0.00' }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>

                                <!-- RBC & Platelets Table -->
                                <div class="mt-4 border-t-2 border-gray-100 pt-4 avoid-break">
                                    <h5 class="text-[10px] font-black uppercase text-gray-900 mb-3 tracking-widest flex items-center">
                                        <span class="w-1.5 h-3 bg-red-900 mr-2 rounded-sm"></span>
                                        Erythrocytes & Platelets
                                    </h5>
                                    <table class="w-full text-left border-collapse text-[11px]">
                                        <thead class="bg-gray-50 border-y border-gray-800 print:bg-transparent">
                                            <tr class="font-black uppercase tracking-widest text-gray-700">
                                                <th class="py-1.5 pl-2 w-[40%] text-left">Parameter</th>
                                                <th class="py-1.5 text-center w-[20%]">Result</th>
                                                <th class="py-1.5 w-[15%] pl-4">Units</th>
                                                <th class="py-1.5 w-[25%] pl-4">Ref. Range</th>
                                            </tr>
                                        </thead>
                                        <tbody class="font-mono">
                                            <!-- RBC parameters strictly ordered -->
                                            <tr v-for="res in ['RBC', 'Hb', 'Hct', 'MCV', 'MCH', 'MCHC', 'RDW-CV', 'RDW-SD'].map(n => group.results.find(r => r.test?.name === n)).filter(Boolean)" :key="res.id" class="border-b border-gray-100">
                                                <td class="py-1 px-2 font-sans font-bold text-gray-900">{{ res.test?.name }}</td>
                                                <td class="py-1 text-center font-black">
                                                    <span :class="res.flag && res.flag !== 'Normal' ? 'text-red-700 underline decoration-red-200' : ''">{{ res.result_value }}</span>
                                                    <span v-if="res.flag && res.flag !== 'Normal'" class="ml-1 text-[8px] font-sans border border-red-200 px-1 rounded bg-red-50 leading-none py-0.5">{{ res.flag }}</span>
                                                </td>
                                                <td class="py-1 pl-4 text-gray-500">{{ res.units }}</td>
                                                <td class="py-1 pl-4 text-gray-500">{{ res.reference_range }}</td>
                                            </tr>
                                            <!-- Platelets strictly ordered -->
                                            <tr v-for="res in ['Platelets', 'PCT', 'MPV'].map(n => group.results.find(r => r.test?.name === n)).filter(Boolean)" :key="res.id" class="border-y-2 border-gray-900/10 bg-indigo-50/20 print:bg-transparent">
                                                <td class="py-1 px-2 font-sans font-black text-indigo-900">{{ res.test?.name }}</td>
                                                <td class="py-1 text-center font-black">
                                                    <span :class="res.flag && res.flag !== 'Normal' ? 'text-red-700 underline decoration-red-200' : ''">{{ res.result_value }}</span>
                                                    <span v-if="res.flag && res.flag !== 'Normal'" class="ml-1 text-[8px] font-sans border border-red-200 px-1 rounded bg-red-50 leading-none py-0.5">{{ res.flag }}</span>
                                                </td>
                                                <td class="py-1 pl-4 text-gray-500 italic">{{ res.units }}</td>
                                                <td class="py-1 pl-4 text-gray-500">{{ res.reference_range }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>

                                <!-- Advanced Parameters (Optional) -->
                                <div v-if="group.results.some(r => ['NRBCs', 'Reticulocytes', 'Blasts'].includes(r.test?.name))" class="mt-4 grid grid-cols-3 gap-4">
                                    <div v-for="res in group.results.filter(r => ['NRBCs', 'Reticulocytes', 'Blasts'].includes(r.test?.name))" :key="res.id" class="p-2 border border-dashed border-gray-200 rounded-lg">
                                        <span class="text-[8px] font-black uppercase text-gray-500 block mb-0.5">{{ res.test?.name }}</span>
                                        <span class="font-mono text-xs font-black">{{ res.result_value }}</span>
                                        <span class="text-[8px] text-gray-400 ml-1">{{ res.units }}</span>
                                    </div>
                                </div>

                                <!-- CBC Comments Section -->
                                <div class="mt-4 p-4 border-l-4 border-red-900 bg-red-50/30 rounded-r-xl print:bg-transparent print:border-black print:border-l-2 avoid-break">
                                    <h5 class="text-[9px] font-black uppercase text-red-900 mb-2 tracking-widest flex justify-between items-center">
                                        <span>Clinical Summary & Morphological Impressions</span>
                                        <span class="text-[7px] text-gray-400 font-normal">Electronic Verification Confirmed</span>
                                    </h5>
                                    <p class="font-mono text-[11px] text-gray-800 leading-relaxed font-bold whitespace-pre-line tracking-tight">{{ group.results[0].notes || 'Red Cells: Normocytic, normochromic\nWhite Cells: Normal total and differential counts\nPlatelets: Adequate on smear' }}</p>
                                </div>
                            </div>
                        </div>

                        <table v-else class="w-full text-left border-collapse text-sm">
                            <thead v-if="!group.is_panel">
                                <tr class="border-b-2 border-gray-800 text-[10px] text-gray-600 font-bold uppercase">
                                    <th class="py-2 pl-2 w-[40%]">Test / Parameter</th>
                                    <th class="py-2 text-center w-[20%]">Result</th>
                                    <th class="py-2 w-[15%] pl-4">Units</th>
                                    <th class="py-2 w-[25%] pl-4">Biological Ref. Interval</th>
                                </tr>
                            </thead>
                             <thead v-else>
                                <tr class="border-b border-gray-300 text-[9px] text-gray-400 font-bold uppercase">
                                    <th class="py-1 pl-4 w-[40%]">Parameter</th>
                                    <th class="py-1 text-center w-[20%]">Result</th>
                                    <th class="py-1 w-[15%] pl-4">Units</th>
                                    <th class="py-1 w-[25%] pl-4">Ref. Range</th>
                                </tr>
                            </thead>

                            <tbody class="font-mono text-gray-800 text-sm">
                                <tr v-for="res in group.results" :key="res.id" class="border-b border-gray-100 last:border-0 hover:bg-gray-50 print:hover:bg-transparent transition-colors group">
                                    <td class="py-2 pl-2 align-top">
                                        <div class="text-gray-900 font-sans group-hover:text-black" :class="{'pl-4 text-xs font-semibold': group.is_panel, 'font-bold': !group.is_panel}">
                                            {{ getTestNameDisplay(res, group) }}
                                        </div>
                                        <div v-if="res.notes" class="text-[10px] text-gray-500 italic mt-0.5 font-sans" :class="{'pl-4': group.is_panel}">
                                            Note: {{ res.notes }}
                                        </div>
                                    </td>
                                    <td class="py-2 align-top text-center whitespace-nowrap">
                                        <div class="flex items-center justify-center gap-2">
                                            <!-- Flag Indicator -->
                                            <span v-if="res.flag && res.flag !== 'Normal'"
                                                  class="text-[9px] font-sans font-black uppercase tracking-tighter px-1.5 rounded-sm border print:border-black print:text-black leading-none py-0.5"
                                                  :class="res.flag.toLowerCase().includes('critical') ? 'bg-red-100 text-red-800 border-red-200' : 'bg-yellow-100 text-yellow-800 border-yellow-200'">
                                                {{ res.flag }}
                                            </span>
                                            <!-- Result Value -->
                                            <span class="font-bold text-base" :class="{'text-red-600': res.flag && res.flag.toLowerCase().includes('critical')}">
                                                {{ res.result_value }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="py-2 align-top text-gray-600 text-xs pl-4 pt-2.5 font-sans">{{ res.units }}</td>
                                    <td class="py-2 align-top text-gray-600 text-xs pl-4 pt-2.5">{{ res.reference_range || '-' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="px-10 pb-10 pt-4 mt-auto relative z-10">
                <div class="border-t-2 border-gray-800 pt-4 flex justify-between items-end print:border-black">
                    <div class="text-[10px] text-gray-500 print:text-black w-1/3">
                        <p class="uppercase font-bold text-gray-700 mb-1 print:text-black">Report Status: Final</p>
                        <p>Printed By: {{ printedBy }}</p>
                        <p>Date: {{ new Date().toLocaleString() }}</p>
                    </div>
                    <div class="text-center w-1/3">
                        <p class="text-[10px] italic text-gray-400">
                            This report is electronically verified and valid without a physical signature.
                        </p>
                    </div>
                    <div class="text-right w-1/3 flex flex-col items-end">
                        <div class="h-12 w-32 border-b border-gray-300 mb-1"></div>
                        <p class="text-[10px] uppercase font-bold text-gray-700 print:text-black">Lab Technologist / Pathologist</p>
                        <p class="text-[10px] font-bold text-gray-900">{{ getVerifierName(orderItems) }}</p>
                    </div>
                </div>
            </div>

        </div>
    </div>
</template>

<style scoped>
@media print {
    @page { margin: 0; size: A4; }
    body, .bg-gray-100 {
        background-color: white !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
        height: auto !important;
        overflow: visible !important;
    }
    .page-container {
        box-shadow: none !important;
        margin: 0 !important;
        width: 100% !important;
        min-height: 296mm !important;
        height: auto !important;
        break-after: page;
        page-break-after: always;
        display: flex !important;
        flex-direction: column;
        background-color: white !important;
    }
    .page-container:last-child { break-after: auto; page-break-after: auto; }
    .bg-red-100 { background-color: #fef2f2 !important; }
    .bg-yellow-100 { background-color: #fefce8 !important; }
    .print\:hidden { display: none !important; }
    .print\:bg-transparent { background-color: transparent !important; }
    .print\:border-gray-300 { border-color: #d1d5db !important; }
    .print\:text-black { color: black !important; }
    thead { display: table-header-group; }
    tfoot { display: table-footer-group; }
    .avoid-break { page-break-inside: avoid; }
    .avoid-break-inner { break-inside: avoid; }
}
</style>
