<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import { useOfflineQueue } from '@/composables/useOfflineQueue';
import { CloudIcon, CloudArrowUpIcon, TrashIcon, CheckCircleIcon } from '@heroicons/vue/24/solid';

const { queue, isOnline, addToQueue, removeFromQueue, syncQueue } = useOfflineQueue();

const form = ref({
    item_id: '',
    status: 'Sample Collected',
    collected_at: ''
});

const submitForm = () => {
    if (!form.value.item_id) return;

    form.value.collected_at = new Date().toISOString();
    
    // Add to local queue (will sync automatically if online)
    addToQueue({ ...form.value });

    // Reset local state
    form.value.item_id = '';
};
</script>

<template>
    <Head title="Offline Specimen Collection" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-lg text-gray-800">🧪 Offline Collection</h2>
                <div class="flex items-center gap-2 text-xs font-bold">
                    <span :class="['w-2 h-2 rounded-full', isOnline ? 'bg-emerald-500' : 'bg-red-500']"></span>
                    <span :class="isOnline ? 'text-emerald-600' : 'text-red-500'">{{ isOnline ? 'Online' : 'Offline Mode' }}</span>
                </div>
            </div>
        </template>

        <div class="py-6 max-w-lg mx-auto space-y-6">

            <!-- offline sync notification -->
            <div v-if="!isOnline" class="bg-amber-50 border border-amber-200 rounded-2xl p-4 flex items-center gap-3">
                <CloudArrowUpIcon class="w-6 h-6 text-amber-600 flex-shrink-0" />
                <div>
                    <h4 class="font-bold text-amber-800 text-sm">Offline Mode Active</h4>
                    <p class="text-xs text-amber-700">Form entries will be saved locally. They will automatically sync when you reconnect.</p>
                </div>
            </div>

            <!-- Collection Form -->
            <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-100">
                <h3 class="font-bold text-slate-800 mb-4 flex items-center gap-1.5">
                    <CheckCircleIcon class="w-5 h-5 text-indigo-500" /> Record Specimen
                </h3>
                
                <form @submit.prevent="submitForm" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase">Order Item ID / Barcode</label>
                        <input v-model="form.item_id" required autofocus type="number" placeholder="Enter ID..." class="mt-1 block w-full rounded-xl border border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-200" />
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase">Status</label>
                        <select v-model="form.status" class="mt-1 block w-full rounded-xl border border-slate-200 text-sm">
                            <option value="Sample Collected">Sample Collected</option>
                            <option value="In-Transit">In-Transit</option>
                        </select>
                    </div>

                    <button type="submit" class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm rounded-xl shadow transition">
                        Save to Queue
                    </button>
                </form>
            </div>

            <!-- Queue Counter / list -->
            <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-100">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-bold text-slate-800">Local Sync Queue</h3>
                    <span class="px-2.5 py-1 bg-slate-100 text-slate-500 text-xs font-heavy rounded-full">{{ queue.length }} items</span>
                </div>

                <div class="space-y-2">
                    <div v-for="item in queue" :key="item.id" class="flex items-center justify-between p-3 bg-slate-50 rounded-2xl border border-slate-100">
                        <div class="flex items-center gap-3">
                            <CloudIcon class="w-5 h-5 text-slate-400" />
                            <div>
                                <p class="text-sm font-bold text-slate-700">Item ID #{{ item.data.item_id }}</p>
                                <p class="text-[10px] text-slate-400">{{ new Date(item.timestamp).toLocaleTimeString() }} • {{ item.data.status }}</p>
                            </div>
                        </div>
                        <button @click="removeFromQueue(item.id)" class="p-1.5 text-slate-400 hover:text-red-500">
                            <TrashIcon class="w-4 h-4" />
                        </button>
                    </div>

                    <div v-if="!queue.length" class="text-center text-slate-400 py-6 text-sm">
                        Queue is empty.
                    </div>
                </div>

                <button v-if="queue.length && isOnline" @click="syncQueue" class="w-full mt-4 py-2 border border-dashed border-indigo-300 rounded-xl text-indigo-600 text-xs font-bold hover:bg-indigo-50 transition">
                    🔄 Forces Manual Sync
                </button>
            </div>

        </div>
    </AuthenticatedLayout>
</template>
