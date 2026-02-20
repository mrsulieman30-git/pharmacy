<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ResultInput from '@/Components/Lab/ResultInput.vue';
import Modal from '@/Components/Modal.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import {
    BeakerIcon,
    PrinterIcon,
    ChevronRightIcon,
    XMarkIcon,
    CubeIcon
} from '@heroicons/vue/24/outline';

const props = defineProps({
    patientQueue: Array,
});

// --- Modals State ---
const showPatientModal = ref(false);
const showPanelModal = ref(false);

const activePatient = ref(null); // The patient currently selected
const activePanelItem = ref(null); // The panel being edited in the 80% modal

// --- Result Form ---
// We reuse one form object, populating it dynamically
const form = useForm({
    results: {}, // { test_id: value }
    comments: {}
});

// Open Patient Modal
const selectPatient = (pGroup) => {
    activePatient.value = pGroup;
    showPatientModal.value = true;
};

// Open Panel Modal (80% width)
const openPanelEntry = (item) => {
    activePanelItem.value = item;
    // Initialize form values for this panel
    form.results = {};
    item.panel_components.forEach(comp => {
        form.results[comp.id] = '';
    });
    showPanelModal.value = true;
};

// Save Results
const submitResults = (orderItem) => {
    form.post(route('lab.results.store', orderItem.id), {
        preserveScroll: true,
        onSuccess: () => {
            showPanelModal.value = false;
            // Optional: Remove item from local list visually or wait for reload
        }
    });
};

// Keyboard Nav: Find next input
const focusNext = (e) => {
    const inputs = document.querySelectorAll('input[type="text"]');
    const index = Array.from(inputs).indexOf(e.target);
    if (index > -1 && index < inputs.length - 1) {
        inputs[index + 1].focus();
    }
};

const getPatientAge = (dob) => {
    if(!dob) return 0;
    return new Date().getFullYear() - new Date(dob).getFullYear();
};
</script>

<template>
    <Head title="Lab Worklist" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Laboratory Worklist</h2>
        </template>

        <div class="py-6">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

                <div class="bg-white shadow overflow-hidden sm:rounded-lg">
                    <ul role="list" class="divide-y divide-gray-200">
                        <li v-for="group in patientQueue" :key="group.patient.id"
                            @click="selectPatient(group)"
                            class="hover:bg-blue-50 transition cursor-pointer">
                            <div class="px-6 py-4 flex items-center justify-between">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-10 w-10 bg-blue-100 rounded-full flex items-center justify-center text-blue-600 font-bold">
                                        {{ group.patient.first_name[0] }}{{ group.patient.last_name[0] }}
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-gray-900">
                                            {{ group.patient.first_name }} {{ group.patient.last_name }}
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            UHID: {{ group.patient.uhid }} | Age: {{ group.patient.age_display }}
                                        </div>
                                    </div>
                                </div>
                                <div class="flex items-center">
                                    <div class="text-sm text-gray-500 mr-4">
                                        {{ Object.keys(group.categories).length }} Categories Pending
                                    </div>
                                    <ChevronRightIcon class="h-5 w-5 text-gray-400"/>
                                </div>
                            </div>
                        </li>
                        <li v-if="patientQueue.length === 0" class="px-6 py-10 text-center text-gray-500">
                            No pending orders.
                        </li>
                    </ul>
                </div>

            </div>
        </div>

        <Modal :show="showPatientModal" @close="showPatientModal = false" maxWidth="2xl">
            <div v-if="activePatient" class="p-6 h-[80vh] flex flex-col">
                <div class="flex justify-between items-center mb-6 pb-4 border-b">
                    <div>
                        <h2 class="text-xl font-bold text-gray-900">{{ activePatient.patient.first_name }} {{ activePatient.patient.last_name }}</h2>
                        <p class="text-sm text-gray-500">Select a test to enter results</p>
                    </div>

                    <div class="flex gap-2">
                         <a :href="route('lab.review', activePatient.patient.id)" target="_blank" class="px-4 py-2 bg-gray-100 text-gray-700 rounded hover:bg-gray-200 flex items-center">
                            <PrinterIcon class="w-4 h-4 mr-2"/> Review & Print
                         </a>
                        <button @click="showPatientModal = false" class="text-gray-400 hover:text-gray-600"><XMarkIcon class="w-6 h-6"/></button>
                    </div>
                </div>

                <div class="flex-1 overflow-y-auto space-y-6">
                    <div v-for="(items, category) in activePatient.categories" :key="category">
                        <h3 class="text-sm font-bold text-blue-800 uppercase tracking-wide bg-blue-50 px-3 py-1 rounded mb-2">{{ category }}</h3>

                        <div class="grid grid-cols-1 gap-2">
                            <div v-for="item in items" :key="item.id"
                                class="border rounded-lg p-3 flex items-center justify-between hover:shadow-sm transition"
                                :class="item.status === 'Result Ready' ? 'bg-green-50 border-green-200' : 'bg-white'"
                            >
                                <div>
                                    <div class="font-medium text-gray-900">{{ item.service.name }}</div>
                                    <div class="text-xs text-gray-500">{{ item.status }}</div>
                                </div>

                                <button v-if="item.is_panel"
                                    @click="openPanelEntry(item)"
                                    class="px-3 py-1.5 bg-indigo-600 text-white text-xs font-bold rounded hover:bg-indigo-700 flex items-center">
                                    <CubeIcon class="w-3 h-3 mr-1"/> Enter Panel
                                </button>

                                <div v-else class="flex items-center gap-2">
                                    <ResultInput
                                        v-if="item.lab_definition"
                                        v-model="form.results[item.lab_definition.id]"
                                        :test="item.lab_definition"
                                        :patient-age="getPatientAge(activePatient.patient.date_of_birth)"
                                        :patient-gender="activePatient.patient.gender"
                                        class="w-32"
                                    />
                                    <button @click="submitResults(item)" class="text-green-600 hover:text-green-800">
                                        <BeakerIcon class="w-6 h-6"/>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </Modal>

        <Modal :show="showPanelModal" @close="showPanelModal = false" maxWidth="6xl"> <div v-if="activePanelItem" class="p-8 h-[85vh] flex flex-col">

                <div class="flex justify-between items-center mb-6 pb-4 border-b">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-900">{{ activePanelItem.service.name }}</h2>
                        <p class="text-gray-500">Result Entry for {{ activePatient.patient.first_name }}</p>
                    </div>
                     <button @click="showPanelModal = false" class="text-gray-400 hover:text-gray-600"><XMarkIcon class="w-8 h-8"/></button>
                </div>

                <div class="flex-1 overflow-y-auto grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 content-start">
                    <div v-for="(comp, index) in activePanelItem.panel_components" :key="comp.id" class="bg-gray-50 p-4 rounded-lg border">
                        <label class="block text-sm font-bold text-gray-700 mb-2">{{ comp.name }}</label>

                        <ResultInput
                            v-model="form.results[comp.id]"
                            :test="comp"
                            :patient-age="getPatientAge(activePatient.patient.date_of_birth)"
                            :patient-gender="activePatient.patient.gender"
                            :autofocus="index === 0"
                            @next-field="(e) => focusNext(e)"
                        />

                        <textarea v-model="form.comments[comp.id]" placeholder="Comment..." class="mt-2 w-full text-xs border-gray-300 rounded"></textarea>
                    </div>
                </div>

                <div class="pt-6 border-t flex justify-end gap-4">
                    <button @click="showPanelModal = false" class="px-6 py-3 bg-white border rounded text-gray-700">Cancel</button>
                    <button @click="submitResults(activePanelItem)" class="px-6 py-3 bg-green-600 text-white font-bold rounded shadow hover:bg-green-700">
                        Finalize & Save Panel
                    </button>
                </div>

            </div>
        </Modal>

    </AuthenticatedLayout>
</template>
