<script setup>
/**
 * AiDiagnosisHelper.vue
 *
 * A collapsible AI-powered differential diagnosis panel.
 * Sends chief complaint + vitals to /api/ai/diagnose and returns
 * up to 3 ICD-10 code suggestions the doctor can click to use.
 */
import { ref } from 'vue';
import axios from 'axios';
import { SparklesIcon, ChevronDownIcon, ChevronUpIcon } from '@heroicons/vue/24/solid';

const props = defineProps({
    /** Patient's age in years */
    patientAge: { type: Number, default: 0 },
    /** 'Male' | 'Female' | 'Other' */
    patientGender: { type: String, default: 'Unknown' },
    /** Latest vitals object from the page data */
    latestVitals: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['selectDiagnosis']);

const open          = ref(false);
const loading       = ref(false);
const suggestions   = ref('');
const chiefComplaint = ref('');
const error         = ref('');

// Parse AI text into array of diagnosis lines
const parsedSuggestions = () => {
    if (!suggestions.value) return [];
    return suggestions.value
        .split('\n')
        .filter(line => /^\d+\./.test(line.trim()))
        .map(line => {
            const match = line.match(/(\w\d{2}(?:\.\w+)?)\s+(.+?)\s*[-–]\s*(.+)/);
            if (match) return { code: match[1], name: match[2].trim(), rationale: match[3].trim() };
            return { code: '', name: line.replace(/^\d+\.\s*/, '').trim(), rationale: '' };
        });
};

async function getSuggestions() {
    if (!chiefComplaint.value.trim()) return;
    loading.value = true;
    error.value   = '';
    suggestions.value = '';

    try {
        const vitals = {
            HR:   props.latestVitals?.heart_rate ?? '',
            RR:   props.latestVitals?.respiratory_rate ?? '',
            SpO2: props.latestVitals?.oxygen_saturation ?? '',
            'BP Sys': props.latestVitals?.bp_systolic ?? '',
            'Temp°C': props.latestVitals?.temperature_celsius ?? '',
        };
        // Remove empty entries
        Object.keys(vitals).forEach(k => { if (!vitals[k]) delete vitals[k]; });

        const { data } = await axios.post(route('api.ai.diagnose'), {
            chief_complaint: chiefComplaint.value,
            age:    props.patientAge,
            gender: props.patientGender,
            vitals,
        });
        suggestions.value = data.suggestions ?? '';
    } catch (e) {
        error.value = 'AI service is currently unavailable. Please try again.';
    } finally {
        loading.value = false;
    }
}

function selectDiagnosis(diagnosis) {
    emit('selectDiagnosis', diagnosis);
}
</script>

<template>
    <div class="rounded-2xl border border-violet-200 bg-violet-50 overflow-hidden transition-all">
        <!-- Header -->
        <button
            type="button"
            @click="open = !open"
            class="w-full flex items-center justify-between px-5 py-3 text-violet-800 hover:bg-violet-100 transition"
        >
            <div class="flex items-center gap-2">
                <SparklesIcon class="w-5 h-5 text-violet-500" />
                <span class="font-bold text-sm">AI Diagnosis Helper</span>
                <span class="text-xs text-violet-500 font-normal">(ICD-10 suggestions)</span>
            </div>
            <ChevronUpIcon v-if="open" class="w-4 h-4 text-violet-400" />
            <ChevronDownIcon v-else class="w-4 h-4 text-violet-400" />
        </button>

        <!-- Expanded panel -->
        <transition
            enter-active-class="transition-all duration-300 ease-out"
            enter-from-class="opacity-0 max-h-0"
            enter-to-class="opacity-100 max-h-screen"
            leave-active-class="transition-all duration-200 ease-in"
            leave-from-class="opacity-100 max-h-screen"
            leave-to-class="opacity-0 max-h-0"
        >
            <div v-if="open" class="px-5 pb-5 border-t border-violet-200 pt-4 space-y-4">
                <!-- Input -->
                <div>
                    <label class="block text-xs font-bold text-violet-700 uppercase mb-1">Chief Complaint</label>
                    <div class="flex gap-2">
                        <input
                            v-model="chiefComplaint"
                            type="text"
                            placeholder="e.g. chest pain with shortness of breath..."
                            class="flex-1 rounded-xl border-violet-200 focus:border-violet-500 focus:ring-violet-200 text-sm bg-white"
                            @keydown.enter.prevent="getSuggestions"
                        />
                        <button
                            type="button"
                            @click="getSuggestions"
                            :disabled="loading || !chiefComplaint.trim()"
                            class="px-4 py-2 bg-violet-600 hover:bg-violet-700 disabled:opacity-50 text-white rounded-xl text-sm font-bold transition flex items-center gap-1.5"
                        >
                            <SparklesIcon v-if="!loading" class="w-4 h-4" />
                            <div v-else class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></div>
                            {{ loading ? 'Thinking...' : 'Suggest' }}
                        </button>
                    </div>
                </div>

                <!-- Error -->
                <p v-if="error" class="text-xs text-red-600 bg-red-50 p-2 rounded-lg">{{ error }}</p>

                <!-- Results -->
                <div v-if="parsedSuggestions().length > 0" class="space-y-2">
                    <p class="text-xs font-bold text-violet-700 uppercase">Differential Diagnoses</p>
                    <div
                        v-for="(diag, i) in parsedSuggestions()" :key="i"
                        @click="selectDiagnosis(diag)"
                        class="flex items-start gap-3 p-3 bg-white rounded-xl border border-violet-100 hover:border-violet-400 hover:shadow-md cursor-pointer transition group"
                    >
                        <span v-if="diag.code" class="flex-shrink-0 text-xs font-black text-white bg-violet-500 group-hover:bg-violet-600 px-2 py-1 rounded-lg transition">
                            {{ diag.code }}
                        </span>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-bold text-slate-800 leading-tight">{{ diag.name }}</p>
                            <p v-if="diag.rationale" class="text-xs text-slate-500 mt-0.5 leading-relaxed">{{ diag.rationale }}</p>
                        </div>
                    </div>
                </div>

                <!-- Raw text fallback -->
                <div v-else-if="suggestions" class="p-3 bg-white rounded-xl border border-violet-100 text-xs text-slate-700 whitespace-pre-line leading-relaxed">
                    {{ suggestions }}
                </div>

                <p class="text-xs text-violet-400 italic">
                    ⚠️ AI suggestions are for clinical reference only. Always apply professional judgment.
                </p>
            </div>
        </transition>
    </div>
</template>
