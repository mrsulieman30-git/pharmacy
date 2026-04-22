<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import InputError from '@/Components/InputError.vue';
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
    ExclamationCircleIcon, HeartIcon, ArchiveBoxIcon,
    PlusIcon, TrashIcon
} from '@heroicons/vue/24/outline';

const props = defineProps({
    stats: { type: Object, default: () => ({}) },
    worklist: { type: Array, default: () => [] },
    collectedLabOrders: { type: Array, default: () => [] },
    resultsReadyOrders: { type: Array, default: () => [] },
    historyPatients: { type: Object, default: () => ({ data: [] }) },
    cbcSettings: { type: Object, default: () => ({ analyzer_type: '5-part', enabled_params: [] }) },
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
const showStoolModal = ref(false);
const showUrineModal = ref(false);
const showCbcModal = ref(false);

// Data
const selectedCollectionIds = ref([]);
const selectedPatientGroup = ref(null);
const currentEntryItem = ref(null);
const currentOrder = ref(null); // Added for urine/stool modals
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
const stoolForm = useForm({
    macroscopic: { color: 'Brown (normal)', consistency: 'Formed', odor: 'Normal', ph: 'Alkaline', mucus: 'Nil', blood_visible: 'Nil', parasites_visible: 'Nil' },
    cells: { rbcs: '0–2 /HPF (Normal)', pus_cells: '0–2 /HPF (Normal)' }, 
    parasites: [{ type: '', organism: '' }], 
    no_parasites: false,
    other_findings: [], 
    notes: ''
});

const urineForm = useForm({
    macroscopic: { color: 'Yellow', appearance: 'Clear', odor: 'Aromatic', specific_gravity: '1.015' },
    chemical: { ph: '6.0', protein: 'Nil', glucose: 'Nil', ketones: 'Nil', bilirubin: 'Nil', urobilinogen: 'Normal', blood: 'Nil', nitrite: 'Negative', leukocyte: 'Negative' },
    microscopic: { 
        rbcs: '0–2 /HPF (Normal)', 
        pus_cells: '0–4 /HPF (Normal)', 
        epithelial: 'Nil', 
        crystals: { type: 'Nil', density: '+' },
        casts: { type: 'Nil', density: '+' },
        parasites: { type: 'Nil', organism: '' }, 
        findings: {
            bacteria: { selected: false, density: '+' },
            yeasts: { selected: false, density: '+' },
            mucus_threads: { selected: false, density: '+' }
        },
        others: '' 
    },
    notes: ''
});
const cbcForm = useForm({
    wbc: '', rbc: '', hb: '', hct: '', mcv: '', mch: '', mchc: '', platelets: '',
    rdw_cv: '', rdw_sd: '', mpv: '', pct: '',
    neut_pct: '', lymph_pct: '', mono_pct: '', eos_pct: '', baso_pct: '',
    neut_num: '', lymph_num: '', mono_num: '', eos_num: '', baso_num: '',
    nrbcs: '', retics: '', blasts: '',
    mid_pct: '', 
    notes: ''
});

const cbcTemplates = [
    { name: 'Normal Adult', rbc: 'Normocytic, normochromic', wbc: 'Normal total and differential counts', plt: 'Adequate on smear' },
    { name: 'Microcytic Anemia', rbc: 'Microcytic, hypochromic; suspected Iron Deficiency', wbc: 'Normal', plt: 'Normal' },
    { name: 'Macrocytic Anemia', rbc: 'Macrocytic; suspected B12/Folate Deficiency', wbc: 'Normal', plt: 'Normal' },
    { name: 'Infection (Leukocytosis)', rbc: 'Normal', wbc: 'Leukocytosis with neutrophilic shift', plt: 'Reactive thrombocytosis possible' },
];

const applyCbcTemplate = (t) => {
    cbcForm.notes = `RBCs: ${t.rbc}\nWBCs: ${t.wbc}\nPlatelets: ${t.plt}`;
};

// --- CBC Calculation Logic ---
const calculateCbcIndices = () => {
    const hb = parseFloat(cbcForm.hb);
    const rbc = parseFloat(cbcForm.rbc);
    const hct = parseFloat(cbcForm.hct);

    if (rbc > 0 && hct > 0) {
        cbcForm.mcv = ((hct / rbc) * 10).toFixed(1);
    }
    if (rbc > 0 && hb > 0) {
        cbcForm.mch = ((hb / rbc) * 10).toFixed(1);
    }
    if (hct > 0 && hb > 0) {
        cbcForm.mchc = ((hb / hct) * 100).toFixed(1);
    }
};

const handle3PartMid = () => {
    if (props.cbcSettings.analyzer_type !== '3-part') return;
    const mid = parseFloat(cbcForm.mid_pct);
    if (isNaN(mid)) return;

    // Baso is always 0 as per user request
    cbcForm.baso_pct = '0';
    
    // Divide Mid between Mono and Eos
    // Logic: Monocytes usually 2-10%, Eos 1-6%. 
    // We try to keep them balanced and within range.
    if (mid <= 10) {
        cbcForm.mono_pct = (mid * 0.7).toFixed(1);
        cbcForm.eos_pct = (mid * 0.3).toFixed(1);
    } else {
        cbcForm.mono_pct = (mid * 0.6).toFixed(1);
        cbcForm.eos_pct = (mid * 0.4).toFixed(1);
    }
};

const calculateAbsolutes = () => {
    const wbc = parseFloat(cbcForm.wbc);
    if (isNaN(wbc) || wbc <= 0) return;

    ['neut', 'lymph', 'mono', 'eos', 'baso'].forEach(cell => {
        const pct = parseFloat(cbcForm[cell + '_pct']);
        if (!isNaN(pct)) {
            cbcForm[cell + '_num'] = ((pct / 100) * wbc).toFixed(2);
        }
    });
};

const rejectForm = useForm({ reason: '' });
const normalize = (t) => (t||'').toString().toLowerCase();

const openCbcModal = (item, order) => {
    currentOrder.value = order;
    currentEntryItem.value = { ...item, order: order };
    cbcForm.reset();
    
    const results = item.lab_results || item.labResults || [];
    results.forEach(r => {
        const name = r.test?.name;
        const val = r.result_value || '';
        if (!val) return;

        if (name === 'WBC') cbcForm.wbc = val;
        else if (name === 'RBC') cbcForm.rbc = val;
        else if (name === 'Hb') cbcForm.hb = val;
        else if (name === 'Hct') cbcForm.hct = val;
        else if (name === 'MCV') cbcForm.mcv = val;
        else if (name === 'MCH') cbcForm.mch = val;
        else if (name === 'MCHC') cbcForm.mchc = val;
        else if (name === 'Platelets') cbcForm.platelets = val;
        else if (name === 'RDW-CV') cbcForm.rdw_cv = val;
        else if (name === 'RDW-SD') cbcForm.rdw_sd = val;
        else if (name === 'MPV') cbcForm.mpv = val;
        else if (name === 'PCT') cbcForm.pct = val;
        else if (name === 'Neutrophils %') cbcForm.neut_pct = val;
        else if (name === 'Lymphocytes %') cbcForm.lymph_pct = val;
        else if (name === 'Monocytes %') cbcForm.mono_pct = val;
        else if (name === 'Eosinophils %') cbcForm.eos_pct = val;
        else if (name === 'Basophils %') cbcForm.baso_pct = val;
        else if (name === 'Neutrophils #') cbcForm.neut_num = val;
        else if (name === 'Lymphocytes #') cbcForm.lymph_num = val;
        else if (name === 'Monocytes #') cbcForm.mono_num = val;
        else if (name === 'Eosinophils #') cbcForm.eos_num = val;
        else if (name === 'Basophils #') cbcForm.baso_num = val;
        else if (name === 'NRBCs') cbcForm.nrbcs = val;
        else if (name === 'Reticulocytes') cbcForm.retics = val;
        else if (name === 'Blasts') cbcForm.blasts = val;
    });

    const res = getLabResult(item);
    cbcForm.notes = res?.notes ? res.notes.replace(/\[.*?REJECTED.*?\]/g, '').trim() : '';
    showCbcModal.value = true;
};

const submitCbcResult = () => {
    const payload = { results: {}, notes: cbcForm.notes };
    const panel = currentEntryItem.value.service.lab_test;
    const findId = (name) => panel?.tests?.find(c => c.name === name)?.id;

    // Standard Mapping
    const map = {
        'WBC': cbcForm.wbc, 'RBC': cbcForm.rbc, 'Hb': cbcForm.hb, 'Hct': cbcForm.hct, 
        'MCV': cbcForm.mcv, 'MCH': cbcForm.mch, 'MCHC': cbcForm.mchc, 'Platelets': cbcForm.platelets,
        'RDW-CV': cbcForm.rdw_cv, 'RDW-SD': cbcForm.rdw_sd, 'MPV': cbcForm.mpv, 'PCT': cbcForm.pct,
        'Neutrophils %': cbcForm.neut_pct, 'Lymphocytes %': cbcForm.lymph_pct, 
        'Monocytes %': cbcForm.mono_pct, 'Eosinophils %': cbcForm.eos_pct, 'Basophils %': cbcForm.baso_pct,
        'Neutrophils #': cbcForm.neut_num, 'Lymphocytes #': cbcForm.lymph_num, 
        'Monocytes #': cbcForm.mono_num, 'Eosinophils #': cbcForm.eos_num, 'Basophils #': cbcForm.baso_num,
        'NRBCs': cbcForm.nrbcs, 'Reticulocytes': cbcForm.retics, 'Blasts': cbcForm.blasts
    };

    Object.entries(map).forEach(([k, v]) => {
        if (v !== '' && v !== null) {
            const id = findId(k);
            if (id) payload.results[id] = v;
        }
    });

    cbcForm.transform(() => payload).post(route('lab.storeResult', currentEntryItem.value.id), {
        preserveScroll: true,
        onSuccess: () => { showCbcModal.value = false; }
    });
};

const trophozoiteOrganisms = [
    'Entamoeba histolytica', 'Entamoeba coli', 'Giardia lamblia', 'Endolimax nana', 
    'Iodamoeba butschlii', 'Blastocystis hominis', 'Chilomastix mesnili', 'Balantidium coli', 
    'Dientamoeba fragilis'
];

const helminthOrganisms = [
    'Ascaris lumbricoides', 'Trichuris trichiura', 'Hookworm', 'Enterobius vermicularis', 
    'Strongyloides stercoralis', 'Taenia saginata', 'Taenia solium', 'Hymenolepis nana', 
    'Hymenolepis diminuta', 'Diphyllobothrium latum', 'Fasciola hepatica', 'Schistosoma mansoni', 
    'Schistosoma haematobium', 'Schistosoma japonicum', 'Clonorchis sinensis', 'Paragonimus westermani'
];

const otherFindingsTypes = ['Yeast Cells', 'Fat Globules', 'Undigested Food', 'Starch Granules'];
const yeastOptions = ['Nil', '+', '++', '+++', '++++'];
const presenceOptions = ['Nil', 'Present'];

const cellRangeOptions = [
    '0–2 /HPF (Normal)',
    '3–5 /HPF (Few)',
    '6–10 /HPF (Mild)',
    '11–20 /HPF (Moderate)',
    '20–25 /HPF (Many)',
    '>25 /HPF (Numerous)'
];

const urineRbcOptions = [
    '0–2 /HPF (Normal)',
    '3–5 /HPF (Few)',
    '6–10 /HPF (Moderate)',
    '11–20 /HPF (Many)',
    '>20 /HPF (Numerous)'
];

const urinePusOptions = [
    '0–4 /HPF (Normal)',
    '5–10 /HPF (Few)',
    '11–20 /HPF (Moderate)',
    '21–30 /HPF (Many)',
    '>30 /HPF (Numerous)'
];

const calculateAge = (dob) => {
    if (!dob) return 0;
    return new Date().getFullYear() - new Date(dob).getFullYear();
};

const formatTimeAgo = (dateString) => {
    if (!dateString) return '';
    const date = new Date(dateString);
    const now = new Date();
    const seconds = Math.floor((now - date) / 1000);

    if (seconds < 60) return 'just now';
    const minutes = Math.floor(seconds / 60);
    if (minutes < 60) return `${minutes}m ago`;
    const hours = Math.floor(minutes / 60);
    if (hours < 24) return `${hours}h ago`;
    const days = Math.floor(hours / 24);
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

const mapCellCount = (val) => {
    return val || '0–2 /HPF (Normal)';
};

const addParasite = () => stoolForm.parasites.push({ type: 'Ova', organism: '' });

const openStoolModal = (item, order) => {
    currentOrder.value = order;
    currentEntryItem.value = { ...item, order: order };
    stoolForm.reset();
    
    const results = item.lab_results || item.labResults || [];
    results.forEach(r => {
        const name = r.test?.name;
        const val = r.result_value || '';
        if (name === 'Color') stoolForm.macroscopic.color = val;
        else if (name === 'Consistency') stoolForm.macroscopic.consistency = val;
        else if (name === 'Odor') stoolForm.macroscopic.odor = val;
        else if (name === 'pH') stoolForm.macroscopic.ph = val;
        else if (name === 'Mucus') stoolForm.macroscopic.mucus = val;
        else if (name === 'Blood (visible)') stoolForm.macroscopic.blood_visible = val;
        else if (name === 'Parasites (visible)') stoolForm.macroscopic.parasites_visible = val;
        else if (name === 'RBCs') stoolForm.cells.rbcs = val;
        else if (name === 'Pus Cells (WBCs)') stoolForm.cells.pus_cells = val;
        else if (name === 'Parasites & Helminths') {
            if (val === 'No Parasites Seen') {
                stoolForm.parasites = [{ type: '', organism: '' }];
            } else if (val !== 'Nil' && val !== '') {
                stoolForm.parasites = val.split('; ').map(p => {
                    const parts = p.split(': ');
                    return { type: parts[0], organism: parts[1] || '' };
                });
            }
        }
        else if (name === 'Other Findings') {
            if (val !== 'Nil' && val !== '') {
                stoolForm.other_findings = val.split('; ').map(f => {
                    const match = f.match(/^(.*?)\s\((.*?)\)$/);
                    return match ? { type: match[1], value: match[2] } : { type: f, value: 'Present' };
                });
            }
        }
    });
    const res = getLabResult(item);
    stoolForm.notes = res?.notes ? res.notes.replace(/\[.*?REJECTED.*?\]/g, '').trim() : '';
    showStoolModal.value = true;
};

const openUrineModal = (item, order) => {
    currentOrder.value = order;
    currentEntryItem.value = { ...item, order: order };
    urineForm.reset();
    
    const results = item.lab_results || item.labResults || [];
    results.forEach(r => {
        const name = r.test?.name;
        const val = r.result_value || '';
        if (!val) return;

        if (name === 'Color') urineForm.macroscopic.color = val;
        else if (name === 'Appearance') urineForm.macroscopic.appearance = val;
        else if (name === 'Odor') urineForm.macroscopic.odor = val;
        else if (name === 'Specific Gravity') urineForm.macroscopic.specific_gravity = val;
        else if (name === 'pH') urineForm.chemical.ph = val;
        else if (name === 'Protein') urineForm.chemical.protein = val;
        else if (name === 'Glucose') urineForm.chemical.glucose = val;
        else if (name === 'Ketones') urineForm.chemical.ketones = val;
        else if (name === 'Bilirubin') urineForm.chemical.bilirubin = val;
        else if (name === 'Urobilinogen') urineForm.chemical.urobilinogen = val;
        else if (name === 'Blood / Hb') urineForm.chemical.blood = val;
        else if (name === 'Nitrite') urineForm.chemical.nitrite = val;
        else if (name === 'Leukocyte Esterase') urineForm.chemical.leukocyte = val;
        else if (name === 'RBCs') urineForm.microscopic.rbcs = val;
        else if (name === 'Pus Cells (WBCs)') urineForm.microscopic.pus_cells = val;
        else if (name === 'Epithelial Cells') urineForm.microscopic.epithelial = val;
        else if (name === 'Crystals') {
            const match = val.match(/^(.*?)\s\((.*?)\)$/);
            if (match) { urineForm.microscopic.crystals.type = match[1]; urineForm.microscopic.crystals.density = match[2]; }
            else { urineForm.microscopic.crystals.type = val; }
        }
        else if (name === 'Casts') {
            const match = val.match(/^(.*?)\s\((.*?)\)$/);
            if (match) { urineForm.microscopic.casts.type = match[1]; urineForm.microscopic.casts.density = match[2]; }
            else { urineForm.microscopic.casts.type = val; }
        }
        else if (name === 'Parasites') {
            if (val === 'Seen (Ova)') urineForm.microscopic.parasites.type = 'Seen (Ova)';
            else if (val.startsWith('Seen (Ova): ')) {
                urineForm.microscopic.parasites.type = 'Seen (Ova)';
                urineForm.microscopic.parasites.organism = val.replace('Seen (Ova): ', '');
            } else if (val.startsWith('Seen (Other): ')) {
                urineForm.microscopic.parasites.type = 'Seen (Other)';
                urineForm.microscopic.parasites.organism = val.replace('Seen (Other): ', '');
            } else { urineForm.microscopic.parasites.type = val; }
        }
        else if (name === 'Others (Microscopic)') {
            const findings = val.split('; ');
            findings.forEach(f => {
                const match = f.match(/^(.*?)\s\((.*?)\)$/);
                const type = match ? match[1] : f;
                const density = match ? match[2] : '+';
                if (type === 'Bacteria') { urineForm.microscopic.findings.bacteria.selected = true; urineForm.microscopic.findings.bacteria.density = density; }
                else if (type === 'Yeast Cells') { urineForm.microscopic.findings.yeasts.selected = true; urineForm.microscopic.findings.yeasts.density = density; }
                else if (type === 'Mucus Threads') { urineForm.microscopic.findings.mucus_threads.selected = true; urineForm.microscopic.findings.mucus_threads.density = density; }
                else { urineForm.microscopic.others = val; }
            });
        }
    });
    const res = getLabResult(item);
    urineForm.notes = res?.notes ? res.notes.replace(/\[.*?REJECTED.*?\]/g, '').trim() : '';
    showUrineModal.value = true;
};

const submitUrineResult = () => {
    const payload = { results: {}, notes: urineForm.notes };
    const panel = currentEntryItem.value.service.lab_test;
    const findId = (name) => panel?.tests?.find(c => c.name === name)?.id;

    // Physical
    const m = urineForm.macroscopic;
    const physMap = { 'Color': m.color, 'Appearance': m.appearance, 'Odor': m.odor, 'Specific Gravity': m.specific_gravity };
    Object.entries(physMap).forEach(([k, v]) => { const id = findId(k); if(id) payload.results[id] = v; });

    // Chemical
    const ch = urineForm.chemical;
    const chemMap = { 'pH': ch.ph, 'Protein': ch.protein, 'Glucose': ch.glucose, 'Ketones': ch.ketones, 'Bilirubin': ch.bilirubin, 'Urobilinogen': ch.urobilinogen, 'Blood / Hb': ch.blood, 'Nitrite': ch.nitrite, 'Leukocyte Esterase': ch.leukocyte };
    Object.entries(chemMap).forEach(([k, v]) => { const id = findId(k); if(id) payload.results[id] = v; });

    // Microscopic
    const mic = urineForm.microscopic;
    const micBasic = { 'RBCs': mic.rbcs, 'Pus Cells (WBCs)': mic.pus_cells, 'Epithelial Cells': mic.epithelial };
    Object.entries(micBasic).forEach(([k, v]) => { const id = findId(k); if(id) payload.results[id] = v; });

    // Crystals & Casts
    if (mic.crystals.type !== 'Nil') {
        const id = findId('Crystals');
        if(id) payload.results[id] = `${mic.crystals.type} (${mic.crystals.density})`;
    } else { const id = findId('Crystals'); if(id) payload.results[id] = 'Nil'; }

    if (mic.casts.type !== 'Nil') {
        const id = findId('Casts');
        if(id) payload.results[id] = `${mic.casts.type} (${mic.casts.density})`;
    } else { const id = findId('Casts'); if(id) payload.results[id] = 'Nil'; }

    // Parasites
    const pId = findId('Parasites');
    if (pId) {
        if (mic.parasites.type === 'Nil') payload.results[pId] = 'Nil';
        else payload.results[pId] = `${mic.parasites.type}${mic.parasites.organism ? ': ' + mic.parasites.organism : ''}`;
    }

    // Additional Findings
    const extra = [];
    if (mic.findings.bacteria.selected) extra.push(`Bacteria (${mic.findings.bacteria.density})`);
    if (mic.findings.yeasts.selected) extra.push(`Yeast Cells (${mic.findings.yeasts.density})`);
    if (mic.findings.mucus_threads.selected) extra.push(`Mucus Threads (${mic.findings.mucus_threads.density})`);
    
    if (mic.others) extra.push(mic.others);

    const otherId = findId('Others (Microscopic)');
    if (otherId) payload.results[otherId] = extra.length > 0 ? extra.join('; ') : 'Nil';

    urineForm.transform(() => payload).post(route('lab.storeResult', currentEntryItem.value.id), {
        preserveScroll: true,
        onSuccess: () => { showUrineModal.value = false; }
    });
};

const removeParasite = (index) => stoolForm.parasites.splice(index, 1);

const addOtherFinding = () => stoolForm.other_findings.push({ type: 'Yeast Cells', value: 'Nil' });
const removeOtherFinding = (index) => stoolForm.other_findings.splice(index, 1);

const isPastDate = (dateString) => {
    const today = new Date().setHours(0,0,0,0);
    const orderDate = new Date(dateString).setHours(0,0,0,0);
    return orderDate < today;
};

// Safe Accessors
const getLabResult = (item) => item.lab_result || item.labResults;

const getRejectionMessage = (item) => {
    const res = getLabResult(item);
    if (!res || !res.notes) return null;
    if (res.notes.includes('[DOCTOR REJECTED')) {
        const match = res.notes.match(/REJECTED BY (DR\..*?):/);
        return match ? { key: 'Doctor Rejected', doctor: match[1] } : { key: 'Doctor Rejected' };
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

// --- BARCODE PRINTING ---

/**
 * Generate a barcode label HTML for a single tube.
 */
const generateBarcodeLabel = (patient, orderId, tubeIndex, tubeType, tests, collectionTime) => {
    const patientName = patient ? `${patient.first_name} ${patient.last_name}` : 'Unknown';
    const uhid = patient?.uhid || 'N/A';
    const dateStr = collectionTime.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
    const timeStr = collectionTime.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    const barcodeValue = `LAB-${String(patient?.id || 0).padStart(5, '0')}-${orderId}-${tubeIndex}-${collectionTime.toISOString().slice(2, 10).replace(/-/g, '')}`;
    const testList = tests.join(', ');

    return `
        <div class="label">
            <svg class="barcode" id="bc-${orderId}-${tubeIndex}"></svg>
            <div class="barcode-text">${barcodeValue}</div>
            <div class="patient-name">${patientName}</div>
            <div class="patient-id">UHID: ${uhid}</div>
            <div class="date-time">${dateStr}  ${timeStr}</div>
            <div class="tube-type">${tubeType}</div>
            <div class="tests">${testList}</div>
        </div>
    `;
};

const openBarcodePrintWindow = (labelsHtml, barcodeData) => {
    const printWindow = window.open('', '_blank', 'width=420,height=600');
    printWindow.document.write(`<!DOCTYPE html>
    <html>
    <head>
        <title>Lab Barcode Labels</title>
        <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.0/dist/JsBarcode.all.min.js"><\/script>
        <style>
            @media print {
                @page { margin: 2mm; size: 50mm 25mm; }
                body { margin: 0; }
                .no-print { display: none !important; }
                .label { page-break-after: always; }
                .label:last-child { page-break-after: auto; }
            }
            body { font-family: 'Arial', sans-serif; margin: 0; padding: 8px; background: #fff; }
            .label {
                width: 46mm; min-height: 23mm; border: 1px dashed #ccc; padding: 2mm; margin-bottom: 3mm;
                display: flex; flex-direction: column; align-items: center; overflow: hidden;
            }
            .barcode { max-width: 100%; height: 18mm; }
            .barcode-text { font-size: 6pt; font-family: monospace; color: #333; margin-top: 0.5mm; }
            .patient-name { font-size: 8pt; font-weight: bold; margin-top: 1mm; text-align: center; }
            .patient-id { font-size: 6pt; color: #666; }
            .date-time { font-size: 6pt; color: #444; margin-top: 0.5mm; }
            .tube-type { font-size: 6pt; font-weight: bold; color: #0066cc; margin-top: 0.5mm; text-transform: uppercase; }
            .tests { font-size: 5.5pt; color: #555; text-align: center; margin-top: 0.5mm; max-height: 3mm; overflow: hidden; text-overflow: ellipsis; }
            .actions { text-align: center; margin: 10px 0; }
            .actions button { padding: 8px 24px; font-size: 14px; cursor: pointer; border-radius: 6px; border: 1px solid #ccc; margin: 0 6px; }
            .actions .print-btn { background: #2563eb; color: white; border: none; font-weight: bold; }
        </style>
    </head>
    <body>
        <div class="actions no-print">
            <button class="print-btn" onclick="window.print()">🖨 Print Labels</button>
            <button onclick="window.close()">Close</button>
        </div>
        ${labelsHtml}
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const data = ${JSON.stringify(barcodeData)};
                data.forEach(function(item) {
                    try {
                        JsBarcode('#' + item.id, item.value, {
                            format: 'CODE128', width: 1.2, height: 35,
                            displayValue: false, margin: 2
                        });
                    } catch(e) { console.warn('Barcode error:', e); }
                });
            });
        <\/script>
    </body>
    </html>`);
    printWindow.document.close();
};

/**
 * Print one barcode label PER TUBE (grouped by tube type).
 */
const printBarcodes = (group) => {
    if (!group) return;
    const now = new Date();
    let labelsHtml = '';
    const barcodeData = [];

    group.tubes_required.forEach((tube, idx) => {
        // Only print barcodes for selected tubes
        const isSelected = tube.item_ids.some(id => selectedCollectionIds.value.includes(id));
        if (!isSelected) return;

        const tubeIndex = idx + 1;
        labelsHtml += generateBarcodeLabel(group.patient, group.id, tubeIndex, tube.type, tube.tests, now);
        const barcodeValue = `LAB-${String(group.patient?.id || 0).padStart(5, '0')}-${group.id}-${tubeIndex}-${now.toISOString().slice(2, 10).replace(/-/g, '')}`;
        barcodeData.push({ id: `bc-${group.id}-${tubeIndex}`, value: barcodeValue });
    });

    if (!labelsHtml) return;
    openBarcodePrintWindow(labelsHtml, barcodeData);
};

/**
 * Print a SINGLE multi-purpose barcode covering ALL tests.
 */
const printSingleBarcode = (group) => {
    if (!group) return;
    const now = new Date();
    const allTests = group.tubes_required.flatMap(t => t.tests);
    const labelsHtml = generateBarcodeLabel(group.patient, group.id, 0, 'ALL TUBES', allTests, now);
    const barcodeValue = `LAB-${String(group.patient?.id || 0).padStart(5, '0')}-${group.id}-0-${now.toISOString().slice(2, 10).replace(/-/g, '')}`;
    const barcodeData = [{ id: `bc-${group.id}-0`, value: barcodeValue }];
    openBarcodePrintWindow(labelsHtml, barcodeData);
};

const checkCbcNormal = () => {
    // This would ideally check against ref ranges from the backend, 
    // but we can do a basic check here or just provide the button.
    // Given the complexity of age-based ranges, a dedicated "Normal" template is safer.
    cbcForm.notes = "RBCs: Normocytic, normochromic\nWBCs: Normal total and differential counts\nPlatelets: Adequate on smear\n\nIMPRESSION: Normal CBC for age and gender.";
};

const openEntryModal = (item, order) => {
    if(item.status !== 'Sample Collected' && item.status !== 'Result Ready') return;

    currentEntryItem.value = { ...item, order: order };
    resultForm.reset();
    resultForm.errors = {};
    const res = getLabResult(item);

    const layout = item.service.lab_test?.template_layout;
    if (layout === 'stool') {
        openStoolModal(item, order);
    } else if (layout === 'urine') {
        openUrineModal(item, order);
    } else if (layout === 'cbc') {
        openCbcModal(item, order);
    } else {
        resultForm.results = {};
        const results = item.lab_results || item.labResults || [];
        results.forEach(r => {
            resultForm.results[r.test_id] = r.result_value || '';
        });
        
        // Strip rejection tags for clean editing
        resultForm.notes = res?.notes ? res.notes.replace(/\[.*?REJECTED.*?\]/g, '').trim() : '';
        showEntryModal.value = true;
    }
};

const submitResult = () => {
    if (!currentEntryItem.value) return;
    const item = currentEntryItem.value;
    const payload = { results: resultForm.results, notes: resultForm.notes };

    resultForm.post(route('lab.storeResult', item.id), {
        preserveScroll: true,
        onSuccess: () => showEntryModal.value = false
    });
};

const submitStoolResult = () => {
    if (!currentEntryItem.value) return;
    const item = currentEntryItem.value;
    const payload = { results: {}, notes: stoolForm.notes };

    const findId = (name) => item.service.lab_test.tests.find(t => t.name === name)?.id;

    // Macroscopic (same)
    const macroscopicMap = {
        'Color': stoolForm.macroscopic.color,
        'Consistency': stoolForm.macroscopic.consistency,
        'Odor': stoolForm.macroscopic.odor,
        'pH': stoolForm.macroscopic.ph,
        'Mucus': stoolForm.macroscopic.mucus,
        'Blood (visible)': stoolForm.macroscopic.blood_visible,
        'Parasites (visible)': stoolForm.macroscopic.parasites_visible
    };

    // Cells with Mapping
    const cellsMap = {
        'RBCs': mapCellCount(stoolForm.cells.rbcs),
        'Pus Cells (WBCs)': mapCellCount(stoolForm.cells.pus_cells)
    };

    // Consolidated Parasites
    let parasitesValue = 'No Parasites Seen';
    const activeParasites = stoolForm.parasites.filter(p => p.type && p.organism);
    
    if (activeParasites.length > 0) {
        parasitesValue = activeParasites
            .map(p => `${p.type}: ${p.organism}`)
            .join('; ');
    }
    const parasitesId = findId('Parasites & Helminths');
    if(parasitesId) payload.results[parasitesId] = parasitesValue;

    // Consolidated Other Findings
    let otherValue = 'Nil';
    if (stoolForm.other_findings.length > 0) {
        otherValue = stoolForm.other_findings
            .filter(f => f.type && f.value)
            .map(f => `${f.type} (${f.value})`)
            .join('; ');
    }
    const otherId = findId('Other Findings');
    if(otherId) payload.results[otherId] = otherValue;

    stoolForm.transform((data) => {
        const p = { results: {}, notes: data.notes };
        Object.entries(macroscopicMap).forEach(([name, val]) => { const id = findId(name); if(id) p.results[id] = val; });
        Object.entries(cellsMap).forEach(([name, val]) => { const id = findId(name); if(id) p.results[id] = val; });
        const parasitesId = findId('Parasites & Helminths'); if(parasitesId) p.results[parasitesId] = parasitesValue;
        const otherId = findId('Other Findings'); if(otherId) p.results[otherId] = otherValue;
        return p;
    }).post(route('lab.storeResult', item.id), {
        preserveScroll: true,
        onSuccess: () => showStoolModal.value = false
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

// 5. History Link (Now a Sidebar/Popup again per request, but with Review Component logic built-in)
// The user wants a side history sorted by date (accordion style) where they can select tests.
const openHistory = async (patient) => {
    historyPatient.value = patient;
    showHistorySidebar.value = true;
    historyOrders.value = [];
    selectedHistoryIds.value = [];
    historyDateFilter.value = '';

    try {
        const { data } = await axios.get(route('lab.patient.history', patient.id), {
            params: { filter_type: 'all' }
        });
        historyOrders.value = data; // Note: Ensure API returns grouped by date if possible, or group on frontend
    } catch (e) {
        console.error(e);
    }
};

// Group history by Date for Accordion
const historyGroupedByDate = computed(() => {
    const groups = {};
    const filtered = historyDateFilter.value
        ? historyOrders.value.filter(o => new Date(o.verified_at).toLocaleDateString('en-CA') === historyDateFilter.value)
        : historyOrders.value;

    filtered.forEach(order => {
        const dateKey = new Date(order.verified_at).toLocaleDateString();
        if (!groups[dateKey]) groups[dateKey] = [];
        groups[dateKey].push(order);
    });
    return groups;
});

// Accordion State
const expandedDates = ref([]);
const toggleDate = (dateKey) => {
    const idx = expandedDates.value.indexOf(dateKey);
    if (idx > -1) expandedDates.value.splice(idx, 1);
    else expandedDates.value.push(dateKey);
};

const printHistory = () => {
    if(selectedHistoryIds.value.length) {
        window.open(route('lab.review', {
            patientId: historyPatient.value.id,
            selected_ids: selectedHistoryIds.value.join(',')
        }), '_blank');
    }
};
</script>

<template>
    <Head :title="$t('Lab Dashboard')" />
    <AuthenticatedLayout>

        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 flex items-center">
                    <BeakerIcon class="w-6 h-6 mr-2 text-indigo-600"/> {{ $t('Laboratory') }}
                </h2>
                <div class="flex gap-3">
                    <a :href="route('lab.queue.patient')" target="_blank" class="flex items-center gap-2 px-3 py-2 text-sm font-bold text-indigo-700 bg-indigo-50 border border-indigo-200 rounded-lg hover:bg-indigo-100 transition shadow-sm" :title="$t('Open Patient Queue on External Display')">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4"><path stroke-linecap="round" stroke-linejoin="round" d="M6 20.25h12m-7.5-3v3m3-3v3m-10.125-3h17.25c.621 0 1.125-.504 1.125-1.125V4.125c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v12c0 .621.504 1.125 1.125 1.125Z" /></svg>
                        📺 Patient Monitor
                    </a>
                    <a :href="route('lab.queue.staff')" target="_blank" class="flex items-center gap-2 px-3 py-2 text-sm font-bold text-slate-700 bg-slate-50 border border-slate-200 rounded-lg hover:bg-slate-100 transition shadow-sm" :title="$t('Open Staff To-Do List Monitor')">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z" /></svg>
                        📋 Staff Monitor
                    </a>
                </div>
            </div>
        </template>

        <div class="py-6 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-200 flex flex-wrap gap-4 justify-between items-center">
                <div class="flex gap-6 text-sm font-medium text-gray-600">
                    <div class="flex items-center"><span class="w-2.5 h-2.5 rounded-full bg-blue-500 mr-2"></span> {{ $t('Collect:') }} <b class="ml-1 text-gray-900">{{ stats.pending }}</b></div>
                    <div class="flex items-center"><span class="w-2.5 h-2.5 rounded-full bg-yellow-500 mr-2"></span> {{ $t('Entry:') }} <b class="ml-1 text-gray-900">{{ stats.collected }}</b></div>
                    <div class="flex items-center"><span class="w-2.5 h-2.5 rounded-full bg-red-500 mr-2"></span> {{ $t('Verify:') }} <b class="ml-1 text-gray-900">{{ stats.verify }}</b></div>
                </div>
                <div class="relative w-full md:w-80" v-if="activeTab !== 'history'">
                    <MagnifyingGlassIcon class="w-5 h-5 absolute left-3 top-2.5 text-gray-400"/>
                    <input v-model="search" type="text" :placeholder="$t('Search patient...')" class="pl-10 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                </div>
            </div>

            <div class="bg-white rounded-t-2xl border-b border-gray-200 flex overflow-x-auto shadow-sm">
                <button @click="activeTab='collection'" class="tab-btn" :class="activeTab==='collection'?'active text-blue-600 border-blue-500 bg-blue-50':''">
                    <ClockIcon class="w-5 h-5"/> {{ $t('Pending') }}
                </button>
                <button @click="activeTab='entry'" class="tab-btn" :class="activeTab==='entry'?'active text-yellow-600 border-yellow-500 bg-yellow-50':''">
                    <ClipboardDocumentCheckIcon class="w-5 h-5"/> {{ $t('Result Entry') }}
                </button>
                <button @click="activeTab='verify'" class="tab-btn" :class="activeTab==='verify'?'active text-red-600 border-red-500 bg-red-50':''">
                    <ExclamationTriangleIcon class="w-5 h-5"/> {{ $t('Verification') }}
                    <span v-if="stats.verify > 0" class="ml-2 bg-red-100 text-red-800 text-xs px-2 py-0.5 rounded-full font-bold">{{ stats.verify }}</span>
                </button>
                <button @click="activeTab='history'" class="tab-btn" :class="activeTab==='history'?'active text-green-600 border-green-500 bg-green-50':''">
                    <CheckCircleIcon class="w-5 h-5"/> {{ $t('History') }}
                </button>
            </div>

            <div class="bg-white rounded-b-2xl shadow-sm border border-t-0 border-gray-200 min-h-[500px] p-6 bg-gray-50/30 relative">

                <div v-if="activeTab === 'collection'" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <div v-for="group in filteredWorklist" :key="group.id"
                         class="bg-white border rounded-xl p-5 shadow-sm hover:shadow-md flex flex-col justify-between transition group">
                        <div class="mb-3 border-b pb-2 flex justify-between items-start">
                            <div>
                                <h4 class="font-bold text-gray-900 text-lg" v-if="group.patient">{{ group.patient.first_name }} {{ group.patient.last_name }}</h4>
                                <p class="text-xs text-gray-500 font-mono mt-1" v-if="group.patient">{{ group.patient.uhid }}</p>
                            </div>
                            <div class="text-right flex flex-col items-end shrink-0" v-if="group.created_at">
                                <span class="text-[10px] font-black uppercase text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded-full mb-1 flex items-center">
                                    <ClockIcon class="w-2.5 h-2.5 mr-1" /> {{ formatTimeAgo(group.created_at) }}
                                </span>
                                <span class="text-[9px] text-gray-400 font-semibold tracking-tight">{{ formatDateTime(group.created_at) }}</span>
                            </div>
                        </div>
                        <div class="flex-1 space-y-2 mb-4">
                            <div v-for="(t,i) in group.tubes_required" :key="i" class="flex items-start gap-3 text-xs bg-gray-50 p-2 rounded border border-gray-100">
                                <span :class="t.color" class="block w-4 h-4 rounded-full border border-black/10 shadow-sm shrink-0" :title="t.type"></span>
                                <div><span class="font-bold text-gray-800 block mb-0.5">{{ t.type }}</span><span class="text-gray-500 leading-tight block">{{ t.tests.join(', ') }}</span></div>
                            </div>
                        </div>
                        <div class="text-center"><button @click="openCollectionModal(group)" class="w-full text-xs font-bold text-white bg-blue-600 py-2 rounded hover:bg-blue-700 transition flex justify-center items-center">{{ $t('Collect Samples') }} <ArrowPathIcon class="w-3 h-3 ml-2"/></button></div>
                    </div>
                    <div v-if="filteredWorklist.length === 0" class="col-span-full text-center py-12 text-gray-400"><ClockIcon class="w-12 h-12 mb-2 opacity-20 inline-block"/> <p>{{ $t('No pending collections.') }}</p></div>
                </div>

                <div v-if="activeTab === 'entry'" class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                    <div v-for="order in filteredCollected" :key="order.id" class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                        <div class="bg-gray-50 p-4 border-b border-gray-100 flex justify-between items-start">
                            <div>
                                <h4 class="font-bold text-gray-900 text-base" v-if="order.patient">{{ order.patient.first_name }} {{ order.patient.last_name }}</h4>
                                <div class="flex items-center text-xs text-gray-500 mt-1 gap-2">
                                    <span class="font-mono bg-white px-1 rounded border border-gray-200">{{ order.patient?.uhid }}</span>
                                    <span>{{ calculateAge(order.patient?.date_of_birth) }} {{ $t('Yrs') }} / {{ $t(order.patient?.gender) }}</span>
                                </div>
                                <div class="text-xs text-indigo-600 mt-1 flex items-center font-medium"><UserIcon class="w-3 h-3 mr-1"/> {{ $t('Ref: Dr.') }} {{ order.appointment?.clinician?.name || $t('Self Request') }}</div>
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
                                    <ExclamationCircleIcon class="w-3 h-3 mr-1"/>
                                    <span v-if="getRejectionMessage(item).doctor">{{ getRejectionMessage(item).doctor }} {{ $t('Rejected') }}</span>
                                    <span v-else>{{ $t(getRejectionMessage(item).key) }}</span>
                                </div>

                                <div v-if="item.status === 'Pending'" class="flex justify-end"><ClockIcon class="w-3 h-3 text-gray-400" title="Collection Pending"/></div>
                                <span class="text-xs font-bold leading-tight" :class="item.status==='Pending'?'text-gray-500':'text-gray-800'">{{ item.service.name }}</span>
                                <div class="mt-2">
                                    <span v-if="item.status === 'Sample Collected'" class="text-[9px] uppercase font-bold text-blue-600 bg-blue-100 px-1.5 py-0.5 rounded">{{ $t('Enter') }}</span>
                                    <span v-else-if="item.status === 'Result Ready'" class="text-[9px] uppercase font-bold text-yellow-700 bg-yellow-100 px-1.5 py-0.5 rounded">{{ $t('Edit') }}</span>
                                    <span v-else-if="item.status === 'Pending'" class="text-[9px] uppercase font-bold text-gray-500">{{ $t('Wait') }}</span>
                                    <span v-else class="text-[9px] uppercase font-bold text-green-700">{{ $t('Done') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div v-if="filteredCollected.length === 0" class="col-span-full text-center py-16 text-gray-400"><ClipboardDocumentCheckIcon class="w-12 h-12 mb-2 opacity-20 inline-block"/> <p>{{ $t('No tests pending result entry.') }}</p></div>
                </div>

                <div v-if="activeTab === 'verify'" class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div v-for="(group, idx) in filteredReady" :key="idx" class="bg-white border border-gray-200 rounded-xl shadow-sm hover:shadow-md transition overflow-hidden">
                        <div class="bg-red-50 p-4 border-b border-red-100 flex justify-between items-center" v-if="group.patient">
                            <div><h4 class="font-bold text-gray-900 text-lg">{{ group.patient.first_name }} {{ group.patient.last_name }}</h4><div class="flex items-center gap-2 mt-0.5"><p class="text-xs text-gray-600"><span class="font-mono bg-white px-1 rounded border border-red-100">{{ group.patient.uhid }}</span></p><span v-if="group.pending_items_count > 0" class="flex items-center text-[10px] text-orange-700 font-bold bg-orange-100 px-1.5 py-0.5 rounded border border-orange-200"><ExclamationTriangleIcon class="w-3 h-3 mr-1"/> {{ group.pending_items_count }} {{ $t('Pending Collection') }}</span></div></div>
                            <button @click="openPreview(group)" class="flex items-center text-xs font-bold text-gray-700 bg-white border border-gray-300 px-3 py-2 rounded-lg hover:bg-gray-50 shadow-sm"><EyeIcon class="w-4 h-4 mr-1.5 text-gray-500"/> {{ $t('Preview') }}</button>
                        </div>
                        <div class="divide-y divide-gray-100 max-h-96 overflow-y-auto">
                            <div v-for="item in group.items" :key="item.id" class="p-4 flex items-center justify-between hover:bg-gray-50 transition-colors">
                                <div class="flex-1"><div class="font-bold text-gray-800 text-sm mb-1.5">{{ item.service.name }}</div><div v-if="(item.lab_results || item.labResults) && (item.lab_results || item.labResults).length > 0" class="space-y-1.5"><div v-for="res in (item.lab_results || item.labResults)" :key="res.id" class="flex justify-between items-center text-xs border-b border-dashed border-gray-100 pb-1 last:border-0"><span class="text-gray-600">{{ res.test.name }}</span><div class="flex items-center"><span class="font-bold text-gray-900 mr-2">{{ res.result_value }}</span><span v-if="res.flag && res.flag !== 'Normal'" class="px-1.5 py-0.5 rounded text-[9px] uppercase font-bold" :class="res.flag.includes('Critical') ? 'bg-red-100 text-red-800' : 'bg-orange-100 text-orange-800'">{{ res.flag }}</span></div></div></div><div v-else class="text-xs text-gray-400 italic">{{ $t('Processing...') }}</div></div>
                                <div class="flex items-center gap-2 ml-4 self-start mt-1"><button @click="openRejectAction(item)" class="p-2 text-red-500 hover:bg-red-50 rounded-full transition"><XCircleIcon class="w-6 h-6"/></button><button @click="verifyResult(item)" class="p-2 text-green-500 hover:bg-green-50 rounded-full transition"><CheckCircleIcon class="w-6 h-6"/></button></div>
                            </div>
                        </div>
                    </div>
                    <div v-if="filteredReady.length === 0" class="col-span-full text-center py-16 text-gray-400"><CheckCircleIcon class="w-12 h-12 mb-2 opacity-20"/> <p>{{ $t('All results verified.') }}</p></div>
                </div>

                <div v-if="activeTab === 'history'" class="bg-white border rounded-xl overflow-hidden shadow-sm">
                    <div class="p-4 border-b bg-gray-50 flex justify-between items-center">
                        <div class="relative w-full max-w-md">
                            <MagnifyingGlassIcon class="w-5 h-5 absolute left-3 top-2.5 text-gray-400"/>
                            <input v-model="historySearch" type="text" :placeholder="$t('Search history by Name or UHID...')" class="pl-10 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                        <div class="text-xs text-gray-500 italic ml-4">{{ $t('Showing most recent test results') }}</div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 p-6 bg-slate-50/50">
                        <div v-for="p in filteredHistoryPatients" :key="p.id" @click="openHistory(p)"
                             class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200 hover:border-indigo-300 hover:shadow-xl hover:-translate-y-1 transition-all duration-300 cursor-pointer group flex flex-col justify-between">
                            <div class="flex justify-between items-start mb-4">
                                <div class="flex items-center gap-4">
                                    <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-indigo-50 to-blue-50 text-indigo-600 flex items-center justify-center font-black text-lg border border-indigo-100 shadow-inner">
                                        {{ p.first_name.charAt(0) }}{{ p.last_name.charAt(0) }}
                                    </div>
                                    <div>
                                        <h3 class="font-black text-slate-800 text-lg group-hover:text-indigo-600 transition-colors">{{ p.first_name }} {{ p.last_name }}</h3>
                                        <p class="text-[10px] text-slate-500 font-mono tracking-widest uppercase bg-slate-100 rounded px-1.5 py-0.5 inline-block mt-1">{{ p.uhid }}</p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="flex justify-between items-end border-t border-slate-100 pt-4 mt-2">
                                <div>
                                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1">{{ $t('Total Tests') }}</p>
                                    <span class="inline-flex items-center px-2 py-1 rounded bg-emerald-50 text-emerald-700 border border-emerald-100">
                                        <CheckCircleIcon class="w-3 h-3 mr-1"/> <span class="text-xs font-bold">{{ p.completed_tests_count }}</span>
                                    </span>
                                </div>
                                <div class="text-right">
                                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1">{{ $t('Latest Test') }}</p>
                                    <p class="text-xs text-slate-700 font-bold bg-slate-50 border border-slate-100 px-2 py-1 rounded inline-flex items-center">
                                        <CalendarIcon class="w-3 h-3 mr-1 text-slate-400"/> {{ new Date(p.latest_test_date || p.updated_at).toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' }) }}
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div v-if="filteredHistoryPatients.length === 0" class="col-span-full py-16 text-center text-slate-400">
                            <ArchiveBoxIcon class="w-12 h-12 mx-auto mb-3 opacity-20"/>
                            <p class="font-bold text-lg text-slate-500">{{ $t('No matching patient history found.') }}</p>
                        </div>
                    </div>
                    <div class="p-4 border-t bg-gray-50 flex justify-between items-center" v-if="props.historyPatients.prev_page_url || props.historyPatients.next_page_url"><Link v-if="props.historyPatients.prev_page_url" :href="props.historyPatients.prev_page_url" class="text-xs font-bold text-gray-600">&larr; Previous</Link><div v-else></div><Link v-if="props.historyPatients.next_page_url" :href="props.historyPatients.next_page_url" class="text-xs font-bold text-gray-600">Next &rarr;</Link></div>
                </div>
            </div>
        </div>

        <Modal :show="showCollectionModal" @close="showCollectionModal=false">
            <div class="p-6">
                <h3 class="text-lg font-bold mb-1">{{ $t('Select Tubes Collected') }}</h3>
                <p class="text-xs text-gray-500 mb-4">{{ $t('Uncheck tubes not collected now. Print barcodes before confirming.') }}</p>

                <!-- Tube Selection List -->
                <div class="space-y-2 mb-4 max-h-60 overflow-y-auto border-t border-b py-2">
                    <div v-if="selectedPatientGroup">
                        <div v-for="(t, idx) in selectedPatientGroup.tubes_required" :key="idx"
                             class="flex items-center p-3 border rounded-lg hover:bg-gray-50 cursor-pointer transition select-none"
                             @click="toggleCollectionId(t.item_ids)"
                             :class="t.item_ids.every(id => selectedCollectionIds.includes(id)) ? 'border-blue-300 bg-blue-50' : 'border-gray-200'">
                            <input type="checkbox" :checked="t.item_ids.every(id => selectedCollectionIds.includes(id))" class="rounded border-gray-300 text-blue-600 mr-3 pointer-events-none h-5 w-5">
                            <span :class="t.color" class="w-4 h-4 rounded-full border border-black/10 mr-3 shadow-sm flex-shrink-0"></span>
                            <div>
                                <div class="text-sm font-bold text-gray-800">{{ t.type }}</div>
                                <div class="text-xs text-gray-500">{{ t.tests.join(', ') }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Barcode Print Buttons -->
                <div class="bg-indigo-50 border border-indigo-200 rounded-lg p-3 mb-4">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold text-indigo-700 uppercase tracking-wider flex items-center gap-1.5">
                            <PrinterIcon class="w-4 h-4"/>
                            {{ $t('Barcode Labels') }}
                        </span>
                    </div>
                    <div class="flex gap-2">
                        <button @click="printBarcodes(selectedPatientGroup)"
                                class="flex-1 px-3 py-2 text-xs font-bold bg-white border border-indigo-300 text-indigo-700 rounded-lg hover:bg-indigo-100 transition flex items-center justify-center gap-1.5 shadow-sm">
                            <PrinterIcon class="w-3.5 h-3.5"/>
                            {{ $t('Print Per Tube') }}
                        </button>
                        <button @click="printSingleBarcode(selectedPatientGroup)"
                                class="flex-1 px-3 py-2 text-xs font-bold bg-white border border-indigo-300 text-indigo-700 rounded-lg hover:bg-indigo-100 transition flex items-center justify-center gap-1.5 shadow-sm">
                            <PrinterIcon class="w-3.5 h-3.5"/>
                            {{ $t('Single Multi-Purpose') }}
                        </button>
                    </div>
                    <p class="text-[10px] text-indigo-500 mt-1.5">{{ $t('Print barcodes before sticking labels on tubes') }}</p>
                </div>

                <!-- Action Buttons -->
                <div class="flex justify-end gap-3">
                    <button @click="showCollectionModal=false" class="px-4 py-2 border rounded-lg text-gray-600 hover:bg-gray-50 font-medium">{{ $t('Cancel') }}</button>
                    <button @click="confirmCollection" class="px-4 py-2 bg-blue-600 text-white rounded-lg font-bold hover:bg-blue-700 shadow-sm">{{ $t('Confirm Selected') }}</button>
                </div>
            </div>
        </Modal>

        <Modal :show="showEntryModal" @close="showEntryModal=false" maxWidth="2xl">
            <div class="p-6">
                <div class="flex justify-between items-center mb-6 border-b pb-4"><div><h3 class="text-lg font-bold text-gray-900">{{ currentEntryItem?.service?.name }}</h3><p class="text-xs text-gray-500" v-if="currentEntryItem?.is_panel">{{ $t('Panel Entry Mode') }}</p></div><button @click="showEntryModal=false" class="text-gray-400 hover:text-gray-600"><XMarkIcon class="w-6 h-6"/></button></div>
                <div v-if="currentEntryItem">
                    <div v-if="currentEntryItem.is_panel && currentEntryItem.service.lab_test?.tests" class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-4">
                        <div v-for="comp in currentEntryItem.service.lab_test.tests" :key="comp.id" class="flex flex-col">
                            <label class="text-xs font-bold text-gray-500 uppercase mb-1 flex justify-between">{{ comp.name }}<span class="text-[10px] text-gray-400">{{ comp.units }}</span></label>
                            <div v-if="comp.result_type === 'select'"><select v-model="resultForm.results[comp.id]" class="w-full border-gray-300 rounded-lg text-sm shadow-sm focus:ring-indigo-500"><option value="" disabled>{{ $t('Select...') }}</option><option v-for="opt in comp.result_config?.options" :key="opt" :value="opt">{{ opt }}</option></select></div>
                            <div v-else-if="comp.result_type === 'text'"><textarea v-model="resultForm.results[comp.id]" rows="1" class="w-full border-gray-300 rounded-lg text-sm shadow-sm"></textarea></div>
                            <div v-else><ResultInput v-model="resultForm.results[comp.id]" :test="comp" :patient-age="calculateAge(currentEntryItem.order.patient.date_of_birth)" :patient-gender="currentEntryItem.order.patient.gender" /></div>
                            <InputError :message="resultForm.errors['results.' + comp.id]" class="mt-1" />
                        </div>
                    </div>
                    <div v-else-if="currentEntryItem.lab_definition" class="max-w-md mx-auto">
                        <label class="text-xs font-bold text-gray-500 uppercase mb-1">Result Value</label>
                        <div v-if="currentEntryItem.lab_definition.result_type === 'select'"><select v-model="resultForm.results[currentEntryItem.lab_definition.id]" class="w-full border-gray-300 rounded-lg text-sm shadow-sm focus:ring-indigo-500"><option value="" disabled>{{ $t('Select Result...') }}</option><option v-for="opt in currentEntryItem.lab_definition.result_config?.options" :key="opt" :value="opt">{{ opt }}</option></select></div>
                        <div v-else-if="currentEntryItem.lab_definition.result_type === 'text'"><textarea v-model="resultForm.results[currentEntryItem.lab_definition.id]" rows="3" class="w-full border-gray-300 rounded-lg text-sm shadow-sm"></textarea></div>
                        <div v-else><ResultInput v-model="resultForm.results[currentEntryItem.lab_definition.id]" :test="currentEntryItem.lab_definition" :patient-age="calculateAge(currentEntryItem.order.patient.date_of_birth)" :patient-gender="currentEntryItem.order.patient.gender" :autofocus="true" /></div>
                        <InputError :message="resultForm.errors['results.' + currentEntryItem.lab_definition.id]" class="mt-1" />
                    </div>
                    <div class="mt-8 flex items-center justify-between pt-4 border-t">
                        <div class="w-full md:w-1/2 flex flex-col">
                            <input v-model="resultForm.notes" :placeholder="$t('Internal notes...')" class="text-sm border-gray-300 rounded-lg w-full bg-gray-50 shadow-sm">
                            <InputError :message="resultForm.errors.notes" class="mt-1" />
                        </div>
                        <button @click="submitResult" :disabled="resultForm.processing" class="px-6 py-2 bg-indigo-600 text-white rounded-lg text-sm font-bold hover:bg-indigo-700 shadow-sm transition flex items-center">
                            <CheckCircleIcon class="w-5 h-5 mr-2"/> {{ $t('Save Results') }}
                        </button>
                    </div>
                </div>
            </div>
        </Modal>

        <Modal :show="showStoolModal" @close="showStoolModal=false" maxWidth="3xl">
            <div class="p-6">
                <!-- Header -->
                <div class="flex justify-between items-center mb-6 border-b pb-4">
                    <div>
                        <h3 class="text-xl font-black text-gray-900 uppercase tracking-tight">{{ $t('Stool Routine Examination') }}</h3>
                        <p class="text-xs text-gray-500" v-if="currentEntryItem?.order?.patient">
                            {{ currentEntryItem.order.patient.first_name }} {{ currentEntryItem.order.patient.last_name }} 
                            <span class="font-mono ml-2 border-l pl-2 text-indigo-600">{{ currentEntryItem.order.patient.uhid }}</span>
                        </p>
                    </div>
                    <button @click="showStoolModal=false" class="text-gray-400 hover:text-gray-600 transition p-1 hover:bg-gray-100 rounded-full"><XMarkIcon class="w-6 h-6"/></button>
                </div>

                <div class="space-y-8 max-h-[65vh] overflow-y-auto pr-2 custom-scrollbar">
                    <!-- A. Macroscopic Examination -->
                    <section class="bg-gray-50/50 p-4 rounded-xl border border-gray-100">
                        <h4 class="text-xs font-black text-indigo-700 uppercase tracking-widest mb-4 flex items-center">
                            <span class="w-2 h-2 bg-indigo-600 rounded-full mr-2"></span>
                            A. Macroscopic Examination (Gross Appearance)
                        </h4>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                            <div class="flex flex-col">
                                <label class="text-[10px] font-black text-gray-500 uppercase mb-1">{{ $t('Color') }}</label>
                                <select v-model="stoolForm.macroscopic.color" class="w-full border-gray-300 rounded-lg text-sm shadow-sm focus:ring-indigo-500">
                                    <option v-for="opt in ['Brown (normal)', 'Black', 'Pale', 'Green', 'Red']" :key="opt" :value="opt">{{ opt }}</option>
                                </select>
                            </div>
                            <div class="flex flex-col">
                                <label class="text-[10px] font-black text-gray-500 uppercase mb-1">{{ $t('pH') }}</label>
                                <select v-model="stoolForm.macroscopic.ph" class="w-full border-gray-300 rounded-lg text-sm shadow-sm focus:ring-indigo-500">
                                    <option v-for="opt in ['Alkaline', 'Acidic']" :key="opt" :value="opt">{{ opt }}</option>
                                </select>
                            </div>
                            <div class="flex flex-col">
                                <label class="text-[10px] font-black text-gray-500 uppercase mb-1">{{ $t('Consistency') }}</label>
                                <select v-model="stoolForm.macroscopic.consistency" class="w-full border-gray-300 rounded-lg text-sm shadow-sm focus:ring-indigo-500">
                                    <option v-for="opt in ['Formed', 'Semi-formed', 'Loose', 'Watery']" :key="opt" :value="opt">{{ opt }}</option>
                                </select>
                            </div>
                            <div class="flex flex-col">
                                <label class="text-[10px] font-black text-gray-500 uppercase mb-1">{{ $t('Mucus') }}</label>
                                <select v-model="stoolForm.macroscopic.mucus" class="w-full border-gray-300 rounded-lg text-sm shadow-sm focus:ring-indigo-500">
                                    <option v-for="opt in ['Nil', 'Present']" :key="opt" :value="opt">{{ opt }}</option>
                                </select>
                            </div>
                            <div class="flex flex-col">
                                <label class="text-[10px] font-black text-gray-500 uppercase mb-1">{{ $t('Odor') }}</label>
                                <select v-model="stoolForm.macroscopic.odor" class="w-full border-gray-300 rounded-lg text-sm shadow-sm focus:ring-indigo-500">
                                    <option v-for="opt in ['Normal', 'Foul']" :key="opt" :value="opt">{{ opt }}</option>
                                </select>
                            </div>
                            <div class="flex flex-col">
                                <label class="text-[10px] font-black text-gray-500 uppercase mb-1">{{ $t('Blood (visible)') }}</label>
                                <select v-model="stoolForm.macroscopic.blood_visible" class="w-full border-gray-300 rounded-lg text-sm shadow-sm focus:ring-indigo-500">
                                    <option v-for="opt in ['Nil', 'Present']" :key="opt" :value="opt">{{ opt }}</option>
                                </select>
                            </div>
                            <div class="flex flex-col">
                                <label class="text-[10px] font-black text-gray-500 uppercase mb-1">{{ $t('Parasites (visible)') }}</label>
                                <select v-model="stoolForm.macroscopic.parasites_visible" class="w-full border-gray-300 rounded-lg text-sm shadow-sm focus:ring-indigo-500">
                                    <option v-for="opt in ['Nil', 'Present']" :key="opt" :value="opt">{{ opt }}</option>
                                </select>
                            </div>
                        </div>
                    </section>

                    <!-- B. Cells & Parasites -->
                    <section class="bg-indigo-50/30 p-4 rounded-xl border border-indigo-100/50">
                        <h4 class="text-xs font-black text-indigo-700 uppercase tracking-widest mb-6 flex items-center">
                            <span class="w-2 h-2 bg-indigo-600 rounded-full mr-2"></span>
                            B. Microscopic Examination
                        </h4>
                        
                        <div class="mb-8">
                            <span class="text-[10px] font-black text-indigo-400 block mb-3 border-b border-indigo-100 pb-1 uppercase tracking-widest">Cells Panel</span>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <div class="flex flex-col">
                                    <label class="text-[10px] font-black text-gray-500 uppercase mb-1">{{ $t('RBCs') }}</label>
                                    <select v-model="stoolForm.cells.rbcs" class="w-full border-gray-300 rounded-lg text-sm shadow-sm focus:ring-indigo-500">
                                        <option v-for="opt in cellRangeOptions" :key="opt" :value="opt">{{ opt }}</option>
                                    </select>
                                </div>
                                <div class="flex flex-col">
                                    <label class="text-[10px] font-black text-gray-500 uppercase mb-1">{{ $t('Pus Cells (WBCs)') }}</label>
                                    <select v-model="stoolForm.cells.pus_cells" class="w-full border-gray-300 rounded-lg text-sm shadow-sm focus:ring-indigo-500">
                                        <option v-for="opt in cellRangeOptions" :key="opt" :value="opt">{{ opt }}</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between items-center mb-3 border-b border-indigo-100 pb-1">
                                <span class="text-[10px] font-black text-indigo-400 block uppercase tracking-widest">Parasites & Helminths</span>
                                <div class="flex items-center gap-2">
                                    <p class="text-[9px] text-indigo-400 italic">Defaults to 'No Parasites Seen' if ignored</p>
                                    <button @click="addParasite" class="bg-indigo-600 text-white p-1 rounded-full hover:bg-indigo-700 transition" title="Add Parasite">
                                        <PlusIcon class="w-4 h-4"/>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="space-y-3">
                                <div v-for="(p, idx) in stoolForm.parasites" :key="idx" class="flex gap-3 items-end bg-white p-3 rounded-lg border border-indigo-100 shadow-sm animate-in fade-in slide-in-from-left-2">
                                    <div class="flex-1">
                                        <label class="text-[9px] font-black text-gray-400 uppercase mb-1 block">Type</label>
                                        <select v-model="p.type" class="w-full border-gray-300 rounded-lg text-xs shadow-sm focus:ring-indigo-500">
                                            <option value="" disabled>Select Type...</option>
                                            <option>Ova</option><option>Cyst</option><option>Trophozoite</option><option>Helminth</option>
                                        </select>
                                    </div>
                                    <div class="flex-[3]">
                                        <label class="text-[9px] font-black text-gray-400 uppercase mb-1 block">Organism</label>
                                        <div class="flex items-center gap-2">
                                            <select v-if="p.type === 'Ova'" v-model="p.organism" class="w-full border-gray-300 rounded-lg text-xs shadow-sm focus:ring-indigo-500">
                                                <option value="" disabled>Select Organism...</option>
                                                <option v-for="opt in ovaOrganisms" :key="opt" :value="opt">{{ opt }}</option>
                                            </select>
                                            <select v-else-if="p.type === 'Cyst'" v-model="p.organism" class="w-full border-gray-300 rounded-lg text-xs shadow-sm focus:ring-indigo-500">
                                                <option value="" disabled>Select Cyst...</option>
                                                <option v-for="opt in cystOrganisms" :key="opt" :value="opt">{{ opt }}</option>
                                            </select>
                                            <select v-else-if="p.type === 'Trophozoite'" v-model="p.organism" class="w-full border-gray-300 rounded-lg text-xs shadow-sm focus:ring-indigo-500">
                                                <option value="" disabled>Select Troughozoite...</option>
                                                <option v-for="opt in trophozoiteOrganisms" :key="opt" :value="opt">{{ opt }}</option>
                                            </select>
                                            <select v-else-if="p.type === 'Helminth'" v-model="p.organism" class="w-full border-gray-300 rounded-lg text-xs shadow-sm focus:ring-indigo-500">
                                                <option value="" disabled>Select Helminth...</option>
                                                <option v-for="opt in helminthOrganisms" :key="opt" :value="opt">{{ opt }}</option>
                                            </select>
                                            <div v-else class="w-full border border-gray-200 bg-gray-50 rounded-lg h-8 flex items-center px-3 text-[10px] text-gray-400 italic">Select type first...</div>
                                        </div>
                                    </div>
                                    <div v-if="p.organism === 'other' && p.type === 'Ova'" class="flex-[2]">
                                        <label class="text-[9px] font-black text-gray-400 uppercase mb-1 block">Specific Name</label>
                                        <input v-model="p.other" type="text" placeholder="Specify..." class="w-full border-gray-300 rounded-lg text-xs shadow-sm focus:ring-indigo-500">
                                    </div>
                                    <button v-if="stoolForm.parasites.length > 1" @click="removeParasite(idx)" class="pb-2 text-red-400 hover:text-red-600 transition tracking-tighter"><TrashIcon class="w-4 h-4"/></button>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- C. Other Findings -->
                    <section class="bg-gray-50/50 p-4 rounded-xl border border-gray-100">
                        <div class="flex justify-between items-center mb-4 border-b pb-1">
                            <h4 class="text-xs font-black text-gray-700 uppercase tracking-widest flex items-center">
                                <span class="w-2 h-2 bg-gray-400 rounded-full mr-2"></span>
                                C. Other Findings
                            </h4>
                            <button @click="addOtherFinding" class="bg-gray-600 text-white p-1 rounded-full hover:bg-gray-700 transition" title="Add Other Finding">
                                <PlusIcon class="w-4 h-4"/>
                            </button>
                        </div>
                        
                        <div class="space-y-3">
                            <div v-for="(f, idx) in stoolForm.other_findings" :key="idx" class="flex gap-3 items-end bg-white p-3 rounded-lg border border-gray-200 shadow-sm animate-in fade-in slide-in-from-left-2">
                                <div class="flex-1">
                                    <label class="text-[9px] font-black text-gray-400 uppercase mb-1 block">Finding</label>
                                    <select v-model="f.type" class="w-full border-gray-300 rounded-lg text-xs shadow-sm focus:ring-indigo-500">
                                        <option v-for="t in otherFindingsTypes" :key="t">{{ t }}</option>
                                    </select>
                                </div>
                                <div class="flex-1">
                                    <label class="text-[9px] font-black text-gray-400 uppercase mb-1 block">Observation</label>
                                    <select v-model="f.value" class="w-full border-gray-300 rounded-lg text-xs shadow-sm focus:ring-indigo-500">
                                        <option v-for="opt in (f.type === 'Yeast Cells' ? yeastOptions : presenceOptions)" :key="opt">{{ opt }}</option>
                                    </select>
                                </div>
                                <button @click="removeOtherFinding(idx)" class="pb-2 text-red-400 hover:text-red-600 transition"><TrashIcon class="w-4 h-4"/></button>
                            </div>
                            <div v-if="stoolForm.other_findings.length === 0" class="text-center py-4 text-gray-300 text-[10px] font-bold uppercase italic">No other specific findings reported. (Reports as Nil)</div>
                        </div>
                    </section>
                </div>

                <!-- Footer -->
                <div class="mt-8 pt-6 border-t flex flex-col md:flex-row items-center justify-between gap-6">
                    <div class="w-full md:flex-1">
                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest block mb-1">Additional Observations / Notes</label>
                        <input v-model="stoolForm.notes" placeholder="e.g., Abnormal smell, unusual texture..." class="w-full text-sm border-gray-300 rounded-lg bg-gray-50 shadow-inner">
                        <InputError :message="stoolForm.errors.notes" class="mt-1" />
                        <div v-if="Object.keys(stoolForm.errors).length > 0" class="mt-2 text-xs text-red-600 font-bold">
                            {{ $t('Please correct the errors before saving.') }}
                        </div>
                    </div>
                    <button @click="submitStoolResult" :disabled="stoolForm.processing" class="w-full md:w-auto px-10 py-4 bg-indigo-600 text-white rounded-xl font-black text-sm uppercase tracking-widest hover:bg-indigo-700 shadow-xl shadow-indigo-100 transition-all flex justify-center items-center">
                        <CheckCircleIcon class="w-6 h-6 mr-2"/> {{ $t('Save Report') }}
                    </button>
                </div>
            </div>
        </Modal>

        <!-- URINE ANALYSIS ENTRY MODAL -->
        <Modal :show="showUrineModal" @close="showUrineModal=false" maxWidth="5xl">
            <div class="p-8 bg-white h-[90vh] flex flex-col overflow-hidden">
                <!-- Header -->
                <div class="flex justify-between items-start mb-8">
                    <div>
                        <div class="flex items-center gap-3 mb-2">
                            <div class="bg-yellow-100 text-yellow-700 p-2.5 rounded-2xl shadow-sm">
                                <BeakerIcon class="w-7 h-7"/>
                            </div>
                            <div>
                                <h2 class="text-2xl font-black text-gray-900 tracking-tight uppercase">Urine Analysis</h2>
                                <p class="text-[10px] font-bold text-yellow-600 bg-yellow-50 px-2 py-0.5 rounded-full inline-block uppercase tracking-widest mt-1">Routine & Microscopic</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-4 mt-4 text-xs font-bold text-gray-500 bg-gray-50 px-4 py-2 rounded-xl border border-gray-100">
                            <span class="flex items-center"><UserIcon class="w-4 h-4 mr-1.5 text-gray-400"/> {{ currentOrder?.patient?.first_name }} {{ currentOrder?.patient?.last_name }}</span>
                            <span class="w-1 h-1 bg-gray-300 rounded-full"></span>
                            <span class="flex items-center"><CalendarIcon class="w-4 h-4 mr-1.5 text-gray-400"/> {{ currentOrder?.patient?.dob ? calculateAge(currentOrder?.patient?.dob) + ' Years' : 'N/A' }}</span>
                            <span class="w-1 h-1 bg-gray-300 rounded-full"></span>
                            <span class="text-indigo-600 font-mono">#{{ currentOrder?.id }}</span>
                        </div>
                    </div>
                    <button @click="showUrineModal=false" class="bg-gray-100 hover:bg-gray-200 p-2 rounded-full transition-colors">
                        <XMarkIcon class="w-6 h-6 text-gray-500"/>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto pr-4 custom-scrollbar space-y-10 pb-10">
                    <!-- A. Physical Examination -->
                    <section class="bg-yellow-50/30 p-5 rounded-2xl border border-yellow-100/50">
                        <h4 class="text-xs font-black text-yellow-700 uppercase tracking-widest mb-6 flex items-center">
                            <span class="w-2.5 h-2.5 bg-yellow-500 rounded-full mr-3 shadow-sm shadow-yellow-200"></span>
                            A. Physical Examination (Macroscopic)
                        </h4>
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                            <div class="flex flex-col">
                                <label class="text-[10px] font-black text-gray-500 uppercase mb-1.5 ml-1">{{ $t('Color') }}</label>
                                <select v-model="urineForm.macroscopic.color" class="w-full border-gray-300 rounded-xl text-sm shadow-sm focus:ring-yellow-500">
                                    <option v-for="opt in ['Straw', 'Yellow', 'Amber', 'Red', 'Dark', 'Other']" :key="opt">{{ opt }}</option>
                                </select>
                            </div>
                            <div class="flex flex-col">
                                <label class="text-[10px] font-black text-gray-500 uppercase mb-1.5 ml-1">{{ $t('Appearance') }}</label>
                                <select v-model="urineForm.macroscopic.appearance" class="w-full border-gray-300 rounded-xl text-sm shadow-sm focus:ring-yellow-500">
                                    <option v-for="opt in ['Clear', 'Sl. Cloudy', 'Cloudy', 'Turbid']" :key="opt">{{ opt }}</option>
                                </select>
                            </div>
                            <div class="flex flex-col">
                                <label class="text-[10px] font-black text-gray-500 uppercase mb-1.5 ml-1">{{ $t('Odor') }}</label>
                                <select v-model="urineForm.macroscopic.odor" class="w-full border-gray-300 rounded-xl text-sm shadow-sm focus:ring-yellow-500">
                                    <option v-for="opt in ['Aromatic', 'Foul', 'Ammoniacal', 'Sweet']" :key="opt">{{ opt }}</option>
                                </select>
                            </div>
                            <div class="flex flex-col">
                                <label class="text-[10px] font-black text-gray-500 uppercase mb-1.5 ml-1">{{ $t('Specific Gravity') }}</label>
                                <input type="text" v-model="urineForm.macroscopic.specific_gravity" class="w-full border-gray-300 rounded-xl text-sm shadow-sm focus:ring-yellow-500" placeholder="1.015">
                            </div>
                        </div>
                    </section>

                    <!-- B. Chemical Examination -->
                    <section class="bg-emerald-50/30 p-5 rounded-2xl border border-emerald-100/50">
                        <h4 class="text-xs font-black text-emerald-700 uppercase tracking-widest mb-6 flex items-center">
                            <span class="w-2.5 h-2.5 bg-emerald-500 rounded-full mr-3 shadow-sm shadow-emerald-200"></span>
                            B. Chemical Examination (Dipstick)
                        </h4>
                        <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-5 gap-6">
                            <div class="flex flex-col">
                                <label class="text-[10px] font-black text-gray-500 uppercase mb-1.5 ml-1">{{ $t('pH') }}</label>
                                <select v-model="urineForm.chemical.ph" class="w-full border-gray-300 rounded-xl text-sm shadow-sm focus:ring-emerald-500">
                                    <option v-for="opt in ['5.0', '5.5', '6.0', '6.5', '7.0', '7.5', '8.0']" :key="opt">{{ opt }}</option>
                                </select>
                            </div>
                            <div class="flex flex-col">
                                <label class="text-[10px] font-black text-gray-500 uppercase mb-1.5 ml-1">{{ $t('Protein') }}</label>
                                <select v-model="urineForm.chemical.protein" class="w-full border-gray-300 rounded-xl text-sm shadow-sm focus:ring-emerald-500">
                                    <option v-for="opt in ['Nil', 'Trace', '+', '++', '+++', '++++']" :key="opt">{{ opt }}</option>
                                </select>
                            </div>
                            <div class="flex flex-col">
                                <label class="text-[10px] font-black text-gray-500 uppercase mb-1.5 ml-1">{{ $t('Glucose') }}</label>
                                <select v-model="urineForm.chemical.glucose" class="w-full border-gray-300 rounded-xl text-sm shadow-sm focus:ring-emerald-500">
                                    <option v-for="opt in ['Nil', 'Trace', '+', '++', '+++', '++++']" :key="opt">{{ opt }}</option>
                                </select>
                            </div>
                            <div class="flex flex-col">
                                <label class="text-[10px] font-black text-gray-500 uppercase mb-1.5 ml-1">{{ $t('Ketones') }}</label>
                                <select v-model="urineForm.chemical.ketones" class="w-full border-gray-300 rounded-xl text-sm shadow-sm focus:ring-emerald-500">
                                    <option v-for="opt in ['Nil', 'Trace', '+', '++', '+++', '++++']" :key="opt">{{ opt }}</option>
                                </select>
                            </div>
                            <div class="flex flex-col">
                                <label class="text-[10px] font-black text-gray-500 uppercase mb-1.5 ml-1">{{ $t('Bilirubin') }}</label>
                                <select v-model="urineForm.chemical.bilirubin" class="w-full border-gray-300 rounded-xl text-sm shadow-sm focus:ring-emerald-500">
                                    <option v-for="opt in ['Nil', '+', '++', '+++']" :key="opt">{{ opt }}</option>
                                </select>
                            </div>
                            <div class="flex flex-col">
                                <label class="text-[10px] font-black text-gray-500 uppercase mb-1.5 ml-1">{{ $t('Urobilinogen') }}</label>
                                <select v-model="urineForm.chemical.urobilinogen" class="w-full border-gray-300 rounded-xl text-sm shadow-sm focus:ring-emerald-500">
                                    <option v-for="opt in ['Normal', 'Increased']" :key="opt">{{ opt }}</option>
                                </select>
                            </div>
                            <div class="flex flex-col">
                                <label class="text-[10px] font-black text-gray-500 uppercase mb-1.5 ml-1">{{ $t('Blood / Hb') }}</label>
                                <select v-model="urineForm.chemical.blood" class="w-full border-gray-300 rounded-xl text-sm shadow-sm focus:ring-emerald-500">
                                    <option v-for="opt in ['Nil', 'Trace', '+', '++', '+++']" :key="opt">{{ opt }}</option>
                                </select>
                            </div>
                            <div class="flex flex-col">
                                <label class="text-[10px] font-black text-gray-500 uppercase mb-1.5 ml-1">{{ $t('Nitrite') }}</label>
                                <select v-model="urineForm.chemical.nitrite" class="w-full border-gray-300 rounded-xl text-sm shadow-sm focus:ring-emerald-500">
                                    <option v-for="opt in ['Negative', 'Positive']" :key="opt">{{ opt }}</option>
                                </select>
                            </div>
                            <div class="flex flex-col">
                                <label class="text-[10px] font-black text-gray-500 uppercase mb-1.5 ml-1">{{ $t('Leukocyte Esterase') }}</label>
                                <select v-model="urineForm.chemical.leukocyte" class="w-full border-gray-300 rounded-xl text-sm shadow-sm focus:ring-emerald-500">
                                    <option v-for="opt in ['Negative', 'Trace', '+', '++', '+++']" :key="opt">{{ opt }}</option>
                                </select>
                            </div>
                        </div>
                    </section>

                    <!-- C. Microscopic Examination -->
                    <section class="bg-indigo-50/30 p-5 rounded-2xl border border-indigo-100/50">
                        <h4 class="text-xs font-black text-indigo-700 uppercase tracking-widest mb-6 flex items-center">
                            <span class="w-2.5 h-2.5 bg-indigo-500 rounded-full mr-3 shadow-sm shadow-indigo-200"></span>
                            C. Microscopic Examination (Sediment)
                        </h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                            <!-- Standard Counts -->
                            <div class="flex flex-col">
                                <label class="text-[10px] font-black text-gray-500 uppercase mb-1.5 ml-1">{{ $t('RBCs') }}</label>
                                <select v-model="urineForm.microscopic.rbcs" class="w-full border-gray-300 rounded-xl text-sm shadow-sm focus:ring-indigo-500">
                                    <option v-for="opt in urineRbcOptions" :key="opt">{{ opt }}</option>
                                </select>
                            </div>
                            <div class="flex flex-col">
                                <label class="text-[10px] font-black text-gray-500 uppercase mb-1.5 ml-1">{{ $t('Pus Cells (WBCs)') }}</label>
                                <select v-model="urineForm.microscopic.pus_cells" class="w-full border-gray-300 rounded-xl text-sm shadow-sm focus:ring-indigo-500">
                                    <option v-for="opt in urinePusOptions" :key="opt">{{ opt }}</option>
                                </select>
                            </div>
                            <div class="flex flex-col">
                                <label class="text-[10px] font-black text-gray-500 uppercase mb-1.5 ml-1">{{ $t('Epithelial Cells') }}</label>
                                <select v-model="urineForm.microscopic.epithelial" class="w-full border-gray-300 rounded-xl text-sm shadow-sm focus:ring-indigo-500">
                                    <option v-for="opt in ['Nil', 'Few', 'Moderate', 'Many']" :key="opt">{{ opt }}</option>
                                </select>
                            </div>

                            <!-- Crystals with Density -->
                            <div class="flex flex-col">
                                <label class="text-[10px] font-black text-gray-500 uppercase mb-1.5 ml-1">{{ $t('Crystals') }}</label>
                                <div class="flex gap-2">
                                    <select v-model="urineForm.microscopic.crystals.type" class="flex-1 border-gray-300 rounded-xl text-sm shadow-sm focus:ring-indigo-500">
                                        <option v-for="opt in ['Nil', 'Calcium Oxalate', 'Uric Acid', 'Triple Phosphate', 'Amorphous Urates', 'Amorphous Phosphates']" :key="opt">{{ opt }}</option>
                                    </select>
                                    <select v-if="urineForm.microscopic.crystals.type !== 'Nil'" v-model="urineForm.microscopic.crystals.density" class="w-20 border-gray-300 rounded-xl text-sm shadow-sm focus:ring-indigo-500">
                                        <option v-for="d in ['+', '++', '+++', '++++']" :key="d">{{ d }}</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Casts with Density -->
                            <div class="flex flex-col">
                                <label class="text-[10px] font-black text-gray-500 uppercase mb-1.5 ml-1">{{ $t('Casts') }}</label>
                                <div class="flex gap-2">
                                    <select v-model="urineForm.microscopic.casts.type" class="flex-1 border-gray-300 rounded-xl text-sm shadow-sm focus:ring-indigo-500">
                                        <option v-for="opt in ['Nil', 'Hyaline', 'Granular', 'RBC Casts', 'WBC Casts', 'Waxy Casts']" :key="opt">{{ opt }}</option>
                                    </select>
                                    <select v-if="urineForm.microscopic.casts.type !== 'Nil'" v-model="urineForm.microscopic.casts.density" class="w-20 border-gray-300 rounded-xl text-sm shadow-sm focus:ring-indigo-500">
                                        <option v-for="d in ['+', '++', '+++', '++++']" :key="d">{{ d }}</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Parasites (Ova etc) -->
                            <div class="flex flex-col">
                                <label class="text-[10px] font-black text-gray-500 uppercase mb-1.5 ml-1">{{ $t('Parasites') }}</label>
                                <div class="flex gap-2">
                                    <select v-model="urineForm.microscopic.parasites.type" class="flex-1 border-gray-300 rounded-xl text-sm shadow-sm focus:ring-indigo-500">
                                        <option value="Nil">Nil</option>
                                        <option value="Seen (Ova)">Seen (Ova)</option>
                                        <option value="Seen (Other)">Seen (Other)</option>
                                    </select>
                                    <input v-if="urineForm.microscopic.parasites.type !== 'Nil'" type="text" v-model="urineForm.microscopic.parasites.organism" class="flex-1 border-gray-300 rounded-xl text-sm shadow-sm focus:ring-indigo-500" :placeholder="urineForm.microscopic.parasites.type === 'Seen (Ova)' ? 'Specify Ova...' : 'Organism name...'">
                                </div>
                            </div>

                            <!-- Additional Findings (Bacteria, Yeasts, Mucus) -->
                            <div class="col-span-1 md:col-span-2 lg:col-span-4 mt-2">
                                <label class="text-[10px] font-black text-gray-500 uppercase mb-3 block ml-1 italic">{{ $t('Additional Microscopic Findings') }}</label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                                    <!-- Bacteria -->
                                    <div class="flex items-center gap-3 p-2.5 rounded-xl border border-gray-100 bg-white/50 shadow-sm transition-all" :class="urineForm.microscopic.findings.bacteria.selected ? 'border-indigo-300 bg-indigo-50/20 ring-1 ring-indigo-100' : ''">
                                        <input type="checkbox" v-model="urineForm.microscopic.findings.bacteria.selected" class="rounded-lg text-indigo-600 focus:ring-indigo-500 w-5 h-5 border-gray-300">
                                        <div class="flex-1 flex items-center justify-between">
                                            <span class="text-xs font-bold" :class="urineForm.microscopic.findings.bacteria.selected ? 'text-indigo-900' : 'text-gray-500'">{{ $t('Bacteria') }}</span>
                                            <select v-if="urineForm.microscopic.findings.bacteria.selected" v-model="urineForm.microscopic.findings.bacteria.density" class="py-0.5 text-[11px] border-gray-200 rounded-lg focus:ring-indigo-500 bg-white ml-2">
                                                <option v-for="d in ['+', '++', '+++', '++++']" :key="d">{{ d }}</option>
                                            </select>
                                        </div>
                                    </div>
                                    <!-- Yeasts -->
                                    <div class="flex items-center gap-3 p-2.5 rounded-xl border border-gray-100 bg-white/50 shadow-sm transition-all" :class="urineForm.microscopic.findings.yeasts.selected ? 'border-indigo-300 bg-indigo-50/20 ring-1 ring-indigo-100' : ''">
                                        <input type="checkbox" v-model="urineForm.microscopic.findings.yeasts.selected" class="rounded-lg text-indigo-600 focus:ring-indigo-500 w-5 h-5 border-gray-300">
                                        <div class="flex-1 flex items-center justify-between">
                                            <span class="text-xs font-bold" :class="urineForm.microscopic.findings.yeasts.selected ? 'text-indigo-900' : 'text-gray-500'">{{ $t('Yeast Cells') }}</span>
                                            <select v-if="urineForm.microscopic.findings.yeasts.selected" v-model="urineForm.microscopic.findings.yeasts.density" class="py-0.5 text-[11px] border-gray-200 rounded-lg focus:ring-indigo-500 bg-white ml-2">
                                                <option v-for="d in ['+', '++', '+++', '++++']" :key="d">{{ d }}</option>
                                            </select>
                                        </div>
                                    </div>
                                    <!-- Mucus Threads -->
                                    <div class="flex items-center gap-3 p-2.5 rounded-xl border border-gray-100 bg-white/50 shadow-sm transition-all" :class="urineForm.microscopic.findings.mucus_threads.selected ? 'border-indigo-300 bg-indigo-50/20 ring-1 ring-indigo-100' : ''">
                                        <input type="checkbox" v-model="urineForm.microscopic.findings.mucus_threads.selected" class="rounded-lg text-indigo-600 focus:ring-indigo-500 w-5 h-5 border-gray-300">
                                        <div class="flex-1 flex items-center justify-between">
                                            <span class="text-xs font-bold" :class="urineForm.microscopic.findings.mucus_threads.selected ? 'text-indigo-900' : 'text-gray-500'">{{ $t('Mucus Threads') }}</span>
                                            <select v-if="urineForm.microscopic.findings.mucus_threads.selected" v-model="urineForm.microscopic.findings.mucus_threads.density" class="py-0.5 text-[11px] border-gray-200 rounded-lg focus:ring-indigo-500 bg-white ml-2">
                                                <option v-for="d in ['+', '++', '+++', '++++']" :key="d">{{ d }}</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Others free text -->
                            <div class="col-span-1 md:col-span-2 lg:col-span-4 mt-2">
                                <label class="text-[10px] font-black text-gray-500 uppercase mb-1.5 ml-1">{{ $t('Others (Microscopic)') }}</label>
                                <input type="text" v-model="urineForm.microscopic.others" class="w-full border-gray-300 rounded-xl text-sm shadow-sm focus:ring-indigo-500" placeholder="e.g., Trichomonas, any other findings...">
                            </div>
                        </div>
                    </section>
                </div>

                <!-- Footer -->
                <div class="mt-8 pt-6 border-t flex flex-col md:flex-row items-center justify-between gap-6">
                    <div class="w-full md:flex-1">
                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest block mb-1">Additional Observations / Notes</label>
                        <input v-model="urineForm.notes" placeholder="e.g., Specimen volume insufficient, highly turbid..." class="w-full text-sm border-gray-300 rounded-xl bg-gray-50 shadow-inner">
                        <InputError :message="urineForm.errors.notes" class="mt-1" />
                        <div v-if="Object.keys(urineForm.errors).length > 0" class="mt-2 text-xs text-red-600 font-bold">
                            {{ $t('Please correct the errors before saving.') }}
                        </div>
                    </div>
                    <button @click="submitUrineResult" :disabled="urineForm.processing" class="w-full md:w-auto px-10 py-4 bg-emerald-600 text-white rounded-xl font-black text-sm uppercase tracking-widest hover:bg-emerald-700 shadow-xl shadow-emerald-100 transition-all flex justify-center items-center">
                        <CheckCircleIcon class="w-6 h-6 mr-2"/> {{ $t('Save Report') }}
                    </button>
                </div>
            </div>
        </Modal>

        <!-- CBC ENTRY MODAL -->
        <Modal :show="showCbcModal" @close="showCbcModal = false" maxWidth="4xl">
            <div class="p-6">
                <!-- Header -->
                <div class="flex items-center justify-between mb-6 pb-4 border-b border-gray-100">
                    <div class="flex items-center gap-4">
                        <div class="p-3 bg-red-100 rounded-2xl">
                            <BeakerIcon class="w-6 h-6 text-red-600" />
                        </div>
                        <div class="text-left">
                            <h2 class="text-xl font-black text-gray-900 leading-tight">Complete Blood Count (CBC)</h2>
                            <p class="text-xs font-bold text-gray-500 uppercase tracking-widest mt-0.5" v-if="currentOrder">
                                #{{ currentOrder.lab_ref }} | {{ currentEntryItem.order.patient.name }}
                            </p>
                        </div>
                    </div>
                    <button @click="showCbcModal = false" class="p-2 text-gray-400 hover:text-gray-600 transition-colors">
                        <XMarkIcon class="w-6 h-6" />
                    </button>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 text-left">
                    <!-- LEFT COLUMN: Main Parameters & Indices -->
                    <div class="lg:col-span-2 space-y-6">
                        <!-- Primary Erythrocyte Parameters -->
                        <div class="bg-gray-50/50 p-5 rounded-3xl border border-gray-100">
                            <h3 class="text-[10px] font-black uppercase text-red-800 mb-4 tracking-widest flex items-center">
                                <span class="w-2 h-2 bg-red-500 rounded-full mr-2"></span>
                                Erythrocytes & Indices
                            </h3>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                                <div v-for="p in ['rbc', 'hb', 'hct']" :key="p">
                                    <label class="text-[10px] font-black text-gray-500 uppercase mb-1.5 ml-1">{{ p.toUpperCase() }}</label>
                                    <input type="number" step="0.01" v-model="cbcForm[p]" @input="calculateCbcIndices" class="w-full border-gray-300 rounded-xl text-sm shadow-sm focus:ring-red-500">
                                </div>
                                <div v-for="p in ['mcv', 'mch', 'mchc']" :key="p">
                                    <label class="text-[10px] font-black text-gray-500 uppercase mb-1.5 ml-1">{{ p.toUpperCase() }}</label>
                                    <input type="number" step="0.1" v-model="cbcForm[p]" class="w-full border-gray-200 bg-gray-100 rounded-xl text-sm italic font-bold text-red-700">
                                </div>
                                <div v-for="p in ['platelets', 'wbc']" :key="p">
                                    <label class="text-[10px] font-black text-gray-500 uppercase mb-1.5 ml-1">{{ p.toUpperCase() }}</label>
                                    <input type="number" step="0.1" v-model="cbcForm[p]" @input="calculateAbsolutes" class="w-full border-gray-300 rounded-xl text-sm shadow-sm focus:ring-indigo-500">
                                </div>
                            </div>
                        </div>

                        <!-- Differential Logic (Animated) -->
                        <div class="bg-gray-50/50 p-5 rounded-3xl border border-gray-100">
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="text-[10px] font-black uppercase text-indigo-800 tracking-widest flex items-center">
                                    <span class="w-2 h-2 bg-indigo-500 rounded-full mr-2"></span>
                                    Leukocyte Differential ({{ cbcSettings.analyzer_type }})
                                </h3>
                                <div v-if="cbcSettings.analyzer_type === '3-part'" class="px-2 py-1 bg-amber-100 text-amber-800 text-[8px] font-black uppercase rounded-md ring-1 ring-amber-200">
                                    3-Part Mode: Auto-splitting Mid
                                </div>
                            </div>

                            <div class="space-y-4">
                                <!-- 3-Part Specific Inputs -->
                                <div v-if="cbcSettings.analyzer_type === '3-part'" class="grid grid-cols-3 gap-4 pb-4 border-b border-gray-200 border-dashed">
                                    <div>
                                        <label class="text-[10px] font-black text-gray-500 uppercase mb-1.5 ml-1">MID %</label>
                                        <input type="number" step="0.1" v-model="cbcForm.mid_pct" @input="handle3PartMid(); calculateAbsolutes()" class="w-full border-gray-300 rounded-xl text-sm shadow-sm ring-2 ring-amber-100">
                                    </div>
                                </div>

                                <!-- Standard Differential Grid -->
                                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                                    <div v-for="cell in ['neut', 'lymph', 'mono', 'eos', 'baso']" :key="cell" class="space-y-1">
                                        <label class="text-[10px] font-black text-gray-500 uppercase text-center block">{{ cell }} %</label>
                                        <input type="number" step="0.1" v-model="cbcForm[cell + '_pct']" @input="calculateAbsolutes" :readonly="cbcSettings.analyzer_type === '3-part' && ['mono', 'eos', 'baso'].includes(cell)" class="w-full border-gray-300 rounded-xl text-xs text-center focus:ring-indigo-500" :class="cbcSettings.analyzer_type === '3-part' && ['mono', 'eos', 'baso'].includes(cell) ? 'bg-gray-100 italic opacity-70' : ''">
                                        <div class="text-[9px] text-center font-black text-indigo-400 mt-0.5">Abs: {{ cbcForm[cell + '_num'] || '0.0' }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Optional / Advanced Parameters -->
                        <div class="grid grid-cols-2 gap-4">
                            <div v-for="p in ['rdw_cv', 'rdw_sd', 'mpv', 'pct', 'nrbcs', 'retics', 'blasts']" :key="p">
                                <div v-if="(cbcSettings.enabled_params || []).includes(p.replace('_', ' ').replace('pct', '%').toUpperCase()) || (cbcSettings.enabled_params || []).includes(p.replace('_', '-').toUpperCase()) || (cbcSettings.enabled_params || []).includes(p.charAt(0).toUpperCase() + p.slice(1).replace('_pct', ' %')) || ['rdw_cv', 'mpv', 'pct', 'rdw_sd'].includes(p)" class="flex flex-col">
                                    <label class="text-[10px] font-black text-gray-500 uppercase mb-1.5 ml-1">{{ p.replace('_', ' ').toUpperCase() }}</label>
                                    <input type="number" step="0.1" v-model="cbcForm[p]" class="w-full border-gray-300 rounded-xl text-sm shadow-sm focus:ring-gray-500">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- RIGHT COLUMN: Templates & Notes -->
                    <div class="space-y-6 bg-gray-50/50 p-6 rounded-3xl border border-gray-100 h-full">
                        <div>
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="text-[10px] font-black uppercase text-gray-900 tracking-widest">Impression Templates</h3>
                                <button @click="checkCbcNormal" class="px-2 py-1 bg-green-100 text-green-700 text-[8px] font-black uppercase rounded hover:bg-green-200 transition-colors">Auto-Normal</button>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <button v-for="t in cbcTemplates" :key="t.name" @click="applyCbcTemplate(t)" class="px-3 py-1.5 bg-white border border-gray-200 rounded-xl text-[10px] font-bold text-gray-600 hover:border-red-300 hover:text-red-700 hover:shadow-sm transition-all text-left w-full flex justify-between items-center group">
                                    {{ t.name }}
                                    <PlusIcon class="w-3 h-3 opacity-0 group-hover:opacity-100 transition-opacity" />
                                </button>
                            </div>
                        </div>

                        <div class="flex-1">
                            <label class="text-[10px] font-black text-gray-500 uppercase mb-3 block">Clinical Summary (CBC Report)</label>
                            <textarea v-model="cbcForm.notes" rows="12" class="w-full border-gray-300 rounded-2xl text-xs shadow-sm focus:ring-red-500 font-mono leading-relaxed bg-white" placeholder="RBCs: ...\nWBCs: ...\nPlatelets: ..."></textarea>
                            <InputError :message="cbcForm.errors.notes" class="mt-1" />
                            <div v-if="Object.keys(cbcForm.errors).length > 0" class="mt-2 text-xs text-red-600 font-bold text-center">
                                {{ $t('Validation Errors Detected') }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer Actions -->
                <div class="mt-8 flex justify-end gap-3 border-t border-gray-100 pt-6">
                    <button @click="showCbcModal = false" class="px-6 py-2.5 text-sm font-black text-gray-400 uppercase tracking-widest hover:text-gray-600 transition-colors">
                        Cancel
                    </button>
                    <button @click="submitCbcResult" class="px-10 py-2.5 bg-red-600 text-white text-sm font-black rounded-xl shadow-lg shadow-red-200 hover:bg-red-700 hover:-translate-y-0.5 transition-all">
                        Validate & Save CBC
                    </button>
                </div>
            </div>
        </Modal>

        <Modal :show="showRejectActionModal" @close="showRejectActionModal=false" maxWidth="sm"> <div class="p-6"><h3 class="text-lg font-bold mb-4 text-red-600">Reject Result</h3><textarea v-model="rejectForm.reason" class="w-full border-gray-300 rounded-lg p-3" placeholder="Reason..."></textarea><div class="flex justify-end gap-3 mt-4"><button @click="showRejectActionModal=false" class="px-4 py-2 border rounded-lg">Cancel</button><button @click="confirmReject" class="px-4 py-2 bg-red-600 text-white rounded-lg">Confirm</button></div></div> </Modal>

        <Modal :show="showPreviewModal" @close="showPreviewModal=false" maxWidth="4xl"> <div class="h-[85vh] flex flex-col bg-gray-100"><div class="bg-white px-6 py-4 border-b flex justify-between items-center shadow-sm z-10"><h3 class="font-bold text-gray-800 text-lg flex items-center"><DocumentTextIcon class="w-5 h-5 mr-2 text-indigo-600"/> Preview</h3><button @click="showPreviewModal=false" class="text-gray-400 hover:text-gray-600"><XMarkIcon class="w-6 h-6"/></button></div><div class="flex-1 overflow-y-auto p-8"><div class="bg-white shadow-xl mx-auto max-w-[210mm] min-h-[297mm] transform scale-95 origin-top border border-gray-200"><ReviewReport v-if="previewPatient && previewData" :patient="previewPatient" :reportData="previewData" printMode="new"/></div></div></div> </Modal>

        <!-- Redesigned Lab History Sidebar Accordion -->
        <div v-if="showHistorySidebar" class="fixed inset-0 z-50 flex justify-end">
            <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm transition-opacity" @click="showHistorySidebar=false"></div>
            <div class="relative bg-white w-full max-w-xl h-full shadow-2xl p-0 flex flex-col animate-slide-in border-l border-slate-200">
                <div class="bg-gradient-to-r from-slate-900 to-indigo-900 text-white p-6 flex justify-between items-start shadow-md z-10">
                    <div class="flex items-center gap-4">
                        <div class="bg-white/20 p-2 rounded-xl backdrop-blur-sm"><UserIcon class="w-8 h-8"/></div>
                        <div>
                            <h2 class="text-2xl font-black">{{ historyPatient?.first_name }} {{ historyPatient?.last_name }}</h2>
                            <p class="text-sm text-indigo-200 mt-0.5 font-mono">UHID: {{ historyPatient?.uhid }}</p>
                        </div>
                    </div>
                    <button @click="showHistorySidebar=false" class="text-white/50 hover:text-white transition bg-white/10 hover:bg-white/20 p-2 rounded-full"><XMarkIcon class="w-6 h-6"/></button>
                </div>

                <div class="p-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between shadow-sm z-10 relative">
                    <div class="flex items-center gap-2 w-2/3">
                        <CalendarIcon class="w-5 h-5 text-slate-400"/>
                        <input type="date" v-model="historyDateFilter" class="w-full text-sm border-slate-300 rounded-lg shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-slate-700">
                    </div>
                    <button @click="historyDateFilter=''" class="text-xs font-bold text-slate-500 hover:text-slate-700 underline">{{ $t('Clear Filter') }}</button>
                </div>

                <div class="flex-1 overflow-y-auto p-6 space-y-4 bg-slate-50/50">
                    <div v-if="Object.keys(historyGroupedByDate).length === 0" class="text-center text-slate-400 py-20 flex flex-col items-center">
                        <ArchiveBoxIcon class="w-16 h-16 mb-4 opacity-20"/>
                        <p class="font-medium text-lg">{{ $t('No history records found.') }}</p>
                        <p class="text-sm">{{ $t('Try adjusting the date filter.') }}</p>
                    </div>

                    <div v-for="(orders, dateKey) in historyGroupedByDate" :key="dateKey" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden transition-all duration-300">

                        <!-- Accordion Header -->
                        <button @click="toggleDate(dateKey)" class="w-full flex items-center justify-between p-4 bg-slate-50/50 hover:bg-slate-50 transition border-b border-transparent" :class="{'border-slate-200 bg-slate-100': expandedDates.includes(dateKey)}">
                            <div class="flex items-center gap-3">
                                <div class="bg-indigo-100 text-indigo-700 p-2 rounded-lg font-bold shadow-inner">
                                    <CalendarIcon class="w-5 h-5"/>
                                </div>
                                <div class="text-left">
                                    <h4 class="font-black text-slate-800 text-base">{{ dateKey }}</h4>
                                    <p class="text-xs text-slate-500 font-medium">{{ orders.length }} {{ $t('Panels Processed') }}</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-4">
                                <span class="bg-slate-200 text-slate-600 text-[10px] font-bold px-2 py-1 rounded-md uppercase tracking-wider">{{ $t('Select') }}</span>
                                <ChevronDownIcon class="w-5 h-5 text-slate-400 transition-transform duration-300" :class="{'rotate-180': expandedDates.includes(dateKey)}"/>
                            </div>
                        </button>

                        <!-- Accordion Body -->
                        <div v-show="expandedDates.includes(dateKey)" class="p-4 bg-white border-t border-slate-100 divide-y divide-slate-50">
                            <div v-for="order in orders" :key="order.order_item_id" class="py-3 first:pt-0 last:pb-0">
                                <label class="flex items-start gap-4 cursor-pointer group">
                                    <div class="mt-1">
                                        <input type="checkbox" :value="order.order_item_id" v-model="selectedHistoryIds" class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 shadow-sm">
                                    </div>
                                    <div class="flex-1">
                                        <div class="flex justify-between items-center mb-2">
                                            <span class="font-bold text-slate-800 text-sm group-hover:text-indigo-700 transition">{{ order.panel_name }}</span>
                                            <span class="text-[10px] font-mono text-slate-400 bg-slate-50 px-1.5 py-0.5 rounded border border-slate-100">{{ order.verified_at.split(' ')[1] }} {{ order.verified_at.split(' ')[2] }}</span>
                                        </div>

                                        <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
                                            <table class="w-full text-xs text-left">
                                                <tbody>
                                                    <tr v-for="res in order.results" :key="res.id" class="border-b border-slate-100/50 last:border-0">
                                                        <td class="py-1.5 font-medium text-slate-600 w-1/2 truncate pr-2">{{ res.test_name }}</td>
                                                        <td class="py-1.5 whitespace-nowrap">
                                                            <span class="font-bold text-slate-900">{{ res.result_value }}</span>
                                                            <span class="text-[10px] text-slate-400 ml-1">{{ res.units }}</span>
                                                        </td>
                                                        <td class="py-1.5 text-right">
                                                            <span v-if="res.flag && res.flag !== 'Normal'" class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider" :class="res.flag.toLowerCase().includes('high') || res.flag.toLowerCase().includes('critical') ? 'bg-red-100 text-red-700 border border-red-200' : 'bg-amber-100 text-amber-700 border border-amber-200'">
                                                                {{ res.flag }}
                                                            </span>
                                                        </td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="p-6 bg-white border-t border-slate-200 shadow-[0_-10px_20px_-10px_rgba(0,0,0,0.05)] z-20">
                    <div class="flex justify-between items-center mb-4">
                        <span class="text-sm font-bold text-slate-600">{{ selectedHistoryIds.length }} {{ $t('Tests Selected') }}</span>
                        <button @click="selectedHistoryIds = []" class="text-xs font-bold text-indigo-600 hover:text-indigo-800 underline">{{ $t('Clear Selection') }}</button>
                    </div>
                    <button @click="printHistory" :disabled="selectedHistoryIds.length === 0" class="w-full bg-indigo-600 text-white py-4 rounded-xl font-black text-sm uppercase tracking-wider hover:bg-indigo-700 shadow-lg shadow-indigo-200 disabled:opacity-50 disabled:cursor-not-allowed flex justify-center items-center transition transform active:scale-[0.98]">
                        <PrinterIcon class="w-5 h-5 mr-2"/> {{ $t('Print Selected Reports') }}
                    </button>
                </div>
            </div>
        </div>

    </AuthenticatedLayout>
</template>

<style scoped> .tab-btn { @apply flex-1 py-4 text-sm font-medium text-center border-b-2 transition gap-2 border-transparent text-gray-500 hover:bg-gray-50 flex justify-center items-center; } .tab-btn.active { @apply font-bold bg-white border-blue-500 text-blue-600; } @keyframes slide-in { from { transform: translateX(100%); } to { transform: translateX(0); } } .animate-slide-in { animation: slide-in 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards; } </style>
