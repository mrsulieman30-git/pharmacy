<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import {
    BeakerIcon,
    ArrowLeftIcon,
    ExclamationTriangleIcon,
    CheckCircleIcon,
    MagnifyingGlassIcon,
    ClockIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    patient: Object,
    services: Array, // Available tests
    recentTests: { // Array of Service IDs ordered in last 24h
        type: Array,
        default: () => []
    }
});

const form = useForm({
    patient_id: props.patient.id,
    service_ids: [],
    clinical_notes: '',
    urgency: 'Routine',
});

const search = ref('');
const showDuplicateModal = ref(false);

// Filter logic for search
const filteredServices = computed(() => {
    if (!search.value) return props.services;
    const q = search.value.toLowerCase();
    return props.services.filter(s =>
        s.name.toLowerCase().includes(q) ||
        s.code?.toLowerCase().includes(q) ||
        s.category?.toLowerCase().includes(q)
    );
});

// Calculate total cost estimate
const totalCost = computed(() => {
    return props.services
        .filter(s => form.service_ids.includes(s.id))
        .reduce((sum, s) => sum + parseFloat(s.price || 0), 0);
});

const toggleService = (id) => {
    if (form.service_ids.includes(id)) {
        form.service_ids = form.service_ids.filter(sid => sid !== id);
    } else {
        form.service_ids.push(id);
    }
};

// Check for duplicates before submitting
const preSubmitCheck = () => {
    const duplicates = form.service_ids.filter(id => props.recentTests.includes(id));

    if (duplicates.length > 0) {
        showDuplicateModal.value = true;
    } else {
        submit();
    }
};

const submit = () => {
    form.post(route('lab.requests.store'), {
        preserveScroll: true,
        onSuccess: () => {
            showDuplicateModal.value = false;
            // The controller handles the flash message
        }
    });
};

const formatCurrency = (val) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(val);
</script>

<template>
    <Head title="Order Lab Tests" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-[#F8FAFC] p-6 lg:p-10 font-sans">

            <div class="flex flex-col md:flex-row justify-between items-center mb-8 gap-6">
                <div class="flex items-center gap-4 w-full">
                    <Link :href="patient.current_admission ? route('ipd.patient.dashboard', patient.current_admission.id) : route('lab.index')"
                          class="p-3 bg-white rounded-xl shadow-sm border border-slate-200 hover:bg-slate-50 text-slate-500 transition">
                        <ArrowLeftIcon class="w-5 h-5"/>
                    </Link>
                    <div>
                        <h1 class="text-3xl font-black text-slate-800 tracking-tight">New Lab Request</h1>
                        <p class="text-slate-500 font-medium flex items-center gap-2">
                            <span>Order diagnostics for</span>
                            <span class="font-bold text-slate-700">{{ patient.first_name }} {{ patient.last_name }}</span>
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

                <div class="space-y-6">

                    <div class="bg-white rounded-3xl p-6 shadow-[0_10px_40px_-10px_rgba(0,0,0,0.08)] border border-slate-100 relative overflow-hidden">
                        <div class="absolute top-0 right-0 w-32 h-32 bg-indigo-50 rounded-full blur-3xl -mr-10 -mt-10"></div>

                        <div class="flex items-center gap-4 relative z-10">
                            <div class="h-16 w-16 rounded-full bg-gradient-to-br from-indigo-500 to-purple-600 text-white flex items-center justify-center font-bold text-2xl shadow-lg shadow-indigo-500/30">
                                {{ patient.first_name[0] }}
                            </div>
                            <div>
                                <h3 class="text-xl font-bold text-slate-800 leading-tight">
                                    {{ patient.first_name }} {{ patient.last_name }}
                                </h3>
                                <p class="text-sm text-slate-500 font-mono bg-slate-100 px-2 py-0.5 rounded inline-block mt-1">
                                    {{ patient.uhid }}
                                </p>
                            </div>
                        </div>

                        <div class="mt-6 pt-4 border-t border-slate-100 space-y-3 relative z-10">
                            <div class="flex justify-between text-sm">
                                <span class="text-slate-400 font-medium">Gender / Age</span>
                                <span class="font-bold text-slate-700">{{ patient.gender }} / {{ patient.age_display || patient.age }}</span>
                            </div>
                            <div class="flex justify-between text-sm">
                                <span class="text-slate-400 font-medium">Blood Group</span>
                                <span class="font-bold text-slate-700">{{ patient.blood_group || '--' }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-100">
                        <label class="block text-xs font-bold text-slate-400 uppercase mb-2 ml-1">Clinical Notes / Diagnosis</label>
                        <textarea v-model="form.clinical_notes" rows="4"
                                  class="w-full rounded-xl border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:ring-indigo-500 transition text-sm p-4"
                                  placeholder="e.g. Suspected malaria, fever for 3 days..."></textarea>
                    </div>

                    <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-100">
                        <label class="block text-xs font-bold text-slate-400 uppercase mb-3 ml-1">Priority Level</label>
                        <div class="grid grid-cols-3 gap-3">
                            <button type="button" @click="form.urgency = 'Routine'"
                                    class="py-3 rounded-xl text-sm font-bold transition border"
                                    :class="form.urgency === 'Routine' ? 'bg-slate-800 text-white border-slate-800 shadow-md' : 'bg-white text-slate-500 border-slate-200 hover:bg-slate-50'">
                                Routine
                            </button>
                            <button type="button" @click="form.urgency = 'Urgent'"
                                    class="py-3 rounded-xl text-sm font-bold transition border"
                                    :class="form.urgency === 'Urgent' ? 'bg-amber-500 text-white border-amber-500 shadow-lg shadow-amber-500/30' : 'bg-white text-slate-500 border-slate-200 hover:bg-slate-50'">
                                Urgent
                            </button>
                            <button type="button" @click="form.urgency = 'Stat'"
                                    class="py-3 rounded-xl text-sm font-bold transition border"
                                    :class="form.urgency === 'Stat' ? 'bg-rose-600 text-white border-rose-600 shadow-lg shadow-rose-600/30' : 'bg-white text-slate-500 border-slate-200 hover:bg-slate-50'">
                                STAT
                            </button>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-2 flex flex-col h-[calc(100vh-140px)]">

                    <div class="bg-white rounded-3xl shadow-[0_20px_50px_rgba(8,_112,_184,_0.07)] border border-slate-100 flex flex-col h-full overflow-hidden">

                        <div class="p-6 border-b border-slate-100 bg-white z-10 sticky top-0">
                            <div class="relative">
                                <MagnifyingGlassIcon class="w-5 h-5 text-slate-400 absolute left-4 top-3.5"/>
                                <input v-model="search" type="text" placeholder="Search tests (e.g. CBC, Lipid Profile)..."
                                       class="w-full pl-12 pr-4 py-3 rounded-xl border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:ring-indigo-500 transition font-medium">
                            </div>
                            <div class="flex justify-between items-center mt-4 px-1">
                                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Available Tests</span>
                                <span class="text-sm font-bold text-indigo-600 bg-indigo-50 px-3 py-1 rounded-lg">
                                    {{ form.service_ids.length }} selected
                                </span>
                            </div>
                        </div>

                        <div class="flex-1 overflow-y-auto p-4 space-y-2 custom-scrollbar">
                            <div v-for="service in filteredServices" :key="service.id"
                                 @click="toggleService(service.id)"
                                 class="group flex items-center justify-between p-4 rounded-2xl border transition-all cursor-pointer select-none"
                                 :class="form.service_ids.includes(service.id)
                                    ? 'bg-indigo-50 border-indigo-200 shadow-sm'
                                    : 'bg-white border-slate-100 hover:border-indigo-300 hover:shadow-md'">

                                <div class="flex items-center gap-4">
                                    <div class="h-6 w-6 rounded-full border-2 flex items-center justify-center transition-colors flex-shrink-0"
                                         :class="form.service_ids.includes(service.id) ? 'bg-indigo-600 border-indigo-600' : 'border-slate-300 group-hover:border-indigo-400'">
                                        <CheckCircleIcon v-if="form.service_ids.includes(service.id)" class="w-4 h-4 text-white"/>
                                    </div>

                                    <div>
                                        <h4 class="font-bold text-slate-800 text-sm md:text-base" :class="{'text-indigo-700': form.service_ids.includes(service.id)}">
                                            {{ service.name }}
                                        </h4>
                                        <div class="flex items-center gap-2 mt-0.5">
                                            <span class="text-xs text-slate-400 bg-slate-100 px-2 py-0.5 rounded">{{ service.category || 'General' }}</span>

                                            <span v-if="recentTests.includes(service.id)"
                                                  class="text-[10px] font-bold text-amber-700 bg-amber-100 px-2 py-0.5 rounded flex items-center gap-1 border border-amber-200">
                                                <ClockIcon class="w-3 h-3"/> Ordered recently
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <div class="text-right">
                                    <span class="block font-bold text-slate-600 text-sm">{{ formatCurrency(service.price) }}</span>
                                </div>
                            </div>

                            <div v-if="filteredServices.length === 0" class="text-center py-12 text-slate-400">
                                <BeakerIcon class="w-12 h-12 mx-auto mb-3 opacity-20"/>
                                <p>No tests found matching "{{ search }}"</p>
                            </div>
                        </div>

                        <div class="p-6 border-t border-slate-100 bg-slate-50 flex justify-between items-center">
                            <div>
                                <span class="block text-xs font-bold text-slate-400 uppercase">Estimated Cost</span>
                                <span class="text-xl font-black text-slate-800">{{ formatCurrency(totalCost) }}</span>
                            </div>

                            <button @click="preSubmitCheck"
                                    :disabled="form.processing || form.service_ids.length === 0"
                                    class="px-8 py-3 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl font-bold shadow-lg shadow-indigo-500/30 flex items-center transition-all disabled:opacity-50 disabled:cursor-not-allowed transform active:scale-95">
                                <BeakerIcon class="w-5 h-5 mr-2"/>
                                <span v-if="form.processing">Processing...</span>
                                <span v-else>Submit Order</span>
                            </button>
                        </div>

                    </div>
                </div>

            </div>

            <div v-if="showDuplicateModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="showDuplicateModal = false"></div>

                <div class="bg-white rounded-3xl p-8 max-w-md w-full relative z-10 shadow-2xl animate-in fade-in zoom-in duration-200">
                    <div class="flex items-start gap-4">
                        <div class="p-3 bg-amber-100 text-amber-600 rounded-2xl">
                            <ExclamationTriangleIcon class="w-8 h-8"/>
                        </div>
                        <div>
                            <h3 class="text-xl font-black text-slate-800">Duplicate Test Warning</h3>
                            <p class="text-slate-500 text-sm mt-2 leading-relaxed">
                                One or more tests selected have already been ordered for this patient in the last 24 hours.
                            </p>
                            <p class="text-slate-800 font-bold text-sm mt-3">
                                Are you sure you want to repeat these tests?
                            </p>
                        </div>
                    </div>

                    <div class="flex gap-3 justify-end mt-8">
                        <button @click="showDuplicateModal = false" class="px-5 py-2.5 rounded-xl font-bold text-slate-600 hover:bg-slate-100 transition">
                            Cancel
                        </button>
                        <button @click="submit" class="px-5 py-2.5 bg-amber-500 hover:bg-amber-600 text-white rounded-xl font-bold shadow-lg shadow-amber-500/30 transition">
                            Yes, Repeat Tests
                        </button>
                    </div>
                </div>
            </div>

        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
    width: 6px;
}
.custom-scrollbar::-webkit-scrollbar-track {
    background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background-color: #cbd5e1;
    border-radius: 20px;
}
</style>
