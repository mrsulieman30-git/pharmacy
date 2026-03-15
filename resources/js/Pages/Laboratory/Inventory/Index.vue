<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import Modal from '@/Components/Modal.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref, computed, watch, onMounted } from 'vue';
import { debounce } from 'lodash';
import { TabGroup, TabList, Tab, TabPanels, TabPanel } from '@headlessui/vue';
import {
    CubeIcon, MagnifyingGlassIcon, PlusIcon,
    ExclamationTriangleIcon, ArchiveBoxIcon,
    CurrencyDollarIcon, ArrowPathIcon, MinusIcon,
    ArrowDownTrayIcon, PencilIcon, TruckIcon,
    QrCodeIcon, CheckCircleIcon, ChartBarIcon
} from '@heroicons/vue/24/solid';
import { Chart as ChartJS, CategoryScale, LinearScale, PointElement, LineElement, Title, Tooltip, Legend } from 'chart.js'
import { Line } from 'vue-chartjs'

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, Title, Tooltip, Legend)

const props = defineProps({
    items: { type: Object, default: () => ({ data: [], links: [] }) },
    filters: { type: Object, default: () => ({ search: '', category: '', filter: '' }) },
    stats: { type: Object, default: () => ({ total_items: 0, low_stock: 0, value: 0 }) },
    reports: { type: Object, default: () => ({ consumption_trends: [], top_consumed: [] }) }
});

// --- State ---
const activeTab = ref(0); // 0 = Inventory, 1 = Reports
const search = ref(props.filters.search || '');
const category = ref(props.filters.category || '');

// --- Chart Data ---
const chartData = computed(() => {
    return {
        labels: props.reports.consumption_trends.map(t => t.date),
        datasets: [
            {
                label: 'Items Consumed',
                backgroundColor: '#6366f1', // Indigo
                borderColor: '#6366f1',
                data: props.reports.consumption_trends.map(t => t.consumed_qty),
                fill: false,
                tension: 0.1
            }
        ]
    }
})

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    scales: { y: { beginAtZero: true } }
}
const statusFilter = ref(props.filters.filter || '');
const showAdjustModal = ref(false);
const selectedItem = ref(null);
const refreshing = ref(false);

// --- Adjustment Form ---
const adjustForm = useForm({
    amount: 1,
    operation: 'add', // 'add' or 'remove'
    notes: ''
});

// --- Search Watcher ---
watch([search, category, statusFilter], debounce(() => {
    router.get(route('lab-inventory.index'), {
        search: search.value,
        category: category.value,
        filter: statusFilter.value
    }, { preserveState: true, preserveScroll: true });
}, 300));

// --- Actions ---
const refresh = () => {
    refreshing.value = true;
    router.visit(route('lab-inventory.index'), {
        only: ['items', 'stats'],
        onFinish: () => refreshing.value = false
    });
};

const openAdjustModal = (item, op = 'add') => {
    selectedItem.value = item;
    adjustForm.operation = op;
    adjustForm.amount = 1;
    adjustForm.notes = '';
    showAdjustModal.value = true;
};

const submitAdjustment = () => {
    if (!selectedItem.value) return;
    // Uses the route defined in Controller: adjustStock
    adjustForm.post(route('lab-inventory.adjust', selectedItem.value.id), {
        onSuccess: () => showAdjustModal.value = false
    });
};

// --- Helpers ---
const getStockClass = (item) => {
    if (item.quantity_in_stock <= 0) return 'text-red-600 font-black';
    if (item.quantity_in_stock <= item.reorder_level) return 'text-yellow-600 font-bold';
    return 'text-gray-900 font-bold';
};

const getExpiryStatus = (date) => {
    if (!date) return { text: '-', class: 'text-gray-400' };
    const days = (new Date(date) - new Date()) / (1000 * 60 * 60 * 24);

    if (days < 0) return { text: 'EXPIRED', class: 'text-red-600 font-bold bg-red-50 px-2 py-0.5 rounded text-[10px] uppercase' };
    if (days < 30) return { text: 'Expiring Soon', class: 'text-yellow-600 font-bold' };

    return { text: new Date(date).toLocaleDateString(), class: 'text-gray-600' };
};

/* Client-Side CSV Export (Preserved Feature) */
const exportCsv = () => {
    const rows = props.items.data || [];
    if (!rows.length) return;

    const header = ['Name','SKU','Brand','Category','Type','Stock','Unit','Cost','Expiry','Batch'];
    const csvContent = [
        header.join(','),
        ...rows.map(r => [
            `"${(r.name || '').replace(/"/g,'""')}"`,
            r.sku || '',
            `"${(r.brand || '').replace(/"/g,'""')}"`,
            r.sub_category || '',
            r.item_type || '',
            r.quantity_in_stock,
            r.unit,
            r.unit_cost,
            r.expiry_date || '',
            `"${(r.batch_number || '').replace(/"/g,'""')}"`
        ].join(','))
    ].join('\n');

    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.setAttribute('download', `lab_inventory_${new Date().toISOString().slice(0,10)}.csv`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
};
</script>

<template>
    <Head title="Lab Inventory" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="p-2 bg-indigo-50 rounded-lg text-indigo-600">
                        <CubeIcon class="h-6 w-6" />
                    </div>
                    <div>
                        <h2 class="font-bold text-xl text-gray-900">{{ $t ? $t('Inventory Management') : 'Inventory Management' }}</h2>
                        <p class="text-sm text-gray-500">{{ $t ? $t('Track reagents, consumables and equipment.') : 'Track reagents, consumables and equipment.' }}</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Link :href="route('lab-inventory.create')" class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm font-bold shadow hover:bg-indigo-700 flex items-center transition">
                        <PlusIcon class="w-4 h-4 mr-2" /> {{ $t ? $t('Add Item') : 'Add Item' }}
                    </Link>
                    <a :href="route('lab-inventory.export')" target="_blank" class="bg-white border border-gray-300 text-gray-700 px-3 py-2 rounded-lg text-sm font-bold hover:bg-gray-50 flex items-center transition">
                        <ArrowDownTrayIcon class="w-4 h-4 mr-2" /> {{ $t ? $t('Export') : 'Export' }}
                    </a>
                    <button @click="refresh" :disabled="refreshing" class="bg-white border border-gray-300 text-gray-700 p-2 rounded-lg hover:bg-gray-50 transition" title="Refresh">
                        <ArrowPathIcon class="w-5 h-5" :class="{ 'animate-spin': refreshing }"/>
                    </button>
                </div>
            </div>
        </template>

        <div class="py-8 max-w-[98%] mx-auto space-y-6">

            <div v-if="$page.props.flash.success" class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl flex items-center shadow-sm">
                <CheckCircleIcon class="w-5 h-5 mr-2"/> {{ $page.props.flash.success }}
            </div>

            <TabGroup :selectedIndex="activeTab" @change="activeTab = $event">
                <TabList class="flex space-x-2 rounded-xl bg-white p-1 shadow-sm border border-gray-200 mb-6 w-fit">
                    <Tab as="template" v-slot="{ selected }">
                        <button :class="['px-6 py-2.5 text-sm font-bold rounded-lg transition-all outline-none flex items-center', selected ? 'bg-indigo-50 text-indigo-700 shadow-sm ring-1 ring-indigo-200' : 'text-gray-500 hover:bg-gray-50']">
                            <CubeIcon class="w-4 h-4 mr-2"/> {{ $t ? $t('Inventory Master') : 'Inventory Master' }}
                        </button>
                    </Tab>
                    <Tab as="template" v-slot="{ selected }">
                        <button :class="['px-6 py-2.5 text-sm font-bold rounded-lg transition-all outline-none flex items-center', selected ? 'bg-indigo-50 text-indigo-700 shadow-sm ring-1 ring-indigo-200' : 'text-gray-500 hover:bg-gray-50']">
                            <ChartBarIcon class="w-4 h-4 mr-2"/> {{ $t ? $t('Reports & Analytics') : 'Reports & Analytics' }}
                        </button>
                    </Tab>
                </TabList>

                <TabPanels>
                    <TabPanel class="space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-100 flex items-center gap-4">
                    <div class="p-3 bg-blue-50 rounded-xl text-blue-600"><ArchiveBoxIcon class="w-8 h-8"/></div>
                    <div>
                        <div class="text-xs text-gray-500 font-bold uppercase tracking-wider">{{ $t ? $t('Total Items') : 'Total Items' }}</div>
                        <div class="text-2xl font-black text-gray-900">{{ stats.total_items }}</div>
                    </div>
                </div>
                <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-100 flex items-center gap-4">
                    <div class="p-3 bg-red-50 rounded-xl text-red-600"><ExclamationTriangleIcon class="w-8 h-8"/></div>
                    <div>
                        <div class="text-xs text-gray-500 font-bold uppercase tracking-wider">{{ $t ? $t('Low Stock Alerts') : 'Low Stock Alerts' }}</div>
                        <div class="text-2xl font-black text-gray-900">{{ stats.low_stock }}</div>
                    </div>
                </div>
                <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-100 flex items-center gap-4">
                    <div class="p-3 bg-green-50 rounded-xl text-green-600"><CurrencyDollarIcon class="w-8 h-8"/></div>
                    <div>
                        <div class="text-xs text-gray-500 font-bold uppercase tracking-wider">{{ $t ? $t('Total Value') : 'Total Value' }}</div>
                                        <div class="text-2xl font-black text-gray-900">{{ $page.props.settings?.currency_symbol || '$' }}{{ stats.value ? stats.value.toLocaleString() : '0' }}</div>
                    </div>
                </div>
            </div>

            <div class="bg-white p-4 rounded-2xl shadow-sm border border-gray-200 flex flex-col md:flex-row gap-4 items-center">
                <div class="relative w-full md:w-96">
                    <MagnifyingGlassIcon class="w-5 h-5 absolute left-3 top-2.5 text-gray-400"/>
                    <input v-model="search" type="text" :placeholder="$t ? $t('Search name, SKU, brand...') : 'Search name, SKU, brand...'" class="pl-10 w-full rounded-xl border-gray-300 focus:ring-indigo-500 focus:border-indigo-500">
                </div>
                <div class="flex gap-2 w-full md:w-auto">
                    <select v-model="category" class="rounded-xl border-gray-300 focus:ring-indigo-500 text-sm py-2.5">
                        <option value="">{{ $t ? $t('All Categories') : 'All Categories' }}</option>
                        <option>Hematology</option><option>Biochemistry</option><option>Microbiology</option>
                        <option>Serology</option><option>Consumables</option><option>Reagent</option>
                    </select>
                    <select v-model="statusFilter" class="rounded-xl border-gray-300 focus:ring-indigo-500 text-sm py-2.5">
                        <option value="">{{ $t ? $t('All Status') : 'All Status' }}</option>
                        <option value="low_stock">{{ $t ? $t('Low Stock') : 'Low Stock' }}</option>
                        <option value="expired">{{ $t ? $t('Expired') : 'Expired' }}</option>
                    </select>
                </div>
                <button @click="category=''; statusFilter=''; search=''" class="text-sm text-gray-500 hover:text-indigo-600 underline ml-auto">{{ $t ? $t('Reset Filters') : 'Reset Filters' }}</button>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-50 text-gray-500 uppercase font-bold text-xs border-b">
                            <tr>
                                <th class="px-6 py-4">{{ $t ? $t('Item Details') : 'Item Details' }}</th>
                                <th class="px-6 py-4">{{ $t ? $t('Category') : 'Category' }}</th>
                                <th class="px-6 py-4 text-center">{{ $t ? $t('Stock Level') : 'Stock Level' }}</th>
                                <th class="px-6 py-4">{{ $t ? $t('Expiry / Batch') : 'Expiry / Batch' }}</th>
                                <th class="px-6 py-4 text-right">{{ $t ? $t('Actions') : 'Actions' }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="item in items.data" :key="item.id" class="hover:bg-gray-50 transition group">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="h-12 w-12 rounded-lg bg-gray-100 border flex items-center justify-center overflow-hidden flex-shrink-0">
                                            <img v-if="item.photo_url" :src="item.photo_url" class="h-full w-full object-cover">
                                            <CubeIcon v-else class="w-6 h-6 text-gray-300"/>
                                        </div>
                                        <div>
                                            <div class="font-bold text-gray-900 text-base">{{ item.name }}</div>
                                            <div class="text-xs text-gray-500 font-mono flex items-center gap-2">
                                                <span v-if="item.brand">{{ item.brand }}</span>
                                                <span v-if="item.sku" class="flex items-center bg-gray-100 px-1.5 rounded"><QrCodeIcon class="w-3 h-3 mr-1"/>{{ item.sku }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-2 py-1 bg-indigo-50 text-indigo-700 rounded text-xs font-bold">{{ item.sub_category || 'General' }}</span>
                                    <div class="text-[10px] text-gray-400 mt-1 uppercase">{{ item.item_type }}</div>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <div class="inline-flex flex-col items-center">
                                        <span class="text-xl" :class="getStockClass(item)">
                                            {{ item.quantity_in_stock }}
                                        </span>
                                        <span class="text-[10px] text-gray-400 uppercase font-bold">{{ item.unit }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div v-if="item.expiry_date">
                                        <div :class="getExpiryStatus(item.expiry_date).class" class="text-xs font-medium">
                                            {{ getExpiryStatus(item.expiry_date).text }}
                                        </div>
                                        <div class="text-[10px] text-gray-400 font-mono mt-0.5">Batch: {{ item.batch_number || 'N/A' }}</div>
                                    </div>
                                    <span v-else class="text-gray-400 text-xs">-</span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex justify-end gap-2 opacity-100 sm:opacity-0 sm:group-hover:opacity-100 transition-opacity">
                                        <button @click="openAdjustModal(item, 'remove')" class="p-1.5 text-red-600 hover:bg-red-50 rounded-lg border border-red-200 shadow-sm" title="Record Usage / Waste">
                                            <MinusIcon class="w-4 h-4"/>
                                        </button>
                                        <button @click="openAdjustModal(item, 'add')" class="p-1.5 text-green-600 hover:bg-green-50 rounded-lg border border-green-200 shadow-sm" title="Restock / Add">
                                            <PlusIcon class="w-4 h-4"/>
                                        </button>
                                        <Link :href="route('lab-inventory.edit', item.id)" class="p-1.5 text-gray-600 hover:bg-gray-100 rounded-lg border border-gray-300 shadow-sm" title="Edit Details">
                                            <PencilIcon class="w-4 h-4"/>
                                        </Link>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="items.data.length === 0">
                                <td colspan="5" class="p-12 text-center text-gray-400 italic flex flex-col items-center justify-center">
                                    <CubeIcon class="w-12 h-12 mb-2 opacity-20"/>
                                    No inventory items found matching your filters.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="p-4 border-t border-gray-100 bg-gray-50">
                    <Pagination :links="items.links"/>
                </div>
            </div>
                    </TabPanel>

                    <TabPanel class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div class="md:col-span-2 bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
                                <h3 class="text-lg font-bold text-gray-900 mb-4">{{ $t ? $t('30-Day Consumption Trend') : '30-Day Consumption Trend' }}</h3>
                                <div class="h-[300px] w-full">
                                    <Line :data="chartData" :options="chartOptions" />
                                </div>
                            </div>

                            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
                                <h3 class="text-lg font-bold text-gray-900 mb-4">{{ $t ? $t('Top Consumed Items (30 Days)') : 'Top Consumed Items (30 Days)' }}</h3>
                                <div class="space-y-4">
                                    <div v-for="item in reports.top_consumed" :key="item.lab_inventory_item_id" class="flex justify-between items-center border-b pb-2 last:border-0 last:pb-0">
                                        <div>
                                            <div class="font-bold text-gray-800 text-sm">{{ item.inventory_item?.name || 'Unknown' }}</div>
                                            <div class="text-[10px] text-gray-500">{{ item.inventory_item?.brand || '-' }}</div>
                                        </div>
                                        <div class="font-mono font-bold text-indigo-600 bg-indigo-50 px-2 py-1 rounded">
                                            {{ item.total_consumed }}
                                        </div>
                                    </div>
                                    <div v-if="reports.top_consumed.length === 0" class="text-center text-sm text-gray-400 py-4 italic">
                                        No consumption data recorded.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </TabPanel>
                </TabPanels>
            </TabGroup>
        </div>

        <Modal :show="showAdjustModal" @close="showAdjustModal = false" maxWidth="sm">
            <div class="p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold flex items-center">
                        <component :is="adjustForm.operation === 'add' ? TruckIcon : ArchiveBoxIcon"
                                   class="w-5 h-5 mr-2"
                                   :class="adjustForm.operation === 'add' ? 'text-green-600' : 'text-red-600'"/>
                        {{ adjustForm.operation === 'add' ? 'Restock Item' : 'Record Usage' }}
                    </h3>
                    <div class="text-xs bg-gray-100 px-2 py-1 rounded text-gray-500 font-mono">{{ selectedItem?.sku }}</div>
                </div>

                <div v-if="selectedItem" class="mb-6 bg-gray-50 p-3 rounded-xl border border-gray-100">
                    <div class="font-bold text-gray-900">{{ selectedItem.name }}</div>
                    <div class="flex justify-between items-center mt-1 text-sm">
                        <span class="text-gray-500">Current Stock:</span>
                        <span class="font-bold text-gray-800">{{ selectedItem.quantity_in_stock }} {{ selectedItem.unit }}</span>
                    </div>
                </div>

                <form @submit.prevent="submitAdjustment" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Quantity to {{ adjustForm.operation }}</label>
                        <input type="number" v-model="adjustForm.amount" min="1" class="w-full rounded-xl border-gray-300 focus:ring-indigo-500 font-bold text-lg" autofocus>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Reason / Notes</label>
                        <textarea v-model="adjustForm.notes" rows="2" class="w-full rounded-xl border-gray-300 focus:ring-indigo-500 text-sm" placeholder="e.g. New shipment, Daily usage, Spillage..."></textarea>
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" @click="showAdjustModal=false" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 text-sm font-medium">Cancel</button>
                        <button type="submit" :class="adjustForm.operation === 'add' ? 'bg-green-600 hover:bg-green-700' : 'bg-red-600 hover:bg-red-700'" class="px-4 py-2 text-white rounded-lg text-sm font-bold shadow transition">
                            Confirm
                        </button>
                    </div>
                </form>
            </div>
        </Modal>

    </AuthenticatedLayout>
</template>
