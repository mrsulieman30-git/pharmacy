<script setup>
import { ref, computed } from 'vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { 
    CpuChipIcon, 
    PlusIcon, 
    TrashIcon, 
    MagnifyingGlassIcon,
    VariableIcon,
    ExclamationTriangleIcon
} from '@heroicons/vue/24/outline';

const props = defineProps({
    mappings: Array,
    labTests: Array
});

const searchQuery = ref('');
const isModalOpen = ref(false);

const form = useForm({
    analyzer_id: '',
    analyzer_code: '',
    lab_test_id: '',
    notes: ''
});

const filteredMappings = computed(() => {
    if (!searchQuery.value) return props.mappings;
    const q = searchQuery.value.toLowerCase();
    return props.mappings.filter(m => 
        m.analyzer_code.toLowerCase().includes(q) || 
        m.test.name.toLowerCase().includes(q)
    );
});

const submit = () => {
    form.post(route('lab.settings.analyzer-mapping.store'), {
        onSuccess: () => {
            isModalOpen.value = false;
            form.reset();
        }
    });
};

const deleteMapping = (id) => {
    if (confirm('Are you sure you want to delete this mapping? Automated results for this code will no longer be processed.')) {
        router.delete(route('lab.settings.analyzer-mapping.destroy', id));
    }
};

const getTestName = (id) => {
    const test = props.labTests.find(t => t.id === id);
    return test ? test.name : 'Unknown Test';
};

</script>

<template>
    <Head title="Lab Analyzer Mappings" />

    <AdminLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="p-3 bg-indigo-600 rounded-2xl shadow-lg shadow-indigo-200">
                        <CpuChipIcon class="w-8 h-8 text-white" />
                    </div>
                    <div>
                        <h2 class="text-2xl font-black text-slate-800 tracking-tight">Analyzer Mappings</h2>
                        <p class="text-sm text-slate-500 font-medium">Link machine codes to internal laboratory tests</p>
                    </div>
                </div>
                <button @click="isModalOpen = true" class="flex items-center gap-2 px-6 py-3 bg-indigo-600 text-white rounded-2xl font-bold hover:bg-indigo-700 transition-all shadow-lg shadow-indigo-100 active:scale-95">
                    <PlusIcon class="w-5 h-5" />
                    New Mapping
                </button>
            </div>
        </template>

        <div class="py-12 px-4 sm:px-6 lg:px-8">
            <div class="max-w-7xl mx-auto">
                
                <!-- Search & Filters -->
                <div class="mb-8 flex flex-col md:flex-row gap-4">
                    <div class="relative flex-1">
                        <MagnifyingGlassIcon class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-slate-400" />
                        <input 
                            v-model="searchQuery"
                            type="text" 
                            placeholder="Search by analyzer code or test name..."
                            class="w-full pl-12 pr-4 py-4 bg-white border-none rounded-3xl shadow-sm focus:ring-4 focus:ring-indigo-500/10 transition-all font-medium text-slate-700"
                        >
                    </div>
                </div>

                <!-- Info Alert -->
                <div class="mb-8 p-4 bg-amber-50 border border-amber-100 rounded-2xl flex items-start gap-4">
                    <ExclamationTriangleIcon class="w-6 h-6 text-amber-600 flex-shrink-0" />
                    <p class="text-sm text-amber-800 leading-relaxed font-medium">
                        <strong>Important:</strong> These mappings are used by the Lab Integration API. When an analyzer sends a result with a specific code (e.g., 'HGB'), the system uses these mappings to identify which test it corresponds to in the patient's order.
                    </p>
                </div>

                <!-- Mappings Table -->
                <div class="bg-white rounded-[2.5rem] shadow-sm border border-slate-100 overflow-hidden">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50/50 border-b border-slate-100">
                                <th class="px-8 py-5 text-xs font-black text-slate-400 uppercase tracking-widest">Analyzer Code</th>
                                <th class="px-8 py-5 text-xs font-black text-slate-400 uppercase tracking-widest">Linked Internal Test</th>
                                <th class="px-8 py-5 text-xs font-black text-slate-400 uppercase tracking-widest">Model/Device ID</th>
                                <th class="px-8 py-5 text-xs font-black text-slate-400 uppercase tracking-widest">Notes</th>
                                <th class="px-8 py-5 text-xs font-black text-slate-400 uppercase tracking-widest text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <tr v-for="mapping in filteredMappings" :key="mapping.id" class="hover:bg-slate-50/50 transition-colors group">
                                <td class="px-8 py-6">
                                    <div class="flex items-center gap-3">
                                        <div class="p-2 bg-slate-100 rounded-lg text-slate-600 font-mono text-sm font-bold border border-slate-200 uppercase">
                                            {{ mapping.analyzer_code }}
                                        </div>
                                    </div>
                                </td>
                                <td class="px-8 py-6">
                                    <div>
                                        <div class="font-bold text-slate-900">{{ mapping.test.name }}</div>
                                        <div class="text-xs text-slate-400 font-medium">{{ mapping.test.code }} • {{ mapping.test.category }}</div>
                                    </div>
                                </td>
                                <td class="px-8 py-6">
                                    <span class="px-3 py-1 bg-indigo-50 text-indigo-700 rounded-full text-xs font-black uppercase tracking-tight border border-indigo-100">
                                        {{ mapping.analyzer_id || 'ANY DEVICE' }}
                                    </span>
                                </td>
                                <td class="px-8 py-6 text-sm text-slate-500 font-medium italic">
                                    {{ mapping.notes || '-' }}
                                </td>
                                <td class="px-8 py-6 text-right">
                                    <button @click="deleteMapping(mapping.id)" class="p-2 text-slate-300 hover:text-red-500 hover:bg-red-50 rounded-xl transition-all opacity-0 group-hover:opacity-100">
                                        <TrashIcon class="w-5 h-5" />
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="filteredMappings.length === 0">
                                <td colspan="5" class="px-8 py-20 text-center">
                                    <div class="flex flex-col items-center gap-4">
                                        <div class="p-4 bg-slate-50 rounded-full">
                                            <VariableIcon class="w-12 h-12 text-slate-300" />
                                        </div>
                                        <div class="text-slate-400 font-bold">No mappings found matching your search.</div>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- New Mapping Modal -->
        <div v-if="isModalOpen" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
            <div class="bg-white rounded-[2.5rem] shadow-2xl w-full max-w-lg overflow-hidden border border-white/20 animate-in fade-in zoom-in duration-200">
                <div class="p-8 border-b border-slate-100 flex items-center justify-between bg-white">
                    <h3 class="text-xl font-black text-slate-800 tracking-tight">Create New Mapping</h3>
                    <button @click="isModalOpen = false" class="text-slate-400 hover:text-slate-600 transition-colors font-bold text-sm">Cancel</button>
                </div>
                
                <form @submit.prevent="submit" class="p-8 space-y-6">
                    <div>
                        <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-2">Analyzer Code (from machine)</label>
                        <input 
                            v-model="form.analyzer_code"
                            type="text" 
                            required
                            placeholder="e.g. HGB, WBC, GLU"
                            class="w-full px-5 py-4 bg-slate-50 border-none rounded-2xl focus:ring-4 focus:ring-indigo-500/10 transition-all font-bold text-slate-700"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-2">Internal Lab Test</label>
                        <select 
                            v-model="form.lab_test_id"
                            required
                            class="w-full px-5 py-4 bg-slate-50 border-none rounded-2xl focus:ring-4 focus:ring-indigo-500/10 transition-all font-bold text-slate-700"
                        >
                            <option value="">Select a test...</option>
                            <option v-for="test in labTests" :key="test.id" :value="test.id">
                                {{ test.name }} ({{ test.code }}) [{{ test.category }}]
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-2">Device/Model ID (Optional)</label>
                        <input 
                            v-model="form.analyzer_id"
                            type="text" 
                            placeholder="e.g. SYSMEX-XN1000"
                            class="w-full px-5 py-4 bg-slate-50 border-none rounded-2xl focus:ring-4 focus:ring-indigo-500/10 transition-all font-bold text-slate-700"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-2">Notes</label>
                        <textarea 
                            v-model="form.notes"
                            rows="2"
                            placeholder="Internal notes..."
                            class="w-full px-5 py-4 bg-slate-50 border-none rounded-2xl focus:ring-4 focus:ring-indigo-500/10 transition-all font-medium text-slate-700 resize-none"
                        ></textarea>
                    </div>

                    <button 
                        type="submit" 
                        :disabled="form.processing"
                        class="w-full py-5 bg-indigo-600 text-white rounded-3xl font-black shadow-xl shadow-indigo-100 hover:bg-indigo-700 transition-all disabled:opacity-50 active:scale-[0.98]"
                    >
                        Save Mapping
                    </button>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>
