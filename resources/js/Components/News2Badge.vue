<script setup>
/**
 * News2Badge.vue
 * Displays the NEWS2 Early Warning Score with color-coded severity.
 */
import { computed } from 'vue';
import { ExclamationCircleIcon, CheckCircleIcon, ExclamationTriangleIcon } from '@heroicons/vue/24/solid';

const props = defineProps({
    score: { type: Number, required: true },
    level: { type: String, required: true }, // 'Low' | 'Medium' | 'High'
    action: { type: String, default: '' },
    breakdown: { type: Object, default: () => ({}) },
    showBreakdown: { type: Boolean, default: false },
});

const colorConfig = computed(() => {
    if (props.level === 'High') return {
        bg: 'bg-red-50',
        border: 'border-red-300',
        badge: 'bg-red-600',
        text: 'text-red-800',
        sub: 'text-red-600',
        dot: 'bg-red-500',
        icon: ExclamationCircleIcon,
        pulse: true,
    };
    if (props.level === 'Medium') return {
        bg: 'bg-amber-50',
        border: 'border-amber-300',
        badge: 'bg-amber-500',
        text: 'text-amber-800',
        sub: 'text-amber-600',
        dot: 'bg-amber-400',
        icon: ExclamationTriangleIcon,
        pulse: false,
    };
    return {
        bg: 'bg-emerald-50',
        border: 'border-emerald-200',
        badge: 'bg-emerald-600',
        text: 'text-emerald-800',
        sub: 'text-emerald-600',
        dot: 'bg-emerald-400',
        icon: CheckCircleIcon,
        pulse: false,
    };
});
</script>

<template>
    <div :class="['rounded-2xl border-2 p-4 transition-all', colorConfig.bg, colorConfig.border]">
        <div class="flex items-center gap-4">
            <!-- Score circle -->
            <div :class="['relative w-16 h-16 rounded-full flex items-center justify-center text-white shadow-lg flex-shrink-0', colorConfig.badge]">
                <span class="text-2xl font-black">{{ score }}</span>
                <span v-if="colorConfig.pulse" class="absolute inset-0 rounded-full animate-ping opacity-30" :class="colorConfig.badge"></span>
            </div>

            <!-- Text content -->
            <div class="flex-1">
                <div class="flex items-center gap-2">
                    <component :is="colorConfig.icon" class="w-5 h-5" :class="colorConfig.sub" />
                    <p class="font-black text-base" :class="colorConfig.text">
                        NEWS2 Score: {{ level }} Risk
                    </p>
                </div>
                <p class="text-sm mt-1" :class="colorConfig.sub">{{ action }}</p>
            </div>
        </div>

        <!-- Breakdown table -->
        <div v-if="showBreakdown && Object.keys(breakdown).length > 0" class="mt-4 pt-4 border-t" :class="colorConfig.border">
            <p class="text-xs font-bold uppercase mb-2" :class="colorConfig.sub">Score Breakdown</p>
            <div class="grid grid-cols-2 gap-2">
                <div
                    v-for="(item, key) in breakdown" :key="key"
                    class="flex items-center justify-between bg-white bg-opacity-60 rounded-lg px-3 py-1.5 text-xs"
                >
                    <span :class="colorConfig.text" class="font-medium">{{ item.label }}</span>
                    <div class="flex items-center gap-2">
                        <span class="text-slate-500">{{ item.value }}</span>
                        <span class="font-black rounded px-1.5 py-0.5"
                            :class="item.score === 0 ? 'text-emerald-700 bg-emerald-100' : 'text-red-700 bg-red-100'"
                        >+{{ item.score }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
