<script setup>
import { ref, computed, onMounted, watch, nextTick } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { 
    SparklesIcon, 
    XMarkIcon, 
    PaperAirplaneIcon, 
    PaperClipIcon,
    DocumentIcon,
    PhotoIcon,
    ArrowUpTrayIcon,
    AdjustmentsHorizontalIcon,
    UserIcon,
    XCircleIcon,
    ChevronDownIcon,
    BeakerIcon,
    CalendarDaysIcon,
    CubeIcon,
    ClipboardDocumentListIcon,
    ChartBarIcon,
    ShieldExclamationIcon,
    Bars3CenterLeftIcon,
    TrashIcon
} from '@heroicons/vue/24/solid';
import { 
    UserIcon as UserIconOutline,
    DocumentTextIcon as DocumentOutline,
    ClockIcon
} from '@heroicons/vue/24/outline';
import axios from 'axios';

const page = usePage();
const user = computed(() => page.props.auth?.user);
const userRole = computed(() => (user.value?.role || '').toLowerCase());

// RTL Detection
const isRTL = computed(() => {
    const locale = page.props.locale || 'en';
    if (locale === 'ar') return true;
    const lastAiMsg = messages.value.filter(m => m.role === 'ai').pop();
    if (lastAiMsg && /[\u0600-\u06FF]/.test(lastAiMsg.text)) return true;
    return false;
});

const isOpen = ref(false);
const showShortcuts = ref(false); 
const messages = ref([]);
const input = ref('');
const isLoading = ref(false);
const isHistoryLoading = ref(false);
const selectedModel = ref('v3');
const messagesContainer = ref(null);

// File Upload
const fileInput = ref(null);
const isUploading = ref(false);
const attachedFile = ref(null);

// Patient context
const linkedPatientId = ref(null);
const linkedPatientLabel = ref('');
const patientContextEnabled = ref(false);

const models = [
    { id: 'v3', name: 'Standard (v3)', icon: SparklesIcon },
    { id: 'r1', name: 'Advanced Reasoning (R1)', icon: ChartBarIcon }
];

function detectPatientFromRoute() {
    // 1. Check if logged in user is a patient
    const isPatient = user.value?.role?.toLowerCase() === 'patient';
    
    if (isPatient && user.value?.id) {
        linkedPatientId.value = user.value.id; // Correct assuming patient ID is same as user ID or fetched. 
        // Actually, in this system, Patients have a separate table. 
        // Let's check where the patient ID is stored in the user object.
        // Usually it's in page.props.auth.user.patient_id or similar.
    }

    const path = window.location.pathname;
    const match = path.match(/\/patients\/(\d+)/);
    if (match) {
        linkedPatientId.value = parseInt(match[1]);
        linkedPatientLabel.value = `UHID #${match[1]}`;
        patientContextEnabled.value = true;
    } else if (isPatient && page.props.auth.user.patient_id) {
        linkedPatientId.value = page.props.auth.user.patient_id;
        linkedPatientLabel.value = `My Health Data`;
        patientContextEnabled.value = true;
    } else {
        linkedPatientId.value = null;
        linkedPatientLabel.value = '';
        patientContextEnabled.value = false;
    }
}

async function fetchHistory() {
    isHistoryLoading.value = true;
    try {
        const { data } = await axios.get(route('api.ai.history'), {
            params: { patient_id: linkedPatientId.value }
        });
        messages.value = data.messages.length > 0 ? data.messages : [
            { role: 'ai', text: 'Hello! I am your AI Clinical Assistant. How can I help you today?' }
        ];
    } catch (e) {
        console.error('Failed to fetch AI history', e);
        messages.value = [{ role: 'ai', text: 'History unavailable. How can I help you today?' }];
    } finally {
        isHistoryLoading.value = false;
        nextTick(scrollToBottom);
    }
}

async function clearHistory() {
    if (!confirm('Are you sure you want to clear this conversation history?')) return;
    try {
        await axios.post(route('api.ai.clear-history'), {
            patient_id: linkedPatientId.value
        });
        messages.value = [{ role: 'ai', text: 'Conversation cleared. How can I help you today?' }];
    } catch (e) {
        alert('Failed to clear history.');
    }
}

function unlinkPatient() {
    patientContextEnabled.value = false;
    linkedPatientId.value = null;
    linkedPatientLabel.value = '';
    fetchHistory();
}

const toggle = () => {
    isOpen.value = !isOpen.value;
    if (isOpen.value) {
        detectPatientFromRoute();
        fetchHistory();
    }
};

watch(() => window.location.pathname, () => {
    if (isOpen.value) {
        const oldId = linkedPatientId.value;
        detectPatientFromRoute();
        if (oldId !== linkedPatientId.value) {
            fetchHistory();
        }
    }
});

const quickActions = computed(() => {
    const actions = [];
    const r = userRole.value;

    if (patientContextEnabled.value && linkedPatientId.value) {
        if (['doctor', 'nurse', 'admin', 'super admin'].includes(r)) {
            actions.push({ id: 'patient_context', icon: UserIcon, label: 'Summary', color: 'text-blue-600' });
            actions.push({ id: 'drug_suggest', icon: ShieldExclamationIcon, label: 'Drug Check', color: 'text-red-600' });
            actions.push({ id: 'appointment_request', icon: CalendarDaysIcon, label: 'Book Appt', color: 'text-cyan-600' });
        }
        if (['doctor', 'nurse', 'admin', 'super admin', 'reception', 'receptionist'].includes(r)) {
            actions.push({ id: 'appointments', icon: CalendarDaysIcon, label: 'History', color: 'text-indigo-600' });
        }
        if (['doctor', 'nurse', 'lab technician', 'laboratory', 'admin', 'super admin'].includes(r)) {
            actions.push({ id: 'lab_summary', icon: BeakerIcon, label: 'Lab Results', color: 'text-emerald-600' });
        }
    }

    if (['lab technician', 'laboratory', 'pharmacist', 'pharmacy', 'admin', 'super admin'].includes(r)) {
        actions.push({ id: 'inventory', icon: CubeIcon, label: 'Stock Levels', color: 'text-amber-600' });
    }
    
    actions.push({ id: 'availability', icon: Bars3CenterLeftIcon, label: 'Availability', color: 'text-sky-600' });
    actions.push({ id: 'services', icon: ClipboardDocumentListIcon, label: 'Price List', color: 'text-purple-600' });

    return actions;
});

async function triggerQuickAction(action) {
    let prompt = '';
    let type = action.id;

    switch (action.id) {
        case 'patient_context': prompt = 'Clinical summary please.'; break;
        case 'appointments': prompt = 'Show appointment history.'; break;
        case 'lab_summary': prompt = 'Recent lab findings.'; break;
        case 'drug_suggest': prompt = 'Suggest meds & check interactions.'; break;
        case 'inventory': prompt = 'Hospital inventory status.'; break;
        case 'services': prompt = 'Available services catalogue.'; break;
        case 'availability': prompt = 'Who is available now?'; break;
        case 'appointment_request': prompt = 'I want to book an appointment.'; break;
    }

    messages.value.push({ role: 'user', text: action.label });
    await sendToApi(prompt, type);
}

const handleFileUpload = async (event) => {
    const file = event.target.files?.[0];
    if (!file) return;

    if (file.size > 5 * 1024 * 1024) {
        alert('File size exceeds 5MB limit.');
        return;
    }

    isUploading.value = true;
    const formData = new FormData();
    formData.append('file', file);
    if (linkedPatientId.value) formData.append('patient_id', linkedPatientId.value);

    try {
        const { data } = await axios.post(route('api.ai.upload'), formData, {
            headers: { 'Content-Type': 'multipart/form-data' }
        });
        if (data.success) {
            attachedFile.value = {
                name: data.file_name,
                path: data.file_path,
                type: data.file_type
            };
            // The file message will be saved on backend via the upload controller already
            // but we need to update the UI local list if we want it immediately.
            // Actually, my backend upload() saves the user message already.
        }
    } catch (e) {
        console.error('Upload failed', e);
        alert('Upload failed. Please try again.');
    } finally {
        isUploading.value = false;
        if (fileInput.value) fileInput.value.value = '';
    }
};

const sendMessage = async () => {
    if (!input.value.trim() && !attachedFile.value) return;
    
    const userText = input.value;
    const fileData = attachedFile.value;
    
    let displayMsg = userText;
    if (fileData) {
        displayMsg = `[FILE: ${fileData.name}] ${userText}`;
    }

    messages.value.push({ 
        role: 'user', 
        text: displayMsg,
        file: fileData
    });
    
    input.value = '';
    attachedFile.value = null;

    let type = 'general';
    const lowerText = userText.toLowerCase();
    
    if (lowerText.includes('available') || lowerText.includes('doctor')) type = 'availability';
    else if (lowerText.includes('appointment')) type = 'appointment_request';
    else if (patientContextEnabled.value && linkedPatientId.value) type = 'patient_context';

    await sendToApi(userText, type, fileData);
};

async function sendToApi(prompt, type, file = null) {
    isLoading.value = true;
    nextTick(scrollToBottom);
    try {
        const payload = {
            prompt: prompt,
            type: type,
            model: selectedModel.value,
        };

        if (patientContextEnabled.value && linkedPatientId.value) {
            payload.patient_id = linkedPatientId.value;
        }

        const { data } = await axios.post(route('api.ai.ask'), payload);
        messages.value.push({ role: 'ai', text: data.answer });
    } catch (e) {
        let errorMsg = 'AI connection error.';
        if (e.response?.status === 429) errorMsg = e.response.data.answer;
        messages.value.push({ role: 'ai', text: errorMsg });
    } finally {
        isLoading.value = false;
        nextTick(scrollToBottom);
    }
}

function scrollToBottom() {
    if (messagesContainer.value) {
        messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight;
    }
}

const formatMessage = (text) => {
    if (!text) return '';
    let formatted = text;
    
    // 1. Headers: ## CATEGORY (Indigo themed with dividers)
    formatted = formatted.replace(/^## (.*?)$/gm, '<div class="mt-5 mb-2.5 flex items-center gap-2"><div class="h-px bg-indigo-100 flex-1"></div><h4 class="text-indigo-600 font-black uppercase tracking-[0.2em] text-[9px] whitespace-nowrap">$1</h4><div class="h-px bg-indigo-100 flex-1"></div></div>');
    
    // 2. Bold: **text**
    formatted = formatted.replace(/\*\*(.*?)\*\*/g, '<strong class="text-slate-900 font-black">$1</strong>');
    
    // 3. Abnormal Warnings: [WARN: text] (Pale Red/Yellow highlight)
    formatted = formatted.replace(/\[WARN:(.*?)\]/g, '<span class="bg-amber-50 text-amber-900 px-1.5 py-0.5 rounded-lg font-black border border-amber-200 text-xs mx-0.5 shadow-sm">$1</span>');
    
    // 4. Premium Patient Badge
    formatted = formatted.replace(/\[PATIENT:(.*?)\]/g, '<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-100 shadow-sm">$1</span>');

    // 5. Keyword Highlighting
    formatted = formatted.replace(/\b(High Risk|Critical|Major|Severe|Contraindicated)\b/gi, '<span class="text-red-600 font-bold bg-red-50 px-1 rounded">$1</span>');
    formatted = formatted.replace(/\b(Normal|Safe|Success|Approved|Confirmed|Available)\b/gi, '<span class="text-emerald-600 font-bold bg-emerald-50 px-1 rounded">$1</span>');

    // 6. Structure & Justification
    const sections = formatted.split('\n\n').filter(s => s.trim());
    return sections.map(s => {
        if (s.includes('text-indigo-600')) return s; // Skip header container
        return `<div class="mb-3 text-justify text-slate-700 leading-relaxed font-medium antialiased">${s.replace(/\n/g, '<br>')}</div>`;
    }).join('');
};

onMounted(() => { 
    detectPatientFromRoute(); 
});
</script>

<template>
    <div class="fixed inset-0 pointer-events-none z-[999999]" :dir="isRTL ? 'rtl' : 'ltr'">
        <!-- Floating Bubble -->
        <button v-if="!isOpen" @click="toggle"
            class="pointer-events-auto absolute bottom-6 lg:bottom-10 bg-gradient-to-tr from-indigo-600 to-purple-600 text-white p-5 rounded-full shadow-[0_10px_40px_rgba(79,70,229,0.4)] transition-all hover:scale-105 active:scale-95 group ring-4 ring-white/50 backdrop-blur-sm"
            :class="isRTL ? 'left-6 lg:left-10' : 'right-6 lg:right-10'">
            <SparklesIcon class="w-8 h-8 group-hover:animate-pulse"/>
            <div v-if="patientContextEnabled && linkedPatientId"
                  class="absolute -top-1 h-4 w-4 bg-emerald-400 rounded-full border-2 border-white animate-pulse"
                  :class="isRTL ? '-left-1' : '-right-1'"></div>
        </button>

        <!-- Main Chat Window (Floating Glassmorphism) -->
        <transition
            :enter-active-class="`transition cubic-bezier(0.34,1.56,0.64,1) duration-400 transform ${isRTL ? 'origin-bottom-left' : 'origin-bottom-right'}`"
            enter-from-class="scale-95 opacity-0 translate-y-4"
            enter-to-class="scale-100 opacity-100 translate-y-0"
            :leave-active-class="`transition ease-in duration-200 transform ${isRTL ? 'origin-bottom-left' : 'origin-bottom-right'}`"
            leave-from-class="scale-100 opacity-100 translate-y-0"
            leave-to-class="scale-95 opacity-0 translate-y-4"
        >
            <div v-if="isOpen" class="pointer-events-auto absolute md:bottom-6 lg:bottom-10 md:w-[480px] h-[700px] md:max-h-[85vh] bg-white pt-0 md:shadow-[0_20px_70px_-15px_rgba(0,0,0,0.2)] lg:shadow-[0_40px_100px_-20px_rgba(79,70,229,0.3)] md:rounded-[2rem] md:border border-slate-100 overflow-hidden flex flex-col z-50 ring-1 ring-slate-900/5 max-md:fixed max-md:inset-0 max-md:w-full max-md:h-[100dvh] max-md:rounded-none max-md:border-none"
                 :class="[isRTL ? 'md:left-6 lg:left-10' : 'md:right-6 lg:right-10']">
                
                <!-- Header -->
                <div class="bg-gradient-to-r from-indigo-600 via-purple-600 to-indigo-700 p-4 md:p-5 px-4 md:px-6 flex items-center justify-between text-white flex-shrink-0 relative overflow-hidden">
                    <div class="absolute inset-0 bg-white/10 mix-blend-overlay"></div>
                    <div class="flex items-center gap-4 relative z-10">
                        <div class="p-2.5 bg-white/10 backdrop-blur-md rounded-xl shadow-inner border border-white/20">
                            <SparklesIcon class="w-6 h-6"/>
                        </div>
                        <div>
                            <h3 class="font-bold text-lg tracking-tight leading-none text-white">{{ $t('Clinical AI') }}</h3>
                            <p class="text-xs text-indigo-100 mt-1.5 opacity-90 font-medium flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span> Online</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 relative z-10">
                        <button v-if="linkedPatientId && patientContextEnabled" @click="unlinkPatient"
                            class="text-[10px] bg-black/20 backdrop-blur-md px-3 py-1.5 rounded-full flex items-center gap-1.5 hover:bg-black/30 transition shadow-sm font-bold border border-white/10">
                            <UserIcon class="w-3.5 h-3.5" />
                            {{ linkedPatientLabel }}
                        </button>
                        <button @click="toggle" class="hover:bg-white/20 p-2 rounded-xl transition bg-white/10 border border-white/10 backdrop-blur-sm">
                            <XMarkIcon class="w-5 h-5" />
                        </button>
                    </div>
                </div>

                <!-- Shortcuts & Tools -->
                <div class="px-4 md:px-5 py-2 md:py-3 bg-slate-50/80 border-b border-slate-100 flex justify-between items-center flex-shrink-0 backdrop-blur-md">
                    <button @click="showShortcuts = !showShortcuts" class="text-xs font-bold text-slate-500 hover:text-indigo-600 py-1 flex items-center gap-1.5 transition">
                        <AdjustmentsHorizontalIcon class="w-4 h-4" />
                        {{ showShortcuts ? 'Close Tools' : 'Quick Tools' }}
                    </button>
                    <button @click="clearHistory" class="text-[11px] font-bold text-slate-400 hover:text-red-500 py-1 flex items-center gap-1.5 transition px-2 hover:bg-red-50 rounded-lg">
                        <TrashIcon class="w-3.5 h-3.5" />
                        Clear
                    </button>
                </div>

                <!-- Quick Action Bar -->
                <transition
                    enter-active-class="transition-all duration-300 ease-out"
                    enter-from-class="max-h-0 opacity-0"
                    enter-to-class="max-h-24 opacity-100"
                    leave-active-class="transition-all duration-200 ease-in"
                    leave-from-class="max-h-24 opacity-100"
                    leave-to-class="max-h-0 opacity-0"
                >
                    <div v-if="showShortcuts" class="px-5 py-3 flex gap-2 overflow-x-auto scrollbar-hide border-b border-slate-100 bg-white shadow-sm z-10">
                        <button v-for="action in quickActions" :key="action.id"
                            @click="triggerQuickAction(action)"
                            class="flex-shrink-0 flex items-center gap-2 px-4 py-2 rounded-xl text-[11px] font-bold border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/80 hover:shadow-sm transition bg-white"
                            :class="action.color">
                            <component :is="action.icon" class="w-4 h-4" />
                            {{ action.label }}
                        </button>
                    </div>
                </transition>

                <!-- Chat Body -->
                <div ref="messagesContainer" class="flex-1 overflow-y-auto p-3 md:p-5 space-y-4 md:space-y-6 bg-slate-50/50 relative scroll-smooth flex flex-col pt-4 md:pt-6">
                    
                    <!-- decorative bg -->
                    <div class="absolute inset-0 pointer-events-none w-full h-full opacity-[0.02] bg-[radial-gradient(ellipse_at_center,_var(--tw-gradient-stops))] from-indigo-500 via-transparent to-transparent"></div>

                    <!-- History Loading State -->
                    <div v-if="isHistoryLoading" class="flex justify-center py-10 text-slate-400 animate-pulse relative z-10">
                        <div class="flex items-center gap-2 bg-white px-4 py-2 rounded-full shadow-sm border border-slate-100">
                            <ClockIcon class="w-4 h-4 text-indigo-400" />
                            <span class="text-[10px] font-bold uppercase tracking-widest text-indigo-400">Restoring Data...</span>
                        </div>
                    </div>

                    <div v-for="(msg, i) in messages" :key="i" class="flex flex-col relative z-10 w-full" :class="msg.role === 'user' ? 'items-end' : 'items-start'">
                        
                        <!-- User Message -->
                        <div v-if="msg.role === 'user'" class="max-w-[85%] bg-gradient-to-br from-indigo-600 to-blue-600 text-white p-4 rounded-3xl rounded-tr-sm shadow-md shadow-indigo-600/20">
                            <div v-if="msg.file" class="flex items-center gap-2 mb-3 p-2.5 bg-black/20 rounded-xl border border-white/10 text-xs font-medium w-full backdrop-blur-sm">
                                <DocumentOutline class="w-5 h-5 flex-shrink-0" />
                                <span class="truncate">{{ msg.file.name }}</span>
                            </div>
                            <p class="text-[15px] whitespace-pre-wrap leading-relaxed font-medium">{{ msg.text }}</p>
                        </div>

                        <!-- AI Message -->
                        <div v-else class="max-w-[92%] flex gap-3">
                            <div class="w-10 h-10 rounded-2xl bg-gradient-to-tr from-indigo-50 to-purple-50 border border-indigo-100 flex items-center justify-center flex-shrink-0 shadow-sm">
                                <SparklesIcon class="w-5 h-5 text-indigo-600" />
                            </div>
                            <div class="bg-white border border-slate-100 p-5 rounded-3xl rounded-tl-sm shadow-sm md:shadow-md">
                                <div v-html="formatMessage(msg.text)" class="text-[14.5px] text-slate-700 leading-loose prose prose-sm max-w-none prose-p:my-2 prose-strong:text-slate-900 text-left"></div>
                            </div>
                        </div>
                    </div>

                    <!-- AI Typing Indicator -->
                    <div v-if="isLoading" class="flex gap-3 relative z-10 mt-4 mb-2">
                        <div class="w-10 h-10 rounded-2xl bg-gradient-to-tr from-indigo-50 to-purple-50 border border-indigo-100 flex items-center justify-center flex-shrink-0 shadow-sm animate-pulse">
                            <SparklesIcon class="w-5 h-5 text-indigo-400" />
                        </div>
                        <div class="bg-white border border-slate-100 p-4 rounded-3xl rounded-tl-sm shadow-sm flex items-center gap-2 h-[52px]">
                            <div class="flex gap-1.5 px-1">
                                <span class="w-2 h-2 bg-indigo-300 rounded-full animate-bounce"></span>
                                <span class="w-2 h-2 bg-indigo-400 rounded-full animate-bounce [animation-delay:0.15s]"></span>
                                <span class="w-2 h-2 bg-indigo-500 rounded-full animate-bounce [animation-delay:0.3s]"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bottom Input Area -->
                <div class="p-3 md:p-5 bg-white border-t border-slate-100 flex flex-col gap-2 md:gap-3 relative z-20 shadow-[0_-10px_40px_-15px_rgba(0,0,0,0.03)] pb-safe">
                    
                    <!-- File Preview -->
                    <div v-if="attachedFile" class="flex items-center justify-between bg-indigo-50/50 p-2.5 rounded-2xl border border-indigo-100/50">
                        <div class="flex items-center gap-3 overflow-hidden">
                            <div class="p-2 bg-white rounded-xl shadow-sm"><DocumentIcon class="w-4 h-4 text-indigo-600 flex-shrink-0" /></div>
                            <span class="text-[13px] font-bold text-slate-700 truncate">{{ attachedFile.name }}</span>
                        </div>
                        <button @click="attachedFile = null" class="text-slate-400 hover:text-red-500 bg-white p-1.5 rounded-full shadow-sm">
                            <XMarkIcon class="w-4 h-4" />
                        </button>
                    </div>

                    <!-- Upload & Input Row -->
                    <div class="flex items-end gap-3">
                        <input type="file" ref="fileInput" @change="handleFileUpload" class="hidden" accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.txt" />
                        <button @click="fileInput.click()" :disabled="isUploading || attachedFile"
                            class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 text-slate-500 hover:bg-slate-100 hover:text-indigo-600 hover:border-indigo-300 transition-all active:scale-95 disabled:opacity-50 flex-shrink-0 group">
                            <PaperClipIcon v-if="!isUploading" class="w-5 h-5 group-hover:-rotate-12 transition-transform" />
                            <ArrowUpTrayIcon v-else class="w-5 h-5 animate-bounce text-indigo-500" />
                        </button>

                        <div class="relative flex-1 bg-slate-50 rounded-3xl border border-slate-200 focus-within:ring-4 focus-within:ring-indigo-500/10 focus-within:border-indigo-400 focus-within:bg-white transition-all overflow-hidden flex items-end">
                            <textarea 
                                v-model="input"
                                rows="1"
                                @keydown.enter.exact.prevent="sendMessage"
                                placeholder="Message Assistant..."
                                class="w-full bg-transparent border-0 py-4 pl-5 pr-14 text-[15px] focus:ring-0 outline-none resize-none min-h-[56px] font-medium text-slate-800 placeholder-slate-400"
                            ></textarea>
                            <button @click="sendMessage" :disabled="!input.trim() && !attachedFile"
                                class="absolute right-2 bottom-2 p-2.5 bg-indigo-600 text-white rounded-[1rem] hover:bg-indigo-700 hover:shadow-lg disabled:opacity-30 disabled:bg-slate-400 transition-all shadow-md shadow-indigo-600/20 active:scale-95">
                                <PaperAirplaneIcon class="w-5 h-5" :class="isRTL ? 'rotate-180' : ''" />
                            </button>
                        </div>
                    </div>

                    <!-- Model Switcher -->
                    <div class="flex items-center justify-between mt-1 px-1">
                        <div class="flex gap-1 bg-slate-100/80 p-1 rounded-xl">
                            <button v-for="m in models" :key="m.id"
                                @click="selectedModel = m.id"
                                class="px-3 py-1.5 rounded-lg text-[10px] font-bold transition-all flex items-center gap-1.5"
                                :class="selectedModel === m.id ? 'bg-white text-indigo-700 shadow-sm border border-slate-200/60' : 'text-slate-500 hover:text-indigo-600 hover:bg-white/50'">
                                <component :is="m.icon" class="w-3.5 h-3.5" :class="selectedModel === m.id ? 'text-indigo-600' : 'text-slate-400'" />
                                {{ m.name }}
                            </button>
                        </div>
                        <div class="flex items-center gap-2 px-2 py-1 bg-emerald-50 rounded-lg">
                            <span class="w-2 h-2 bg-emerald-500 rounded-full animate-pulse shadow-[0_0_8px_rgba(16,185,129,0.8)]"></span>
                            <span class="text-[9px] font-black text-emerald-700 uppercase tracking-widest leading-none">Secured</span>
                        </div>
                    </div>
                </div>

            </div>
        </transition>
    </div>
</template>

<style scoped>
.scrollbar-hide::-webkit-scrollbar { display: none; }
.scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }
</style>
