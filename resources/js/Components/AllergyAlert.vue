<script setup>
/**
 * AllergyAlert.vue
 * Real-time client-side allergy check for the prescribing form.
 * Compares the typed drug name against the patient's allergy list.
 */
import { computed } from 'vue';
import { ExclamationTriangleIcon, XMarkIcon } from '@heroicons/vue/24/solid';
import { ShieldExclamationIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
    /** Array of allergy entries - can be strings or objects with { substance, name } */
    allergies: { type: Array, default: () => [] },
    /** The drug name currently typed by the clinician */
    drugName: { type: String, default: '' },
});

const matchedAllergy = computed(() => {
    if (!props.drugName || props.drugName.length < 2) return null;
    if (!props.allergies || props.allergies.length === 0) return null;

    const lower = props.drugName.toLowerCase().trim();

    for (const allergy of props.allergies) {
        const raw = typeof allergy === 'object'
            ? (allergy.substance ?? allergy.name ?? '')
            : String(allergy);
        const allergyLower = raw.toLowerCase().trim();
        if (!allergyLower) continue;

        if (lower.includes(allergyLower) || allergyLower.includes(lower)) {
            return raw;
        }
    }
    return null;
});
</script>

<template>
    <transition
        enter-active-class="transition-all duration-300 ease-out"
        enter-from-class="opacity-0 scale-95 -translate-y-2"
        enter-to-class="opacity-100 scale-100 translate-y-0"
        leave-active-class="transition-all duration-200 ease-in"
        leave-from-class="opacity-100 scale-100 translate-y-0"
        leave-to-class="opacity-0 scale-95 -translate-y-2"
    >
        <div
            v-if="matchedAllergy"
            role="alert"
            class="flex items-start gap-3 p-4 bg-red-50 border-2 border-red-400 rounded-xl shadow-lg"
        >
            <div class="flex-shrink-0 w-10 h-10 bg-red-100 border border-red-300 rounded-full flex items-center justify-center">
                <ShieldExclamationIcon class="w-6 h-6 text-red-600" />
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-black text-red-800 uppercase tracking-wide">⛔ Allergy Alert</p>
                <p class="text-sm text-red-700 mt-0.5">
                    This patient is recorded as allergic to
                    <strong class="font-bold underline">{{ matchedAllergy }}</strong>.
                    Verify before prescribing.
                </p>
            </div>
            <ExclamationTriangleIcon class="w-5 h-5 text-red-500 flex-shrink-0 mt-0.5 animate-pulse" />
        </div>
    </transition>
</template>
