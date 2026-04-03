<script setup>
/**
 * DrugInteractionChecker.vue
 *
 * Calls the /api/ai/interactions endpoint when a clinician selects a new drug.
 * Displays a colour-coded severity banner and AI explanation.
 */
import { ref, watch } from 'vue';
import axios from 'axios';
import { BoltIcon, ShieldCheckIcon } from '@heroicons/vue/24/solid';

const props = defineProps({
    /** Name of the newly selected drug */
    newDrug: { type: String, default: '' },
    /** Array of existing drug name strings from the patient's current MAR */
    existingDrugs: { type: Array, default: () => [] },
    /** Minimum chars to trigger check */
    minChars: { type: Number, default: 3 },
});

const loading   = ref(false);
const severity  = ref(null);   // 'none' | 'minor' | 'moderate' | 'major' | 'unknown' | null
const message   = ref('');

const SEVERITY_CONFIG = {
    none:     { label: '✅ No Interactions Found',    bg: 'bg-emerald-50', border: 'border-emerald-200', text: 'text-emerald-800', sub: 'text-emerald-600' },
    minor:    { label: '⚠️ Minor Interaction',         bg: 'bg-yellow-50', border: 'border-yellow-300', text: 'text-yellow-800', sub: 'text-yellow-600' },
    moderate: { label: '🔶 Moderate Interaction',      bg: 'bg-orange-50', border: 'border-orange-300', text: 'text-orange-800', sub: 'text-orange-600' },
    major:    { label: '🔴 Major Interaction / Contraindication', bg: 'bg-red-50', border: 'border-red-400', text: 'text-red-900', sub: 'text-red-700' },
    unknown:  { label: 'ℹ️ Interaction Check Unavailable', bg: 'bg-slate-50', border: 'border-slate-200', text: 'text-slate-700', sub: 'text-slate-500' },
};

let debounceTimer = null;

watch(() => props.newDrug, (val) => {
    clearTimeout(debounceTimer);
    severity.value = null;
    message.value  = '';

    if (!val || val.length < props.minChars) return;

    debounceTimer = setTimeout(() => runCheck(val), 700);
});

async function runCheck(drug) {
    loading.value = true;
    try {
        const { data } = await axios.post(route('api.ai.interactions'), {
            new_drug:       drug,
            existing_drugs: props.existingDrugs,
        });
        severity.value = data.severity;
        message.value  = data.message;
    } catch {
        severity.value = 'unknown';
        message.value  = 'Interaction check service temporarily unavailable.';
    } finally {
        loading.value = false;
    }
}

const config = () => SEVERITY_CONFIG[severity.value] ?? SEVERITY_CONFIG.unknown;
</script>

<template>
    <div class="mt-2">
        <!-- Loading state -->
        <div v-if="loading" class="flex items-center gap-2 text-slate-500 text-xs py-2 px-3 bg-slate-50 rounded-xl border border-slate-100">
            <div class="w-3.5 h-3.5 rounded-full border-2 border-slate-400 border-t-transparent animate-spin"></div>
            <span>Checking drug interactions via AI…</span>
        </div>

        <!-- Result -->
        <transition
            enter-active-class="transition-all duration-300"
            enter-from-class="opacity-0 -translate-y-1"
            enter-to-class="opacity-100 translate-y-0"
        >
            <div
                v-if="!loading && severity !== null"
                :class="['rounded-xl border p-3 text-sm', config().bg, config().border]"
            >
                <div class="flex items-center gap-2">
                    <BoltIcon v-if="severity !== 'none'" class="w-4 h-4 flex-shrink-0" :class="config().sub" />
                    <ShieldCheckIcon v-else class="w-4 h-4 flex-shrink-0" :class="config().sub" />
                    <span class="font-bold" :class="config().text">{{ config().label }}</span>
                </div>
                <p v-if="message && severity !== 'none'" :class="['mt-1.5 text-xs leading-relaxed', config().sub]">
                    {{ message }}
                </p>
            </div>
        </transition>
    </div>
</template>
