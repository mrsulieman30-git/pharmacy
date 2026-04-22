<script setup>
import { ref, watch, onMounted } from 'vue';
import { 
    XMarkIcon, MinusSmallIcon 
} from '@heroicons/vue/24/solid';

const props = defineProps({
    isOpen: Boolean
});

const emit = defineEmits(['close']);

// ----------------- DRAG LOGIC -----------------
const positionX = ref(400);
const positionY = ref(100);
const isDragging = ref(false);
let startMouseX = 0;
let startMouseY = 0;
let startPosX = 0;
let startPosY = 0;

const startDrag = (e) => {
    isDragging.value = true;
    startMouseX = e.clientX || e.touches?.[0].clientX;
    startMouseY = e.clientY || e.touches?.[0].clientY;
    startPosX = positionX.value;
    startPosY = positionY.value;
    document.addEventListener('mousemove', onDrag);
    document.addEventListener('mouseup', stopDrag);
    document.addEventListener('touchmove', onDrag, { passive: false });
    document.addEventListener('touchend', stopDrag);
};

const onDrag = (e) => {
    if (!isDragging.value) return;
    e.preventDefault(); // Prevent text selection
    const clientX = e.clientX || e.touches?.[0].clientX;
    const clientY = e.clientY || e.touches?.[0].clientY;
    const dx = clientX - startMouseX;
    const dy = clientY - startMouseY;
    
    // Bounds checking
    const newX = Math.max(0, Math.min(window.innerWidth - 250, startPosX + dx));
    const newY = Math.max(0, Math.min(window.innerHeight - 100, startPosY + dy));
    
    positionX.value = newX;
    positionY.value = newY;
};

const stopDrag = () => {
    isDragging.value = false;
    document.removeEventListener('mousemove', onDrag);
    document.removeEventListener('mouseup', stopDrag);
    document.removeEventListener('touchmove', onDrag);
    document.removeEventListener('touchend', stopDrag);
};

// ----------------- CALCULATOR LOGIC -----------------
const display = ref('0');
const isMinimized = ref(false);
let previousValue = null;
let operator = null;
let newNumberState = false;

onMounted(() => {
    const saved = localStorage.getItem('smart_calc_data');
    if (saved) {
        try {
            const data = JSON.parse(saved);
            if (data.positionX !== undefined) positionX.value = data.positionX;
            if (data.positionY !== undefined) positionY.value = data.positionY;
            if (data.isMinimized !== undefined) isMinimized.value = data.isMinimized;
            if (data.display !== undefined) display.value = data.display;
            if (data.previousValue !== undefined) previousValue = data.previousValue;
            if (data.operator !== undefined) operator = data.operator;
            if (data.newNumberState !== undefined) newNumberState = data.newNumberState;
        } catch(e) {}
    }

    watch(() => [display.value, isMinimized.value, positionX.value, positionY.value], () => {
        localStorage.setItem('smart_calc_data', JSON.stringify({
            positionX: positionX.value,
            positionY: positionY.value,
            isMinimized: isMinimized.value,
            display: display.value,
            previousValue: previousValue,
            operator: operator,
            newNumberState: newNumberState
        }));
    }, { deep: true });
});

const buttons = [
    ['C', '±', '%', '÷'],
    ['7', '8', '9', '×'],
    ['4', '5', '6', '-'],
    ['1', '2', '3', '+'],
    ['0', '.', '=']
];

const handleInput = (val) => {
    if (val === 'C') {
        display.value = '0';
        previousValue = null;
        operator = null;
    } else if (val === '±') {
        display.value = String(-parseFloat(display.value));
    } else if (val === '%') {
        display.value = String(parseFloat(display.value) / 100);
    } else if (['÷', '×', '-', '+'].includes(val)) {
        calculate();
        previousValue = display.value;
        operator = val;
        newNumberState = true;
    } else if (val === '=') {
        calculate();
        operator = null;
        newNumberState = true;
    } else {
        // Numbers and decimal
        if (newNumberState) {
            display.value = val;
            newNumberState = false;
        } else {
            if (val === '.' && display.value.includes('.')) return;
            display.value = display.value === '0' && val !== '.' ? val : display.value + val;
        }
    }
};

const calculate = () => {
    if (!operator || previousValue === null) return;
    const prev = parseFloat(previousValue);
    const current = parseFloat(display.value);
    let result = 0;
    
    switch (operator) {
        case '+': result = prev + current; break;
        case '-': result = prev - current; break;
        case '×': result = prev * current; break;
        case '÷': result = current === 0 ? 'Error' : prev / current; break;
    }
    
    // Check for overflow/error
    if (result === 'Error' || !isFinite(result)) {
        display.value = 'Error';
    } else {
        // Round strictly to avoid floating point weirdness
        display.value = String(Math.round(result * 1000000) / 1000000);
    }
};

const isOperator = (val) => ['÷', '×', '-', '+', '='].includes(val);
const isFunction = (val) => ['C', '±', '%'].includes(val);

</script>

<template>
    <div v-if="isOpen" 
        class="fixed z-[9999] shadow-2xl rounded-2xl border backdrop-blur-xl transition-all duration-300"
        :class="[
            isMinimized ? 'w-48 bg-slate-900 border-indigo-500/30' : 'w-64 bg-slate-900 border-slate-700',
        ]"
        :style="{ left: positionX + 'px', top: positionY + 'px', transform: isDragging ? 'scale(1.02)' : 'scale(1)' }"
    >
        <!-- Drag Handle & Header -->
        <div 
            @mousedown="startDrag"
            @touchstart="startDrag"
            class="h-8 rounded-t-2xl flex items-center justify-between px-3 cursor-move border-b border-white/10 select-none bg-slate-800"
        >
            <div class="flex items-center gap-2">
                <div class="font-bold text-[10px] uppercase tracking-wider text-slate-300">Calculator</div>
            </div>
            <div class="flex gap-2">
                <button @click="isMinimized = !isMinimized" class="text-slate-400 hover:text-white transition-colors">
                    <MinusSmallIcon class="w-4 h-4" />
                </button>
                <button @click="emit('close')" class="text-slate-400 hover:text-red-400 transition-colors">
                    <XMarkIcon class="w-4 h-4" />
                </button>
            </div>
        </div>

        <!-- Minimized View -->
        <div v-if="isMinimized" class="p-3 text-right">
            <div class="font-mono text-xl font-bold bg-clip-text text-transparent bg-gradient-to-r from-indigo-400 to-cyan-400 truncate">
                {{ display }}
            </div>
        </div>

        <!-- Expanded View -->
        <div v-else class="p-4">
            
            <!-- Output Display -->
            <div class="w-full bg-slate-950 rounded-xl p-3 mb-4 border border-slate-800 shadow-inner overflow-hidden text-right">
                <div class="text-xs text-slate-500 font-mono h-4">{{ operator ? `${previousValue} ${operator}` : '' }}</div>
                <div class="font-mono text-3xl font-bold text-white truncate tracking-tighter" :class="display.length > 9 ? 'text-xl' : ''">
                    {{ display }}
                </div>
            </div>

            <!-- Buttons -->
            <div class="grid grid-cols-4 gap-2">
                <template v-for="(row, rIdx) in buttons" :key="rIdx">
                    <template v-for="(btn, bIdx) in row" :key="btn">
                        <button 
                            @click="handleInput(btn)"
                            class="h-12 rounded-xl flex items-center justify-center font-bold text-lg shadow-sm transition active:scale-95"
                            :class="[
                                isOperator(btn) ? 'bg-indigo-600 text-white hover:bg-indigo-500 border border-indigo-500' :
                                isFunction(btn) ? 'bg-slate-700 text-slate-200 hover:bg-slate-600 border border-slate-600' :
                                (btn === '0' ? 'col-span-2 bg-slate-800 text-white hover:bg-slate-700 border border-slate-700' : 
                                'bg-slate-800 text-white hover:bg-slate-700 border border-slate-700')
                            ]"
                        >
                            {{ btn }}
                        </button>
                    </template>
                </template>
            </div>
        </div>
    </div>
</template>
