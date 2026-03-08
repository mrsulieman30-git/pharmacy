<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { onMounted } from 'vue';
import { PrinterIcon, ArrowLeftIcon } from '@heroicons/vue/24/solid';

const props = defineProps({
    orderItem: Object
});

const report = props.orderItem.radiology_report;
const patient = props.orderItem.order.patient;
const doctor = props.orderItem.order.doctor?.name || 'Self Request';
const verifier = report?.reporter?.name || 'Radiologist';

const print = () => {
    window.print();
};

onMounted(() => {
    if (window.JsBarcode && patient.uhid) {
        window.JsBarcode(".barcode", patient.uhid, {
            format: "CODE128",
            displayValue: false,
            height: 30,
            width: 1.5,
            margin: 0,
            background: "transparent",
            lineColor: "#000"
        });
    } else if (!window.JsBarcode) {
         const script = document.createElement('script');
        script.src = 'https://cdn.jsdelivr.net/npm/jsbarcode@3.11.0/dist/JsBarcode.all.min.js';
        script.onload = () => {
            window.JsBarcode(".barcode", patient.uhid, {
                format: "CODE128",
                displayValue: false,
                height: 30,
                width: 1.5,
                margin: 0,
                background: "transparent",
                lineColor: "#000"
            });
        };
        document.head.appendChild(script);
    }
});
</script>

<template>
    <Head title="Print Radiology Report" />

    <div class="bg-slate-100 min-h-screen p-8 print:p-0 print:bg-white font-sans text-slate-800">

        <div class="max-w-[210mm] mx-auto mb-6 flex justify-between items-center print:hidden">
            <Link :href="route('radiology.index')" class="flex items-center text-slate-500 hover:text-slate-800 font-bold text-sm transition">
                <ArrowLeftIcon class="w-4 h-4 mr-1"/> Back to Dashboard
            </Link>
            <button @click="print" class="bg-indigo-600 hover:bg-indigo-700 text-white px-5 py-2 rounded-lg shadow-md font-bold flex items-center transition transform active:scale-95">
                <PrinterIcon class="w-5 h-5 mr-2"/> Print Report
            </button>
        </div>

        <div class="max-w-[210mm] mx-auto bg-white shadow-2xl min-h-[297mm] mb-8 print:shadow-none print:m-0 print:mb-0 print:w-full print:min-h-0 print:h-auto page-container flex flex-col relative overflow-hidden">

            <!-- Watermark -->
             <div class="absolute inset-0 flex items-center justify-center pointer-events-none opacity-[0.03] print:opacity-[0.03] select-none overflow-hidden">
                <img src="/images/logo.png" class="w-[500px] h-[500px] object-contain grayscale" onerror="this.style.display='none'"/>
            </div>

            <!-- Header -->
            <div class="px-10 pt-10 pb-4 relative z-10">
                <header class="border-b-2 border-slate-900 pb-6 mb-6 relative">
                    <div class="flex justify-between items-end">
                        <div class="flex flex-col">
                            <h1 class="text-3xl font-black text-slate-900 uppercase tracking-tighter leading-none">{{ $page.props.hospital_name || 'City General Hospital' }}</h1>
                            <div class="text-xs font-bold text-indigo-900 uppercase tracking-widest mt-1">Department of Radiology & Imaging</div>
                            <p class="text-[10px] text-slate-500 mt-2">
                                <span v-if="$page.props.hospital_address">{{ $page.props.hospital_address }}</span>
                                <span v-if="$page.props.hospital_phone"> • {{ $page.props.hospital_phone }}</span>
                                <span v-if="$page.props.hospital_website"> • {{ $page.props.hospital_website }}</span>
                            </p>
                        </div>
                         <div class="text-right flex flex-col items-end">
                            <img v-if="$page.props.hospital_logo" :src="'/storage/' + $page.props.hospital_logo" alt="Logo" class="h-16 mb-2 object-contain" />
                            <img v-else src="/images/logo.png" alt="Logo" class="h-16 mb-2 object-contain" onerror="this.style.display='none'"/>
                        </div>
                    </div>
                </header>

                <div class="bg-slate-50 rounded-lg p-4 border border-slate-200 print:bg-transparent print:border-slate-300">
                    <div class="grid grid-cols-2 gap-x-12 gap-y-2 text-sm">
                        <div class="flex justify-between border-b border-slate-200 pb-1 border-dashed print:border-slate-300">
                            <span class="text-[10px] uppercase font-bold text-slate-500">Patient Name</span>
                            <span class="font-bold text-slate-900 text-base">{{ patient.first_name }} {{ patient.last_name }}</span>
                        </div>
                        <div class="flex justify-between border-b border-slate-200 pb-1 border-dashed print:border-slate-300">
                            <span class="text-[10px] uppercase font-bold text-slate-500">Patient ID (UHID)</span>
                            <div class="flex flex-col items-end">
                                <span class="font-bold text-slate-900 font-mono">{{ patient.uhid }}</span>
                                <svg class="barcode h-6 w-24 -mt-1"></svg>
                            </div>
                        </div>
                         <div class="flex justify-between border-b border-slate-200 pb-1 border-dashed print:border-slate-300">
                            <span class="text-[10px] uppercase font-bold text-slate-500">Age / Gender</span>
                            <span class="font-bold text-slate-900">{{ patient.age_display || patient.age }} / {{ patient.gender }}</span>
                        </div>
                        <div class="flex justify-between border-b border-slate-200 pb-1 border-dashed print:border-slate-300">
                            <span class="text-[10px] uppercase font-bold text-slate-500">Study Date</span>
                            <span class="font-bold text-slate-900">{{ new Date(orderItem.created_at).toLocaleString() }}</span>
                        </div>
                        <div class="flex justify-between border-b border-slate-200 pb-1 border-dashed print:border-slate-300">
                            <span class="text-[10px] uppercase font-bold text-slate-500">Referred By</span>
                            <span class="font-bold text-slate-900 truncate max-w-[200px]">{{ doctor }}</span>
                        </div>
                         <div class="flex justify-between border-b border-slate-200 pb-1 border-dashed print:border-slate-300">
                            <span class="text-[10px] uppercase font-bold text-slate-500">Examination</span>
                            <span class="font-bold text-slate-900">{{ orderItem.service.name }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Body -->
            <div class="px-10 py-6 align-top flex-1 relative z-10">
                <h3 class="text-lg font-black uppercase tracking-widest text-slate-900 border-b-2 border-slate-800 pb-2 mb-6">Radiology Report</h3>

                <!-- Structured Sections if available -->
                <div v-if="report?.sections && report.sections.length > 0" class="space-y-6">
                    <div v-for="(section, idx) in report.sections" :key="idx">
                        <h4 class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-1">{{ section.title }}</h4>
                        <p class="text-sm text-slate-800 font-serif leading-relaxed whitespace-pre-wrap">{{ section.content }}</p>
                    </div>
                </div>

                <!-- Fallback to plain text if no sections -->
                <div v-else class="text-sm text-slate-800 font-serif leading-relaxed whitespace-pre-wrap">
                    {{ report?.report_text || 'No findings recorded.' }}
                </div>

                <!-- Images (Thumbnail size for report) -->
                <div v-if="report?.images && report.images.length > 0" class="mt-8 pt-6 border-t border-slate-200 avoid-break-inner">
                    <h4 class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-3">Key Images</h4>
                    <div class="flex gap-4 flex-wrap">
                        <div v-for="img in report.images" :key="img.id" class="w-32 h-32 border border-slate-300 p-1 rounded bg-white">
                            <img :src="'/storage/' + img.file_path" class="w-full h-full object-cover rounded-sm" />
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="px-10 pb-10 pt-4 mt-auto relative z-10">
                <div class="border-t-2 border-slate-800 pt-4 flex justify-between items-end print:border-black">
                    <div class="text-[10px] text-slate-500 print:text-black w-1/3">
                        <p class="uppercase font-bold text-slate-700 mb-1 print:text-black">Status: Final</p>
                        <p>Printed: {{ new Date().toLocaleString() }}</p>
                    </div>
                    <div class="text-center w-1/3">
                        <p class="text-[10px] italic text-slate-400">
                            Electronically signed and verified.
                        </p>
                    </div>
                    <div class="text-right w-1/3 flex flex-col items-end">
                        <div class="h-12 w-32 border-b border-slate-300 mb-1"></div>
                        <p class="text-[10px] uppercase font-bold text-slate-700 print:text-black">Reporting Radiologist</p>
                        <p class="text-[10px] font-bold text-slate-900">{{ verifier }}</p>
                    </div>
                </div>
            </div>

        </div>
    </div>
</template>

<style scoped>
@media print {
    @page { margin: 0; size: A4; }
    body, .bg-slate-100 {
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
        min-height: 100vh !important;
        height: auto !important;
        break-after: page;
        page-break-after: always;
        display: flex !important;
        flex-direction: column;
    }
    .page-container:last-child { break-after: auto; page-break-after: auto; }
    .print\:hidden { display: none !important; }
    .print\:bg-transparent { background-color: transparent !important; }
    .print\:border-slate-300 { border-color: #d1d5db !important; }
    .print\:text-black { color: black !important; }
    .avoid-break { page-break-inside: avoid; }
    .avoid-break-inner { break-inside: avoid; }
}
</style>
