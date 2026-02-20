<script setup>
import { Head } from '@inertiajs/vue3';
import { PrinterIcon, DocumentMagnifyingGlassIcon } from '@heroicons/vue/24/solid';
import { onMounted, computed } from 'vue';
import axios from 'axios';

// Props
const props = defineProps({
    patient: { type: Object, required: true },
    reportData: { type: Object, required: true },
    printMode: { type: String, default: 'new' }
});

const hasResults = computed(() => {
    return props.reportData && Object.keys(props.reportData).length > 0;
});

// --- Actions ---

const print = () => {
    window.print();
    setTimeout(() => {
        if (props.printMode === 'new') {
            if (confirm("Did the report print successfully? Click OK to archive these results.")) {
                axios.post(route('lab.markPrinted'), { patient_id: props.patient.id })
                    .then(() => window.location.reload())
                    .catch(err => console.error(err));
            }
        }
    }, 1000);
};

// --- Lifecycle ---

onMounted(() => {
    if (window.opener) {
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
            // Check Database Flag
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

    // Post-Process: If a group has multiple results, force it to display as a Panel
    // This fixes cases where the 'is_panel' flag might be false but multiple components exist.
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
    return item?.order?.appointment?.clinician?.name || 'Self Request';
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
    // FIX: Always prefer the specific component name if available.
    if (res.test && res.test.name) {
        return res.test.name;
    }
    // Fallback: If it's a panel but component name is missing, show "Result".
    // If it's a single test, show the Service/Group name.
    return group.is_panel ? 'Result' : group.name;
};
</script>

<template>
    <Head title="Lab Report" />

    <div class="bg-gray-100 min-h-screen p-8 print:p-0 print:bg-white font-sans text-gray-800">

        <div class="max-w-[210mm] mx-auto mb-6 flex justify-between items-center print:hidden">
            <div class="flex items-center gap-2">
                <span class="text-sm text-gray-500 font-bold uppercase">Mode:</span>
                <span v-if="printMode === 'new'" class="bg-blue-100 text-blue-800 text-xs px-2 py-1 rounded font-bold border border-blue-200">New Results</span>
                <span v-else class="bg-gray-200 text-gray-800 text-xs px-2 py-1 rounded font-bold border border-gray-300">History / Selected</span>
            </div>
            <button v-if="hasResults" @click="print" class="bg-gray-900 hover:bg-black text-white px-5 py-2 rounded-lg shadow-md font-bold flex items-center transition transform active:scale-95">
                <PrinterIcon class="w-5 h-5 mr-2"/> Print Report
            </button>
        </div>

        <div v-if="!hasResults" class="max-w-[210mm] mx-auto bg-white shadow-lg rounded-xl p-12 min-h-[297mm] flex flex-col items-center justify-center text-gray-400 border border-gray-200">
            <DocumentMagnifyingGlassIcon class="w-20 h-20 mb-4 opacity-20"/>
            <h2 class="text-xl font-bold text-gray-600">No Verified Results</h2>
            <p class="text-sm mt-2">There are no results matching your criteria to print.</p>
        </div>

        <div v-else v-for="(orderItems, orderId) in props.reportData" :key="orderId"
             class="max-w-[210mm] mx-auto bg-white shadow-xl min-h-[297mm] mb-8 print:shadow-none print:m-0 print:mb-0 print:w-full print:min-h-0 print:h-auto page-container flex flex-col">

            <div class="px-8 pt-8 pb-2">
                <header class="border-b-2 border-gray-900 pb-4 mb-4 relative">

                    <div class="text-center flex flex-col items-center justify-center mb-4">
                        <img src="/images/logo.png" alt="Hospital Logo" class="h-16 mb-2 object-contain print:block hidden" onerror="this.style.display='none'"/>
                        <h1 class="text-3xl font-black text-gray-900 uppercase tracking-tighter leading-none">City General Hospital</h1>
                        <div class="text-xs font-bold text-indigo-900 uppercase tracking-widest mt-1">Department of Pathology & Laboratory Medicine</div>
                        <p class="text-[10px] text-gray-500 mt-1">123 Health Avenue, Medical District • +1 (555) 012-3456</p>
                    </div>

                    <div class="absolute top-0 right-0 text-right flex flex-col items-end">
                        <svg class="barcode h-8 w-28"></svg>
                        <span class="text-[10px] font-mono font-bold text-gray-600 tracking-widest -mt-1 mb-2">{{ patient.uhid }}</span>
                    </div>
                </header>

                <div class="bg-gray-50 rounded-lg p-3 border-l-4 border-gray-900 print:bg-transparent print:border-gray-300">
                    <div class="grid grid-cols-2 gap-x-8 gap-y-1 text-sm">
                        <div class="flex justify-between border-b border-gray-200 pb-0.5 print:border-gray-100">
                            <span class="text-[10px] uppercase font-bold text-gray-500">Patient Name</span>
                            <span class="font-bold text-gray-900">{{ patient.first_name }} {{ patient.last_name }}</span>
                        </div>
                        <div class="flex justify-between border-b border-gray-200 pb-0.5 print:border-gray-100">
                            <span class="text-[10px] uppercase font-bold text-gray-500">Lab Ref / ID</span>
                            <span class="font-bold text-gray-900 font-mono">{{ getLabRef(orderItems) }}</span>
                        </div>
                        <div class="flex justify-between border-b border-gray-200 pb-0.5 print:border-gray-100">
                            <span class="text-[10px] uppercase font-bold text-gray-500">Age / Gender</span>
                            <span class="font-bold text-gray-900">{{ patient.age_display }} / {{ patient.gender }}</span>
                        </div>
                        <div class="flex justify-between border-b border-gray-200 pb-0.5 print:border-gray-100">
                            <span class="text-[10px] uppercase font-bold text-gray-500">Collection Date</span>
                            <span class="font-bold text-gray-900">{{ new Date(orderItems[0].created_at).toLocaleString() }}</span>
                        </div>
                        <div class="flex justify-between border-b border-gray-200 pb-0.5 print:border-gray-100">
                            <span class="text-[10px] uppercase font-bold text-gray-500">Referring Dr.</span>
                            <span class="font-bold text-gray-900 truncate max-w-[150px]">{{ getDoctorName(orderItems) }}</span>
                        </div>
                        <div class="flex justify-between border-b border-gray-200 pb-0.5 print:border-gray-100">
                            <span class="text-[10px] uppercase font-bold text-gray-500">Reported By</span>
                            <span class="font-bold text-gray-900">{{ getVerifierName(orderItems) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="px-8 py-2 align-top flex-1">
                <div v-for="(deptItems, deptName) in getDept(orderItems)" :key="deptName" class="mb-6 avoid-break">

                    <div class="flex items-center mb-3 mt-2">
                        <div class="h-px bg-gray-300 flex-1"></div>
                        <h3 class="px-3 py-0.5 border border-gray-300 rounded-full text-xs font-black uppercase tracking-widest text-gray-700 bg-gray-50 print:bg-transparent print:border-gray-400">
                            {{ deptName }}
                        </h3>
                        <div class="h-px bg-gray-300 flex-1"></div>
                    </div>

                    <div v-for="group in getPanels(deptItems)" :key="group.id" class="mb-4 avoid-break-inner">

                        <div v-if="group.is_panel" class="mb-1 pl-2 border-l-4 border-indigo-600 bg-indigo-50/30 print:bg-transparent print:border-l-2 print:border-black">
                            <h4 class="text-sm font-bold text-indigo-900 uppercase tracking-wide print:text-black">{{ group.name }}</h4>
                        </div>

                        <table class="w-full text-left border-collapse text-sm">
                            <thead v-if="!group.is_panel">
                                <tr class="border-b-2 border-gray-300 text-[10px] text-gray-500 font-bold uppercase">
                                    <th class="py-1 pl-2 w-[45%]">Test Name</th>
                                    <th class="py-1 text-center w-[20%]">Result</th>
                                    <th class="py-1 w-[15%] pl-2">Unit</th>
                                    <th class="py-1 w-[20%] pl-2">Ref. Range</th>
                                </tr>
                            </thead>
                            <tbody class="font-mono text-gray-700 text-sm">
                                <tr v-for="res in group.results" :key="res.id" class="border-b border-gray-100 last:border-0 hover:bg-gray-50 print:hover:bg-transparent">
                                    <td class="py-1 pl-2 align-top">
                                        <div class="text-gray-800 font-sans" :class="{'pl-4 text-xs font-medium': group.is_panel, 'font-bold': !group.is_panel}">
                                            {{ getTestNameDisplay(res, group) }}
                                        </div>
                                        <div v-if="res.notes" class="text-[9px] text-gray-500 italic mt-0.5 font-sans" :class="{'pl-4': group.is_panel}">
                                            Note: {{ res.notes }}
                                        </div>
                                    </td>
                                    <td class="py-1 align-top text-center whitespace-nowrap">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <span v-if="res.flag && res.flag !== 'Normal'"
                                                  class="text-[9px] font-sans font-bold uppercase tracking-tighter px-1 rounded-sm border print:border-black print:text-black leading-none py-0.5"
                                                  :class="res.flag.toLowerCase().includes('critical') ? 'bg-red-100 text-red-800 border-red-200' : 'bg-yellow-100 text-yellow-800 border-yellow-200'">
                                                {{ res.flag }}
                                            </span>
                                            <span class="font-bold text-gray-900 text-sm">{{ res.result_value }}</span>
                                        </div>
                                    </td>
                                    <td class="py-1 align-top text-gray-600 text-xs pl-2 pt-1 font-sans">{{ res.units }}</td>
                                    <td class="py-1 align-top text-gray-600 text-[10px] pl-2 pt-1">{{ res.reference_range || '-' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="px-8 pb-8 pt-4 mt-auto">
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
                        <div class="h-8 mt-1"></div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</template>

<style scoped>
@media print {
    @page { margin: 5mm; size: A4; }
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
        min-height: 0 !important;
        height: auto !important;
        break-after: page;
        page-break-after: always;
        display: block !important;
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
