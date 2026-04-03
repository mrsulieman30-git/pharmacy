<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ConfirmationModal from '@/Components/ConfirmationModal.vue';
import PrintModal from '@/Components/PrintModal.vue';
import InvoiceHistoryModal from '@/Components/InvoiceHistoryModal.vue';
import AbnormalResultsSummary from '@/Components/AbnormalResultsSummary.vue';
import AiAssistantWidget from '@/Components/AiAssistantWidget.vue'; // Contextual AI
import { Head, Link, router } from '@inertiajs/vue3';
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
    ArrowLeftIcon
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
const aiSummary = ref('Loading AI Analysis...');
const isLoadingAi = ref(false);

// AI Summary Generator
const generateAiSummary = async () => {
    isLoadingAi.value = true;
    try {
        const { data } = await axios.post(route('api.ai.ask'), {
            prompt: `Generate a concise medical summary for patient ${props.patient.first_name}, Age: ${props.patient.age_display}. Recent vitals: ${JSON.stringify(latestVital.value)}. Highlight any abnormal trends.`,
            type: 'general'
        });
        aiSummary.value = data.answer;
    } catch (e) {
        aiSummary.value = "AI Service Unavailable.";
    } finally {
        isLoadingAi.value = false;
    }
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
                        <div>
                            <h1 class="text-2xl font-black text-slate-800 tracking-tight">{{ patient.first_name }} {{ patient.last_name }}</h1>
                            <div class="flex items-center gap-3 text-sm text-slate-500 font-medium mt-1">
                                <span class="bg-slate-100 px-2 py-0.5 rounded border border-slate-200 font-mono text-xs">{{ patient.uhid }}</span>
                                <span>{{ patient.gender }}</span>
                                <span class="w-1 h-1 rounded-full bg-slate-300"></span>
                                <span>{{ patient.age_display || patient.age + ' Yrs' }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-3">
                        <Link :href="route('patients.index')" class="p-2 text-slate-400 hover:text-indigo-600 hover:bg-slate-50 rounded-lg transition mr-1" title="Back to List">
                            <ArrowLeftIcon class="w-6 h-6"/>
                        </Link>
                        <button @click="showInvoiceHistoryModal = true" class="p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-50 rounded-lg transition" title="Invoices">
                            <BanknotesIcon class="w-6 h-6"/>
                        </button>
                        <Link :href="route('patients.edit', patient.id)" class="p-2 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition" title="Edit">
                            <PencilIcon class="w-6 h-6"/>
                        </Link>
                        <button @click="showConfirmModal = true" class="p-2 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition" title="Delete">
                            <TrashIcon class="w-6 h-6"/>
                        </button>
                        <div class="h-8 w-px bg-slate-200 mx-2"></div>
                        <button @click="openPrintModal" class="bg-slate-900 text-white px-4 py-2 rounded-xl text-sm font-bold shadow-lg hover:bg-black transition flex items-center">
                            <PrinterIcon class="w-4 h-4 mr-2"/> Reports
                        </button>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="max-w-7xl mx-auto px-6 mt-2 flex gap-6 text-sm font-bold text-slate-500">
                <button @click="activeTab='summary'" class="pb-3 border-b-2 transition" :class="activeTab==='summary' ? 'text-indigo-600 border-indigo-600' : 'border-transparent hover:text-slate-700'">Overview</button>
                <button @click="activeTab='clinical'" class="pb-3 border-b-2 transition" :class="activeTab==='clinical' ? 'text-indigo-600 border-indigo-600' : 'border-transparent hover:text-slate-700'">Clinical History</button>
                <button @click="activeTab='history'" class="pb-3 border-b-2 transition" :class="activeTab==='history' ? 'text-indigo-600 border-indigo-600' : 'border-transparent hover:text-slate-700'">Timeline</button>
            </div>
        </div>

        <div class="max-w-7xl mx-auto px-6 py-8 space-y-8">

            <div v-if="activeTab === 'summary'" class="grid grid-cols-1 lg:grid-cols-3 gap-8">

                <!-- Left Column -->
                <div class="space-y-6 lg:col-span-2">

                    <!-- AI Summary -->
                    <div class="bg-gradient-to-br from-indigo-50 to-white p-6 rounded-3xl border border-indigo-100 shadow-sm relative overflow-hidden">
                        <div class="absolute top-0 right-0 p-4 opacity-5"><SparklesIcon class="w-32 h-32 text-indigo-600"/></div>
                        <h3 class="font-black text-indigo-900 flex items-center mb-3">
                            <SparklesIcon class="w-5 h-5 mr-2 text-indigo-600"/> AI Clinical Summary
                        </h3>
                        <div v-if="isLoadingAi" class="animate-pulse space-y-2">
                            <div class="h-4 bg-indigo-200 rounded w-3/4"></div>
                            <div class="h-4 bg-indigo-200 rounded w-full"></div>
                        </div>
                        <p v-else class="text-indigo-800 text-sm leading-relaxed relative z-10 whitespace-pre-line">{{ aiSummary }}</p>
                    </div>

                    <!-- Abnormal Results (Component) -->
                    <AbnormalResultsSummary :patient-id="patient.id" />

                    <!-- Vitals Chart (Simplified) -->
                    <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm">
                        <div class="flex justify-between items-center mb-6">
                            <h3 class="font-bold text-slate-800 flex items-center"><HeartIcon class="w-5 h-5 mr-2 text-rose-500"/> Latest Vitals</h3>
                            <span class="text-xs text-slate-400" v-if="latestVital">{{ formatDate(latestVital.created_at) }}</span>
                        </div>

                        <div v-if="latestVital" class="grid grid-cols-4 gap-4 text-center">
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
                        <h3 class="font-bold text-slate-800 mb-4 text-sm uppercase tracking-wider">Details</h3>
                        <dl class="space-y-3 text-sm">
                            <div class="flex justify-between"><dt class="text-slate-500">Phone</dt><dd class="font-medium text-slate-800">{{ patient.primary_phone || '--' }}</dd></div>
                            <div class="flex justify-between"><dt class="text-slate-500">Email</dt><dd class="font-medium text-slate-800 truncate w-40 text-right">{{ patient.email || '--' }}</dd></div>
                            <div class="flex justify-between"><dt class="text-slate-500">Blood Group</dt><dd class="font-black text-red-600 bg-red-50 px-2 rounded">{{ patient.blood_group || '?' }}</dd></div>
                            <div class="flex justify-between"><dt class="text-slate-500">Address</dt><dd class="font-medium text-slate-800 text-right max-w-[150px]">{{ patient.address || '--' }}</dd></div>
                        </dl>
                    </div>

                    <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm">
                        <h3 class="font-bold text-slate-800 mb-4 text-sm uppercase tracking-wider flex items-center">
                            <ShieldCheckIcon class="w-4 h-4 mr-2 text-emerald-500"/> Insurance
                        </h3>
                        <div v-if="primaryInsurance" class="bg-emerald-50 p-4 rounded-xl border border-emerald-100">
                            <p class="font-bold text-emerald-900">{{ primaryInsurance.provider.name }}</p>
                            <p class="text-xs text-emerald-600 mt-1 font-mono">#{{ primaryInsurance.policy_number }}</p>
                            <p class="text-xs text-emerald-600 mt-2">Exp: {{ formatDate(primaryInsurance.end_date) }}</p>
                        </div>
                        <p v-else class="text-sm text-slate-400 italic">No active insurance.</p>
                    </div>

                </div>
            </div>

            <div v-if="activeTab === 'clinical'" class="bg-white p-8 rounded-3xl border border-slate-200 shadow-sm space-y-6">
                <h3 class="font-bold text-lg mb-6 flex items-center text-slate-800">
                    <ClipboardDocumentListIcon class="w-5 h-5 mr-3 text-indigo-500"/>
                    Clinical History & Notes
                </h3>
                
                <div v-if="patient.clinical_notes && patient.clinical_notes.length > 0" class="space-y-4">
                    <div v-for="note in patient.clinical_notes" :key="note.id" class="p-5 border border-slate-100 bg-slate-50 rounded-2xl hover:bg-slate-100 transition shadow-sm">
                        <div class="flex justify-between items-center mb-3">
                            <span class="text-xs font-bold text-indigo-600 uppercase tracking-wide bg-indigo-50 px-2 py-1 rounded">{{ note.note_type || 'Clinical Note' }}</span>
                            <span class="text-xs font-medium text-slate-400 flex items-center">
                                <ClockIcon class="w-4 h-4 mr-1"/> {{ formatDate(note.created_at) }}
                            </span>
                        </div>
                        <p class="text-slate-700 text-sm leading-relaxed whitespace-pre-wrap">{{ note.content }}</p>
                    </div>
                </div>
                
                <div v-else class="text-center py-10">
                    <DocumentTextIcon class="w-12 h-12 mx-auto text-slate-300 mb-3"/>
                    <p class="text-slate-500 font-medium">No clinical history or notes found for this patient.</p>
                </div>
            </div>

            <div v-if="activeTab === 'history'" class="bg-white p-8 rounded-3xl border border-slate-200 shadow-sm">
                <h3 class="font-bold text-lg mb-6 flex items-center text-slate-800">
                    <ClockIcon class="w-5 h-5 mr-3 text-indigo-500"/> Patient Timeline
                </h3>
                <div class="space-y-6 relative border-l-2 border-slate-100 ml-3">
                    <div v-for="event in history" :key="event.id" class="pl-8 relative group">
                        <div class="absolute -left-[9px] top-1 w-4 h-4 bg-white border-4 rounded-full transition group-hover:scale-125"
                             :class="{
                                 'border-indigo-500': event.type === 'Laboratory',
                                 'border-emerald-500': event.type === 'Pharmacy',
                                 'border-amber-500': event.type === 'Radiology'
                             }"></div>
                        <div class="flex justify-between items-start">
                            <div>
                                <span class="text-xs font-bold uppercase tracking-wider mb-1 block"
                                      :class="{
                                         'text-indigo-500': event.type === 'Laboratory',
                                         'text-emerald-500': event.type === 'Pharmacy',
                                         'text-amber-500': event.type === 'Radiology'
                                      }">{{ event.type }}</span>
                                <h4 class="font-bold text-slate-800">{{ event.name }}</h4>
                            </div>
                            <div class="text-right">
                                <span class="text-xs font-medium text-slate-400">{{ formatDate(event.date) }}</span>
                                <div class="mt-1">
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-500 uppercase">{{ event.status }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div v-if="history.length === 0" class="pl-8 text-slate-400 italic">No history events found.</div>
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
