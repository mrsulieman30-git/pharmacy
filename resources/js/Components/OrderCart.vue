<script setup>
import { computed } from 'vue';
import {
    TrashIcon,
    BeakerIcon,
    ArchiveBoxIcon,
    FilmIcon,
    SparklesIcon,
    ExclamationTriangleIcon
} from '@heroicons/vue/24/outline';

import { usePage } from '@inertiajs/vue3';

const props = defineProps({
    items: {
        type: Array,
        required: true
    },
    currencySymbol: {
        type: String,
        default: () => window.Inertia?.page?.props?.settings?.currency_symbol || '$'
    }
});

const emit = defineEmits(['update:items', 'checkout']);

const page = usePage();
const userRole = computed(() => page.props.auth?.user?.role || 'Guest');
const canSeePrices = computed(() => {
    const r = userRole.value.toLowerCase();
    return ['admin', 'accountant', 'clerk', 'pharmacy', 'pharmacist', 'reception'].includes(r);
});

const total = computed(() => {
    return props.items.reduce((sum, item) => sum + (parseFloat(item.price) * (item.quantity || 1)), 0).toFixed(2);
});

const removeItem = (index) => {
    const newItems = [...props.items];
    newItems.splice(index, 1);
    emit('update:items', newItems);
};

const getIcon = (type) => {
    switch (type) {
        case 'Laboratory': return BeakerIcon;
        case 'Pharmacy': return ArchiveBoxIcon;
        case 'Radiology': return FilmIcon;
        default: return SparklesIcon;
    }
};

const getTheme = (type) => {
    switch (type) {
        case 'Laboratory': return 'border-indigo-200 bg-indigo-50/50 text-indigo-700';
        case 'Pharmacy': return 'border-emerald-200 bg-emerald-50/50 text-emerald-700';
        case 'Radiology': return 'border-blue-200 bg-blue-50/50 text-blue-700';
        default: return 'border-slate-200 bg-slate-50 text-slate-700';
    }
};

const updateQuantity = (index, val) => {
    const newItems = [...props.items];
    newItems[index].quantity = parseInt(val) || 1;
    emit('update:items', newItems);
};

const updateField = (index, field, val) => {
    const newItems = [...props.items];
    newItems[index][field] = val;
    emit('update:items', newItems);
};
</script>

<template>
    <div class="flex flex-col h-full bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-100 bg-slate-50 flex justify-between items-center">
            <h3 class="font-bold text-slate-800 uppercase text-xs tracking-wider flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-slate-400"></span> Order Summary
            </h3>
            <span class="bg-slate-200 text-slate-600 text-[10px] font-bold px-2 py-0.5 rounded-full">{{ items.length }} Items</span>
        </div>

        <div class="flex-1 overflow-y-auto p-4 space-y-3 custom-scrollbar">
            <div v-if="items.length === 0" class="h-full flex flex-col items-center justify-center text-slate-400 opacity-60">
                <ArchiveBoxIcon class="w-12 h-12 mb-2" />
                <p class="text-sm font-medium">Cart is empty</p>
            </div>

            <div v-for="(item, index) in items" :key="index"
                 class="relative p-3 rounded-lg border hover:shadow-md transition-shadow group"
                 :class="getTheme(item.type)">

                <button @click="removeItem(index)" class="absolute top-2 right-2 p-1 text-slate-400 hover:text-red-500 rounded-full hover:bg-red-50 transition">
                    <TrashIcon class="w-4 h-4" />
                </button>

                <div class="pr-6">
                    <div class="flex items-center gap-2 mb-1">
                        <component :is="getIcon(item.type)" class="w-4 h-4 opacity-70" />
                        <span class="font-bold text-sm">{{ item.name }}</span>
                    </div>

                    <div class="flex justify-between items-end mt-2">
                        <div v-if="item.type !== 'Laboratory'" class="flex items-center gap-2">
                            <label class="text-[10px] font-bold uppercase opacity-60">Qty</label>
                            <input
                                type="number"
                                min="1"
                                :value="item.quantity"
                                @input="updateQuantity(index, $event.target.value)"
                                class="w-12 h-7 text-xs font-bold text-center border-slate-300 rounded focus:ring-blue-500 focus:border-blue-500"
                            />
                        </div>
                        <div v-else class="flex items-center gap-2">
                            <!-- Empty div to push price to right, or could show static Qty: 1 -->
                            <span class="text-[10px] font-bold uppercase opacity-60 bg-gray-100 px-2 rounded">Qty: 1</span>
                        </div>
                        <div v-if="canSeePrices" class="text-sm font-bold font-mono">{{ currencySymbol }}{{ (item.price * (item.quantity || 1)).toFixed(2) }}</div>
                    </div>

                    <!-- Pharmacy Specific Fields -->
                    <div v-if="item.type === 'Pharmacy'" class="mt-3 grid grid-cols-3 gap-2 p-2 bg-white/60 rounded border border-emerald-100/50">
                        <div>
                            <label class="text-[9px] font-bold uppercase opacity-50 block mb-0.5">Dose</label>
                            <input :value="item.dose" @input="updateField(index, 'dose', $event.target.value)" placeholder="500mg" class="w-full text-[10px] h-6 px-1 border-slate-200 rounded focus:border-emerald-500 focus:ring-0" />
                        </div>
                        <div>
                            <label class="text-[9px] font-bold uppercase opacity-50 block mb-0.5">Freq</label>
                            <select :value="item.frequency" @change="updateField(index, 'frequency', $event.target.value)" class="w-full text-[10px] h-6 py-0 px-1 border-slate-200 rounded focus:border-emerald-500 focus:ring-0">
                                <option value="1">OD</option>
                                <option value="2">BID</option>
                                <option value="3">TID</option>
                                <option value="4">QID</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-[9px] font-bold uppercase opacity-50 block mb-0.5">Days</label>
                            <input type="number" :value="item.duration" @input="updateField(index, 'duration', $event.target.value)" placeholder="Days" class="w-full text-[10px] h-6 px-1 border-slate-200 rounded focus:border-emerald-500 focus:ring-0" />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="p-4 bg-slate-50 border-t border-slate-200">
            <div v-if="canSeePrices" class="flex justify-between items-center mb-4 text-slate-600 font-bold text-sm">
                <span>Total</span>
                <span class="text-xl text-slate-800">{{ currencySymbol }}{{ total }}</span>
            </div>
            <button
                @click="$emit('checkout')"
                :disabled="items.length === 0"
                class="w-full py-3 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl shadow-lg shadow-slate-300/50 transition-all disabled:opacity-50 disabled:cursor-not-allowed flex justify-center items-center gap-2"
            >
                <span>Confirm Order</span>
            </button>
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
