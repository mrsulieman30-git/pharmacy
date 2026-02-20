<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { TabGroup, TabList, Tab, TabPanels, TabPanel } from '@headlessui/vue';
import {
    UserIcon, ClipboardDocumentCheckIcon, BeakerIcon,
    ClockIcon, ArrowLeftIcon
} from '@heroicons/vue/24/solid';

// IMPORT YOUR NEW COMPONENT
import MedicationCocktail from '@/Components/IPD/MedicationCocktail.vue';

const props = defineProps({
    admission: Object,
    patient: Object
});
</script>

<template>
    <Head :title="`IPD: ${patient.first_name}`" />

    <AuthenticatedLayout>
        <div class="flex flex-col h-[calc(100vh-65px)] bg-slate-50">

            <div class="bg-white border-b px-6 py-4 flex justify-between items-center shadow-sm z-20">
                <div class="flex items-center gap-4">
                    <Link :href="route('dashboard')" class="p-2 rounded-full hover:bg-slate-100 text-slate-400 transition">
                        <ArrowLeftIcon class="w-5 h-5"/>
                    </Link>
                    <div class="w-12 h-12 bg-blue-600 rounded-xl flex items-center justify-center text-white shadow-lg shadow-blue-200">
                        <UserIcon class="w-6 h-6"/>
                    </div>
                    <div>
                        <h1 class="text-xl font-black text-slate-800 leading-none">{{ patient.first_name }} {{ patient.last_name }}</h1>
                        <div class="flex items-center gap-3 mt-1.5">
                            <span class="text-xs font-bold text-slate-500 bg-slate-100 px-2 py-0.5 rounded">UHID: {{ patient.uhid }}</span>
                            <span class="text-xs font-bold text-blue-600 bg-blue-50 px-2 py-0.5 rounded">{{ patient.age_display }} / {{ patient.gender }}</span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-6">
                    <div class="text-right">
                        <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Admission Date</div>
                        <div class="text-sm font-bold text-slate-700 flex items-center justify-end">
                            <ClockIcon class="w-4 h-4 mr-1 text-slate-400"/>
                            {{ new Date(admission.created_at).toLocaleDateString() }}
                        </div>
                    </div>
                    <div class="text-right border-l pl-6 border-slate-100">
                        <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Current Location</div>
                        <div class="text-lg font-black text-purple-600">Bed {{ admission.bed_id }}</div>
                    </div>
                </div>
            </div>

            <div class="flex-1 overflow-hidden flex flex-col p-6">
                <TabGroup>
                    <TabList class="flex space-x-1 bg-white p-1 rounded-xl border border-slate-200 w-fit mb-6 shadow-sm">
                        <Tab as="template" v-slot="{ selected }">
                            <button :class="['px-6 py-2.5 text-sm font-bold rounded-lg transition flex items-center', selected ? 'bg-slate-800 text-white shadow-md' : 'text-slate-500 hover:bg-slate-50']">
                                <ClipboardDocumentCheckIcon class="w-4 h-4 mr-2"/> Clinical Overview
                            </button>
                        </Tab>
                        <Tab as="template" v-slot="{ selected }">
                            <button :class="['px-6 py-2.5 text-sm font-bold rounded-lg transition flex items-center', selected ? 'bg-purple-600 text-white shadow-md' : 'text-slate-500 hover:bg-slate-50']">
                                <BeakerIcon class="w-4 h-4 mr-2"/> Medications (MAR)
                            </button>
                        </Tab>
                    </TabList>

                    <TabPanels class="flex-1 overflow-y-auto">

                        <TabPanel class="bg-white rounded-2xl border border-slate-200 p-8 shadow-sm h-full">
                            <h2 class="text-lg font-bold text-slate-800 mb-4">Doctor's Notes & Vitals</h2>
                            <p class="text-slate-400 text-sm">Vital signs charts and daily progress notes will appear here.</p>
                        </TabPanel>

                        <TabPanel class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm h-full flex flex-col">
                            <MedicationCocktail :admission-id="admission.id" />
                        </TabPanel>

                    </TabPanels>
                </TabGroup>
            </div>

        </div>
    </AuthenticatedLayout>
</template>
