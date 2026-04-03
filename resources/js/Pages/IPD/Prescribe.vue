<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import { ref, watch, computed } from 'vue';
import { ArrowLeftIcon, SparklesIcon, MagnifyingGlassIcon } from '@heroicons/vue/24/solid';
import debounce from 'lodash/debounce';
import axios from 'axios';
import AllergyAlert from '@/Components/AllergyAlert.vue';
import DrugInteractionChecker from '@/Components/DrugInteractionChecker.vue';

const props = defineProps({
    admission: Object,
});

const form = useForm({
    drug_name: '',
    service_id: null,
    dosage: '',
    frequency: 3,
    duration_days: 1,
    notes: ''
});

// Search Logic
const searchResults = ref([]);
const isSearching   = ref(false);

const performSearch = debounce(async (query) => {
    if (!query || query.length < 2) {
        searchResults.value = [];
        return;
    }
    isSearching.value = true;
    try {
        const response = await axios.get(route('api.services.search'), {
            params: { q: query, category: 'Pharmacy' }
        });
        searchResults.value = response.data;
    } catch (error) {
        console.error("Search failed", error);
    } finally {
        isSearching.value = false;
    }
}, 300);

// Select a drug from the dropdown
const selectDrug = (drug) => {
    form.drug_name  = drug.name;
    form.service_id = drug.id;
    form.dosage     = drug.description || '';
    searchResults.value = [];
};

// Existing MAR drug names for interaction checking
const existingMedications = computed(() => {
    const meds = props.admission?.medication_administrations ?? [];
    return [...new Set(meds.map(m => m.drug_name).filter(Boolean))];
});

// Allergies from the patient record
const patientAllergies = computed(() => props.admission?.patient?.allergies ?? []);

const submit = () => {
    form.post(route('ipd.prescriptions.store', props.admission.id));
};
</script>

<template>
    <Head title="Prescribe Medication" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-[#F8FAFC] p-6 lg:p-10 flex justify-center items-start">
            <div class="w-full max-w-2xl">

                <div class="flex items-center justify-between mb-8">
                    <div class="flex items-center gap-4">
                        <Link :href="route('ipd.patient.dashboard', admission.id)" class="p-2 bg-white rounded-xl shadow-sm border border-slate-200 hover:bg-slate-50 transition text-slate-500">
                            <ArrowLeftIcon class="w-5 h-5"/>
                        </Link>
                        <div>
                            <h1 class="text-3xl font-black text-slate-800 tracking-tight">Prescribe</h1>
                            <p class="text-slate-500 font-medium">Add medication to MAR & Pharmacy</p>
                        </div>
                    </div>
                </div>

                <form @submit.prevent="submit" class="bg-white rounded-3xl shadow-xl border border-slate-100 p-8 space-y-6">

                    <div class="bg-emerald-50 p-4 rounded-xl border border-emerald-100 flex items-center gap-4">
                        <div class="w-10 h-10 bg-emerald-100 rounded-full flex items-center justify-center text-emerald-600 font-bold">Rx</div>
                        <div>
                            <h3 class="font-bold text-emerald-900">{{ admission.patient.first_name }} {{ admission.patient.last_name }}</h3>
                            <p class="text-xs text-emerald-700">
                                Ward: {{ admission.bed?.ward || 'Unassigned' }} • Bed: {{ admission.bed?.bed_number || '--' }}
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 relative">
                        <div>
                            <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Drug Search</label>
                            <div class="relative">
                                <MagnifyingGlassIcon class="w-5 h-5 text-slate-400 absolute left-3 top-3.5"/>
                                <input
                                    v-model="form.drug_name"
                                    @input="performSearch($event.target.value)"
                                    type="text"
                                    class="w-full pl-10 rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500 bg-slate-50 focus:bg-white transition-all py-3 shadow-sm"
                                    placeholder="Type to search pharmacy inventory..."
                                    required autofocus
                                >
                                <div v-if="isSearching" class="absolute right-3 top-3.5">
                                    <div class="animate-spin rounded-full h-5 w-5 border-b-2 border-emerald-500"></div>
                                </div>
                            </div>

                            <div v-if="searchResults.length > 0" class="absolute z-50 w-full mt-2 bg-white rounded-xl shadow-xl border border-slate-100 overflow-hidden max-h-60 overflow-y-auto">
                                <div v-for="drug in searchResults" :key="drug.id"
                                     @click="selectDrug(drug)"
                                     class="p-3 hover:bg-emerald-50 cursor-pointer border-b border-slate-50 last:border-0 transition">
                                    <div class="font-bold text-slate-800">{{ drug.name }}</div>
                                    <div class="flex justify-between text-xs text-slate-500 mt-1">
                                        <span>Code: {{ drug.code }}</span>
                                        <span>Stock: {{ drug.stock_quantity || 'N/A' }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Allergy Alert -->
                        <AllergyAlert
                            :allergies="patientAllergies"
                            :drug-name="form.drug_name"
                        />

                        <!-- Drug Interaction Checker -->
                        <DrugInteractionChecker
                            :new-drug="form.drug_name"
                            :existing-drugs="existingMedications"
                        />

                        <div class="grid grid-cols-2 gap-6">
                            <div>
                                <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Dosage</label>
                                <input v-model="form.dosage" type="text" class="w-full rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500 bg-slate-50 focus:bg-white transition-all py-3 shadow-sm" placeholder="e.g. 500mg" required>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Frequency</label>
                                <select v-model="form.frequency" class="w-full rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500 bg-slate-50 focus:bg-white transition-all py-3 shadow-sm">
                                    <option :value="1">QD (Once a day)</option>
                                    <option :value="2">BID (Twice a day)</option>
                                    <option :value="3">TID (Three times a day)</option>
                                    <option :value="4">QID (Four times a day)</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Duration (Days)</label>
                            <input v-model="form.duration_days" type="number" min="1" max="30" class="w-full rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500 bg-slate-50 focus:bg-white transition-all py-3 shadow-sm">
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex justify-end">
                        <button :disabled="form.processing" class="px-8 py-3 bg-slate-900 hover:bg-slate-800 text-white rounded-xl font-bold shadow-lg flex items-center transition disabled:opacity-50">
                            <SparklesIcon class="w-5 h-5 mr-2 text-yellow-400"/> Send Order
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
