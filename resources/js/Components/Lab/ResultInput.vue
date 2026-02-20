<script setup>
import { ref, computed, onMounted, nextTick } from 'vue';
import { ExclamationTriangleIcon, CheckCircleIcon } from '@heroicons/vue/24/solid';

const props = defineProps({
    modelValue: [String, Number],
    test: {
        type: Object,
        required: true
    }, // Expects the LabTest object (Single or Component) with 'reference_ranges' relation loaded
    patientAge: {
        type: Number,
        default: 0
    },
    patientGender: {
        type: String,
        default: 'All'
    },
    autofocus: {
        type: Boolean,
        default: false
    },
    disabled: {
        type: Boolean,
        default: false
    }
});

const emit = defineEmits(['update:modelValue', 'next-field']);
const inputRef = ref(null);

// 1. Determine Applicable Reference Range
// Filters the array of ranges attached to the test based on patient demographics
const range = computed(() => {
    // Handle case where test might be wrapped or direct
    const ranges = props.test.reference_ranges || [];

    // Safety check: ensure ranges exist and is an array
    if (!Array.isArray(ranges) || ranges.length === 0) return null;

    // Filter: Gender match (Specific or 'All') AND Age match
    return ranges.find(r => {
        const genderMatch = r.gender === 'All' || r.gender === props.patientGender;
        const ageMatch = props.patientAge >= r.age_min && props.patientAge <= r.age_max;
        return genderMatch && ageMatch;
    });
});

// 2. Real-time Analysis (Flagging)
const flag = computed(() => {
    // If empty or non-numeric, we can't flag against numeric ranges
    if (props.modelValue === '' || props.modelValue === null) return null;

    const val = parseFloat(props.modelValue);
    if (isNaN(val)) return 'Text'; // Text result (e.g. "Positive")

    if (!range.value) return 'Normal'; // No range defined = assume normal

    // Critical Checks (Priority)
    // Check if critical values are defined (not null) and if bounds are met
    if (range.value.critical_low != null && val <= range.value.critical_low) return 'Critical Low';
    if (range.value.critical_high != null && val >= range.value.critical_high) return 'Critical High';

    // Standard Range Checks
    if (range.value.range_low != null && val < range.value.range_low) return 'Low';
    if (range.value.range_high != null && val > range.value.range_high) return 'High';

    return 'Normal';
});

// 3. Styling based on Flag
const statusClasses = computed(() => {
    switch (flag.value) {
        case 'Critical Low':
        case 'Critical High':
            return 'bg-red-50 text-red-900 border-red-500 focus:border-red-500 focus:ring-red-200 animate-pulse font-bold';
        case 'Low':
        case 'High':
            return 'bg-orange-50 text-orange-800 border-orange-400 focus:border-orange-500 focus:ring-orange-200 font-semibold';
        case 'Normal':
            return 'bg-green-50 text-green-900 border-green-400 focus:border-green-500 focus:ring-green-200';
        default:
            // Default / Text result or empty
            return 'bg-white border-gray-300 focus:border-indigo-500 focus:ring-indigo-200';
    }
});

// 4. Keyboard Navigation
const handleKey = (e) => {
    // Enter key submits or moves to next field (handled by parent logic if needed)
    if (e.key === 'Enter') {
        // e.preventDefault(); // Optional: prevent form submit if desired
        emit('next-field');
    }
};

// 5. Auto-focus
onMounted(() => {
    if (props.autofocus) {
        nextTick(() => inputRef.value?.focus());
    }
});
</script>

<template>
    <div class="relative w-full">
        <div class="relative flex rounded-md shadow-sm">
            <input
                ref="inputRef"
                :value="modelValue"
                @input="$emit('update:modelValue', $event.target.value)"
                @keydown="handleKey"
                :disabled="disabled"
                :type="test.result_type === 'number' ? 'number' : 'text'"
                :step="test.result_type === 'number' ? 'any' : null"
                class="block w-full rounded-md pr-10 sm:text-sm transition-colors duration-200 focus:ring focus:ring-opacity-50"
                :class="statusClasses"
                :placeholder="test.units ? `Value in ${test.units}` : 'Result...'"
            />

            <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                <ExclamationTriangleIcon v-if="flag && flag.includes('Critical')" class="h-5 w-5 text-red-600" aria-hidden="true" />
                <ExclamationTriangleIcon v-else-if="flag && (flag === 'High' || flag === 'Low')" class="h-5 w-5 text-orange-500" aria-hidden="true" />
                <CheckCircleIcon v-else-if="flag === 'Normal'" class="h-5 w-5 text-green-500" aria-hidden="true" />
            </div>
        </div>

        <div class="flex justify-between items-center mt-1 h-5"> <div v-if="range" class="text-[10px] text-gray-500 flex items-center">
                <span class="mr-1">Ref:</span>
                <span class="font-mono text-gray-700 font-medium">
                    {{ range.range_low }} - {{ range.range_high }}
                </span>
                <span v-if="test.units" class="ml-1 text-gray-400">{{ test.units }}</span>
            </div>
            <div v-else class="text-[10px] text-gray-400 italic">
                </div>

            <div v-if="flag && flag !== 'Normal' && flag !== 'Text'"
                 class="text-[10px] font-bold uppercase tracking-wider px-1.5 py-0.5 rounded shadow-sm"
                 :class="{
                     'bg-red-100 text-red-700 border border-red-200': flag.includes('Critical'),
                     'bg-orange-100 text-orange-700 border border-orange-200': !flag.includes('Critical')
                 }">
                {{ flag }}
            </div>
        </div>
    </div>
</template>
