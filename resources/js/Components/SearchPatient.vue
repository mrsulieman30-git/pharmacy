<script setup>
import { ref, watch } from 'vue';
import axios from 'axios';
import { debounce } from 'lodash';
import { MagnifyingGlassIcon, UserIcon, XMarkIcon } from '@heroicons/vue/24/outline';

const emit = defineEmits(['selected']);

const query = ref('');
const results = ref([]);
const loading = ref(false);
const showResults = ref(false);
const selectedPatient = ref(null);

const search = debounce(async (val) => {
    if (!val || val.length < 2) {
        results.value = [];
        return;
    }

    loading.value = true;
    try {
        // Hits the PatientController::search method we defined earlier
        const response = await axios.get(route('patients.search'), {
            params: { query: val }
        });
        results.value = response.data;
        showResults.value = true;
    } catch (error) {
        console.error('Patient search failed:', error);
    } finally {
        loading.value = false;
    }
}, 300);

watch(query, (val) => {
    if (!selectedPatient.value) { // Only search if we haven't selected someone yet
        search(val);
    }
});

const selectPatient = (patient) => {
    selectedPatient.value = patient;
    query.value = `${patient.first_name} ${patient.last_name}`;
    showResults.value = false;
    emit('selected', patient);
};

const clearSelection = () => {
    selectedPatient.value = null;
    query.value = '';
    results.value = [];
    emit('selected', null);
};
</script>

<template>
    <div class="relative w-full">
        <div class="relative">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <MagnifyingGlassIcon class="h-5 w-5 text-gray-400" />
            </div>

            <input
                type="text"
                v-model="query"
                class="block w-full pl-10 pr-10 border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                placeholder="Search by Name, UHID, or Phone..."
                autocomplete="off"
                @focus="showResults = true"
            />

            <div v-if="query" class="absolute inset-y-0 right-0 pr-3 flex items-center cursor-pointer" @click="clearSelection">
                <XMarkIcon class="h-5 w-5 text-gray-400 hover:text-gray-600" />
            </div>
        </div>

        <!-- Dropdown Results -->
        <div v-if="showResults && (results.length > 0 || loading)"
             class="absolute z-50 mt-1 w-full bg-white shadow-lg max-h-60 rounded-md py-1 text-base ring-1 ring-black ring-opacity-5 overflow-auto focus:outline-none sm:text-sm">

            <div v-if="loading" class="px-4 py-2 text-gray-500 text-sm">Searching...</div>

            <ul v-else>
                <li v-for="patient in results" :key="patient.id"
                    @click="selectPatient(patient)"
                    class="cursor-pointer select-none relative py-2 pl-3 pr-9 hover:bg-indigo-50 transition-colors">
                    <div class="flex items-center">
                        <span class="flex-shrink-0 h-8 w-8 rounded-full bg-indigo-100 flex items-center justify-center text-indigo-600 font-bold text-xs">
                            {{ patient.first_name.charAt(0) }}
                        </span>
                        <div class="ml-3">
                            <span class="block font-semibold text-gray-800 truncate">
                                {{ patient.first_name }} {{ patient.last_name }}
                            </span>
                            <span class="block text-xs text-gray-500">
                                UHID: {{ patient.uhid }} | {{ patient.primary_phone }}
                            </span>
                        </div>
                    </div>
                </li>
            </ul>
        </div>

        <div v-if="showResults && query.length > 1 && results.length === 0 && !loading" class="absolute z-50 mt-1 w-full bg-white shadow-lg rounded-md py-2 px-4 text-sm text-gray-500 border border-gray-100">
            No patients found.
        </div>
    </div>
</template>
