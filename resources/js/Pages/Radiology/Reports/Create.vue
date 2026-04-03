<script setup>
import { ref, onMounted, nextTick } from 'vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import {
    CloudArrowUpIcon, PhotoIcon, ArrowLeftIcon, XMarkIcon, ComputerDesktopIcon,
    MicrophoneIcon, SparklesIcon, ShareIcon, CheckBadgeIcon, AdjustmentsHorizontalIcon, StopIcon
} from '@heroicons/vue/24/solid';
import { ClockIcon, HeartIcon, IdentificationIcon, UserIcon } from '@heroicons/vue/24/outline';
import axios from 'axios';

const props = defineProps({
    orderItem: Object,
    templates: Array,
});

const form = useForm({
    radiology_template_id: '',
    report_text: '',
    sections: [], // { title: '', content: '' }
    modality: '',
    study_instance_uid: '',
    images: [],
});

const imagePreviews = ref([]);
const isSimulatingDevice = ref(false);

// AI & Dictation States
const isDictating = ref(false);
const isGeneratingAI = ref(false);
const dictationPulse = ref(false);
let recognition = null;
let silenceTimer = null;

onMounted(() => {
    // Web Speech API Initialization
    if (typeof window !== 'undefined' && ('webkitSpeechRecognition' in window || 'SpeechRecognition' in window)) {
        const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        recognition = new SpeechRecognition();
        recognition.continuous = true;
        recognition.interimResults = true;
        recognition.lang = 'en-US';

        recognition.onstart = () => { isDictating.value = true; };
        
        recognition.onresult = (event) => {
            let finalTranscript = '';
            for (let i = event.resultIndex; i < event.results.length; ++i) {
                if (event.results[i].isFinal) finalTranscript += event.results[i][0].transcript + ' ';
            }
            if (finalTranscript) {
                dictationPulse.value = true;
                setTimeout(() => dictationPulse.value = false, 300);
                
                // Write into active section or main text
                if (form.sections.length > 0) {
                    const idx = form.sections.length - 1; // Append to last section 
                    form.sections[idx].content += (form.sections[idx].content ? ' ' : '') + finalTranscript.trim();
                } else {
                    form.report_text += (form.report_text ? ' ' : '') + finalTranscript.trim();
                }
            }
        };

        recognition.onerror = (event) => { console.error('Dictation Error', event.error); isDictating.value = false; };
        recognition.onend = () => { if (isDictating.value) recognition.start(); };
    }
});

const toggleDictation = () => {
    if (!recognition) return alert('Speech recognition is not supported in this browser. Please use Chrome or Edge.');
    if (isDictating.value) {
        isDictating.value = false;
        recognition.stop();
    } else {
        recognition.start();
    }
};

const generateImpression = async () => {
    const findingsText = form.sections.length > 0 
        ? form.sections.map(s => s.title + ': ' + s.content).join('\n') 
        : form.report_text;

    if (!findingsText.trim()) return alert('Please enter radiological findings first.');

    isGeneratingAI.value = true;
    const prompt = `As a senior board-certified radiologist, analyze these imaging findings and write ONLY a precise, clinically accurate 'Impression' (the final diagnosis/conclusion). Never use introductory conversational text.\n\nFINDINGS:\n${findingsText}`;

    try {
        const { data } = await axios.post(route('api.ai.ask'), { prompt, type: 'general', model: 'v3' });
        
        if (form.sections.length > 0) {
            let impSection = form.sections.find(s => s.title.toLowerCase() === 'impression');
            if (impSection) impSection.content = data.answer.replace(/\*\*/g, '').trim();
            else form.sections.push({ title: 'IMPRESSION', content: data.answer.replace(/\*\*/g, '').trim() });
        } else {
            form.report_text += "\n\nIMPRESSION:\n" + data.answer.replace(/\*\*/g, '').trim();
        }
    } catch(e) {
        alert('AI Generation failed: ' + e.message);
    } finally {
        isGeneratingAI.value = false;
    }
};

const onTemplateChange = () => {
    if (!form.radiology_template_id) return;
    const template = props.templates.find(t => t.id === form.radiology_template_id);
    if (template) {
        form.modality = template.modality;
        form.report_text = template.content;
        form.sections = template.sections ? JSON.parse(JSON.stringify(template.sections)) : [];
    }
};

const handleFileUpload = (event) => {
    const files = Array.from(event.target.files);
    files.forEach(file => {
        form.images.push(file);
        const reader = new FileReader();
        reader.onload = (e) => {
            imagePreviews.value.push({ name: file.name, url: e.target.result, isDicom: file.name.toLowerCase().endsWith('.dcm') });
        };
        reader.readAsDataURL(file);
    });
};

const submit = () => form.post(route('radiology.report.store', props.orderItem.id), { forceFormData: true });
</script>

<template>
    <Head title="Radiology PACS Workstation" />
    <AuthenticatedLayout>
        
        <!-- MASTER FULLSCREEN PACS OVERLAY (Hides standard app layout content visually) -->
        <!-- Fixed positioning ensures it covers the main window under the top nav -->
        <div class="fixed inset-0 top-[65px] z-[40] bg-[#0d1117] flex flex-col font-sans overflow-hidden text-gray-300">
            
            <!-- Workstation Toolbar -->
            <div class="h-16 bg-[#161b22] border-b border-[#30363d] flex items-center justify-between px-6 shadow-md flex-shrink-0 relative z-20">
                <div class="flex items-center gap-5">
                    <Link :href="route('radiology.index')" class="p-2 rounded-lg bg-[#21262d] hover:bg-[#30363d] transition border border-[#30363d] text-gray-400">
                        <ArrowLeftIcon class="w-5 h-5"/>
                    </Link>
                    <div class="flex items-center gap-3">
                        <div class="h-10 w-10 bg-indigo-500/10 border border-indigo-500/30 rounded-xl flex items-center justify-center text-indigo-400 font-black shadow-inner">
                            {{ orderItem.order.patient.first_name[0] }}{{ orderItem.order.patient.last_name[0] }}
                        </div>
                        <div>
                            <h2 class="text-white font-black tracking-wide leading-tight">
                                {{ orderItem.order.patient.first_name }} {{ orderItem.order.patient.last_name }}
                            </h2>
                            <div class="flex items-center gap-2 text-[11px] text-gray-400 font-mono mt-0.5">
                                <span class="bg-[#21262d] px-1.5 rounded uppercase tracking-widest text-indigo-300">UHID: {{ orderItem.order.patient.uhid }}</span>
                                <span>Age: {{ orderItem.order.patient.age_value ?? 'N/A' }} {{ orderItem.order.patient.age_unit ?? 'Y' }}</span>
                                <span>| {{ orderItem.order.patient.gender }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Toolbar Actions -->
                <div class="flex gap-3 items-center">
                    <div class="h-8 w-px bg-[#30363d] mx-2"></div>
                    <button @click="generateImpression" :disabled="isGeneratingAI" class="h-10 px-4 rounded-lg bg-indigo-600/10 hover:bg-indigo-600/20 text-indigo-400 border border-indigo-500/30 font-bold text-xs flex items-center transition disabled:opacity-50">
                        <SparklesIcon class="w-4 h-4 mr-2" :class="{'animate-spin': isGeneratingAI}"/>
                        AI Impression
                    </button>
                    <button @click="toggleDictation" class="h-10 px-4 rounded-lg font-bold text-xs flex items-center transition relative overflow-hidden group border" :class="isDictating ? 'bg-red-500/10 border-red-500/50 text-red-500' : 'bg-[#21262d] border-[#30363d] text-gray-300 hover:bg-[#30363d] hover:text-white'">
                        <div v-if="isDictating && dictationPulse" class="absolute inset-0 bg-red-400/20 animate-ping"></div>
                        <component :is="isDictating ? StopIcon : MicrophoneIcon" class="w-4 h-4 mr-2 relative z-10"/> 
                        <span class="relative z-10">{{ isDictating ? 'Stop Dictation' : 'Voice Dictate' }}</span>
                        <div v-if="isDictating" class="ml-3 flex gap-1 h-3 relative z-10">
                            <div class="w-1 bg-red-500 animate-pulse rounded-full" style="animation-delay: 0.1s"></div>
                            <div class="w-1 bg-red-500 animate-pulse rounded-full" style="animation-duration: 0.8s"></div>
                            <div class="w-1 bg-red-500 animate-pulse rounded-full" style="animation-delay: 0.3s"></div>
                        </div>
                    </button>
                    <div class="h-8 w-px bg-[#30363d] mx-2"></div>
                    <button @click="submit" :disabled="form.processing" class="h-10 px-6 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-sm flex items-center shadow-[0_0_15px_rgba(5,150,105,0.4)] transition disabled:opacity-50">
                        <CheckBadgeIcon class="w-5 h-5 mr-2"/> Sign & Finalize
                    </button>
                </div>
            </div>

            <!-- Main Workstation Layout -->
            <div class="flex-1 flex overflow-hidden">
                
                <!-- LEFT PANE: DICOM / Image Viewer Mock / Order Specs -->
                <div class="w-5/12 border-r border-[#30363d] bg-[#090b0f] flex flex-col overflow-hidden shadow-2xl z-10">
                    <!-- Order Specs Subheader -->
                    <div class="bg-[#161b22] border-b border-[#30363d] p-4 text-xs font-mono text-gray-400">
                        <div class="flex gap-4 mb-2">
                            <span class="text-white font-bold tracking-wider">{{ orderItem.service.name }}</span>
                            <span class="bg-[#21262d] px-2 rounded">{{ orderItem.service.code || 'RAD' }}</span>
                        </div>
                        <p class="text-[10px] leading-relaxed opacity-70">
                            Requested by: Dr. {{ orderItem.order.doctor ? orderItem.order.doctor.name : 'Unknown' }} <br/>
                            Date: {{ new Date(orderItem.created_at).toLocaleString() }}
                        </p>
                    </div>

                    <!-- Image Viewer Panel -->
                    <div class="flex-1 p-6 overflow-y-auto custom-scrollbar flex flex-col bg-gradient-to-br from-[#090b0f] to-[#161b22]">
                        <h3 class="font-bold text-gray-500 mb-4 flex items-center text-xs uppercase tracking-widest">
                            <ComputerDesktopIcon class="w-4 h-4 mr-2"/> Image Diagnostics
                        </h3>

                        <!-- Grid -->
                        <div class="grid grid-cols-2 gap-4 mb-4">
                            <!-- Previews -->
                            <div v-for="(img, idx) in imagePreviews" :key="idx" class="relative group bg-black aspect-square rounded-xl border border-[#30363d] overflow-hidden flex items-center justify-center">
                                <button @click.prevent="form.images.splice(idx,1); imagePreviews.splice(idx,1)" class="absolute top-2 right-2 bg-red-500/80 text-white rounded p-1.5 opacity-0 group-hover:opacity-100 transition z-10 hover:bg-red-500">
                                    <XMarkIcon class="w-3 h-3"/>
                                </button>
                                
                                <!-- Fake Viewer Overlay Data -->
                                <div class="absolute inset-0 p-2 pointer-events-none z-10 flex flex-col justify-between opacity-50 font-mono text-[8px] text-emerald-400">
                                    <div class="flex justify-between"><span>{{orderItem.order.patient.first_name}}</span><span>W: 240 L: 40</span></div>
                                    <div class="flex justify-between"><span>Zoom: 1.2x</span><span>{{new Date().toLocaleDateString()}}</span></div>
                                </div>

                                <div v-if="img.isDicom" class="flex flex-col items-center justify-center h-full w-full opacity-70">
                                    <ComputerDesktopIcon class="w-10 h-10 mb-2 text-indigo-500"/>
                                    <span class="font-mono text-xs">{{ img.name }}</span>
                                </div>
                                <img v-else :src="img.url" class="absolute w-full h-full object-contain mix-blend-screen opacity-90 filter grayscale contrast-125" />
                            </div>
                            
                            <!-- Upload Dropzone -->
                            <label class="aspect-square border-2 border-dashed border-[#30363d] hover:border-indigo-500/50 hover:bg-indigo-500/5 transition rounded-xl flex flex-col items-center justify-center cursor-pointer text-gray-500 hover:text-indigo-400 group">
                                <CloudArrowUpIcon class="w-8 h-8 mb-2 group-hover:-translate-y-1 transition-transform"/>
                                <span class="text-[10px] font-bold uppercase tracking-widest text-center px-4">Import Scans<br/>(DICOM / JPG)</span>
                                <input type="file" multiple @change="handleFileUpload" class="hidden" accept="image/*,.dcm">
                            </label>
                        </div>
                    </div>
                </div>

                <!-- RIGHT PANE: Structured Reporting Editor -->
                <div class="w-7/12 bg-[#0d1117] flex flex-col p-6 overflow-y-auto custom-scrollbar">
                    
                    <div class="flex gap-4 mb-6">
                        <select v-model="form.radiology_template_id" @change="onTemplateChange" class="flex-1 bg-[#161b22] border-[#30363d] text-gray-300 rounded-xl focus:ring-indigo-500 focus:border-indigo-500 text-sm font-bold placeholder-gray-500">
                            <option value="">Start Empty Report...</option>
                            <option v-for="t in templates" :key="t.id" :value="t.id">{{ t.name }} [{{ t.modality }}]</option>
                        </select>
                        <input v-model="form.modality" type="text" placeholder="Modality (e.g., CT, MR)" class="w-48 bg-[#161b22] border-[#30363d] text-gray-300 rounded-xl focus:ring-indigo-500 focus:border-indigo-500 text-sm font-bold">
                    </div>

                    <!-- Dynamic Sections Area -->
                    <div class="bg-[#161b22] rounded-2xl border border-[#30363d] flex-1 overflow-hidden flex flex-col p-2 space-y-4">
                        
                        <div v-if="form.sections.length > 0" class="flex-1 overflow-y-auto custom-scrollbar p-4 space-y-6">
                            <div v-for="(section, idx) in form.sections" :key="idx" class="relative group">
                                <div class="flex justify-between items-end mb-2">
                                    <label class="font-bold text-gray-400 uppercase tracking-widest text-[10px]">{{ section.title }}</label>
                                    <button @click.prevent="form.sections.splice(idx,1)" class="text-red-500/50 hover:text-red-500 opacity-0 group-hover:opacity-100 transition"><XMarkIcon class="w-4 h-4"/></button>
                                </div>
                                <textarea v-model="section.content" rows="4" class="w-full bg-[#090b0f] border border-[#30363d] rounded-xl text-gray-300 focus:ring-1 focus:ring-indigo-500/50 focus:border-indigo-500/50 text-sm leading-relaxed p-4 transition-all resize-none shadow-inner custom-scrollbar" :style="section.title.toLowerCase()==='impression' ? 'border-color: rgba(99, 102, 241, 0.4); background: rgba(99, 102, 241, 0.02); min-height: 120px;' : ''"></textarea>
                            </div>
                        </div>

                        <!-- Fallback Free Text Area -->
                        <div v-else class="flex-1 flex flex-col p-4">
                            <label class="font-bold text-gray-400 uppercase tracking-widest text-[10px] mb-2 flex items-center justify-between">
                                Complete Report text 
                                <span v-if="isDictating" class="text-red-400 animate-pulse flex items-center"><MicrophoneIcon class="w-3 h-3 mr-1"/> Listening...</span>
                            </label>
                            <textarea v-model="form.report_text" class="flex-1 w-full bg-[#090b0f] border border-[#30363d] rounded-xl text-gray-300 focus:ring-1 focus:ring-indigo-500/50 focus:border-indigo-500/50 text-[15px] leading-loose p-5 font-mono resize-none shadow-inner custom-scrollbar placeholder-gray-700" placeholder="Type or dictate findings here..."></textarea>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar { width: 5px; height: 5px; }
.custom-scrollbar::-webkit-scrollbar-track { background: #090b0f; border-radius: 4px; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #30363d; border-radius: 4px; }
.custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #4b5563; }

/* Remove number spins */
input[type=number]::-webkit-inner-spin-button, 
input[type=number]::-webkit-outer-spin-button { 
  -webkit-appearance: none; 
  margin: 0; 
}
</style>

