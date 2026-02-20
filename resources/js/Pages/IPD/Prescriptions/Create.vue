<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { BeakerIcon, ArrowLeftIcon, PlusIcon } from '@heroicons/vue/24/solid';

const props = defineProps({
    admission: Object,
    drugs: Array // List of pharmacy services passed from controller
});

const form = useForm({
    service_id: '',
    drug_name: '',
    dosage: '',
    frequency: '3',
    duration_days: '5',
    notes: ''
});

// Auto-fill drug name when a pharmacy item is selected
const onDrugSelect = () => {
    const selectedDrug = props.drugs.find(d => d.id === form.service_id);
    if (selectedDrug) {
        form.drug_name = selectedDrug.name;
    }
};

const submit = () => {
    form.post(route('ipd.prescriptions.store', props.admission.id));
};

// Calculate estimated pills for display
const estimatedQty = computed(() => {
    return (parseInt(form.frequency) || 0) * (parseInt(form.duration_days) || 0);
});
</script>

<template>
    <Head title="Prescribe Medication" />

    <AuthenticatedLayout>
        <div class="max-w-3xl mx-auto py-10 px-4 sm:px-6 lg:px-8">

            <div class="mb-8 flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-black text-slate-800 flex items-center">
                        <BeakerIcon class="w-8 h-8 mr-3 text-purple-600"/>
                        New Prescription
                    </h1>
                    <p class="text-slate-500 mt-1 ml-11">
                        Prescribing for <span class="font-bold text-slate-700">{{ admission.patient.first_name }} {{ admission.patient.last_name }}</span>
                    </p>
                </div>
                <Link :href="route('ipd.patient.dashboard', admission.id)"
                      class="flex items-center text-sm font-bold text-slate-500 hover:text-slate-700 bg-white border px-4 py-2 rounded-lg shadow-sm hover:shadow transition">
                    <ArrowLeftIcon class="w-4 h-4 mr-2"/> Back to Cockpit
                </Link>
            </div>

            <div class="bg-white rounded-2xl shadow-xl shadow-slate-200/60 overflow-hidden border border-slate-100">
                <form @submit.prevent="submit" class="p-8 space-y-6">

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Select Medication <span class="text-red-500">*</span></label>
                        <select v-model="form.service_id" @change="onDrugSelect"
                                class="w-full border-slate-300 rounded-xl shadow-sm focus:border-purple-500 focus:ring-purple-500 h-12 font-medium">
                            <option value="" disabled>-- Search Pharmacy Inventory --</option>
                            <option v-for="drug in drugs" :key="drug.id" :value="drug.id">
                                {{ drug.name }} ({{ drug.code }}) - ${{ drug.price }}
                            </option>
                        </select>
                        <p class="text-xs text-slate-400 mt-2">Only "Active" pharmacy items are listed.</p>
                        <div v-if="form.errors.service_id" class="text-red-500 text-xs mt-1 font-bold">{{ form.errors.service_id }}</div>
                    </div>

                    <div v-if="form.service_id">
                        <label class="block text-sm font-bold text-slate-700 mb-2">Drug Name (Label)</label>
                        <input type="text" v-model="form.drug_name"
                               class="w-full border-slate-300 rounded-xl bg-slate-50 text-slate-600 shadow-sm focus:border-purple-500 focus:ring-purple-500" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-2">Dosage <span class="text-red-500">*</span></label>
                            <input type="text" v-model="form.dosage" placeholder="e.g. 500mg"
                                   class="w-full border-slate-300 rounded-xl shadow-sm focus:border-purple-500 focus:ring-purple-500" />
                            <div v-if="form.errors.dosage" class="text-red-500 text-xs mt-1 font-bold">{{ form.errors.dosage }}</div>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-2">Frequency (Daily) <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <input type="number" v-model="form.frequency" min="1" max="24"
                                       class="w-full border-slate-300 rounded-xl shadow-sm focus:border-purple-500 focus:ring-purple-500 pr-12" />
                                <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                                    <span class="text-gray-400 text-xs font-bold">Times/Day</span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-2">Duration <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <input type="number" v-model="form.duration_days" min="1"
                                       class="w-full border-slate-300 rounded-xl shadow-sm focus:border-purple-500 focus:ring-purple-500 pr-10" />
                                <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                                    <span class="text-gray-400 text-xs font-bold">Days</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Instructions / Notes</label>
                        <textarea v-model="form.notes" rows="3" placeholder="e.g. Take after meals"
                                  class="w-full border-slate-300 rounded-xl shadow-sm focus:border-purple-500 focus:ring-purple-500"></textarea>
                    </div>

                    <div class="bg-purple-50 rounded-xl p-4 flex items-center justify-between border border-purple-100">
                        <div class="text-sm text-purple-800">
                            <span class="font-bold">Summary:</span>
                            Giving <span class="font-black">{{ form.frequency }} doses</span> per day for <span class="font-black">{{ form.duration_days }} days</span>.
                        </div>
                        <div class="text-2xl font-black text-purple-600">{{ estimatedQty }} <span class="text-xs font-bold uppercase text-purple-400">Total Units</span></div>
                    </div>

                    <div class="pt-4 flex justify-end">
                        <button type="submit" :disabled="form.processing"
                                class="px-8 py-4 bg-purple-600 hover:bg-purple-700 text-white font-bold rounded-xl shadow-lg shadow-purple-200 transition transform active:scale-95 flex items-center">
                            <PlusIcon class="w-5 h-5 mr-2"/> Prescribe Medication
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
