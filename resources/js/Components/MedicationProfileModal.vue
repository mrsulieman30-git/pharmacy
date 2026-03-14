<script setup>
import Modal from '@/Components/Modal.vue';
import { XMarkIcon, BeakerIcon } from '@heroicons/vue/24/solid';
import { computed } from 'vue';

const props = defineProps({
    show: Boolean,
    medication: Object, // Can be a Service or an InventoryItem mapped closely to Service
});

const emit = defineEmits(['close']);

const parsedDiseases = computed(() => {
    if (!props.medication || !props.medication.diseases_treated) return [];
    try {
        return typeof props.medication.diseases_treated === 'string'
            ? JSON.parse(props.medication.diseases_treated)
            : props.medication.diseases_treated;
    } catch (e) {
        return [];
    }
});

</script>

<template>
    <Modal :show="show" @close="$emit('close')" maxWidth="md">
        <div class="relative bg-white rounded-2xl overflow-hidden shadow-2xl">
            <!-- Close Button -->
            <button @click="$emit('close')" class="absolute top-4 right-4 p-2 bg-white/50 backdrop-blur-sm hover:bg-white rounded-full transition-colors z-10">
                <XMarkIcon class="w-5 h-5 text-gray-600" />
            </button>

            <!-- Image Header -->
            <div class="h-48 bg-slate-100 flex items-center justify-center relative border-b border-gray-100">
                <img v-if="medication?.image_path" :src="medication.image_path" class="w-full h-full object-cover" />
                <div v-else class="text-slate-300 flex flex-col items-center">
                    <BeakerIcon class="w-16 h-16 mb-2 opacity-50" />
                    <span class="text-sm font-semibold tracking-widest uppercase">No Image Available</span>
                </div>
            </div>

            <!-- Content -->
            <div class="p-6">
                <div class="flex items-start justify-between mb-4">
                    <div>
                        <h2 class="text-2xl font-black text-gray-900 tracking-tight">{{ medication?.name }}</h2>
                        <p class="text-sm text-emerald-600 font-bold">{{ medication?.brand || 'Generic' }} &bull; {{ medication?.units || medication?.unit || 'N/A' }}</p>
                    </div>
                </div>

                <div class="space-y-5">
                    <div>
                        <h3 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-1.5">Purpose & Info</h3>
                        <p class="text-sm text-gray-700 leading-relaxed bg-gray-50 p-3 rounded-xl border border-gray-100">
                            {{ medication?.drug_info || medication?.description || 'No detailed information available for this medication.' }}
                        </p>
                    </div>

                    <div v-if="parsedDiseases.length > 0">
                        <h3 class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-2">Treated Conditions</h3>
                        <div class="flex flex-wrap gap-2">
                            <span v-for="(disease, index) in parsedDiseases" :key="index"
                                  class="px-2.5 py-1 bg-blue-50 text-blue-700 text-xs font-semibold rounded-full border border-blue-100">
                                {{ disease }}
                            </span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4 pt-4 border-t border-gray-100">
                        <div>
                            <h3 class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Type</h3>
                            <p class="text-sm font-bold text-gray-800">{{ medication?.item_type || 'Medication' }}</p>
                        </div>
                        <div>
                            <h3 class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Controlled Substance</h3>
                            <p class="text-sm font-bold" :class="medication?.is_controlled_substance ? 'text-red-600' : 'text-emerald-600'">
                                {{ medication?.is_controlled_substance ? 'Yes' : 'No' }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </Modal>
</template>
