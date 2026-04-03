<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ref, onMounted, computed, watch } from 'vue';
import axios from 'axios';
import Chart from 'chart.js/auto';
import {
    HeartIcon, ClipboardDocumentListIcon,
    ChatBubbleLeftRightIcon, ArrowLeftIcon, PlusIcon,
    CheckBadgeIcon, ClockIcon, ArrowPathIcon, CheckCircleIcon,
    XMarkIcon, MagnifyingGlassIcon, UserIcon, TrashIcon, ExclamationTriangleIcon,
    PrinterIcon, BeakerIcon
} from '@heroicons/vue/24/solid';
import UnifiedOrderModal from '@/Components/UnifiedOrderModal.vue';
import Modal from '@/Components/Modal.vue';

// --- PROPS (Safe Defaults from Code 2) ---
const props = defineProps({
    admission: Object,
    vitals: { type: Array, default: () => [] },
    labs: { type: Array, default: () => [] },
    notes: { type: Array, default: () => [] },
    checklist: { type: Object, default: () => ({ unpaid_bills: 0, pending_orders: 0 }) },
    auth: Object // Needed to verify doctor identity for deletion
});

// --- TABS CONFIGURATION ---
// Role Checks
const userRole = computed(() => (usePage().props.auth.user?.role || '').toLowerCase());
const isDoctor = computed(() => userRole.value === 'doctor' || userRole.value === 'clinician');
const isNurse = computed(() => userRole.value === 'nurse');

const allTabs = [
    { id: 'vitals', label: 'Vital Signs', icon: HeartIcon, visibleTo: ['all'] },
    { id: 'meds', label: 'Medication (MAR)', icon: ClipboardDocumentListIcon, visibleTo: ['all'] },
    { id: 'labs', label: 'Lab Results', icon: BeakerIcon, visibleTo: ['all'] },
    { id: 'notes', label: 'Nursing Notes', icon: ChatBubbleLeftRightIcon, visibleTo: ['nurse', 'admin'] },
];

const tabs = computed(() => {
    return allTabs.filter(t => t.visibleTo.includes('all') || t.visibleTo.includes(userRole.value) || userRole.value === 'admin');
});

const activeTab = ref('vitals'); // Default tab

// Safe Patient Access
const patient = props.admission?.patient || {};
const flash = usePage().props.flash;

// Auto-Dismiss Flash
const showFlash = ref(!!flash.success);
if(showFlash.value) setTimeout(() => showFlash.value = false, 4000);

// --- MAR (MEDICATION) STATE ---
const prescriptions = ref([]);
const activeRx = ref(null);
const isLoadingMar = ref(false);
const showPrescribeModal = ref(false); // Legacy modal (kept for fallback or specific logic if needed)
const showUnifiedModal = ref(false); // New Unified Modal
const drugSearchResults = ref([]);
const drugSearchQuery = ref('');
const isSearching = ref(false);

// Warning Modal State
const showWarningModal = ref(false);
const pendingDoseId = ref(null);
const rescheduleFuture = ref(false);

const form = useForm({
    service_id: '',
    drug_name: '',
    dosage: '',
    frequency: '3',
    duration_days: '5',
    notes: ''
});

// Auto-Calculate Units
const totalUnits = computed(() => (parseInt(form.frequency)||0) * (parseInt(form.duration_days)||0));

// --- LAB REPORT STATE ---
const activeReport = ref(null);
const isLoadingReport = ref(false);

// --- VITALS HISTORY STATE ---
const showVitalsHistory = ref(false);

// --- DATE HELPERS ---
const formatDate = (dateString) => {
    if (!dateString) return '--';
    return new Date(dateString).toLocaleDateString('en-GB', {
        day: '2-digit', month: '2-digit', year: 'numeric'
    });
};

const formatTime = (dateString) => {
    if (!dateString) return '--:--';
    return new Date(dateString).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
};

// --- DISCHARGE MODAL STATE ---
const showDischargeModal = ref(false);

// --- DATA LOADING ---
const loadMar = async () => {
    if(!props.admission?.id) return;
    isLoadingMar.value = true;
    try {
        const { data } = await axios.get(route('ipd.medication.get', props.admission.id));
        prescriptions.value = data;
    } catch(e) { console.error("MAR Error:", e); }
    finally { isLoadingMar.value = false; }
};

// --- PRESCRIBE FLOW ---
const searchDrugs = async () => {
    if(drugSearchQuery.value.length < 2) { drugSearchResults.value = []; return; }
    isSearching.value = true;
    try {
        const { data } = await axios.get(route('api.services.search'), { params: { q: drugSearchQuery.value, type: 'Pharmacy' }});
        drugSearchResults.value = data;
    } catch(e){} finally { isSearching.value = false; }
};

let debounce;
watch(drugSearchQuery, () => {
    clearTimeout(debounce);
    debounce = setTimeout(searchDrugs, 500);
});

const selectDrug = (d) => { form.service_id = d.id; form.drug_name = d.name; drugSearchQuery.value = d.name; drugSearchResults.value = []; };

const submitPrescription = () => {
    form.post(route('ipd.prescriptions.store', props.admission.id), {
        onSuccess: () => {
            showPrescribeModal.value = false;
            form.reset();
            drugSearchQuery.value = '';
            loadMar();
        },
        onError: () => { alert("Please fill in all required fields."); }
    });
};

const deletePrescription = async (id) => {
    if(!confirm("Are you sure you want to STOP and REMOVE this prescription?")) return;
    try {
        await axios.delete(route('ipd.medication.destroy', id));
        activeRx.value = null;
        loadMar();
    } catch(e) { alert("Authorization Error: Only the prescribing doctor can delete this."); }
};

// --- SMART VITALS TRENDLINES CHART ---
import { nextTick } from 'vue';

const vitalsChartCanvas = ref(null);
const viewMode = ref('graph'); // 'graph' or 'table'
let vitalsChartInstance = null;

watch(showVitalsHistory, async (isOpen) => {
    if (isOpen) {
        await nextTick();
        if (vitalsChartInstance) vitalsChartInstance.destroy();

        const ctx = vitalsChartCanvas.value?.getContext('2d');
        if (!ctx) return;

        // Oldest string back to newest for timeline curves
        const reversedVitals = [...props.vitals].reverse();

        const labels = reversedVitals.map(v => formatDate(v.created_at));
        const bpSystolic = reversedVitals.map(v => parseFloat(v.bp_systolic) || 0);
        const bpDiastolic = reversedVitals.map(v => parseFloat(v.bp_diastolic) || 0);
        const heartRate = reversedVitals.map(v => parseFloat(v.heart_rate) || 0);
        const temp = reversedVitals.map(v => parseFloat(v.temperature_celsius) || 0);

        vitalsChartInstance = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    { label: 'Systolic BP', data: bpSystolic, borderColor: '#ef4444', backgroundColor: 'transparent', tension: 0.2 },
                    { label: 'Diastolic BP', data: bpDiastolic, borderColor: '#3b82f6', backgroundColor: 'transparent', tension: 0.2 },
                    { label: 'Heart Rate', data: heartRate, borderColor: '#ec4899', backgroundColor: 'transparent', tension: 0.2 },
                    { label: 'Temp', data: temp, borderColor: '#f59e0b', backgroundColor: 'transparent', tension: 0.2 }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 10 } } } },
                scales: {
                    y: { beginAtZero: false, ticks: { font: { size: 10 } } },
                    x: { ticks: { font: { size: 10 } } }
                }
            }
        });
    }
});

// --- ADMINISTRATION FLOW (WITH WARNINGS) ---
const openChecklist = (rx) => { activeRx.value = rx; };

const checkDoseTime = (dose) => {
    const scheduled = new Date(dose.scheduled_time);
    const now = new Date();
    const diffMins = Math.abs((now - scheduled) / 1000 / 60);

    if (diffMins > 30) {
        pendingDoseId.value = dose.id;
        rescheduleFuture.value = true;
        showWarningModal.value = true;
    } else {
        administerDose(dose.id, false);
    }
};

const confirmLateDose = () => {
    administerDose(pendingDoseId.value, rescheduleFuture.value);
    showWarningModal.value = false;
    pendingDoseId.value = null;
};

const administerDose = async (doseId, reschedule) => {
    try {
        await axios.post(route('ipd.medication.administer', doseId), {
            reschedule_future: reschedule
        });
        await loadMar();
        // Update the active modal if open
        if(activeRx.value) {
            setTimeout(() => {
                const updated = prescriptions.value.find(r => r.id === activeRx.value.id);
                if(updated) activeRx.value = updated;
            }, 200);
        }
    } catch(e) { alert("Failed to record dose."); }
};

// --- LAB REPORT LOGIC ---
const openLabReport = async (labOrder) => {
    if (!['Result Ready', 'Verified', 'Completed'].includes(labOrder.status)) return;
    isLoadingReport.value = true;
    try {
        // Fetch full report data including patient demographics and verifier info
        const { data } = await axios.get(route('lab.results.report.data', labOrder.id));
        activeReport.value = data;
    } catch (e) {
        console.error("Report Load Error", e);
        if (e.response?.status === 404) alert("Report data generated yet.");
        else alert("Could not load report details.");
    } finally {
        isLoadingReport.value = false;
    }
};

const printReport = () => {
    window.print();
};

onMounted(loadMar);

// Helper Classes
const getStatusClass = (s) => {
    if (s === 'Given') return 'bg-emerald-50 border-emerald-100 text-emerald-700';
    if (s === 'Missed') return 'bg-rose-50 border-rose-100 text-rose-700';
    return 'bg-white border-slate-100 text-slate-600';
};
const getLabStatusColor = (s) => ({
    'Pending': 'bg-slate-100 text-slate-500',
    'Sample Collected': 'bg-blue-100 text-blue-700',
    'Result Ready': 'bg-purple-100 text-purple-700 cursor-pointer hover:bg-purple-200',
    'Verified': 'bg-emerald-100 text-emerald-700 cursor-pointer hover:bg-emerald-200',
    'Rejected': 'bg-red-100 text-red-700'
}[s] || 'bg-gray-50 text-gray-500');
</script>

<template>
    <Head :title="`${patient.first_name}'s Cockpit`" />
    <AuthenticatedLayout>

        <div v-if="showFlash" class="fixed top-24 right-6 z-50 bg-emerald-600 text-white px-6 py-4 rounded-2xl shadow-2xl flex items-center animate-bounce-in print:hidden">
            <CheckBadgeIcon class="w-6 h-6 mr-3 text-emerald-200"/> <span class="font-bold tracking-wide">{{ flash.success }}</span>
        </div>

        <div class="bg-slate-900 text-white pb-32 pt-10 px-6 lg:px-10 relative overflow-hidden print:hidden">
            <div class="absolute top-0 right-0 w-[600px] h-[600px] bg-blue-600/20 rounded-full blur-3xl -translate-y-1/2 translate-x-1/3 pointer-events-none"></div>
            <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center gap-6 relative z-10">
                <div class="flex items-center gap-5">
                    <Link :href="route('ipd.index')" class="p-3 bg-white/10 rounded-2xl backdrop-blur-md hover:bg-white/20 transition border border-white/10"><ArrowLeftIcon class="w-6 h-6 text-white"/></Link>
                    
                    <div class="relative flex-shrink-0">
                        <img v-if="patient.photo_url" 
                             class="h-16 w-16 rounded-2xl object-cover border-2 border-white/20 shadow-xl" 
                             :src="patient.photo_url" 
                             alt="Patient Photo" />
                        <div v-else 
                             class="h-16 w-16 rounded-2xl bg-white/10 backdrop-blur-md flex items-center justify-center border-2 border-white/10 shadow-xl">
                            <span class="text-2xl font-black text-white uppercase tracking-tighter">
                                {{ patient.first_name?.[0] }}{{ patient.last_name?.[0] }}
                            </span>
                        </div>
                        <div class="absolute -bottom-1 -right-1 w-5 h-5 bg-emerald-500 border-2 border-slate-900 rounded-full shadow-lg"></div>
                    </div>
                    <div>
                        <h1 class="text-3xl font-black leading-none">{{ patient.first_name }} {{ patient.last_name }}</h1>
                        <div class="flex items-center gap-3 text-sm font-medium text-slate-400 mt-2">
                            <span class="font-mono bg-slate-800 px-2 py-0.5 rounded">UHID: {{ patient.uhid }}</span>
                            <span class="text-emerald-400">{{ admission?.bed?.ward }} - Bed {{ admission?.bed?.bed_number }}</span>
                            <span class="text-blue-400 font-bold border-l border-white/20 pl-3 ml-1" v-if="admission?.admitting_doctor">
                                Dr. {{ admission.admitting_doctor.name }}
                            </span>
                        </div>
                    </div>
                </div>
                <div class="flex gap-3">
                    <button v-if="(isDoctor || userRole === 'admin') && admission.status !== 'Discharged'" @click="showDischargeModal = true" class="px-5 py-3 bg-rose-600 hover:bg-rose-500 text-white rounded-xl font-bold shadow-lg flex items-center transition transform active:scale-95 gap-2">
                        <CheckCircleIcon class="h-5 w-5" />
                        Discharge Patient
                    </button>
                    <a :href="route('ipd.discharge-summary', admission.id)" target="_blank" class="px-5 py-3 bg-white/10 hover:bg-white/20 border border-white/20 text-white rounded-xl font-bold shadow-lg flex items-center transition transform active:scale-95 gap-2">
                        <PrinterIcon class="h-5 w-5 text-white/80" />
                        Discharge Summary
                    </a>
                    <button v-if="isDoctor || userRole === 'admin'" @click="showUnifiedModal = true" class="px-6 py-3 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl font-bold shadow-lg flex items-center transition transform active:scale-95">
                        <PlusIcon class="w-5 h-5 mr-2"/> Clinical Order (Lab/Rx)
                    </button>
                </div>
            </div>
        </div>

        <div class="max-w-7xl mx-auto px-6 lg:px-10 -mt-20 pb-20 relative z-20 print:hidden">
            <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">

                <div class="space-y-3 relative">
                    <button v-for="tab in tabs" :key="tab.id" @click="activeTab = tab.id"
                        class="w-full p-4 rounded-2xl flex items-center gap-4 transition-all duration-300 relative overflow-hidden group border"
                        :class="activeTab === tab.id ? 'bg-indigo-600 shadow-xl text-white border-indigo-700 translate-x-2' : 'bg-white text-slate-500 hover:bg-indigo-50 hover:text-indigo-700 border-slate-200'">
                        <div class="p-2 rounded-xl transition-colors relative z-10" :class="activeTab === tab.id ? 'bg-indigo-500/50 text-white' : 'bg-slate-100 group-hover:bg-indigo-100 text-slate-400 group-hover:text-indigo-600'">
                            <component :is="tab.icon" class="w-6 h-6"/>
                        </div>
                        <span class="font-bold text-base relative z-10">{{ tab.label }}</span>
                    </button>
                </div>

                <div class="lg:col-span-3 bg-white rounded-3xl p-8 shadow-sm border border-slate-100 min-h-[600px] relative">

                    <div v-if="activeTab === 'meds'" class="animate-in">
                        <div class="flex justify-between items-center mb-8">
                            <div>
                                <h3 class="text-2xl font-black text-slate-800">Medication Administration</h3>
                                <p class="text-sm text-slate-500 mt-1">Interactive Dosage Checklist (MAR)</p>
                            </div>
                            <button @click="loadMar" class="text-xs flex items-center bg-white border border-slate-200 px-4 py-2 rounded-xl hover:bg-slate-50 font-bold text-slate-600 transition">
                                <ArrowPathIcon class="w-4 h-4 mr-2" :class="{'animate-spin': isLoadingMar}"/> Refresh
                            </button>
                        </div>

                        <div v-if="prescriptions.length === 0" class="text-center py-20 bg-slate-50 rounded-2xl border border-dashed border-slate-200">
                            <ClipboardDocumentListIcon class="w-12 h-12 text-slate-300 mx-auto mb-3"/>
                            <p class="text-slate-500 font-medium">No prescriptions active.</p>
                        </div>

                        <div v-else class="space-y-4">
                            <div v-for="rx in prescriptions" :key="rx.id"
                                 class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm hover:shadow-md transition cursor-pointer group relative overflow-hidden"
                                 @click="isNurse || userRole === 'admin' ? openChecklist(rx) : null">

                                <div class="absolute left-0 top-0 bottom-0 w-1.5" :class="rx.status === 'Active' ? 'bg-emerald-500' : 'bg-amber-400'"></div>
                                <div class="flex justify-between items-start ml-3">
                                    <div>
                                        <h4 class="font-bold text-slate-800 text-lg transition" :class="{'group-hover:text-emerald-600': isNurse}">{{ rx.drug_name }}</h4>
                                        <div class="flex items-center gap-3 mt-1 text-xs font-bold text-slate-500">
                                            <span class="bg-slate-100 px-2 py-0.5 rounded">{{ rx.dose }}</span>
                                            <span class="flex items-center text-blue-600 bg-blue-50 px-2 py-0.5 rounded border border-blue-100">
                                                <UserIcon class="w-3 h-3 mr-1"/> Dr. {{ rx.ordered_by?.name || 'Unknown' }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <span v-if="rx.status === 'Pending'" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-50 text-amber-600 border border-amber-100">
                                            <ClockIcon class="w-3 h-3 mr-1"/> Pharmacy
                                        </span>
                                        <span v-else class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-50 text-emerald-600 border border-emerald-100">
                                            <CheckCircleIcon class="w-3 h-3 mr-1"/> Active
                                        </span>
                                        <div v-if="rx.status === 'Active'" class="mt-3 flex gap-1 justify-end">
                                            <div v-for="(dose, i) in rx.doses" :key="dose.id" class="w-2 h-2 rounded-full"
                                                 :class="{
                                                     'bg-emerald-500': dose.status === 'Given',
                                                     'bg-rose-500': dose.status === 'Missed',
                                                     'bg-slate-200': dose.status === 'Pending'
                                                 }"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-if="activeTab === 'labs'" class="animate-in">
                        <div class="flex justify-between items-center mb-8">
                            <h3 class="text-2xl font-black text-slate-800">Lab Results</h3>
                            <Link v-if="isDoctor || userRole === 'admin'" :href="route('lab.requests.create', patient.id)" class="text-sm font-bold text-indigo-600 bg-indigo-50 px-5 py-2.5 rounded-xl hover:bg-indigo-100 flex items-center">
                                <PlusIcon class="w-4 h-4 mr-2"/> Order New Test
                            </Link>
                        </div>
                        <div v-if="labs && labs.length" class="space-y-4">
                            <div v-for="lab in labs" :key="lab.id"
                                 @click="openLabReport(lab)"
                                 class="flex justify-between items-center p-5 border border-slate-100 rounded-2xl transition group"
                                 :class="['Result Ready', 'Verified', 'Completed'].includes(lab.status) ? 'hover:shadow-md cursor-pointer hover:border-indigo-200' : 'opacity-80'">
                                <div class="flex items-center gap-4">
                                    <div class="w-12 h-12 rounded-full flex items-center justify-center text-slate-500 transition group-hover:scale-110"
                                         :class="['Result Ready', 'Verified', 'Completed'].includes(lab.status) ? 'bg-indigo-100 text-indigo-600' : 'bg-slate-100'">
                                        <BeakerIcon class="w-6 h-6"/>
                                    </div>
                                    <div>
                                        <h4 class="font-bold text-slate-800 text-lg group-hover:text-indigo-700 transition">{{ lab.service?.name }}</h4>
                                        <p class="text-xs text-slate-400 font-medium mt-0.5 flex items-center">Ordered: {{ formatDate(lab.created_at) }}</p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <span class="px-3 py-1 rounded-lg text-xs font-bold uppercase tracking-wider" :class="getLabStatusColor(lab.status)">{{ lab.status }}</span>
                                    <div v-if="['Result Ready', 'Verified', 'Completed'].includes(lab.status)" class="text-[10px] text-indigo-400 font-bold mt-2">View Report &rarr;</div>
                                </div>
                            </div>
                        </div>
                        <div v-else class="text-center py-20 bg-slate-50 rounded-2xl border border-dashed border-slate-200"><BeakerIcon class="w-12 h-12 text-slate-300 mx-auto"/><p class="text-slate-500 mt-2">No lab orders found.</p></div>
                    </div>

                    <div v-if="activeTab === 'vitals'" class="animate-in">
                        <div class="flex justify-between mb-8">
                            <h3 class="text-2xl font-black text-slate-800">Vital Signs</h3>
                            <div class="flex gap-3">
                                <button @click="showVitalsHistory = true" class="text-sm font-bold text-slate-600 bg-white border border-slate-200 px-5 py-2.5 rounded-xl hover:bg-slate-50 flex items-center">
                                    <ClipboardDocumentListIcon class="w-4 h-4 mr-2"/> History
                                </button>
                                <Link :href="route('patients.vitals.create', patient.id)" class="text-sm font-bold text-blue-600 bg-blue-50 px-5 py-2.5 rounded-xl hover:bg-blue-100 flex items-center"><PlusIcon class="w-4 h-4 mr-2"/> Record</Link>
                            </div>
                        </div>
                        <div v-if="vitals && vitals.length" class="grid grid-cols-2 md:grid-cols-4 gap-5">
                            <div class="p-5 bg-rose-50 border-rose-100 rounded-2xl text-center"><div class="text-xs font-black text-rose-400">HEART RATE</div><div class="text-3xl font-black text-rose-600">{{ vitals[0]?.heart_rate }}</div></div>
                            <div class="p-5 bg-indigo-50 border-indigo-100 rounded-2xl text-center"><div class="text-xs font-black text-indigo-400">BP</div><div class="text-3xl font-black text-indigo-600">{{ vitals[0]?.bp_systolic }}/{{ vitals[0]?.bp_diastolic }}</div></div>
                            <div class="p-5 bg-amber-50 border-amber-100 rounded-2xl text-center"><div class="text-xs font-black text-amber-400">TEMP</div><div class="text-3xl font-black text-amber-600">{{ vitals[0]?.temperature_celsius }}°</div></div>
                            <div class="p-5 bg-sky-50 border-sky-100 rounded-2xl text-center"><div class="text-xs font-black text-sky-400">SpO2</div><div class="text-3xl font-black text-sky-600">{{ vitals[0]?.oxygen_saturation }}%</div></div>
                        </div>
                        <div v-else class="text-center py-20 bg-slate-50 rounded-2xl border border-dashed border-slate-200"><HeartIcon class="w-12 h-12 text-slate-300 mx-auto"/><p class="text-slate-500 mt-2">No vitals recorded.</p></div>
                    </div>

                    <div v-if="activeTab === 'notes'" class="animate-in">
                        <div class="flex justify-between mb-8">
                            <h3 class="text-2xl font-black text-slate-800">Nursing Notes</h3>
                            <Link :href="route('ipd.nursing-notes.create', admission.id)" class="text-sm font-bold text-purple-600 bg-purple-50 px-5 py-2.5 rounded-xl"><PlusIcon class="w-4 h-4 mr-2"/> Add Note</Link>
                        </div>
                        <div v-if="notes && notes.length" class="space-y-6">
                            <div v-for="note in notes" :key="note.id" class="p-5 bg-slate-50 rounded-2xl border border-slate-100">
                                <div class="flex justify-between mb-2 text-xs font-bold text-slate-400 uppercase tracking-wider"><span>{{ note.user?.name }}</span><span>{{ formatDate(note.created_at) }}</span></div>
                                <p class="text-slate-700 text-sm leading-relaxed">{{ note.note }}</p>
                            </div>
                        </div>
                        <div v-else class="text-center py-20"><p class="text-slate-400">No notes recorded.</p></div>
                    </div>

                </div>
            </div>
        </div>

        <div v-if="activeReport" class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm z-50 flex items-center justify-center p-4 overflow-y-auto">
            <div class="bg-white w-full max-w-3xl shadow-2xl rounded-sm overflow-hidden animate-in zoom-in-95 my-10 relative print:w-full print:absolute print:top-0 print:left-0">
                <button @click="activeReport = null" class="absolute top-4 right-4 p-2 bg-slate-100 hover:bg-slate-200 rounded-full text-slate-500 print:hidden transition"><XMarkIcon class="w-5 h-5"/></button>

                <div class="p-10 min-h-[800px] flex flex-col font-serif">
                    <div class="border-b-2 border-slate-800 pb-6 mb-6 flex justify-between items-end">
                        <div>
                            <h1 class="text-3xl font-black text-slate-900 uppercase tracking-widest">General Hospital</h1>
                            <p class="text-sm text-slate-600 font-medium mt-1">Department of Pathology & Laboratory Medicine</p>
                            <p class="text-xs text-slate-400">123 Health Ave, Mogadishu, Somalia</p>
                        </div>
                        <div class="text-right">
                            <div class="text-4xl font-black text-slate-200">LAB</div>
                            <div class="text-xs font-bold text-slate-500 uppercase tracking-wide">ID: #{{ activeReport.id }}</div>
                        </div>
                    </div>

                    <div class="bg-slate-50 p-4 rounded border border-slate-200 mb-8 text-sm">
                        <div class="grid grid-cols-2 gap-y-2 gap-x-8">
                            <div class="flex"><span class="w-24 font-bold text-slate-500 uppercase text-[10px] tracking-wider">Patient Name</span> <span class="font-bold text-slate-900">{{ activeReport.order.patient.first_name }} {{ activeReport.order.patient.last_name }}</span></div>
                            <div class="flex"><span class="w-24 font-bold text-slate-500 uppercase text-[10px] tracking-wider">UHID</span> <span class="font-mono text-slate-700">{{ activeReport.order.patient.uhid }}</span></div>
                            <div class="flex"><span class="w-24 font-bold text-slate-500 uppercase text-[10px] tracking-wider">Age/Gender</span> <span class="text-slate-700">{{ activeReport.order.patient.age_display }} / {{ activeReport.order.patient.gender }}</span></div>
                            <div class="flex"><span class="w-24 font-bold text-slate-500 uppercase text-[10px] tracking-wider">Doctor</span> <span class="text-slate-700">Dr. {{ activeReport.order.doctor?.name || 'Self' }}</span></div>
                            <div class="flex"><span class="w-24 font-bold text-slate-500 uppercase text-[10px] tracking-wider">Report Date</span> <span class="text-slate-700">{{ formatDate(activeReport.lab_result?.created_at) }}</span></div>
                        </div>
                    </div>

                    <h2 class="text-center text-xl font-bold text-slate-900 underline decoration-2 decoration-slate-300 underline-offset-4 mb-6">{{ activeReport.service.name }}</h2>

                    <div class="flex-grow">
                        <table class="w-full text-left text-sm">
                            <thead>
                                <tr class="border-b border-slate-400">
                                    <th class="py-2 font-bold text-slate-600 uppercase text-[10px]">Test Name</th>
                                    <th class="py-2 font-bold text-slate-600 uppercase text-[10px]">Result</th>
                                    <th class="py-2 font-bold text-slate-600 uppercase text-[10px]">Unit</th>
                                    <th class="py-2 font-bold text-slate-600 uppercase text-[10px]">Ref. Range</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-if="activeReport.lab_result?.items?.length" v-for="item in activeReport.lab_result.items" :key="item.id">
                                    <td class="py-3 font-medium text-slate-800">{{ item.parameter_name }}</td>
                                    <td class="py-3 font-bold" :class="item.is_abnormal ? 'text-red-600' : 'text-slate-900'">
                                        {{ item.result_value }} <span v-if="item.is_abnormal" class="text-[10px] bg-red-100 text-red-700 px-1 rounded ml-1">H/L</span>
                                    </td>
                                    <td class="py-3 text-slate-500">{{ item.unit || '-' }}</td>
                                    <td class="py-3 text-slate-500 font-mono text-xs">{{ item.reference_range || '-' }}</td>
                                </tr>
                                <tr v-else>
                                    <td colspan="4" class="py-6 text-slate-700 whitespace-pre-wrap leading-relaxed">{{ activeReport.lab_result?.result_note || 'No result data available.' }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <div v-if="activeReport.lab_result?.comments" class="mt-8 bg-slate-50 p-4 border-l-4 border-slate-300 rounded-r">
                            <h4 class="font-bold text-xs text-slate-500 uppercase mb-1">Pathologist Comments</h4>
                            <p class="text-sm text-slate-700 italic">{{ activeReport.lab_result.comments }}</p>
                        </div>
                    </div>

                    <div class="mt-12 pt-8 border-t border-slate-200 grid grid-cols-2 gap-10">
                        <div class="text-center">
                            <div class="h-12 flex items-end justify-center"><span class="font-signature text-2xl text-slate-400">{{ activeReport.lab_result?.technician?.name || 'Tech' }}</span></div>
                            <div class="border-t border-slate-300 w-32 mx-auto mt-1 pt-1"><div class="text-xs font-bold text-slate-900">Technician</div></div>
                        </div>
                        <div class="text-center">
                            <div class="h-12 flex items-end justify-center"><span class="font-signature text-2xl text-slate-600">{{ activeReport.lab_result?.verifier?.name || 'Pending' }}</span></div>
                            <div class="border-t border-slate-300 w-32 mx-auto mt-1 pt-1"><div class="text-xs font-bold text-slate-900">Verified By</div></div>
                        </div>
                    </div>
                    <div class="mt-8 text-center"><p class="text-[10px] text-slate-400">Electronically verified report.</p></div>
                </div>

                <div class="bg-slate-50 p-4 border-t border-slate-200 flex justify-end gap-3 print:hidden">
                    <button @click="activeReport = null" class="px-4 py-2 text-slate-600 font-bold hover:bg-white rounded-lg border border-transparent hover:border-slate-200">Close</button>
                    <button @click="printReport" class="px-6 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-lg shadow-lg flex items-center">
                        <PrinterIcon class="w-5 h-5 mr-2"/> Print Report
                    </button>
                </div>
            </div>
        </div>

        <UnifiedOrderModal
            :show="showUnifiedModal"
            :patient="patient"
            context="IPD"
            :user-role="auth.user.role"
            @close="showUnifiedModal = false"
            @success="loadMar"
        />

        <!-- Pre-Discharge Checklist Modal -->
        <Modal :show="showDischargeModal" @close="showDischargeModal = false">
            <div class="bg-white rounded-3xl w-full max-w-lg shadow-2xl overflow-hidden border border-slate-200">
                <div class="p-6 border-b border-slate-100 bg-slate-50 flex justify-between items-center">
                    <div>
                        <h2 class="text-xl font-black text-slate-800">Pre-Discharge Checklist</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Safety & Finance Clearance</p>
                    </div>
                    <button @click="showDischargeModal = false" class="w-8 h-8 flex items-center justify-center rounded-full bg-white hover:bg-slate-100 text-slate-400 transition">&times;</button>
                </div>
                <div class="p-6 bg-white space-y-4">
                    
                    <!-- Checklist Item 1: Bills -->
                    <div class="flex items-center justify-between p-4 rounded-2xl border" :class="(checklist?.unpaid_bills || 0) > 0 ? 'bg-amber-50 border-amber-200' : 'bg-emerald-50 border-emerald-200'">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-full" :class="(checklist?.unpaid_bills || 0) > 0 ? 'bg-amber-100 text-amber-600' : 'bg-emerald-100 text-emerald-600'">
                                <CheckBadgeIcon class="w-5 h-5"/>
                            </div>
                            <div>
                                <h4 class="font-bold text-slate-800 text-sm">Financial Settlement</h4>
                                <p class="text-xs text-slate-500">{{ (checklist?.unpaid_bills || 0) > 0 ? `${checklist.unpaid_bills} unpaid invoices pending` : 'All bills settled' }}</p>
                            </div>
                        </div>
                        <span v-if="(checklist?.unpaid_bills || 0) === 0" class="text-emerald-600"><CheckCircleIcon class="w-6 h-6" /></span>
                        <span v-else class="text-amber-600"><ExclamationTriangleIcon class="w-6 h-6" /></span>
                    </div>

                    <!-- Checklist Item 2: Orders -->
                    <div class="flex items-center justify-between p-4 rounded-2xl border" :class="(checklist?.pending_orders || 0) > 0 ? 'bg-amber-50 border-amber-200' : 'bg-emerald-50 border-emerald-200'">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-full" :class="(checklist?.pending_orders || 0) > 0 ? 'bg-amber-100 text-amber-600' : 'bg-emerald-100 text-emerald-600'">
                                <BeakerIcon class="w-5 h-5"/>
                            </div>
                            <div>
                                <h4 class="font-bold text-slate-800 text-sm">Clinical Clearance</h4>
                                <p class="text-xs text-slate-500">{{ (checklist?.pending_orders || 0) > 0 ? `${checklist.pending_orders} active orders remaining` : 'No active orders' }}</p>
                            </div>
                        </div>
                        <span v-if="(checklist?.pending_orders || 0) === 0" class="text-emerald-600"><CheckCircleIcon class="w-6 h-6" /></span>
                        <span v-else class="text-amber-600"><ExclamationTriangleIcon class="w-6 h-6" /></span>
                    </div>

                    <div v-if="usePage().props.errors.discharge" class="p-3 bg-rose-50 border border-rose-200 rounded-xl text-rose-700 text-sm font-bold">
                        {{ usePage().props.errors.discharge }}
                    </div>

                </div>
                <div class="p-6 bg-slate-50 border-t border-slate-100 flex justify-end gap-3">
                    <button @click="showDischargeModal = false" class="px-4 py-2 text-slate-500 font-bold hover:bg-slate-100 rounded-lg">Cancel</button>
                    <Link :href="route('ipd.admissions.discharge', admission.id)" method="patch" as="button" 
                        :disabled="(checklist?.unpaid_bills || 0) > 0 || (checklist?.pending_orders || 0) > 0" 
                        class="px-6 py-2 rounded-xl font-bold flex items-center shadow-lg transition transform active:scale-95 bg-rose-600 hover:bg-rose-700 text-white disabled:opacity-50 disabled:cursor-not-allowed">
                        Confirm Discharge
                    </Link>
                </div>
            </div>
        </Modal>

        <div v-if="activeRx" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 print:hidden">
            <div class="bg-white rounded-3xl w-full max-w-lg shadow-2xl overflow-hidden animate-in zoom-in-95 border border-slate-200">
                <div class="p-6 border-b border-slate-100 bg-slate-50 flex justify-between items-center">
                    <div>
                        <h2 class="text-xl font-black text-slate-800">{{ activeRx.drug_name }}</h2>
                        <div class="flex items-center gap-2 mt-1">
                            <span class="text-xs font-bold text-white bg-slate-400 px-2 py-0.5 rounded">{{ activeRx.dose }}</span>
                            <span class="text-xs font-bold text-blue-600 bg-blue-50 px-2 py-0.5 rounded border border-blue-100 flex items-center">
                                <UserIcon class="w-3 h-3 mr-1"/> {{ activeRx.ordered_by?.name || 'Dr. Unassigned' }}
                            </span>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button v-if="auth.user.id === activeRx.ordered_by_user_id" @click="deletePrescription(activeRx.id)" class="p-2 rounded-full bg-rose-50 text-rose-500 hover:bg-rose-100 transition"><TrashIcon class="w-5 h-5"/></button>
                        <button @click="activeRx = null" class="w-8 h-8 flex items-center justify-center rounded-full bg-white hover:bg-slate-100 text-slate-400 transition">&times;</button>
                    </div>
                </div>
                <div class="p-6 max-h-[60vh] overflow-y-auto bg-white space-y-3">
                    <div v-if="activeRx.status === 'Pending'" class="text-center py-12 text-slate-400 font-bold">Waiting for Pharmacy Dispense...</div>
                    <div v-else v-for="(dose, index) in activeRx.doses" :key="dose.id"
                         class="flex justify-between items-center p-4 rounded-xl border transition" :class="getStatusClass(dose.status)">
                        <div class="flex items-center gap-4">
                            <div class="w-8 h-8 rounded-full bg-white shadow-sm flex items-center justify-center text-xs font-black text-slate-400 border border-slate-100">#{{ index+1 }}</div>
                            <div>
                                <div class="font-bold text-slate-800 text-sm">{{ formatTime(dose.scheduled_time) }}</div>
                                <div class="text-[10px] font-bold uppercase opacity-50">{{ formatDate(dose.scheduled_time) }}</div>
                                <div v-if="dose.status === 'Given'" class="text-[10px] text-emerald-600 font-bold mt-0.5">Given: {{ formatTime(dose.given_at) }}</div>
                            </div>
                        </div>
                        <div v-if="dose.status === 'Pending'"><button @click.stop="checkDoseTime(dose)" class="bg-emerald-600 text-white px-4 py-2 rounded-lg text-xs font-bold shadow-lg hover:bg-emerald-700 transition transform active:scale-95">Give Now</button></div>
                        <div v-else-if="dose.status === 'Missed'" class="flex items-center text-rose-600 text-xs font-black uppercase tracking-widest"><ExclamationTriangleIcon class="w-5 h-5 mr-1"/> Missed</div>
                        <div v-else class="flex items-center text-emerald-700 text-xs font-black uppercase tracking-widest"><CheckBadgeIcon class="w-5 h-5 mr-1"/> Given</div>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="showWarningModal" class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm z-[60] flex items-center justify-center p-4 print:hidden">
            <div class="bg-white rounded-2xl w-full max-w-md shadow-2xl p-6 animate-in">
                <div class="flex items-start gap-4 mb-4"><div class="bg-amber-100 p-3 rounded-full text-amber-600"><ExclamationTriangleIcon class="w-8 h-8"/></div><div><h3 class="text-lg font-black text-slate-800">Off-Schedule Dose</h3><p class="text-sm text-slate-500 mt-1">Dose is significantly early or late.</p></div></div>
                <div class="bg-slate-50 p-4 rounded-xl mb-6"><label class="flex items-start gap-3 cursor-pointer"><input type="checkbox" v-model="rescheduleFuture" class="mt-1 rounded text-blue-600 focus:ring-blue-500 border-gray-300"><div class="text-sm"><span class="font-bold text-slate-700">Auto-Update Future Schedule?</span><p class="text-xs text-slate-500 mt-0.5">Shift future doses to match this new time.</p></div></label></div>
                <div class="flex justify-end gap-3"><button @click="showWarningModal = false" class="px-4 py-2 text-slate-500 font-bold hover:bg-slate-100 rounded-lg">Cancel</button><button @click="confirmLateDose" class="px-4 py-2 bg-amber-500 hover:bg-amber-600 text-white font-bold rounded-lg shadow-lg">Yes, Record Dose</button></div>
            </div>
        </div>

        <div v-if="showVitalsHistory" class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm z-50 flex items-center justify-center p-4 print:hidden">
            <div class="bg-white w-full max-w-4xl h-[80vh] shadow-2xl rounded-2xl flex flex-col overflow-hidden animate-in zoom-in-95">
                <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-slate-50">
                    <div class="flex items-center gap-4">
                        <h2 class="text-xl font-black text-slate-800 flex items-center"><HeartIcon class="w-6 h-6 mr-2 text-rose-500"/> Vitals History</h2>
                        
                        <!-- Toggle Buttons -->
                        <div class="flex bg-slate-200 p-1 rounded-lg text-xs font-bold">
                            <button @click="viewMode = 'graph'" :class="viewMode === 'graph' ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-500'" class="px-3 py-1.5 rounded-md transition duration-200">Graph</button>
                            <button @click="viewMode = 'table'" :class="viewMode === 'table' ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-500'" class="px-3 py-1.5 rounded-md transition duration-200">Table</button>
                        </div>
                    </div>
                    <button @click="showVitalsHistory = false" class="p-2 bg-white rounded-full text-slate-400 hover:text-slate-600 border border-slate-200"><XMarkIcon class="w-5 h-5"/></button>
                </div>
                <div class="flex-1 overflow-y-auto p-6 bg-white flex flex-col">
                    
                    <!-- Graph View -->
                    <div v-show="viewMode === 'graph'" class="flex-1 min-h-0 h-full w-full relative">
                        <canvas ref="vitalsChartCanvas" class="w-full h-full"></canvas>
                    </div>

                    <!-- Table View -->
                    <div v-if="viewMode === 'table'" class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider font-bold">
                                <tr>
                                    <th class="py-3 px-4 rounded-tl-lg">Date & Time</th>
                                    <th class="py-3 px-4">BP</th>
                                    <th class="py-3 px-4">HR</th>
                                    <th class="py-3 px-4">Temp</th>
                                    <th class="py-3 px-4">SpO2</th>
                                    <th class="py-3 px-4 rounded-tr-lg">Recorded By</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="v in vitals" :key="v.id" class="hover:bg-slate-50 font-mono text-sm">
                                    <td class="py-3 px-4 text-slate-600">{{ formatDate(v.created_at) }} {{ formatTime(v.created_at) }}</td>
                                    <td class="py-3 px-4 font-bold" :class="parseInt(v.bp_systolic) > 140 || parseInt(v.bp_systolic) < 90 ? 'text-red-600' : 'text-slate-800'">{{ v.bp_systolic }}/{{ v.bp_diastolic }}</td>
                                    <td class="py-3 px-4 font-bold" :class="parseInt(v.heart_rate) > 100 || parseInt(v.heart_rate) < 60 ? 'text-red-600' : 'text-rose-600'">{{ v.heart_rate }}</td>
                                    <td class="py-3 px-4 font-bold" :class="parseFloat(v.temperature_celsius) > 37.5 ? 'text-red-600' : 'text-amber-600'">{{ v.temperature_celsius }}°</td>
                                    <td class="py-3 px-4 font-bold" :class="parseInt(v.oxygen_saturation) < 95 ? 'text-red-600' : 'text-sky-600'">{{ v.oxygen_saturation }}%</td>
                                    <td class="py-3 px-4 text-xs font-sans text-slate-400">{{ v.user?.name || 'Nurse' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-if="!vitals || vitals.length === 0" class="text-center py-10 text-slate-400 italic">No historical data available.</div>
                </div>
            </div>
        </div>

    </AuthenticatedLayout>
</template>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Dancing+Script:wght@700&display=swap');
.animate-in { animation-duration: 300ms; animation-timing-function: cubic-bezier(0.16, 1, 0.3, 1); }
.font-signature { font-family: 'Dancing Script', cursive; }
</style>
