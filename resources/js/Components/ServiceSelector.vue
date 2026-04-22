<script setup>
import { ref, computed, watch } from 'vue';
import { debounce } from 'lodash';
import axios from 'axios';
import StandardSearch from '@/Components/StandardSearch.vue';
import {
    BeakerIcon,
    ArchiveBoxIcon,
    SparklesIcon,
    FilmIcon,
    PlusIcon,
    CheckCircleIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    allowedCategories: {
        type: Array,
        default: () => ['Laboratory', 'Pharmacy', 'Radiology', 'General']
    }
});

const emit = defineEmits(['add-to-cart', 'view-profile']);

const activeTab = ref(props.allowedCategories[0]);
const searchQuery = ref('');
const allServices = ref([]); // Local cache for current category
const isSearching = ref(false); // Used for initial load

// Fetch ALL services for the current category once
const fetchAllServices = async () => {
    isSearching.value = true;
    try {
        const { data } = await axios.get(route('api.services.search'), {
            params: {
                all: 1,
                type: activeTab.value
            }
        });
        allServices.value = data;
    } catch (e) {
        console.error("Failed to load services:", e);
    } finally {
        isSearching.value = false;
    }
};

// Instant Local Filtering
const searchResults = computed(() => {
    const query = searchQuery.value.toLowerCase().trim();
    if (query.length < 2) return [];

    return allServices.value.filter(item => {
        return (item.name || '').toLowerCase().includes(query) ||
               (item.code || '').toLowerCase().includes(query);
    });
});

// Initial Fetch
fetchAllServices();

// Refresh list when tab changes
watch(activeTab, () => {
    searchQuery.value = '';
    fetchAllServices();
});

const selectItem = (item) => {
    emit('add-to-cart', { ...item, type: activeTab.value });
};

const getIcon = (category) => {
    switch (category) {
        case 'Laboratory': return BeakerIcon;
        case 'Pharmacy': return ArchiveBoxIcon;
        case 'Radiology': return FilmIcon;
        default: return SparklesIcon;
    }
};

const getColor = (category) => {
    switch (category) {
        case 'Laboratory': return 'text-indigo-600 bg-indigo-50 border-indigo-200';
        case 'Pharmacy': return 'text-emerald-600 bg-emerald-50 border-emerald-200';
        case 'Radiology': return 'text-blue-600 bg-blue-50 border-blue-200';
        default: return 'text-amber-600 bg-amber-50 border-amber-200';
    }
};
</script>

<template>
    <div class="flex flex-col h-full">
        <!-- Tabs -->
        <div class="flex space-x-1 rounded-xl bg-gray-100 p-1 mb-4">
            <button
                v-for="category in allowedCategories"
                :key="category"
                @click="activeTab = category"
                class="w-full rounded-lg py-2.5 text-sm font-bold leading-5 ring-white ring-opacity-60 ring-offset-2 ring-offset-blue-400 focus:outline-none focus:ring-2"
                :class="activeTab === category ? 'bg-white shadow text-slate-800' : 'text-slate-500 hover:bg-white/[0.12] hover:text-slate-600'"
            >
                <component :is="getIcon(category)" class="w-4 h-4 inline-block mr-2 mb-0.5" />
                {{ category }}
            </button>
        </div>

        <!-- Search -->
        <div class="mb-4">
            <div class="relative w-full">
                <StandardSearch v-model="searchQuery" :placeholder="`Search ${activeTab}...`" class="!w-full" />
            </div>
        </div>

        <!-- Results -->
        <div class="flex-1 overflow-y-auto space-y-2 pr-2 custom-scrollbar">
            <div v-if="isSearching" class="text-center py-10">
                <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-slate-400 mx-auto"></div>
            </div>

            <div v-else-if="searchResults.length === 0 && searchQuery.length > 1" class="text-center py-10 text-slate-400">
                No results found.
            </div>

            <div v-else-if="searchResults.length === 0" class="text-center py-10 text-slate-300">
                Type to search...
            </div>

            <div
                v-for="item in searchResults"
                :key="item.id"
                class="w-full text-left p-3 rounded-lg border hover:border-blue-400 transition-colors flex justify-between items-center group bg-white shadow-sm cursor-pointer"
            >
                <div class="flex-1" @click="$emit('view-profile', item)">
                    <div class="font-bold text-slate-700 group-hover:text-blue-600 transition-colors">{{ item.name }}</div>
                    <div class="flex items-center gap-2 mt-1">
                        <span class="text-xs font-mono px-1.5 py-0.5 rounded border bg-slate-50 text-slate-500">{{ item.code }}</span>
                        <span v-if="item.stock !== undefined" class="text-xs font-bold" :class="item.stock > 0 ? 'text-green-600' : 'text-red-500'">
                            {{ item.stock > 0 ? `${item.stock} in stock` : 'Out of Stock' }}
                        </span>
                    </div>
                </div>
                <button @click.stop="selectItem(item)" class="flex items-center gap-3 p-2 hover:bg-slate-50 rounded-lg transition-colors">
                     <span v-if="!['doctor', 'clinician'].includes($page.props.auth?.user?.role?.toLowerCase())" class="text-sm font-bold text-slate-600">{{ $page.props.settings?.currency_symbol || '$' }}{{ item.price }}</span>
                     <PlusIcon class="w-5 h-5 text-slate-300 group-hover:text-blue-500" />
                </button>
            </div>
        </div>
    </div>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
    width: 4px;
}
.custom-scrollbar::-webkit-scrollbar-track {
    background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background-color: #cbd5e1;
    border-radius: 20px;
}
</style>
