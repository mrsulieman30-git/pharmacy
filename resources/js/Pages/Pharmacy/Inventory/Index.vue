<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
  PlusIcon,
  ArrowDownTrayIcon,
  PencilIcon,
  CubeIcon,
  ExclamationCircleIcon,
  TruckIcon,
  MagnifyingGlassIcon,
  ArrowPathIcon,
  DocumentDuplicateIcon,
  TrashIcon,
  CheckCircleIcon,
  QrCodeIcon // Added
} from '@heroicons/vue/24/solid';
import { ref, computed } from 'vue';

/* Safe props wrapper */
const rawProps = defineProps({
  items: {
    type: Object,
    default: () => ({ data: [], links: [] })
  }
});
const items = computed(() => rawProps.items || { data: [], links: [] });

/* UI state */
const searchTerm = ref('');
const showLowStock = ref(false);
const selectedType = ref('all');
const tableLimit = ref(10);
const refreshing = ref(false);
const selectedIds = ref([]); 

/* Adjust stock modal state */
const adjustModal = ref({
  show: false,
  item: null,
  operation: 'add', 
  amount: 0
});

/* Helpers */
const formatNumber = (n) => (n === null || n === undefined ? '-' : n);
const isLowStock = (item) => {
  if (!item) return false;
  return Number(item.quantity_in_stock) <= Number(item.reorder_level);
};

// NEW: Date Helpers
const formatDate = (dateStr) => {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleDateString();
};
const isExpired = (dateStr) => {
    if (!dateStr) return false;
    return new Date(dateStr) < new Date();
};

const refresh = async () => {
  refreshing.value = true;
  if (typeof route === 'function') {
    await router.get(route('inventory.index'), {}, { preserveState: true, preserveScroll: true });
  } else {
    window.location.reload();
  }
  refreshing.value = false;
};

/* Filtering & searching */
const normalized = (s) => (s || '').toString().toLowerCase();
const matchesSearch = (item) => {
  if (!searchTerm.value) return true;
  const q = normalized(searchTerm.value);
  return (
    normalized(item.name).includes(q) ||
    normalized(item.item_type).includes(q) ||
    normalized(String(item.sku)).includes(q) ||
    normalized(String(item.batch_number)).includes(q) // Batch Search
  );
};

const filteredList = computed(() => {
  const list = items.value.data || [];
  return list.filter((it) => {
    if (!matchesSearch(it)) return false;
    if (selectedType.value !== 'all' && it.item_type !== selectedType.value) return false;
    if (showLowStock.value && !isLowStock(it)) return false;
    return true;
  });
});

/* Types for filter dropdown */
const types = computed(() => {
  const set = new Set();
  (items.value.data || []).forEach((i) => i.item_type && set.add(i.item_type));
  return Array.from(set).sort();
});

/* Selection helpers */
const toggleSelect = (id) => {
  const idx = selectedIds.value.indexOf(id);
  if (idx === -1) selectedIds.value.push(id);
  else selectedIds.value.splice(idx, 1);
};
const selectAllVisible = (checked) => {
  if (checked) selectedIds.value = filteredList.value.map(i => i.id);
  else selectedIds.value = [];
};

/* Export CSV */
const exportCsvFrom = (rows, filename = 'pharmacy-inventory.csv') => {
  if (!rows || !rows.length) return;
  const header = ['ID','Name','SKU','Batch','Expiry','Type','In Stock','Reorder Level','Unit','Unit Cost','Description'];
  const csv = [
    header.join(','),
    ...rows.map(r => [
      r.id,
      `"${(r.name || '').replace(/"/g,'""')}"`,
      `"${(r.sku || '').replace(/"/g,'""')}"`,
      `"${(r.batch_number || '').replace(/"/g,'""')}"`,
      r.expiry_date ?? '',
      `"${(r.item_type || '').replace(/"/g,'""')}"`,
      r.quantity_in_stock ?? '',
      r.reorder_level ?? '',
      `"${(r.unit || '')}"`,
      r.unit_cost ?? '',
      `"${(r.description || '').replace(/"/g,'""')}"`,
    ].join(','))
  ].join('\n');

  const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = filename;
  a.click();
  URL.revokeObjectURL(url);
};

const exportAll = () => exportCsvFrom(items.value.data || [], 'pharmacy-inventory-all.csv');
const exportSelected = () => {
  const rows = (items.value.data || []).filter(i => selectedIds.value.includes(i.id));
  exportCsvFrom(rows, 'pharmacy-inventory-selected.csv');
};

/* Adjust stock modal actions */
const openAdjustModal = (item) => {
  adjustModal.value.show = true;
  adjustModal.value.item = { ...item };
  adjustModal.value.operation = 'add';
  adjustModal.value.amount = 0;
};
const closeAdjustModal = () => {
  adjustModal.value.show = false;
  adjustModal.value.item = null;
  adjustModal.value.amount = 0;
};
const submitAdjust = async () => {
  // ... existing adjust logic ...
};
</script>

<template>
  <Head title="Pharmacy Inventory" />

  <AuthenticatedLayout>
    <template #header>
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex items-center gap-3">
          <CubeIcon class="h-7 w-7 text-green-600" />
          <div>
            <h2 class="font-semibold text-xl text-gray-900">Pharmacy Inventory</h2>
            <p class="text-sm text-gray-500">Medications, Medical Supplies & Devices</p>
          </div>
        </div>

        <div class="flex items-center gap-2">
          <Link :href="route('inventory.create')"
                class="inline-flex items-center gap-2 px-4 py-2 bg-green-600 text-white shadow-sm rounded-md text-sm font-medium hover:bg-green-700 transition">
            <PlusIcon class="h-4 w-4" /> Add New Item
          </Link>
          </div>
      </div>
    </template>

    <div class="py-8">
      <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
        
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
          <div class="p-4 overflow-x-auto">
            <table class="min-w-full divide-y">
              <thead class="bg-gray-50 sticky top-0">
                <tr>
                  <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                    <input type="checkbox" :checked="filteredList.length && selectedIds.length === filteredList.length"
                           @change="(e) => selectAllVisible(e.target.checked)" />
                  </th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Item Details</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Batch / Expiry</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">In Stock</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Re-order</th>
                  <th class="px-6 py-3 relative px-6 py-3"><span class="sr-only">Actions</span></th>
                </tr>
              </thead>

              <tbody class="bg-white divide-y">
                <tr v-for="item in filteredList.slice(0, tableLimit)" :key="item.id" class="hover:bg-gray-50 transition">
                  <td class="px-4 py-4 whitespace-nowrap">
                    <input type="checkbox" :value="item.id" v-model="selectedIds" />
                  </td>

                  <td class="px-6 py-4">
                    <div class="flex items-center gap-3">
                      <div class="flex-shrink-0 rounded-md bg-green-50 h-10 w-10 flex items-center justify-center text-green-600">
                        <CubeIcon class="h-5 w-5" />
                      </div>
                      <div>
                        <div class="text-sm font-bold text-gray-900">{{ item.name }}</div>
                        <div class="text-xs text-gray-500 flex items-center gap-1">
                           <QrCodeIcon class="w-3 h-3"/> SKU: {{ item.sku || '—' }}
                        </div>
                      </div>
                    </div>
                  </td>

                  <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm text-gray-900">Lot: <span class="font-mono">{{ item.batch_number || 'N/A' }}</span></div>
                    <div class="text-xs" :class="isExpired(item.expiry_date) ? 'text-red-600 font-bold' : 'text-gray-500'">
                       Exp: {{ formatDate(item.expiry_date) }}
                       <span v-if="isExpired(item.expiry_date)">(Expired)</span>
                    </div>
                  </td>

                  <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm font-bold" :class="isLowStock(item) ? 'text-red-600' : 'text-gray-800'">
                      {{ formatNumber(item.quantity_in_stock) }} <span class="text-xs font-normal text-gray-500">{{ item.unit }}</span>
                    </div>
                    <span v-if="isLowStock(item)" class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-medium rounded-full bg-red-100 text-red-700">
                      Low Stock
                    </span>
                  </td>

                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">{{ formatNumber(item.reorder_level) }}</td>

                  <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium flex items-center justify-end gap-2">
                    <Link :href="route('inventory.edit', item.id)" class="text-indigo-600 hover:text-indigo-900">
                      <PencilIcon class="h-4 w-4" />
                    </Link>
                    <button @click="openAdjustModal(item)" class="text-gray-500 hover:text-gray-700">
                      <TruckIcon class="h-4 w-4" />
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>
             <div class="mt-6 flex items-center justify-between">
               <Pagination :links="items.links || []" />
             </div>
          </div>
        </div>
      </div>
    </div>
    </AuthenticatedLayout>
</template>