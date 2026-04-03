<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { PrinterIcon, FunnelIcon, ArrowPathIcon } from '@heroicons/vue/24/solid';

const props = defineProps({
    logs: Object,
    filters: Object,
    users: Array
});

const filterForm = useForm({
    user_id: props.filters.user_id || '',
    start_date: props.filters.start_date || '',
    end_date: props.filters.end_date || '',
    model_type: props.filters.model_type || '',
    model_id: props.filters.model_id || '',
    action: props.filters.action || ''
});

const applyFilters = () => {
    filterForm.get(route('audit.index'), { preserveState: true });
};

const clearFilters = () => {
    filterForm.reset();
    router.get(route('audit.index'));
};

const printAudit = () => {
    window.print();
};
</script>

<template>
    <Head title="Audit Trail" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight flex items-center">
                <span class="mr-3">🛡️</span> System Audit Trail
            </h2>
        </template>

        <div class="py-8 max-w-7xl mx-auto sm:px-6 lg:px-8 print:p-0">

            <!-- Filters (Hidden in Print) -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200 mb-6 print:hidden">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-bold text-gray-800 flex items-center"><FunnelIcon class="w-5 h-5 mr-2 text-indigo-600"/> Filter Records</h3>
                    <div class="flex gap-2">
                        <button @click="clearFilters" class="px-4 py-2 text-sm font-bold text-gray-500 hover:text-gray-800 transition">Clear</button>
                        <button @click="printAudit" class="px-4 py-2 bg-slate-900 text-white rounded-lg text-sm font-bold flex items-center hover:bg-slate-800 shadow-sm">
                            <PrinterIcon class="w-4 h-4 mr-2"/> Print Report
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-6 gap-4">
                    <div class="lg:col-span-2">
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">User</label>
                        <select v-model="filterForm.user_id" class="w-full text-sm border-gray-300 rounded-xl focus:ring-indigo-500 focus:border-indigo-500">
                            <option value="">All Users</option>
                            <option v-for="u in users" :key="u.id" :value="u.id">{{ u.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Start Date</label>
                        <input type="date" v-model="filterForm.start_date" class="w-full text-sm border-gray-300 rounded-xl focus:ring-indigo-500 focus:border-indigo-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">End Date</label>
                        <input type="date" v-model="filterForm.end_date" class="w-full text-sm border-gray-300 rounded-xl focus:ring-indigo-500 focus:border-indigo-500">
                    </div>
                     <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Model (e.g. Patient)</label>
                        <input type="text" v-model="filterForm.model_type" class="w-full text-sm border-gray-300 rounded-xl focus:ring-indigo-500 focus:border-indigo-500" placeholder="App\Models\...">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Action</label>
                        <select v-model="filterForm.action" class="w-full text-sm border-gray-300 rounded-xl focus:ring-indigo-500 focus:border-indigo-500">
                            <option value="">All Actions</option>
                            <option value="created">Created</option>
                            <option value="updated">Updated</option>
                            <option value="deleted">Deleted</option>
                            <option value="login">Login</option>
                        </select>
                    </div>
                </div>
                <div class="mt-4 flex justify-end">
                    <button @click="applyFilters" class="px-6 py-2 bg-indigo-600 text-white text-sm font-bold rounded-xl hover:bg-indigo-700 shadow-md transition transform active:scale-95">Apply Filters</button>
                </div>
            </div>

            <!-- Print-Only Formal Hospital Header (Visible on Print Only) -->
            <div class="hidden print:block mb-8 border-b-2 border-slate-900 pb-6 text-center">
                <div class="flex items-center justify-between mb-4">
                    <div class="text-left">
                        <h1 class="text-3xl font-black uppercase tracking-tighter text-slate-900">{{ $page.props.hospital_name || 'HOSPITAL MANAGEMENT SYSTEM' }}</h1>
                        <p class="text-[10px] font-bold text-slate-500 uppercase tracking-[0.3em]">Clinical Governance & Audit Division</p>
                    </div>
                    <div class="text-right">
                        <p class="text-[10px] font-black uppercase text-slate-400">Security Classification</p>
                        <p class="text-xs font-bold text-rose-600 uppercase">Confidential / Internal Use</p>
                    </div>
                </div>
                <div class="bg-slate-900 text-white py-2 px-4 inline-block rounded-lg mb-4">
                    <h2 class="text-sm font-black uppercase tracking-widest">System Audit Trail - Investigative Report</h2>
                </div>
                <div class="flex justify-between text-[9px] font-bold text-slate-600 uppercase">
                    <span>Generated By: {{ $page.props.auth.user.name }}</span>
                    <span>Report Period: {{ filters.start_date || 'All Time' }} — {{ filters.end_date || 'Present' }}</span>
                    <span>Extraction Date: {{ new Date().toLocaleString() }}</span>
                </div>
            </div>

            <!-- Timeline View (Hidden on Print) -->
            <div class="space-y-8 relative before:absolute before:inset-0 before:ml-5 before:-translate-x-px md:before:mx-auto md:before:translate-x-0 before:h-full before:w-0.5 before:bg-gradient-to-b before:from-transparent before:via-slate-300 before:to-transparent print:hidden">
                
                <div v-for="log in logs.data" :key="log.id" class="relative flex items-center justify-between md:justify-normal md:odd:flex-row-reverse group is-active">
                    
                    <!-- Icon Indicator -->
                    <div class="flex items-center justify-center w-10 h-10 rounded-full border border-white shadow shrink-0 md:order-1 md:group-odd:-translate-x-1/2 md:group-even:translate-x-1/2 z-10 transition-transform group-hover:scale-110"
                        :class="{
                            'bg-emerald-500': log.action === 'created' || log.action === 'login',
                            'bg-sky-500': log.action === 'updated',
                            'bg-rose-500': log.action === 'deleted'
                        }">
                        <ArrowPathIcon v-if="log.action === 'updated'" class="w-5 h-5 text-white" />
                        <PrinterIcon v-else-if="log.action === 'created'" class="w-5 h-5 text-white" />
                        <FunnelIcon v-else class="w-5 h-5 text-white" />
                    </div>

                    <!-- Content Bubble -->
                    <div class="w-[calc(100%-4rem)] md:w-[calc(50%-2.5rem)] bg-white p-5 rounded-[22px] shadow-[0_4px_20px_-4px_rgba(0,0,0,0.05)] border border-slate-100 transition-all hover:shadow-lg hover:-translate-y-1">
                        <div class="flex items-center justify-between space-x-2 mb-2">
                            <div class="flex items-center gap-2">
                                <div class="h-8 w-8 rounded-full bg-slate-100 flex items-center justify-center text-[10px] font-black text-slate-500 uppercase">
                                    {{ (log.user?.name || 'S').substring(0, 2) }}
                                </div>
                                <span class="font-black text-slate-800 text-sm tracking-tight">{{ log.user?.name || 'System' }}</span>
                            </div>
                            <time class="font-black text-[10px] text-indigo-500 uppercase tracking-widest bg-indigo-50 px-2 py-1 rounded-lg">
                                {{ new Date(log.created_at).toLocaleString([], { hour: '2-digit', minute: '2-digit', day: 'numeric', month: 'short' }) }}
                            </time>
                        </div>

                        <!-- Story Text -->
                        <div class="text-slate-600 text-[13px] leading-relaxed audit-story-content" 
                             v-html="log.human_readable_changes.replace(/\*\*(.*?)\*\*/g, '<strong class=\'text-indigo-900 font-bold\'>$1</strong>').replace(/`(.*?)`/g, '<span class=\'bg-slate-100 px-1 rounded text-indigo-600 font-mono\'>$1</span>')">
                        </div>

                        <!-- Metadata Footer -->
                        <div class="mt-4 pt-3 border-t border-slate-50 flex items-center justify-between gap-4">
                            <div class="flex gap-2 items-center">
                                <span class="text-[9px] font-black text-slate-400 uppercase tracking-[0.2em]">{{ log.auditable_type?.split('\\').pop() }}</span>
                                <a v-if="log.auditable_url" :href="log.auditable_url" class="text-[9px] font-black text-indigo-600 hover:text-indigo-800 uppercase tracking-[0.15em] bg-indigo-50 px-2 py-0.5 rounded border border-indigo-100 hover:scale-105 transition-all">
                                    View Resource #{{ log.auditable_id }}
                                </a>
                                <span v-else class="text-[9px] font-black text-indigo-300 uppercase tracking-[0.2em]">#{{ log.auditable_id }}</span>
                            </div>
                            <div class="flex items-center gap-1.5 grayscale opacity-40">
                                <span class="w-1.5 h-1.5 bg-slate-400 rounded-full animate-pulse"></span>
                                <span class="text-[8px] font-black uppercase text-slate-500">Traceable Path 0x{{ log.id.toString(16) }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-if="logs.data.length === 0" class="py-20 text-center">
                    <div class="inline-flex p-4 rounded-full bg-slate-50 mb-4">
                        <ArrowPathIcon class="w-8 h-8 text-slate-300" />
                    </div>
                    <p class="text-slate-400 font-bold italic">The clinical record is silent for this period.</p>
                </div>
            </div>

            <!-- Print-Only Concise Table (Visible on Print) -->
            <div class="hidden print:block overflow-hidden border border-black text-[10px]">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-gray-100 border-b border-black">
                        <tr>
                            <th class="px-2 py-1 border-r border-black font-bold uppercase">Timestamp</th>
                            <th class="px-2 py-1 border-r border-black font-bold uppercase">Actor</th>
                            <th class="px-2 py-1 border-r border-black font-bold uppercase">Activity Narrative</th>
                            <th class="px-2 py-1 font-bold uppercase">Reference</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-black/50">
                        <tr v-for="log in logs.data" :key="log.id">
                            <td class="px-2 py-1 border-r border-black whitespace-nowrap">{{ new Date(log.created_at).toLocaleString([], { dateStyle: 'short', timeStyle: 'short' }) }}</td>
                            <td class="px-2 py-1 border-r border-black font-bold uppercase">{{ log.user?.name || 'System' }}</td>
                            <td class="px-2 py-1 border-r border-black leading-tight text-gray-800">
                                {{ log.human_readable_changes.replace(/\*\*/g, '').replace(/`/g, '') }}
                            </td>
                            <td class="px-2 py-1 font-mono italic">{{ log.auditable_type?.split('\\').pop() }} #{{ log.auditable_id }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Support -->
            <div class="mt-12 flex justify-center pb-12 print:hidden">
                <Pagination :links="logs.links" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
@media print {
    /* Set page basics */
    @page { margin: 1cm; size: a4 portrait; }
    
    /* Global reset for print */
    :deep(nav), :deep(header), :deep(aside), .print\:hidden { 
        display: none !important; 
    }

    /* Force background colors and remove system containers */
    body { background: white !important; color: black !important; }
    
    /* AuthenticatedLayout specific overrides if needed */
    :deep(.min-h-screen) { min-height: 0 !important; background: white !important; }
    :deep(main) { padding: 0 !important; margin: 0 !important; }

    /* Ensure the print content is visible */
    .hidden.print\:block { display: block !important; }

    /* Space saving table styles */
    table { width: 100%; border-collapse: collapse; border: 1.5px solid black !important; }
    th, td { border: 1px solid #777 !important; padding: 6px 8px !important; }
    
    /* Font optimizations */
    body, table { font-family: "Inter", -apple-system, sans-serif !important; letter-spacing: -0.01em; }
}
</style>
