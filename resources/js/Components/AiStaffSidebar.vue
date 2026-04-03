<script setup>
import { ref, computed, watch, onMounted } from 'vue';
import { 
    SparklesIcon, 
    XMarkIcon, 
    DocumentTextIcon, 
    ShieldExclamationIcon,
    ArrowPathIcon,
    UserCircleIcon,
    ChatBubbleLeftRightIcon
} from '@heroicons/vue/24/outline';
import { SparklesIcon as SparklesSolid } from '@heroicons/vue/24/solid';
import axios from 'axios';

const props = defineProps({
    patientId: { type: Number, required: true },
    patientName: { type: String, default: 'Patient' }
});

const isOpen = ref(false);
const isLoading = ref(false);
const summary = ref('');
const activeTab = ref('summary'); // 'summary' or 'interactions'
const newDrug = ref('');

const generateSummary = async () => {
    isLoading.value = true;
    try {
        const response = await axios.post('/api/ai/ask', {
            type: 'summary',
            patient_id: props.patientId,
            prompt: 'Generate clinical summary.'
        });
        summary.value = response.data.answer;
        activeTab.value = 'summary';
    } catch (e) {
        summary.value = "Failed to generate summary. Ensure DeepSeek API is configured.";
    } finally {
        isLoading.value = false;
    }
};

const checkInteractions = async () => {
    if (!newDrug.value) return;
    isLoading.value = true;
    try {
        const response = await axios.post('/api/ai/ask', {
            type: 'drug_suggest',
            patient_id: props.patientId,
            prompt: newDrug.value
        });
        summary.value = response.data.answer;
        activeTab.value = 'interactions';
    } catch (e) {
        summary.value = "Failed to check interactions.";
    } finally {
        isLoading.value = false;
    }
};

const formatMessage = (text) => {
    if (!text) return '';
    return text
        .replace(/\*\*(.*?)\*\*/g, '<strong class="text-slate-900">$1</strong>')
        .replace(/\n/g, '<br>');
};

</script>

<template>
    <div class="fixed right-0 top-1/2 -translate-y-1/2 z-[60] flex items-center print:hidden">
        <!-- Toggle Button -->
        <button 
            @click="isOpen = !isOpen"
            class="group flex items-center gap-2 pr-4 pl-3 py-3 bg-indigo-600 text-white rounded-l-2xl shadow-xl hover:pr-6 transition-all duration-300 border-y border-l border-white/20"
        >
            <SparklesIcon class="w-6 h-6 group-hover:rotate-12 transition-transform" />
            <span class="font-black text-xs uppercase tracking-widest hidden group-hover:block transition-all">Clinical AI</span>
        </button>

        <!-- Sidebar Panel -->
        <transition
            enter-active-class="transition duration-500 ease-out transform"
            enter-from-class="translate-x-full opacity-0"
            enter-to-class="translate-x-0 opacity-100"
            leave-active-class="transition duration-400 ease-in transform"
            leave-from-class="translate-x-0 opacity-100"
            leave-to-class="translate-x-full opacity-0"
        >
            <div v-if="isOpen" class="fixed right-0 top-0 h-full w-[400px] bg-white shadow-[-20px_0_60px_rgba(0,0,0,0.1)] border-l border-slate-100 flex flex-col z-[70]">
                <!-- Header -->
                <div class="p-6 bg-gradient-to-br from-slate-900 to-indigo-950 text-white relative overflow-hidden">
                    <div class="absolute inset-0 bg-[url('https://www.transparenttextures.com/patterns/carbon-fibre.png')] opacity-10"></div>
                    <div class="relative z-10 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="p-2 bg-white/10 backdrop-blur-md rounded-xl border border-white/10">
                                <SparklesSolid class="w-6 h-6 text-indigo-400" />
                            </div>
                            <div>
                                <h3 class="font-black text-lg tracking-tight">Clinical Decision Support</h3>
                                <p class="text-[10px] uppercase tracking-widest font-bold text-indigo-300">DeepSeek R1 Intelligence</p>
                            </div>
                        </div>
                        <button @click="isOpen = false" class="p-2 hover:bg-white/10 rounded-full transition-colors">
                            <XMarkIcon class="w-5 h-5" />
                        </button>
                    </div>

                    <!-- Patient Info Bar -->
                    <div class="mt-6 flex items-center gap-3 bg-white/5 backdrop-blur-sm p-3 rounded-2xl border border-white/10">
                        <UserCircleIcon class="w-8 h-8 text-indigo-400" />
                        <div>
                            <p class="text-xs font-black text-white/60 uppercase tracking-tighter">Current Patient</p>
                            <p class="text-sm font-bold">{{ patientName }} (UHID #{{ patientId }})</p>
                        </div>
                    </div>
                </div>

                <!-- Tabs -->
                <div class="flex border-b border-slate-100 bg-slate-50/50 p-2 gap-2">
                    <button 
                        @click="activeTab = 'summary'"
                        :class="activeTab === 'summary' ? 'bg-white text-indigo-600 shadow-sm border-slate-200' : 'text-slate-500 hover:text-slate-700'"
                        class="flex-1 flex items-center justify-center gap-2 py-3 rounded-xl text-xs font-black uppercase tracking-widest border border-transparent transition-all"
                    >
                        <DocumentTextIcon class="w-4 h-4" />
                        Summary
                    </button>
                    <button 
                        @click="activeTab = 'interactions'"
                        :class="activeTab === 'interactions' ? 'bg-white text-indigo-600 shadow-sm border-slate-200' : 'text-slate-500 hover:text-slate-700'"
                        class="flex-1 flex items-center justify-center gap-2 py-3 rounded-xl text-xs font-black uppercase tracking-widest border border-transparent transition-all"
                    >
                        <ShieldExclamationIcon class="w-4 h-4" />
                        Interactions
                    </button>
                </div>

                <!-- Content Body -->
                <div class="flex-1 overflow-y-auto p-6 space-y-6 bg-slate-50/30 custom-scrollbar">
                    
                    <!-- Loading State -->
                    <div v-if="isLoading" class="flex flex-col items-center justify-center py-20 gap-4">
                        <div class="relative">
                            <div class="w-16 h-16 border-4 border-indigo-100 border-t-indigo-600 rounded-full animate-spin"></div>
                            <SparklesIcon class="absolute inset-0 m-auto w-6 h-6 text-indigo-600 animate-pulse" />
                        </div>
                        <p class="text-xs font-black text-slate-400 uppercase tracking-[0.2em] animate-pulse">Analyzing Clinical Data...</p>
                    </div>

                    <!-- Summary View -->
                    <div v-else-if="activeTab === 'summary'" class="space-y-6">
                        <div v-if="!summary" class="text-center py-12">
                            <DocumentTextIcon class="w-12 h-12 text-slate-200 mx-auto mb-4" />
                            <p class="text-sm font-bold text-slate-400">Click below to generate a narrative clinical summary from recent lab results and patient history.</p>
                            <button @click="generateSummary" class="mt-6 px-6 py-3 bg-indigo-600 text-white rounded-2xl font-black text-xs uppercase tracking-widest shadow-lg shadow-indigo-100 hover:scale-105 active:scale-95 transition-all">
                                Generate Summary
                            </button>
                        </div>
                        <div v-else class="prose prose-slate prose-sm max-w-none">
                            <div class="bg-white p-5 rounded-[2rem] border border-slate-100 shadow-sm leading-relaxed text-slate-700" v-html="formatMessage(summary)"></div>
                            <button @click="generateSummary" class="mt-4 flex items-center gap-2 text-[10px] font-black text-slate-400 uppercase tracking-widest hover:text-indigo-600 transition-colors">
                                <ArrowPathIcon class="w-3 h-3" />
                                Refresh Analysis
                            </button>
                        </div>
                    </div>

                    <!-- Interactions View -->
                    <div v-else-if="activeTab === 'interactions'" class="space-y-6">
                        <div class="bg-white p-6 rounded-[2rem] border border-slate-100 shadow-sm">
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3">Check Interaction with New Medication</label>
                            <div class="flex gap-2">
                                <input 
                                    v-model="newDrug"
                                    type="text" 
                                    placeholder="Enter drug name (e.g. Warfarin)"
                                    class="flex-1 bg-slate-50 border-none rounded-xl text-sm font-bold focus:ring-4 focus:ring-indigo-500/10 placeholder:text-slate-300"
                                />
                                <button @click="checkInteractions" class="p-3 bg-indigo-600 text-white rounded-xl shadow-lg hover:bg-indigo-700 transition-all">
                                    <SparklesIcon class="w-5 h-5" />
                                </button>
                            </div>
                        </div>

                        <div v-if="summary && activeTab === 'interactions'" class="bg-amber-50/50 p-6 rounded-[2rem] border border-amber-100 shadow-sm">
                            <div class="flex items-center gap-2 mb-4 text-amber-800">
                                <ShieldExclamationIcon class="w-6 h-6" />
                                <span class="text-xs font-black uppercase tracking-widest">Interaction Report</span>
                            </div>
                            <div class="text-sm leading-relaxed text-amber-900 font-medium" v-html="formatMessage(summary)"></div>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="p-6 border-t border-slate-100 bg-white">
                    <div class="flex items-center gap-3 p-4 bg-indigo-50 rounded-2xl border border-indigo-100">
                        <ChatBubbleLeftRightIcon class="w-6 h-6 text-indigo-600 flex-shrink-0" />
                        <p class="text-[10px] font-medium text-indigo-700 leading-tight">
                            AI results are for clinical guidance only. Final decisions must be made by authorized medical professionals.
                        </p>
                    </div>
                </div>
            </div>
        </transition>
    </div>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar { width: 4px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
.custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #cbd5e1; }
</style>
