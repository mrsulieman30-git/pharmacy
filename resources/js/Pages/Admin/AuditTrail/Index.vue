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

            <!-- Print Header -->
            <div class="hidden print:block text-center mb-8 border-b-2 border-black pb-4">
                <h1 class="text-2xl font-black uppercase tracking-widest">{{ $page.props.hospital_name }}</h1>
                <p class="font-bold mt-1 text-sm uppercase">System Audit Trail Report</p>
                <p class="text-xs mt-1">Generated: {{ new Date().toLocaleString() }}</p>
                <div v-if="filters.start_date || filters.user_id" class="text-[10px] mt-2 font-mono">
                    Filtered by: User ID [{{ filters.user_id || 'ALL' }}] | Dates [{{ filters.start_date || 'ANY' }} to {{ filters.end_date || 'ANY' }}]
                </div>
            </div>

            <!-- Data Table -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden print:shadow-none print:border-none">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm whitespace-nowrap">
                        <thead class="bg-gray-50 text-gray-500 text-xs uppercase font-bold border-b border-gray-200 print:bg-transparent print:border-black print:text-black">
                            <tr>
                                <th class="px-6 py-4">Timestamp</th>
                                <th class="px-6 py-4">User</th>
                                <th class="px-6 py-4">Action</th>
                                <th class="px-6 py-4">Entity/Model</th>
                                <th class="px-6 py-4">Record ID</th>
                                <th class="px-6 py-4 w-1/3">Changes / Details</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 font-mono text-xs">
                            <tr v-for="log in logs.data" :key="log.id" class="hover:bg-indigo-50/30 transition print:hover:bg-transparent">
                                <td class="px-6 py-3 text-gray-600">{{ new Date(log.created_at).toLocaleString() }}</td>
                                <td class="px-6 py-3 font-bold text-gray-900 font-sans">{{ log.user?.name || 'System' }} <span class="text-[10px] font-normal text-gray-400 block">ID: {{ log.user_id || 'N/A' }}</span></td>
                                <td class="px-6 py-3">
                                    <span class="px-2 py-1 rounded-md text-[10px] font-bold uppercase tracking-wider border print:border-none"
                                        :class="{
                                            'bg-green-100 text-green-700 border-green-200': log.action === 'created' || log.action === 'login',
                                            'bg-blue-100 text-blue-700 border-blue-200': log.action === 'updated',
                                            'bg-red-100 text-red-700 border-red-200': log.action === 'deleted'
                                        }">
                                        {{ log.action }}
                                    </span>
                                </td>
                                <td class="px-6 py-3 text-gray-500">{{ log.auditable_type ? log.auditable_type.split('\\').pop() : '-' }}</td>
                                <td class="px-6 py-3 text-gray-800 font-bold">{{ log.auditable_id || '-' }}</td>
                                <td class="px-6 py-3">
                                    <!-- Human Readable Description Logic -->
                                    <div class="font-sans text-sm text-gray-800 mb-1">
                                        User <span class="font-bold text-indigo-600">{{ log.user?.name || 'System' }}</span>
                                        {{ log.action }}
                                        {{ log.auditable_type ? log.auditable_type.split('\\').pop() : 'record' }}
                                        #{{ log.auditable_id }}
                                    </div>
                                    <!-- Raw Changes -->
                                    <div class="text-[10px] text-gray-500 bg-gray-50 p-2 rounded-md max-w-md overflow-x-auto print:max-w-none print:whitespace-normal border border-gray-100">
                                        <div v-if="log.old_values && Object.keys(log.old_values).length > 0" class="mb-1">
                                            <span class="font-bold text-red-400">Old:</span> {{ JSON.stringify(log.old_values) }}
                                        </div>
                                        <div v-if="log.new_values && Object.keys(log.new_values).length > 0">
                                            <span class="font-bold text-green-500">New:</span> {{ JSON.stringify(log.new_values) }}
                                        </div>
                                        <div v-if="(!log.old_values || Object.keys(log.old_values).length === 0) && (!log.new_values || Object.keys(log.new_values).length === 0)">
                                            No field changes recorded.
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="logs.data.length === 0">
                                <td colspan="7" class="px-6 py-12 text-center text-gray-400 font-sans italic">No audit records found matching your filters.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="p-4 border-t border-gray-100 bg-gray-50 print:hidden">
                    <Pagination :links="logs.links" />
                </div>
            </div>

            <!-- Print Footer -->
            <div class="hidden print:block text-center mt-8 text-[10px] text-gray-500 font-mono border-t border-gray-300 pt-2">
                End of Report - Page 1 of 1
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
@media print {
    @page { margin: 1cm; size: landscape; }
    body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .print\:hidden { display: none !important; }
}
</style>
