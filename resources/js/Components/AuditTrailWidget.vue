<script setup>
import { 
    ClipboardDocumentListIcon, ClockIcon, ArrowTopRightOnSquareIcon,
    ChevronDownIcon, PlusCircleIcon, PencilSquareIcon, TrashIcon, ExclamationCircleIcon
} from '@heroicons/vue/24/outline';
import { Link } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    logs: {
        type: Array,
        default: () => []
    }
});

const isExpanded = ref(false);

const formatTime = (date) => {
    const d = new Date(date);
    return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
};

const getActionColor = (action) => {
    switch (action) {
        case 'created': return 'text-emerald-500 bg-emerald-50 border-emerald-100';
        case 'updated': return 'text-amber-500 bg-amber-50 border-amber-100';
        case 'deleted': return 'text-rose-500 bg-rose-50 border-rose-100';
        default: return 'text-indigo-500 bg-indigo-50 border-indigo-100';
    }
};

const getActionIcon = (action) => {
    switch (action) {
        case 'created': return PlusCircleIcon;
        case 'updated': return PencilSquareIcon;
        case 'deleted': return TrashIcon;
        default: return ExclamationCircleIcon;
    }
};

const getActionLabel = (action) => {
    switch (action) {
        case 'created': return 'Registered';
        case 'updated': return 'Modified';
        case 'deleted': return 'Removed';
        default: return action;
    }
};
</script>

<template>
    <div 
        class="bg-white rounded-[2.5rem] shadow-sm border border-slate-100 flex flex-col h-fit transition-all duration-700 ease-[cubic-bezier(0.175,0.885,0.32,1.275)] group overflow-hidden"
        :class="[
            isExpanded ? 'p-7 shadow-2xl shadow-slate-200/40 ring-4 ring-slate-50 translate-y-[-4px]' : 'p-0 hover:shadow-md hover:translate-y-[-2px]'
        ]"
    >
        <!-- Header / Toggle -->
        <div 
            @click="isExpanded = !isExpanded"
            class="flex items-center justify-between cursor-pointer select-none group/header transition-all duration-500"
            :class="isExpanded ? 'p-0 mb-8' : 'p-4 px-7'"
        >
            <div class="flex items-center gap-4">
                <div 
                    class="p-3 bg-slate-50 text-slate-600 rounded-[1.25rem] transition-transform duration-500 group-hover:scale-110 shadow-sm"
                    :class="{ 'scale-110 !bg-slate-900 !text-white rotate-[360deg]': isExpanded }"
                >
                    <ClipboardDocumentListIcon class="w-6 h-6 transition-transform duration-700" :class="{ 'rotate-12': isExpanded }" />
                </div>
                <div>
                    <h3 class="font-black text-slate-800 text-lg leading-tight uppercase tracking-tight">{{ $t('Recent Audit Trail') }}</h3>
                    <p class="text-[11px] text-slate-400 font-bold uppercase tracking-widest mt-0.5">{{ $t('System activities and logs') }}</p>
                </div>
            </div>
            
            <div class="flex items-center gap-4">
                <!-- Compact Preview Status (Last 3 events) -->
                <div v-if="!isExpanded" class="hidden md:flex items-center gap-1.5 animate-fadeIn">
                     <div v-for="log in logs.slice(0, 3)" :key="log.id" 
                          class="p-1 px-1.5 rounded-md border flex items-center gap-1" 
                          :class="getActionColor(log.action)">
                          <component :is="getActionIcon(log.action)" class="w-2.5 h-2.5" />
                          <span class="text-[8px] font-black uppercase tracking-tight">{{ getActionLabel(log.action) }}</span>
                     </div>
                </div>

                <div class="flex items-center gap-3">
                    <Link :href="route('audit.index')" class="p-1.5 hover:bg-slate-50 rounded-lg transition-colors group-hover/header:bg-slate-50" @click.stop>
                        <ArrowTopRightOnSquareIcon class="w-5 h-5 text-slate-400 group-hover/header:text-indigo-600" />
                    </Link>
                    <div class="p-2 transition-all duration-500 rounded-full" :class="isExpanded ? 'bg-slate-50 rotate-180' : 'group-hover/header:bg-slate-50'">
                        <ChevronDownIcon class="w-5 h-5 text-slate-400 transition-colors duration-300" :class="{ 'text-slate-900': isExpanded }" />
                    </div>
                </div>
            </div>
        </div>

        <!-- Expandable Content Wrapper -->
        <div 
            class="transition-all duration-700 ease-[cubic-bezier(0.175,0.885,0.32,1.275)] overflow-hidden"
            :class="isExpanded ? 'max-h-[600px] opacity-100 scale-100' : 'max-h-0 opacity-0 scale-[0.98] pointer-events-none invisible p-0 m-0'"
        >
            <div class="min-h-0 overflow-y-auto max-h-[400px] pr-2 scrollbar-thin scrollbar-thumb-slate-200 pt-2">
                <div v-if="logs.length" class="space-y-6">
                    <div v-for="log in logs" :key="log.id" class="flex gap-4 group/item">
                        <!-- Timeline indicator -->
                        <div class="flex flex-col items-center">
                            <div class="w-2.5 h-2.5 rounded-full mt-1.5 border-2 border-white ring-2 transition-all duration-300 ring-slate-100 group-hover/item:ring-indigo-200 shadow-sm"
                                 :class="getActionColor(log.action).split(' ')[0].replace('text', 'bg')"></div>
                            <div class="w-px h-full bg-slate-100 group-last:bg-transparent mt-1 group-hover/item:bg-indigo-100 transition-colors"></div>
                        </div>

                        <div class="flex-1 pb-4 border-b border-white group-last:border-transparent">
                            <div class="flex items-center justify-between mb-2">
                                <div class="flex items-center gap-2">
                                    <span class="text-[9px] font-black uppercase tracking-widest px-2 py-0.5 rounded-md border"
                                          :class="getActionColor(log.action)">
                                        {{ getActionLabel(log.action) }}
                                    </span>
                                    <span class="text-[12px] font-black text-slate-800">
                                        {{ log.user?.name || 'System' }}
                                    </span>
                                </div>
                                <span class="text-[10px] font-black text-slate-400 flex items-center gap-1 bg-slate-50 px-2 py-1 rounded-full border border-slate-100">
                                    <ClockIcon class="w-3.5 h-3.5 text-indigo-400" />
                                    {{ formatTime(log.created_at) }}
                                </span>
                            </div>
                            <p class="text-[11px] font-bold text-slate-500 leading-relaxed group-hover/item:text-slate-800 transition-colors italic">
                                <span v-html="log.human_readable_changes" class="[&>b]:text-indigo-600 [&>b]:font-black [&>code]:bg-slate-50 [&>code]:px-1.5 [&>code]:py-0.5 [&>code]:rounded-md [&>code]:text-slate-900 [&>code]:border [&>code]:border-slate-100"></span>
                            </p>
                        </div>
                    </div>
                </div>
                <div v-else class="flex flex-col items-center justify-center py-10 text-slate-300">
                    <ClipboardDocumentListIcon class="w-16 h-16 mb-4 opacity-10" />
                    <p class="text-xs font-black uppercase tracking-widest">{{ $t('No recent activities') }}</p>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.scrollbar-thin::-webkit-scrollbar { width: 4px; }
.scrollbar-thin::-webkit-scrollbar-track { background: transparent; }
.scrollbar-thin::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }

.animate-fadeIn {
    animation: fadeIn 0.4s ease-out forwards;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(4px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>
