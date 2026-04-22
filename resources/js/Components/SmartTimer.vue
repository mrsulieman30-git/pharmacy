<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { 
    XMarkIcon, PlayIcon, PauseIcon, ArrowPathIcon, 
    MinusSmallIcon, StopIcon, PlusIcon, PencilIcon,
    Cog6ToothIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    isOpen: Boolean
});

const emit = defineEmits(['close']);

// ----------------- DRAG LOGIC -----------------
const positionX = ref(100);
const positionY = ref(100);
const isDragging = ref(false);
let startMouseX = 0;
let startMouseY = 0;
let startPosX = 0;
let startPosY = 0;

const startDrag = (e) => {
    if (e.target.tagName.toLowerCase() === 'input' || e.target.tagName.toLowerCase() === 'button') return;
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
    e.preventDefault(); 
    const clientX = e.clientX || e.touches?.[0].clientX;
    const clientY = e.clientY || e.touches?.[0].clientY;
    const dx = clientX - startMouseX;
    const dy = clientY - startMouseY;
    
    // Bounds
    const newX = Math.max(0, Math.min(window.innerWidth - 300, startPosX + dx));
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

// ----------------- MULTI TIMER LOGIC -----------------
const defaultTimers = [
    { id: Date.now(), name: 'Timer 1', mode: 'countdown', timeInSeconds: 0, isRunning: false, isAlarming: false, skippedMessage: '', isEditingTime: false, editH: 0, editM: 0, editS: 0 }
];
const timers = ref(defaultTimers);
const isMinimized = ref(false);

const isSettingsOpen = ref(false);

const defaultPresets = [
    { id: 1, name: '30m ESR', minutes: 30 },
    { id: 2, name: '15m Spin', minutes: 15 },
    { id: 3, name: '5m Coag', minutes: 5 }
];
const presets = ref(defaultPresets);

const newPresetName = ref('');
const newPresetMins = ref('');

// Background sync
onMounted(() => {
    const saved = localStorage.getItem('smart_timer_data');
    if (saved) {
        try {
            const data = JSON.parse(saved);
            
            if (data.positionX !== undefined) positionX.value = data.positionX;
            if (data.positionY !== undefined) positionY.value = data.positionY;
            if (data.isMinimized !== undefined) isMinimized.value = data.isMinimized;
            if (data.presets && Array.isArray(data.presets)) presets.value = data.presets;
            
            if (data.timers && Array.isArray(data.timers)) {
                const elapsedSeconds = data.lastSavedAt ? Math.floor((Date.now() - data.lastSavedAt) / 1000) : 0;
                
                timers.value = data.timers.map(t => {
                    t.isEditingTime = false; // Always load closed edit panels
                    if (t.isRunning && elapsedSeconds > 0) {
                        if (t.mode === 'countdown') {
                            t.timeInSeconds -= elapsedSeconds;
                            if (t.timeInSeconds <= 0) {
                                t.timeInSeconds = 0;
                                t.isRunning = false;
                                t.isAlarming = true;
                            }
                        } else {
                            t.timeInSeconds += elapsedSeconds;
                        }
                    }
                    return t;
                });
            }
        } catch (e) { console.error('Failed to parse timer data', e); }
    }
    
    // Resume intervals
    timers.value.forEach(t => {
        if (t.isRunning) {
            t.isRunning = false; 
            startTimer(t);
        } else if (t.isAlarming) {
            triggerAlarm(t);
        }
    });

    watch(() => [timers.value, isMinimized.value, positionX.value, positionY.value, presets.value], () => {
        saveState();
    }, { deep: true });
});

const saveState = () => {
    localStorage.setItem('smart_timer_data', JSON.stringify({
        lastSavedAt: Date.now(),
        positionX: positionX.value,
        positionY: positionY.value,
        isMinimized: isMinimized.value,
        timers: timers.value,
        presets: presets.value
    }));
};

const audioRef = ref(null);
const intervalMap = {};
const alarmTimeoutMap = {};

const globalIsAlarming = computed(() => timers.value.some(t => t.isAlarming));
const activeTimersCount = computed(() => timers.value.filter(t => t.isRunning).length);

// Basic CRUD Operations
const addTimer = () => {
    timers.value.push({
        id: Date.now() + Math.random(),
        name: `Timer ${timers.value.length + 1}`,
        mode: 'countdown',
        timeInSeconds: 0,
        isRunning: false,
        isAlarming: false,
        skippedMessage: '',
        isEditingTime: false, editH: 0, editM: 0, editS: 0
    });
};

const removeTimer = (id) => {
    const t = timers.value.find(x => x.id === id);
    if(t) {
        stopTimer(t);
        stopAlarm(t);
    }
    timers.value = timers.value.filter(x => x.id !== id);
    if (timers.value.length === 0) addTimer();
};

const addPreset = () => {
    if(!newPresetName.value.trim() || !newPresetMins.value) return;
    presets.value.push({
        id: Date.now(),
        name: newPresetName.value.trim(),
        minutes: parseFloat(newPresetMins.value)
    });
    newPresetName.value = '';
    newPresetMins.value = '';
};

const removePreset = (id) => {
    presets.value = presets.value.filter(p => p.id !== id);
};

// Formatter
const formattedTimeParts = (seconds) => {
    const absSeconds = Math.abs(seconds);
    const hrs = Math.floor(absSeconds / 3600);
    const mins = Math.floor((absSeconds % 3600) / 60);
    const secs = absSeconds % 60;
    const pad = (n) => n.toString().padStart(2, '0');
    return { h: pad(hrs), m: pad(mins), s: pad(secs) };
};

// Input Panel Logic
const enableEditTime = (t) => {
    if (t.isRunning || t.isAlarming) return;
    const absSeconds = Math.abs(t.timeInSeconds);
    t.editH = Math.floor(absSeconds / 3600);
    t.editM = Math.floor((absSeconds % 3600) / 60);
    t.editS = absSeconds % 60;
    t.isEditingTime = true;
};

const applyEditTime = (t) => {
    t.timeInSeconds = (parseInt(t.editH || 0) * 3600) + (parseInt(t.editM || 0) * 60) + parseInt(t.editS || 0);
    t.isEditingTime = false;
};

const togglePlay = (t) => {
    if (t.isRunning) {
        stopTimer(t);
    } else {
        if(t.isEditingTime) applyEditTime(t);
        startTimer(t);
    }
};

const startTimer = (t) => {
    if (t.isRunning) return;
    if (t.mode === 'countdown' && t.timeInSeconds <= 0) return;
    
    t.skippedMessage = '';
    t.isRunning = true;
    
    intervalMap[t.id] = setInterval(() => {
        if (t.mode === 'countdown') {
            t.timeInSeconds--;
            if (t.timeInSeconds <= 0) {
                triggerAlarm(t);
            }
        } else {
            t.timeInSeconds++;
        }
    }, 1000);
};

const stopTimer = (t) => {
    t.isRunning = false;
    if (intervalMap[t.id]) {
        clearInterval(intervalMap[t.id]);
        delete intervalMap[t.id];
    }
};

const resetTimer = (t) => {
    stopTimer(t);
    t.timeInSeconds = 0;
    t.isEditingTime = false;
    stopAlarm(t);
    t.skippedMessage = '';
};

const setPreset = (t, mins) => {
    t.mode = 'countdown';
    stopTimer(t);
    stopAlarm(t);
    t.skippedMessage = '';
    t.isEditingTime = false;
    t.timeInSeconds = mins * 60;
    startTimer(t);
};

// ----------------- ALARM LOGIC -----------------
const triggerAlarm = (t) => {
    stopTimer(t);
    t.isAlarming = true;
    isMinimized.value = false;
    t.isEditingTime = false;

    if (audioRef.value && audioRef.value.paused) {
        audioRef.value.currentTime = 0;
        audioRef.value.play().catch(e => console.log('Audio autoplay blocked', e));
    }

    alarmTimeoutMap[t.id] = setTimeout(() => {
        if (t.isAlarming) {
            stopAlarm(t);
            t.skippedMessage = "Timer Skipped (Unattended)";
        }
    }, 60000);
};

const stopAlarm = (t) => {
    t.isAlarming = false;
    if (alarmTimeoutMap[t.id]) {
        clearTimeout(alarmTimeoutMap[t.id]);
        delete alarmTimeoutMap[t.id];
    }
    checkGlobalAudio();
};

const checkGlobalAudio = () => {
    if (!timers.value.some(t => t.isAlarming)) {
        if (audioRef.value) {
            audioRef.value.pause();
            audioRef.value.currentTime = 0;
        }
    }
};

const closeWidget = () => {
    timers.value.forEach(t => { stopTimer(t); stopAlarm(t); });
    emit('close');
};

onUnmounted(() => {
    timers.value.forEach(t => { stopTimer(t); stopAlarm(t); });
});
</script>

<template>
    <div v-if="isOpen">
        <div v-if="globalIsAlarming" class="fixed inset-0 z-[9998] pointer-events-none mix-blend-color-dodge animate-alarm-flash"></div>
        <audio ref="audioRef" src="/audio/lab-alarm.mp3" loop preload="auto"></audio>

        <div 
            class="fixed z-[9999] shadow-2xl rounded-2xl border backdrop-blur-xl transition-all duration-300 flex flex-col max-h-[80vh]"
            :class="[
                globalIsAlarming ? 'border-red-500 shadow-red-500/50 bg-red-900/90' : 'border-white/20 bg-slate-900/90',
                isMinimized ? 'w-56' : 'w-80'
            ]"
            :style="{ left: positionX + 'px', top: positionY + 'px', transform: isDragging ? 'scale(1.02)' : 'scale(1)' }"
        >
            <div 
                @mousedown="startDrag"
                @touchstart="startDrag"
                class="h-10 rounded-t-2xl flex items-center justify-between px-4 cursor-move border-b border-white/10 select-none shrink-0"
                :class="globalIsAlarming ? 'bg-red-800' : 'bg-slate-800'"
            >
                <div class="flex items-center gap-2">
                    <div class="font-bold text-xs uppercase tracking-wider text-white">
                        <span v-if="isSettingsOpen">Presets Manager</span>
                        <span v-else>Lab Timers</span>
                    </div>
                    <span v-if="!isMinimized && !isSettingsOpen && activeTimersCount > 0" class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-400 text-[10px] font-bold">
                        {{ activeTimersCount }} Active
                    </span>
                </div>
                <div class="flex gap-3">
                    <button v-if="!isSettingsOpen" @click="isMinimized = !isMinimized" class="text-slate-300 hover:text-white transition-colors" title="Minimize/Expand">
                        <MinusSmallIcon class="w-5 h-5" />
                    </button>
                    <button v-if="!isMinimized" @click="isSettingsOpen = !isSettingsOpen" class="text-slate-300 hover:text-white transition-colors" title="Manage Presets">
                        <Cog6ToothIcon class="w-4 h-4 mt-0.5" :class="isSettingsOpen ? 'text-indigo-400' : ''" />
                    </button>
                    <button @click="closeWidget" class="text-slate-300 hover:text-red-400 transition-colors" title="Close">
                        <XMarkIcon class="w-5 h-5" />
                    </button>
                </div>
            </div>

            <div v-if="isMinimized && !isSettingsOpen" class="p-3 flex items-center justify-between">
                <div class="font-mono text-lg font-bold" :class="globalIsAlarming ? 'text-red-300 animate-pulse' : 'text-emerald-400'">
                    {{ activeTimersCount }} Running
                </div>
                <button v-if="globalIsAlarming" @click="isMinimized = false" class="p-1.5 bg-white text-red-600 rounded-full animate-bounce shadow">
                    <StopIcon class="w-4 h-4" />
                </button>
            </div>

            <!-- SETTINGS MENU -->
            <div v-else-if="isSettingsOpen" class="flex-1 overflow-y-auto p-4 space-y-4 custom-scrollbar bg-slate-800/50 rounded-b-2xl">
                <div class="text-xs text-slate-400 uppercase font-bold tracking-widest text-center border-b border-slate-700 pb-2 mb-2">My Quick Presets</div>
                
                <div class="space-y-2 mb-4 max-h-48 overflow-y-auto custom-scrollbar">
                    <div v-for="p in presets" :key="p.id" class="flex items-center justify-between bg-slate-800 border border-slate-700 px-3 py-2 rounded-lg">
                        <div class="flex flex-col">
                            <span class="text-sm font-bold text-slate-200">{{ p.name }}</span>
                            <span class="text-xs text-slate-400 font-mono">{{ p.minutes }} mins</span>
                        </div>
                        <button @click="removePreset(p.id)" class="text-slate-500 hover:text-red-400 transition" title="Delete">
                            <XMarkIcon class="w-4 h-4" />
                        </button>
                    </div>
                    <div v-if="presets.length === 0" class="text-xs text-center text-slate-500 italic py-2">No custom presets added.</div>
                </div>

                <div class="bg-slate-900 border border-indigo-500/30 p-3 rounded-xl flex flex-col gap-2 shadow-inner">
                    <div class="text-[10px] text-indigo-400 font-bold uppercase tracking-widest">Add New</div>
                    <input v-model="newPresetName" placeholder="Shortcut Name (e.g. ESR Test)" class="bg-slate-800 border border-slate-700 text-white text-sm rounded outline-none p-1.5 focus:border-indigo-500" />
                    <div class="flex gap-2">
                        <input type="number" v-model="newPresetMins" placeholder="Minutes" class="flex-1 bg-slate-800 border border-slate-700 text-white text-sm rounded outline-none p-1.5 focus:border-indigo-500 text-center" min="0" step="0.5" />
                        <button @click="addPreset" class="px-4 bg-indigo-500/20 text-indigo-400 text-sm font-bold rounded hover:bg-indigo-500/40 transition border border-indigo-500/50">Add</button>
                    </div>
                </div>
                
                <button @click="isSettingsOpen = false" class="w-full mt-4 py-2 bg-slate-700 hover:bg-slate-600 text-white font-bold text-sm rounded-lg flex items-center justify-center border border-slate-600 transition shadow">
                    Done
                </button>
            </div>

            <!-- TIMERS LIST -->
            <div v-else class="flex-1 overflow-y-auto p-3 space-y-3 custom-scrollbar">
                <div v-for="(t, index) in timers" :key="t.id" 
                    class="p-4 rounded-xl border transition-all"
                    :class="[
                        t.isAlarming ? 'bg-white shadow-[0_0_20px_rgba(2ef,68,68,0.5)] border-red-500' : 'bg-slate-800 border-slate-700/50 hover:border-slate-600'
                    ]">
                    
                    <div class="flex justify-between items-center mb-3">
                        <div class="flex items-center group relative w-full mr-2">
                            <input v-model="t.name" class="w-full bg-transparent border-b border-transparent focus:border-indigo-500 text-sm font-bold text-white focus:bg-slate-900/50 px-1 py-0.5 rounded outline-none transition" :class="t.isAlarming ? 'text-slate-900' : 'text-slate-200'" placeholder="Timer Name" />
                            <PencilIcon class="w-3 h-3 absolute right-2 opacity-0 group-hover:opacity-50 pointer-events-none transition" :class="t.isAlarming ? 'text-slate-400' : 'text-white'" />
                        </div>
                        <button v-if="timers.length > 1" @click="removeTimer(t.id)" class="p-1 hover:bg-red-500/20 text-slate-400 hover:text-red-400 rounded transition flex-shrink-0">
                            <XMarkIcon class="w-4 h-4" />
                        </button>
                    </div>

                    <!-- Digital Display / Wheel Edit -->
                    <div class="flex justify-between items-end mb-3">
                        
                        <div v-if="t.isEditingTime && !t.isRunning && !t.isAlarming" class="flex items-center gap-1">
                            <input type="number" v-model="t.editH" @blur="applyEditTime(t)" class="wheel-input" min="0" max="99" />
                            <span class="text-slate-500 font-bold">:</span>
                            <input type="number" v-model="t.editM" @blur="applyEditTime(t)" class="wheel-input" min="0" max="59" />
                            <span class="text-slate-500 font-bold">:</span>
                            <input type="number" v-model="t.editS" @blur="applyEditTime(t)" class="wheel-input" min="0" max="59" />
                        </div>
                        <div v-else
                            @click="enableEditTime(t)"
                            class="font-mono text-4xl font-black tracking-tighter"
                            :class="[
                                t.isAlarming ? 'text-red-600 animate-pulse' : 
                                (t.isRunning ? 'bg-clip-text text-transparent bg-gradient-to-r from-emerald-400 to-cyan-400' : 'text-slate-300 hover:text-white cursor-pointer')
                            ]"
                            style="line-height:1;"
                            title="Click to edit manual time"
                        >
                            {{ formattedTimeParts(t.timeInSeconds).h !== '00' ? formattedTimeParts(t.timeInSeconds).h + ':' : '' }}{{ formattedTimeParts(t.timeInSeconds).m }}:{{ formattedTimeParts(t.timeInSeconds).s }}
                        </div>
                        
                        <div v-if="!t.isAlarming" class="flex bg-slate-900 rounded p-1 border border-slate-700">
                            <button @click="t.mode='countdown'" :class="t.mode==='countdown' ? 'bg-slate-600 text-white shadow-sm' : 'text-slate-500'" class="px-2 py-0.5 text-[10px] font-bold rounded">TMR</button>
                            <button @click="t.mode='countup'" :class="t.mode==='countup' ? 'bg-slate-600 text-white shadow-sm' : 'text-slate-500'" class="px-2 py-0.5 text-[10px] font-bold rounded">STP</button>
                        </div>
                    </div>

                    <div v-if="t.skippedMessage" class="text-red-400 text-xs font-bold font-mono uppercase truncate mb-2">
                        !! {{ t.skippedMessage }} !!
                    </div>

                    <div v-if="t.isAlarming" class="w-full">
                        <button @click="stopAlarm(t)" class="w-full py-2 bg-red-600 text-white font-black rounded-lg shadow-lg hover:bg-red-700 transition uppercase tracking-widest flex items-center justify-center gap-2 text-sm">
                            <StopIcon class="w-4 h-4" /> Dismiss
                        </button>
                    </div>
                    <div v-else class="flex flex-col gap-2">
                        <div class="flex gap-2">
                            <button @click="togglePlay(t)" 
                                class="flex-1 py-1.5 font-bold rounded-lg border flex items-center justify-center gap-1 transition text-sm shadow-sm"
                                :class="t.isRunning ? 'bg-amber-500/10 text-amber-500 border-amber-500/30 hover:bg-amber-500/20' : 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30 hover:bg-emerald-500/20'"
                            >
                                <PauseIcon v-if="t.isRunning" class="w-4 h-4" />
                                <PlayIcon v-else class="w-4 h-4" />
                            </button>
                            <button @click="resetTimer(t)" class="px-3 py-1.5 bg-slate-700 hover:bg-slate-600 text-slate-300 rounded-lg transition" title="Reset">
                                <ArrowPathIcon class="w-4 h-4" />
                            </button>
                        </div>
                        
                        <!-- Dynamic Presets -->
                        <div class="flex gap-1.5 mt-1 overflow-x-auto custom-scrollbar pb-1 pt-1" v-if="presets.length > 0">
                            <button v-for="p in presets" :key="p.id" @click="setPreset(t, p.minutes)" class="whitespace-nowrap px-2 py-1 bg-indigo-500/10 text-indigo-300 font-bold text-[10px] rounded border border-indigo-500/20 hover:bg-indigo-500/30">
                                {{ p.name }}
                            </button>
                        </div>
                    </div>

                </div>
            </div>
            
            <div v-if="!isMinimized && !isSettingsOpen" class="p-3 border-t border-slate-700 bg-slate-800/80 rounded-b-2xl shrink-0">
                <button @click="addTimer" class="w-full py-2 bg-slate-700 hover:bg-slate-600 text-white font-bold text-sm rounded-lg flex items-center justify-center gap-2 border border-slate-600 transition shadow-inner">
                    <PlusIcon class="w-4 h-4" /> Add New Timer
                </button>
            </div>
        </div>
    </div>
</template>

<style scoped>
@keyframes alarm-flash {
    0% { background-color: rgba(239, 68, 68, 0.4); }
    50% { background-color: rgba(59, 130, 246, 0.4); }
    100% { background-color: rgba(239, 68, 68, 0.4); }
}
.animate-alarm-flash {
    animation: alarm-flash 0.5s infinite;
}

.custom-scrollbar::-webkit-scrollbar { width: 6px; height: 4px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(148, 163, 184, 0.3); border-radius: 10px; }
.custom-scrollbar::-webkit-scrollbar-thumb:hover { background: rgba(148, 163, 184, 0.5); }

/* Wheel Input Styles */
.wheel-input {
    @apply w-12 h-10 bg-slate-900 border border-slate-700 text-white font-mono text-xl font-bold text-center rounded outline-none p-0 appearance-none shadow-inner;
}
.wheel-input:focus {
    @apply border-emerald-500 bg-slate-950;
}
.wheel-input::-webkit-outer-spin-button,
.wheel-input::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
}
</style>
