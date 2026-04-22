<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ConfirmationModal from '@/Components/ConfirmationModal.vue';
import PrintModal from '@/Components/PrintModal.vue';
import InvoiceHistoryModal from '@/Components/InvoiceHistoryModal.vue';
import AbnormalResultsSummary from '@/Components/AbnormalResultsSummary.vue';
import AiAssistantWidget from '@/Components/AiAssistantWidget.vue'; // Contextual AI
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ref, computed, onMounted } from 'vue';
import axios from 'axios';
import {
    BeakerIcon,
    HeartIcon,
    ClipboardDocumentListIcon,
    ArrowsRightLeftIcon,
    DocumentTextIcon,
    FilmIcon,
    PencilIcon,
    TrashIcon,
    PrinterIcon,
    BanknotesIcon,
    SparklesIcon,
    ClockIcon,
    UserIcon,
    ShieldCheckIcon,
    ArrowLeftIcon,
    ChevronDownIcon,
    ExclamationTriangleIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
  patient: Object,
});

// Safe Route Helper
const safeRoute = (name, ...params) => {
  try { return route(name, ...params); } catch (e) { return null; }
};

// State
const showConfirmModal = ref(false);
const showPrintModal = ref(false);
const showInvoiceHistoryModal = ref(false);
const pdfToPrint = ref('');
const activeTab = ref('summary'); // summary, clinical, history
const aiSummary = ref('Wait...');
const isLoadingAi = ref(false);
const isAiExpanded = ref(false);

const isRTL = computed(() => usePage().props.locale === 'ar');

// AI Summary Generator
const generateAiSummary = async () => {
    isLoadingAi.value = true;
    try {
        const { data } = await axios.post(route('api.ai.ask'), {
            prompt: `Generate a concise medical summary for patient UHID #${props.patient.id}, Age: ${props.patient.age_display}. Recent vitals: ${JSON.stringify(latestVital.value)}. Highlight any abnormal trends.`,
            type: 'summary',
            patient_id: props.patient.id
        });
        aiSummary.value = data.answer;
    } catch (e) {
        aiSummary.value = "AI Service Unavailable.";
    } finally {
        isLoadingAi.value = false;
    }
};

const formatAiMessage = (text) => {
    if (!text) return '';
    let formatted = text;
    
    // 1. Headers: ## CATEGORY
    formatted = formatted.replace(/^## (.*?)$/gm, '<div class="mt-6 mb-3 flex items-center gap-2"><div class="h-px bg-indigo-100 flex-1"></div><h4 class="text-indigo-600 font-black uppercase tracking-[0.2em] text-[10px] whitespace-nowrap">$1</h4><div class="h-px bg-indigo-100 flex-1"></div></div>');
    
    // 2. Bold: **text**
    formatted = formatted.replace(/\*\*(.*?)\*\*/g, '<strong class="text-slate-900 font-black">$1</strong>');
    
    // 3. Abnormal Warnings (Pale Red/Yellow): [WARN: text]
    formatted = formatted.replace(/\[WARN:(.*?)\]/g, '<span class="bg-amber-50 text-amber-900 px-2 py-0.5 rounded-lg font-black border border-amber-200 text-xs shadow-sm ring-1 ring-amber-500/10 mx-0.5">$1</span>');
    
    // 4. Patient Identity markers
    formatted = formatted.replace(/\[PATIENT:(.*?)\]/g, '<span class="text-indigo-800 font-black bg-indigo-50 px-1.5 rounded">$1</span>');

    // 5. Structure & Justification
    const paragraphs = formatted.split('\n\n').filter(p => p.trim());
    return paragraphs.map(p => {
        // If it looks like a header (starts with div), don't justify as much
        if (p.includes('text-indigo-600')) return p;
        return `<p class="mb-4 text-justify text-slate-700 leading-relaxed font-medium antialiased">${p.replace(/\n/g, '<br>')}</p>`;
    }).join('');
};

onMounted(() => {
    generateAiSummary();
});

const openPrintModal = () => {
  showPrintModal.value = true;
};

const deletePatient = () => router.delete(route('patients.destroy', props.patient.id));

// Helpers
const formatDate = (d) => d ? new Date(d).toLocaleDateString() : 'N/A';
const formatTime = (d) => d ? new Date(d).toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'}) : '';

// Computed Data
const primaryInsurance = computed(() => props.patient.insurance_policies?.[0] || null);
const allVitals = computed(() => (props.patient?.vitals || []).sort((a, b) => new Date(b.created_at) - new Date(a.created_at)));
const latestVital = computed(() => allVitals.value[0] || null);

// History Computeds (Simplified)
const history = computed(() => {
    const list = [];
    props.patient.orders?.forEach(o => {
        o.items?.forEach(i => {
            list.push({
                type: i.service ? i.service.department : 'General',
                name: i.service ? i.service.name : (i.item_name || 'External Item'),
                date: i.created_at,
                status: i.status,
                id: i.id
            });
        });
    });
    return list.sort((a,b) => new Date(b.date) - new Date(a.date));
});

</script>

<template>
  <Head :title="`${patient.first_name} ${patient.last_name}`" />

  <AuthenticatedLayout>
    <div class="min-h-screen bg-slate-50/50 pb-20">

        <!-- Header Profile Card -->
        <div class="bg-white border-b border-slate-200 sticky top-0 z-20 shadow-sm">
            <div class="max-w-7xl mx-auto px-6 py-4">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                    <div class="flex items-center gap-5">
                        <div class="h-16 w-16 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center text-white text-2xl font-black shadow-lg shadow-indigo-500/20">
                            {{ patient.first_name[0] }}
                        </div>
                        <div :class="isRTL ? 'text-right' : 'text-left'">
                            <h1 class="text-2xl font-black text-slate-800 tracking-tight">{{ patient.first_name }} {{ patient.last_name }}</h1>
                            <div class="flex items-center gap-3 text-sm text-slate-500 font-medium mt-1">
                                <span class="bg-slate-100 px-2 py-0.5 rounded border border-slate-200 font-mono text-xs">{{ patient.uhid }}</span>
                                <span>{{ $t(patient.gender) }}</span>
                                <span class="w-1 h-1 rounded-full bg-slate-300"></span>
                                <span>{{ patient.age_display || patient.age + ' ' + $t('Yrs') }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center flex-wrap gap-2 md:gap-3 w-full md:w-auto mt-4 md:mt-0 justify-center sm:justify-start">
                        <Link :href="route('patients.index')" class="p-2 text-slate-400 hover:text-indigo-600 hover:bg-slate-50 rounded-lg transition" :title="$t('Back to List')">
                            <ArrowLeftIcon class="w-6 h-6" :class="isRTL ? 'rotate-180' : ''"/>
                        </Link>
                        <button @click="showInvoiceHistoryModal = true" class="p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-50 rounded-lg transition" :title="$t('Invoices')">
                            <BanknotesIcon class="w-6 h-6"/>
                        </button>
                        <Link :href="route('patients.edit', patient.id)" class="p-2 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition" :title="$t('Edit')">
                            <PencilIcon class="w-6 h-6"/>
                        </Link>
                        <button @click="showConfirmModal = true" class="p-2 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition" :title="$t('Delete')">
                            <TrashIcon class="w-6 h-6"/>
                        </button>
                        <div class="hidden sm:block h-8 w-px bg-slate-200 mx-1 md:mx-2"></div>
                        <button @click="openPrintModal" class="bg-slate-900 text-white px-4 py-2 rounded-xl text-sm font-bold shadow-lg hover:bg-black transition flex items-center w-full sm:w-auto justify-center mt-2 sm:mt-0">
                            <PrinterIcon class="w-4 h-4 me-2"/> {{ $t('Reports') }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="max-w-7xl mx-auto px-6 mt-2 flex gap-6 text-sm font-bold text-slate-500">
                <button @click="activeTab='summary'" class="pb-3 border-b-2 transition" :class="activeTab==='summary' ? 'text-indigo-600 border-indigo-600' : 'border-transparent hover:text-slate-700'">{{ $t('Overview') }}</button>
                <button @click="activeTab='clinical'" class="pb-3 border-b-2 transition" :class="activeTab==='clinical' ? 'text-indigo-600 border-indigo-600' : 'border-transparent hover:text-slate-700'">{{ $t('Clinical History') }}</button>
                <button @click="activeTab='history'" class="pb-3 border-b-2 transition" :class="activeTab==='history' ? 'text-indigo-600 border-indigo-600' : 'border-transparent hover:text-slate-700'">{{ $t('Timeline') }}</button>
            </div>
        </div>

        <div class="max-w-7xl mx-auto px-6 py-8 space-y-8" :dir="isRTL ? 'rtl' : 'ltr'">

            <div v-if="activeTab === 'summary'" class="grid grid-cols-1 lg:grid-cols-3 gap-8">

                <!-- Left Column -->
                <div class="space-y-6 lg:col-span-2">

                    <!-- AI Summary -->
                    <div class="bg-white rounded-3xl border border-indigo-100 shadow-sm relative overflow-hidden transition-all duration-500 ease-[cubic-bezier(0.4,0,0.2,1)]"
                         :class="isAiExpanded ? 'max-h-[2000px]' : 'max-h-[300px]'">
                        
                        <!-- Premium Background Glow -->
                        <div class="absolute top-0 right-0 p-4 opacity-[0.03] pointer-events-none">
                            <SparklesIcon class="w-64 h-64 text-indigo-600"/>
                        </div>

                        <div class="p-8">
                            <div class="flex justify-between items-center mb-6">
                                <h3 class="font-black text-indigo-900 flex items-center text-lg tracking-tight">
                                    <div class="w-8 h-8 rounded-lg bg-indigo-600 flex items-center justify-center me-3 shadow-lg shadow-indigo-200">
                                        <SparklesIcon class="w-5 h-5 text-white"/>
                                    </div>
                                    {{ $t('AI Clinical Insight') }}
                                </h3>
                                <div v-if="!isLoadingAi" class="flex items-center gap-2">
                                    <span class="text-[10px] font-black uppercase tracking-widest text-indigo-400 bg-indigo-50 px-2 py-1 rounded">DeepSeek V3</span>
                                </div>
                            </div>

                            <div v-if="isLoadingAi" class="space-y-4">
                                <div class="h-4 bg-slate-100 rounded-full w-3/4 animate-pulse"></div>
                                <div class="h-4 bg-slate-100 rounded-full w-full animate-pulse"></div>
                                <div class="h-4 bg-slate-100 rounded-full w-5/6 animate-pulse"></div>
                            </div>

                            <div v-else class="relative">
                                <div class="max-w-none text-slate-700 space-y-4"
                                     :class="{ 'line-clamp-6': !isAiExpanded }"
                                     v-html="formatAiMessage(aiSummary)">
                                </div>

                                <!-- Fade effect when collapsed -->
                                <div v-if="!isAiExpanded && aiSummary.length > 300" 
                                     class="absolute bottom-0 left-0 right-0 h-24 bg-gradient-to-t from-white to-transparent pointer-events-none"></div>
                            </div>

                            <div v-if="!isLoadingAi && aiSummary.length > 300" class="mt-6 flex justify-center">
                                <button @click="isAiExpanded = !isAiExpanded" 
                                        class="group flex items-center gap-2 px-6 py-2.5 rounded-2xl bg-indigo-50 text-indigo-700 text-xs font-black uppercase tracking-widest hover:bg-indigo-600 hover:text-white transition-all duration-300 shadow-sm border border-indigo-100">
                                    {{ isAiExpanded ? $t('Show Less') : $t('Read Full Analysis') }}
                                    <ChevronDownIcon class="w-4 h-4 transition-transform duration-500" :class="{ 'rotate-180': isAiExpanded }"/>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Abnormal Results (Component) -->
                    <AbnormalResultsSummary :patient-id="patient.id" />

                    <!-- Vitals Chart (Simplified) -->
                    <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm">
                        <div class="flex justify-between items-center mb-6">
                            <h3 class="font-bold text-slate-800 flex items-center"><HeartIcon class="w-5 h-5 me-2 text-rose-500"/> {{ $t('Latest Vitals') }}</h3>
                            <span class="text-xs text-slate-400" v-if="latestVital">{{ formatDate(latestVital.created_at) }}</span>
                        </div>

                        <div v-if="latestVital" class="grid grid-cols-2 md:grid-cols-4 gap-4 text-center">
                            <div class="p-4 bg-rose-50 rounded-2xl">
                                <span class="block text-xs font-bold text-rose-400 uppercase">BP</span>
                                <span class="text-xl font-black text-rose-600">{{ latestVital.bp_systolic }}/{{ latestVital.bp_diastolic }}</span>
                            </div>
                            <div class="p-4 bg-blue-50 rounded-2xl">
                                <span class="block text-xs font-bold text-blue-400 uppercase">Pulse</span>
                                <span class="text-xl font-black text-blue-600">{{ latestVital.heart_rate }}</span>
                            </div>
                            <div class="p-4 bg-amber-50 rounded-2xl">
                                <span class="block text-xs font-bold text-amber-400 uppercase">Temp</span>
                                <span class="text-xl font-black text-amber-600">{{ latestVital.temperature_celsius }}°</span>
                            </div>
                            <div class="p-4 bg-emerald-50 rounded-2xl">
                                <span class="block text-xs font-bold text-emerald-400 uppercase">SpO2</span>
                                <span class="text-xl font-black text-emerald-600">{{ latestVital.oxygen_saturation }}%</span>
                            </div>
                        </div>
                        <div v-else class="text-center py-8 text-slate-400 text-sm italic">No vitals recorded.</div>
                    </div>

                </div>

                <!-- Right Column -->
                <div class="space-y-6">

                    <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm">
                        <h3 class="font-bold text-slate-800 mb-4 text-sm uppercase tracking-wider">{{ $t('Details') }}</h3>
                        <dl class="space-y-3 text-sm">
                            <div class="flex flex-col sm:flex-row justify-between py-1 border-b border-slate-50"><dt class="text-slate-500">{{ $t('Phone') }}</dt><dd class="font-medium text-slate-800">{{ patient.primary_phone || '--' }}</dd></div>
                            <div class="flex flex-col sm:flex-row justify-between py-1 border-b border-slate-50"><dt class="text-slate-500">{{ $t('Email') }}</dt><dd class="font-medium text-slate-800 truncate" :class="isRTL ? 'text-left' : 'text-right'">{{ patient.email || '--' }}</dd></div>
                            <div class="flex flex-col sm:flex-row justify-between py-1 border-b border-slate-50"><dt class="text-slate-500">{{ $t('Blood Group') }}</dt><dd class="font-black text-red-600 bg-red-50 px-2 rounded">{{ patient.blood_group || '?' }}</dd></div>
                            <div class="flex flex-col sm:flex-row justify-between py-1 border-b border-slate-50"><dt class="text-slate-500">{{ $t('Address') }}</dt><dd class="font-medium text-slate-800 break-words max-w-full sm:max-w-[200px]" :class="isRTL ? 'text-left' : 'text-right'">{{ patient.address || '--' }}</dd></div>
                        </dl>
                    </div>

                    <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm">
                        <h3 class="font-bold text-slate-800 mb-4 text-sm uppercase tracking-wider flex items-center">
                            <ShieldCheckIcon class="w-4 h-4 me-2 text-emerald-500"/> {{ $t('Insurance') }}
                        </h3>
                        <div v-if="primaryInsurance" class="bg-emerald-50 p-4 rounded-xl border border-emerald-100">
                            <p class="font-bold text-emerald-900">{{ primaryInsurance.provider.name }}</p>
                            <p class="text-xs text-emerald-600 mt-1 font-mono">#{{ primaryInsurance.policy_number }}</p>
                            <p class="text-xs text-emerald-600 mt-2">Exp: {{ formatDate(primaryInsurance.end_date) }}</p>
                        </div>
                        <p v-else class="text-sm text-slate-400 italic">{{ $t('No active insurance.') }}</p>
                    </div>

                    <!-- Allergies Card -->
                    <div class="bg-white p-6 rounded-3xl border border-rose-100 shadow-sm bg-gradient-to-br from-white to-rose-50/30">
                        <h3 class="font-bold text-rose-800 mb-4 text-sm uppercase tracking-wider flex items-center">
                            <div class="w-6 h-6 rounded bg-rose-100 flex items-center justify-center me-2">
                                <ExclamationTriangleIcon class="w-4 h-4 text-rose-600"/>
                            </div>
                            {{ $t('Allergies') }}
                        </h3>
                        <div v-if="patient.allergies && patient.allergies.length" class="space-y-2">
                            <div v-for="(alg, i) in patient.allergies" :key="i" class="bg-white px-3 py-2 rounded-xl border border-rose-200 text-sm font-bold text-rose-700 shadow-sm flex items-center gap-2">
                                <div class="w-1.5 h-1.5 rounded-full bg-rose-500"></div>
                                {{ typeof alg === 'string' ? alg : (alg.name || alg) }}
                            </div>
                        </div>
                        <div v-else class="text-center py-4 text-slate-400 text-xs italic bg-slate-50 rounded-2xl border border-dashed border-slate-200 uppercase tracking-widest font-black">
                            {{ $t('No Known Allergies') }}
                        </div>
                    </div>

                </div>
            </div>

            <div v-if="activeTab === 'clinical'" class="bg-white p-8 rounded-3xl border border-slate-200 shadow-sm space-y-6">
                <h3 class="font-bold text-lg mb-6 flex items-center text-slate-800">
                    <ClipboardDocumentListIcon class="w-5 h-5 me-3 text-indigo-500"/>
                    {{ $t('Clinical History & Notes') }}
                </h3>
                
                <div v-if="patient.clinical_notes && patient.clinical_notes.length > 0" class="space-y-4">
                    <div v-for="note in patient.clinical_notes" :key="note.id" class="p-5 border border-slate-100 bg-slate-50 rounded-2xl hover:bg-slate-100 transition shadow-sm">
                        <div class="flex justify-between items-center mb-3">
                            <span class="text-xs font-bold text-indigo-600 uppercase tracking-wide bg-indigo-50 px-2 py-1 rounded">{{ $t(note.note_type || 'Clinical Note') }}</span>
                            <span class="text-xs font-medium text-slate-400 flex items-center">
                                <ClockIcon class="w-4 h-4 me-1"/> {{ formatDate(note.created_at) }}
                            </span>
                        </div>
                        <p class="text-slate-700 text-sm leading-relaxed whitespace-pre-wrap">{{ note.content }}</p>
                    </div>
                </div>
                
                <div v-else class="text-center py-10">
                    <DocumentTextIcon class="w-12 h-12 mx-auto text-slate-300 mb-3"/>
                    <p class="text-slate-500 font-medium">{{ $t('No clinical history or notes found for this patient.') }}</p>
                </div>
            </div>

            <div v-if="activeTab === 'history'" class="bg-white p-8 rounded-3xl border border-slate-200 shadow-sm">
                <h3 class="font-bold text-lg mb-6 flex items-center text-slate-800">
                    <ClockIcon class="w-5 h-5 me-3 text-indigo-500"/> {{ $t('Patient Timeline') }}
                </h3>
                <div class="space-y-6 relative border-s-2 border-slate-100 ms-3">
                    <div v-for="event in history" :key="event.id" class="ps-8 relative group">
                        <div class="absolute -inline-start-[9px] top-1 w-4 h-4 bg-white border-4 rounded-full transition group-hover:scale-125"
                             :class="{
                                 'border-indigo-500': event.type === 'Laboratory',
                                 'border-emerald-500': event.type === 'Pharmacy',
                                 'border-amber-500': event.type === 'Radiology'
                             }"></div>
                        <div class="flex justify-between items-start">
                            <div :class="isRTL ? 'text-right' : 'text-left'">
                                <span class="text-xs font-bold uppercase tracking-wider mb-1 block"
                                      :class="{
                                         'text-indigo-500': event.type === 'Laboratory',
                                         'text-emerald-500': event.type === 'Pharmacy',
                                         'text-amber-500': event.type === 'Radiology'
                                      }">{{ $t(event.type) }}</span>
                                <h4 class="font-bold text-slate-800">{{ event.name }}</h4>
                            </div>
                            <div :class="isRTL ? 'text-left' : 'text-right'">
                                <span class="text-xs font-medium text-slate-400">{{ formatDate(event.date) }}</span>
                                <div class="mt-1">
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-500 uppercase">{{ $t(event.status) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div v-if="history.length === 0" class="ps-8 text-slate-400 italic">No history events found.</div>
                </div>
            </div>

        </div>

        <PrintModal
            :show="showPrintModal"
            :patient-id="patient.id"
            :available-tests="history.filter(h => h.type === 'Laboratory')"
            @close="showPrintModal=false"
        />
        <ConfirmationModal :show="showConfirmModal" title="Delete Patient" message="Are you sure? This cannot be undone." @confirm="deletePatient" @cancel="showConfirmModal=false"/>
        <InvoiceHistoryModal :show="showInvoiceHistoryModal" :patient="patient" @close="showInvoiceHistoryModal=false"/>

    </div>
  </AuthenticatedLayout>
</template>
