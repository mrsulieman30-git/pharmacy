<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import {
    ArrowLeftIcon, BeakerIcon, SwatchIcon, CurrencyDollarIcon,
    PlusIcon, TrashIcon, CheckCircleIcon, ExclamationTriangleIcon,
    MagnifyingGlassIcon, XMarkIcon, AdjustmentsHorizontalIcon,
    ListBulletIcon, TagIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    labTest: Object,
    serviceId: [Number, String],
    specimenTypes: Array,
    units: Array,
    labCategories: Object,
    tubeTypes: Array,
    availableTests: Array,
    resultTypes: Array,
    inventoryItems: Array,
    labDepartments: Array,
    hospitalLabMode: Boolean
});

const isEditing = computed(() => !!props.serviceId);
const page = usePage();
const userRole = computed(() => (page.props.auth.user?.role || '').toLowerCase());
const isLab = computed(() => userRole.value === 'lab');
const isRestricted = computed(() => isLab.value);

// --- Form Setup ---
const form = useForm({
    name: props.labTest?.name || '',
    code: props.labTest?.code || '',
    category: props.labTest?.category || 'Hematology',
    lab_department_id: props.labTest?.lab_department_id || '',
    price: props.labTest?.price || 0,
    specimen_type: props.labTest?.specimen_type || 'Blood',
    tube_type: props.labTest?.tube_type || '',
    tube_color: props.labTest?.tube_color || '',
    is_panel: !!props.labTest?.is_panel,

    units: props.labTest?.units || '',
    result_type: props.labTest?.result_type || 'number',

    // Config for Select Options (JSON in backend)
    result_config: props.labTest?.result_config || { options: [] },

    reference_ranges: Array.isArray(props.labTest?.reference_ranges) ? props.labTest.reference_ranges : [],
    panel_components: Array.isArray(props.labTest?.panel_components) ? props.labTest.panel_components : [],
    linked_inventory: Array.isArray(props.labTest?.linked_inventory) ? props.labTest.linked_inventory : []
});

// --- Logic for Inventory Linkage ---
const addInventoryLink = () => {
    form.linked_inventory.push({
        inventory_item_id: '',
        quantity_used: 1,
        unit_used: ''
    });
};

const removeInventoryLink = (index) => {
    form.linked_inventory.splice(index, 1);
};

const getInventoryItem = (id) => {
    return props.inventoryItems?.find(i => i.id === id);
};

// Set the unit_used to match the inventory item's primary unit if it changes
const onInventoryItemChange = (link) => {
    const item = getInventoryItem(link.inventory_item_id);
    if (item) {
        // Here we could restrict to sub_units if needed, for now we default to the primary unit defined on the item.
        // User could override it if they want.
        link.unit_used = item.unit || 'Kit';
    }
};

// --- Logic for Options Builder ---
const newOptionText = ref('');

const initConfig = () => {
    if (!form.result_config) form.result_config = { options: [] };
    if (!form.result_config.options) form.result_config.options = [];
};

const addOption = () => {
    if (!newOptionText.value.trim()) return;
    initConfig();

    // Add if unique
    if (!form.result_config.options.includes(newOptionText.value.trim())) {
        form.result_config.options.push(newOptionText.value.trim());
    }
    newOptionText.value = '';
};

const removeOption = (index) => {
    if (form.result_config && form.result_config.options) {
        form.result_config.options.splice(index, 1);
    }
};

const addPresetOptions = (type) => {
    initConfig();

    const presets = {
        'pos_neg': ['Positive', 'Negative'],
        'react': ['Reactive', 'Non-Reactive', 'Weakly Reactive'],
        'detect': ['Detected', 'Not Detected'],
        'growth': ['No Growth', 'Scanty Growth', 'Moderate Growth', 'Heavy Growth']
    };

    if (presets[type]) {
        presets[type].forEach(opt => {
            if (!form.result_config.options.includes(opt)) {
                form.result_config.options.push(opt);
            }
        });
    }
};

// --- Standard Logic ---
const searchTest = ref('');
const filteredTests = computed(() => {
    if(!searchTest.value) return [];
    const q = searchTest.value.toLowerCase();
    return props.availableTests.filter(t =>
        (t.name.toLowerCase().includes(q) || t.code.toLowerCase().includes(q)) &&
        !form.panel_components.includes(t.id)
    ).slice(0, 8);
});

const selectTube = (tube) => {
    if (isRestricted.value) return;
    form.tube_type = tube.name;
    form.tube_color = tube.color;
    // Optional: form.specimen_type = tube.value;
};

const addComponent = (test) => {
    if (isRestricted.value) return;
    form.panel_components.push(test.id);
    searchTest.value = '';
};

const addRange = () => {
    form.reference_ranges.push({
        gender: 'All', age_min: 0, age_max: 100,
        range_low: null, range_high: null,
        critical_low: null, critical_high: null
    });
};

const submit = () => {
    // Clean data structure based on type
    if(form.is_panel) {
        form.units = null;
        form.reference_ranges = [];
        form.result_config = null;
    } else {
        form.panel_components = [];
        // If switching away from select, clear config
        if (form.result_type !== 'select') form.result_config = null;
    }

    if (isEditing.value) {
        form.put(route('test-catalogue.update', props.serviceId), {
            preserveScroll: true,
            onError: (err) => console.error(err)
        });
    } else {
        form.post(route('test-catalogue.store'), {
            preserveScroll: true,
            onError: (err) => console.error(err)
        });
    }
};

const getTestName = (id) => props.availableTests.find(t => t.id === id)?.name || 'Unknown';
</script>

<template>
    <Head :title="isEditing ? 'Edit Test' : 'New Test'" />
    <AuthenticatedLayout>

        <div class="max-w-[95%] mx-auto py-8">
            <form @submit.prevent="submit" class="space-y-6">

                <div class="flex flex-col md:flex-row justify-between items-center bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                    <div class="flex items-center gap-4">
                        <Link :href="route('test-catalogue.index')" class="p-2 hover:bg-gray-100 rounded-xl transition text-gray-500">
                            <ArrowLeftIcon class="w-6 h-6"/>
                        </Link>
                        <div>
                            <h1 class="text-2xl font-black text-gray-900 tracking-tight flex items-center">
                                <span v-if="form.is_panel" class="bg-indigo-100 text-indigo-700 p-1.5 rounded-lg mr-3"><SwatchIcon class="w-6 h-6"/></span>
                                <span v-else class="bg-blue-100 text-blue-700 p-1.5 rounded-lg mr-3"><BeakerIcon class="w-6 h-6"/></span>
                                {{ isEditing ? 'Edit Configuration' : 'New Catalogue Entry' }}
                            </h1>
                            <p class="text-sm text-gray-500 mt-1 pl-1">Define test parameters, pricing, and clinical rules.</p>
                        </div>
                    </div>
                    <div class="flex gap-3">
                        <Link :href="route('test-catalogue.index')" class="px-5 py-2.5 text-sm font-bold text-gray-600 hover:bg-gray-50 border rounded-xl transition">Cancel</Link>
                        <button type="submit" :disabled="form.processing" class="px-6 py-2.5 text-sm font-bold text-white bg-gray-900 hover:bg-black rounded-xl shadow-lg transition flex items-center disabled:opacity-50">
                            <CheckCircleIcon class="w-5 h-5 mr-2"/> {{ isEditing ? 'Update Definition' : 'Save Definition' }}
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 xl:grid-cols-12 gap-8 items-start">

                    <div class="xl:col-span-4 space-y-6">
                        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                            <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-4">General Information</h3>
                            <div class="space-y-4">
                                <div>
                                    <label class="label">Test Name *</label>
                                    <input v-model="form.name" :disabled="isRestricted" type="text" class="input-field font-bold text-lg" placeholder="e.g. HBsAg">
                                    <div v-if="form.errors.name" class="text-xs text-red-500 mt-1">{{ form.errors.name }}</div>
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div :class="{ 'md:col-span-1': hospitalLabMode, 'md:col-span-2': !hospitalLabMode }">
                                        <label class="label">Category / Panel Group</label>
                                        <select v-model="form.category" :disabled="isRestricted" class="input-field">
                                            <optgroup v-for="(subs, main) in labCategories" :key="main" :label="main">
                                                <option v-for="sub in subs" :key="sub" :value="sub">{{ sub }}</option>
                                            </optgroup>
                                        </select>
                                    </div>
                                    <div v-if="hospitalLabMode">
                                        <label class="label text-indigo-700">Specific Department</label>
                                        <select v-model="form.lab_department_id" :disabled="isRestricted" class="input-field ring-1 ring-indigo-200 focus:ring-indigo-500">
                                            <option value="">-- Main Lab / Unassigned --</option>
                                            <option v-for="dept in labDepartments" :key="dept.id" :value="dept.id">{{ dept.name }}</option>
                                        </select>
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="label">Test Code (Auto-generated)</label>
                                        <input v-model="form.code" :disabled="isRestricted" type="text" class="input-field font-mono uppercase text-gray-500" placeholder="Auto" readonly>
                                    </div>
                                </div>
                                <div>
                                    <label class="label">Base Price</label>
                                    <div class="relative">
                                        <CurrencyDollarIcon class="w-5 h-5 absolute left-3 top-3 text-gray-400"/>
                                        <input v-model="form.price" :disabled="isRestricted" type="number" step="0.01" class="input-field pl-10 text-green-700 font-bold" placeholder="0.00">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="bg-gray-900 p-1 rounded-xl flex shadow-md">
                            <button type="button" @click="!isRestricted && (form.is_panel = false)"
                                class="flex-1 py-3 text-sm font-bold rounded-lg transition flex justify-center items-center gap-2"
                                :class="!form.is_panel ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-400 hover:text-white'">
                                <BeakerIcon class="w-4 h-4"/> Single Analysis
                            </button>
                            <button type="button" @click="!isRestricted && (form.is_panel = true)"
                                class="flex-1 py-3 text-sm font-bold rounded-lg transition flex justify-center items-center gap-2"
                                :class="form.is_panel ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-400 hover:text-white'">
                                <SwatchIcon class="w-4 h-4"/> Panel / Profile
                            </button>
                        </div>

                        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                            <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-4">Collection Requirement</h3>
                            <div class="grid grid-cols-2 gap-2 mb-4">
                                <button type="button" v-for="tube in tubeTypes" :key="tube.name"
                                    @click="selectTube(tube)" :disabled="isRestricted"
                                    class="border rounded-lg p-2 flex items-center gap-2 transition hover:bg-gray-50 text-left relative overflow-hidden"
                                    :class="form.tube_type === tube.name ? 'border-indigo-500 ring-1 ring-indigo-500 bg-indigo-50' : 'border-gray-200'">
                                    <span class="w-4 h-4 rounded-full border border-black/10 shadow-sm shrink-0" :class="tube.color"></span>
                                    <span class="text-[10px] font-bold text-gray-700 leading-tight">{{ tube.name }}</span>
                                    <div v-if="form.tube_type === tube.name" class="absolute top-0 right-0 w-2 h-2 bg-indigo-500 rounded-bl"></div>
                                </button>
                            </div>
                            <div>
                                <label class="label">Specimen Type</label>
                                <select v-model="form.specimen_type" :disabled="isRestricted" class="input-field text-sm">
                                    <option v-for="type in specimenTypes" :key="type" :value="type">{{ type }}</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="xl:col-span-8 space-y-6">

                        <div v-if="form.is_panel" class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden min-h-[600px] flex flex-col">
                            <div class="p-6 border-b bg-gray-50 flex justify-between items-center">
                                <div>
                                    <h3 class="text-lg font-bold text-gray-900 flex items-center"><SwatchIcon class="w-5 h-5 mr-2 text-indigo-600"/> Panel Components</h3>
                                    <p class="text-xs text-gray-500">Select single tests to include in this profile.</p>
                                </div>
                                <span class="bg-indigo-600 text-white px-3 py-1 rounded-full text-xs font-bold">{{ form.panel_components.length }} Tests</span>
                            </div>
                            <div class="p-6 flex-1 flex flex-col gap-6">
                                <div class="relative">
                                    <MagnifyingGlassIcon class="w-5 h-5 absolute left-3 top-3 text-gray-400"/>
                                    <input type="text" v-model="searchTest" :disabled="isRestricted" placeholder="Search and add existing tests..." class="w-full pl-10 py-3 border-gray-300 rounded-xl focus:ring-indigo-500 focus:border-indigo-500 shadow-sm">
                                    <div v-if="filteredTests.length" class="absolute top-full left-0 right-0 mt-2 bg-white border rounded-xl shadow-xl z-20 overflow-hidden">
                                        <div v-for="t in filteredTests" :key="t.id" @click="addComponent(t)" class="px-4 py-3 hover:bg-indigo-50 cursor-pointer border-b last:border-0 flex justify-between items-center">
                                            <span class="font-bold text-gray-800">{{ t.name }}</span><PlusIcon class="w-5 h-5 text-gray-400"/>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex-1 bg-gray-50 rounded-xl border border-gray-200 p-4 space-y-2 overflow-y-auto max-h-[500px]">
                                    <div v-if="form.panel_components.length === 0" class="h-full flex flex-col items-center justify-center text-gray-400"><ListBulletIcon class="w-12 h-12 mb-2 opacity-20"/><p>No tests added to panel yet.</p></div>
                                    <div v-for="(id, idx) in form.panel_components" :key="id" class="bg-white p-3 rounded-lg border border-gray-200 shadow-sm flex items-center justify-between group hover:border-indigo-300 transition">
                                        <div class="flex items-center gap-3"><span class="w-6 h-6 rounded-full bg-gray-100 text-gray-500 flex items-center justify-center text-xs font-bold">{{ idx+1 }}</span><span class="font-bold text-gray-700">{{ getTestName(id) }}</span></div>
                                        <button v-if="!isRestricted" type="button" @click="form.panel_components.splice(idx, 1)" class="text-gray-300 hover:text-red-500 p-1"><XMarkIcon class="w-5 h-5"/></button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div v-else class="space-y-6">

                            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex gap-6">
                                <div class="flex-1">
                                    <label class="label">Result Data Type</label>
                                    <select v-model="form.result_type" :disabled="isRestricted" class="input-field">
                                        <option v-for="rt in resultTypes" :key="rt.value" :value="rt.value">{{ rt.label }}</option>
                                    </select>
                                </div>
                                <div class="flex-1" v-if="form.result_type === 'number'">
                                    <label class="label">Measurement Unit</label>
                                    <input v-model="form.units" :disabled="isRestricted" list="unitsList" type="text" class="input-field" placeholder="e.g. mg/dL">
                                    <datalist id="unitsList"><option v-for="u in units" :key="u" :value="u"/></datalist>
                                </div>
                            </div>

                            <div v-if="form.result_type === 'select'" class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                                <div class="p-6 border-b bg-indigo-50 flex justify-between items-center">
                                    <div>
                                        <h3 class="text-lg font-bold text-indigo-900 flex items-center">
                                            <ListBulletIcon class="w-5 h-5 mr-2"/> Result Options
                                        </h3>
                                        <p class="text-xs text-indigo-700">Define the dropdown choices for this qualitative test.</p>
                                    </div>
                                </div>
                                <div class="p-6 space-y-6">
                                    <div class="flex gap-2 flex-wrap">
                                        <button type="button" @click="addPresetOptions('pos_neg')" class="text-xs bg-gray-100 hover:bg-gray-200 text-gray-700 px-3 py-1.5 rounded-lg font-bold transition">+ Pos/Neg</button>
                                        <button type="button" @click="addPresetOptions('react')" class="text-xs bg-gray-100 hover:bg-gray-200 text-gray-700 px-3 py-1.5 rounded-lg font-bold transition">+ Reactive</button>
                                        <button type="button" @click="addPresetOptions('detect')" class="text-xs bg-gray-100 hover:bg-gray-200 text-gray-700 px-3 py-1.5 rounded-lg font-bold transition">+ Detected</button>
                                    </div>

                                    <div class="flex gap-2">
                                        <input v-model="newOptionText" type="text" placeholder="Type custom option (e.g. 'Trace') and Enter" class="input-field" @keydown.enter.prevent="addOption">
                                        <button type="button" @click="addOption" class="bg-indigo-600 text-white px-4 rounded-xl font-bold hover:bg-indigo-700">Add</button>
                                    </div>

                                    <div class="flex flex-wrap gap-2">
                                        <span v-for="(opt, idx) in form.result_config.options" :key="idx" class="bg-indigo-50 text-indigo-700 border border-indigo-200 px-3 py-1.5 rounded-full text-sm font-bold flex items-center shadow-sm">
                                            {{ opt }}
                                            <button @click="removeOption(idx)" class="ml-2 text-indigo-400 hover:text-red-500 transition"><XMarkIcon class="w-4 h-4"/></button>
                                        </span>
                                        <span v-if="!form.result_config.options?.length" class="text-gray-400 text-sm italic py-2">No options defined yet. Add some above.</span>
                                    </div>
                                </div>
                            </div>

                            <div v-if="form.result_type === 'number'" class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                                <div class="p-6 border-b bg-green-50 flex justify-between items-center">
                                    <div><h3 class="text-lg font-bold text-green-900 flex items-center"><AdjustmentsHorizontalIcon class="w-5 h-5 mr-2"/> Reference Ranges</h3><p class="text-xs text-green-700">Define normal and critical values by age/gender.</p></div>
                                    <button type="button" @click="addRange" class="bg-white border border-green-200 text-green-700 px-3 py-1.5 rounded-lg text-xs font-bold hover:bg-green-100 shadow-sm transition">+ Add Range Rule</button>
                                </div>
                                <div class="p-6 space-y-4">
                                    <div v-if="form.reference_ranges.length === 0" class="text-center py-8 text-gray-400 italic bg-gray-50 rounded-xl border border-dashed border-gray-300">No specific ranges defined.</div>
                                    <div v-for="(range, i) in form.reference_ranges" :key="i" class="bg-gray-50/50 rounded-xl border border-gray-200 p-4 relative group hover:bg-white hover:shadow-md transition">
                                        <button type="button" @click="form.reference_ranges.splice(i, 1)" class="absolute top-2 right-2 text-gray-300 hover:text-red-500"><XMarkIcon class="w-5 h-5"/></button>
                                        <div class="grid grid-cols-12 gap-4 items-end">
                                            <div class="col-span-3 space-y-2"><div><label class="text-[10px] uppercase font-bold text-gray-400">Gender</label><select v-model="range.gender" class="input-tiny"><option>All</option><option>Male</option><option>Female</option></select></div><div class="flex gap-2"><input v-model="range.age_min" type="number" class="input-tiny" placeholder="Min Age"><span class="text-gray-300 self-center">-</span><input v-model="range.age_max" type="number" class="input-tiny" placeholder="Max Age"></div></div>
                                            <div class="col-span-4 bg-green-50 p-2 rounded-lg border border-green-100"><div class="text-[10px] uppercase font-bold text-green-600 text-center mb-1">Normal Range</div><div class="flex gap-2"><input v-model="range.range_low" class="input-tiny text-center font-bold" placeholder="Low"><input v-model="range.range_high" class="input-tiny text-center font-bold" placeholder="High"></div></div>
                                            <div class="col-span-5 bg-red-50 p-2 rounded-lg border border-red-100"><div class="text-[10px] uppercase font-bold text-red-600 text-center mb-1">Panic / Critical</div><div class="flex gap-2"><input v-model="range.critical_low" class="input-tiny text-center text-red-600" placeholder="< Min"><input v-model="range.critical_high" class="input-tiny text-center text-red-600" placeholder="> Max"></div></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                                <div class="p-6 border-b bg-amber-50 flex justify-between items-center">
                                    <div><h3 class="text-lg font-bold text-amber-900 flex items-center"><TagIcon class="w-5 h-5 mr-2"/> Inventory / Reagent Linkage</h3><p class="text-xs text-amber-700">Link stock items that are consumed when this test is performed.</p></div>
                                    <button type="button" @click="addInventoryLink" class="bg-white border border-amber-200 text-amber-700 px-3 py-1.5 rounded-lg text-xs font-bold hover:bg-amber-100 shadow-sm transition">+ Add Item Link</button>
                                </div>
                                <div class="p-6 space-y-4">
                                    <div v-if="form.linked_inventory.length === 0" class="text-center py-8 text-gray-400 italic bg-gray-50 rounded-xl border border-dashed border-gray-300">No inventory items linked. Consumables won't be deducted automatically.</div>
                                    <div v-for="(link, i) in form.linked_inventory" :key="i" class="bg-gray-50/50 rounded-xl border border-gray-200 p-4 relative group hover:bg-white hover:shadow-md transition">
                                        <button type="button" @click="removeInventoryLink(i)" class="absolute top-2 right-2 text-gray-300 hover:text-red-500"><XMarkIcon class="w-5 h-5"/></button>
                                        <div class="grid grid-cols-12 gap-4 items-end">
                                            <div class="col-span-6 space-y-2">
                                                <label class="text-[10px] uppercase font-bold text-gray-400">Inventory Item</label>
                                                <select v-model="link.inventory_item_id" @change="onInventoryItemChange(link)" class="input-tiny" required>
                                                    <option value="" disabled>Select Item...</option>
                                                    <option v-for="inv in inventoryItems" :key="inv.id" :value="inv.id">{{ inv.name }} ({{ inv.brand || 'No brand' }})</option>
                                                </select>
                                            </div>
                                            <div class="col-span-3 space-y-2">
                                                <label class="text-[10px] uppercase font-bold text-gray-400">Qty Consumed</label>
                                                <input type="number" step="0.01" min="0.01" v-model="link.quantity_used" class="input-tiny text-center" placeholder="Qty" required>
                                            </div>
                                            <div class="col-span-3 space-y-2">
                                                <label class="text-[10px] uppercase font-bold text-gray-400">Unit</label>
                                                <input type="text" v-model="link.unit_used" class="input-tiny" placeholder="e.g. Kit, Test" required>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.label { @apply block text-xs font-bold text-gray-700 uppercase mb-1 tracking-wide; }
.input-field { @apply w-full border-gray-300 rounded-xl focus:ring-indigo-500 focus:border-indigo-500 transition shadow-sm py-2.5; }
.input-tiny { @apply w-full border-gray-300 rounded-lg text-xs py-1.5 focus:ring-indigo-500 focus:border-indigo-500; }
</style>
