<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import axios from 'axios';
import {
    MagnifyingGlassIcon, ShoppingCartIcon, CheckCircleIcon, XMarkIcon,
    UserCircleIcon, BeakerIcon, PlusIcon, TrashIcon, ArrowPathIcon,
    DocumentCheckIcon, SparklesIcon, ClipboardDocumentCheckIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    services: Array,
    departments: Array,
});

const page = usePage();
const flash = page.props.flash;

// --- DEPARTMENT COLORS ---
const deptColors = {
    'Laboratory': { bg: 'bg-blue-600', light: 'bg-blue-50 border-blue-200', text: 'text-blue-700', badge: 'bg-blue-100 text-blue-700', dot: 'bg-blue-500' },
    'Radiology': { bg: 'bg-purple-600', light: 'bg-purple-50 border-purple-200', text: 'text-purple-700', badge: 'bg-purple-100 text-purple-700', dot: 'bg-purple-500' },
    'General': { bg: 'bg-teal-600', light: 'bg-teal-50 border-teal-200', text: 'text-teal-700', badge: 'bg-teal-100 text-teal-700', dot: 'bg-teal-500' },
    'Cardiology': { bg: 'bg-rose-600', light: 'bg-rose-50 border-rose-200', text: 'text-rose-700', badge: 'bg-rose-100 text-rose-700', dot: 'bg-rose-500' },
    'Emergency': { bg: 'bg-red-600', light: 'bg-red-50 border-red-200', text: 'text-red-700', badge: 'bg-red-100 text-red-700', dot: 'bg-red-500' },
    'default': { bg: 'bg-slate-600', light: 'bg-slate-50 border-slate-200', text: 'text-slate-700', badge: 'bg-slate-100 text-slate-700', dot: 'bg-slate-400' },
};

const getDeptColor = (dept) => deptColors[dept] || deptColors['default'];

// --- PATIENT SEARCH ---
const patientQuery = ref('');
const patientResults = ref([]);
const selectedPatient = ref(null);
const isSearching = ref(false);
let searchDebounce = null;

watch(patientQuery, (val) => {
    clearTimeout(searchDebounce);
    if (val.length < 2) { patientResults.value = []; return; }
    searchDebounce = setTimeout(async () => {
        isSearching.value = true;
        try {
            const { data } = await axios.get(route('service-request.search'), { params: { q: val } });
            patientResults.value = data;
        } catch(e) { console.error(e); }
        finally { isSearching.value = false; }
    }, 350);
});

const selectPatient = (p) => {
    selectedPatient.value = p;
    patientResults.value = [];
    patientQuery.value = '';
};

const clearPatient = () => {
    selectedPatient.value = null;
    patientQuery.value = '';
};

const patientAge = (dob) => {
    if (!dob) return '—';
    return Math.floor((new Date() - new Date(dob)) / (1000 * 60 * 60 * 24 * 365.25));
};

// --- SERVICE CATALOG ---
const selectedDept = ref('All');
const serviceSearch = ref('');

const filteredServices = computed(() => {
    let list = props.services;
    if (selectedDept.value !== 'All') {
        list = list.filter(s => s.department === selectedDept.value);
    }
    if (serviceSearch.value.trim()) {
        const q = serviceSearch.value.toLowerCase();
        list = list.filter(s =>
            s.name.toLowerCase().includes(q) ||
            (s.code || '').toLowerCase().includes(q) ||
            (s.description || '').toLowerCase().includes(q)
        );
    }
    return list;
});

// --- CART ---
const cart = ref([]);

const addToCart = (service) => {
    if (cart.value.find(c => c.id === service.id)) return;
    cart.value.push({ ...service });
};

const removeFromCart = (id) => {
    cart.value = cart.value.filter(c => c.id !== id);
};

const isInCart = (id) => cart.value.some(c => c.id === id);

const cartTotal = computed(() => cart.value.reduce((sum, s) => sum + parseFloat(s.price || 0), 0).toFixed(2));

// --- ORDER CONFIRMATION MODAL ---
const showConfirmModal = ref(false);
const notes = ref('');

const openConfirm = () => {
    if (!selectedPatient.value || cart.value.length === 0) return;
    showConfirmModal.value = true;
};

// --- FORM SUBMISSION ---
const form = useForm({ patient_id: '', items: [], notes: '' });

const submitOrder = () => {
    form.patient_id = selectedPatient.value.id;
    form.items = cart.value.map(s => ({ service_id: s.id }));
    form.notes = notes.value;

    form.post(route('service-request.store'), {
        onSuccess: () => {
            showConfirmModal.value = false;
            cart.value = [];
            notes.value = '';
            selectedPatient.value = null;
        }
    });
};
</script>

<template>
    <Head :title="$t('Reception Service Request')" />

    <AuthenticatedLayout>

        <!-- Premium Page Header -->
        <div class="bg-gradient-to-br from-slate-900 via-slate-800 to-indigo-900 text-white px-6 lg:px-10 pt-12 pb-24 relative overflow-hidden">
            <div class="absolute inset-0 pointer-events-none">
                <div class="absolute w-96 h-96 bg-indigo-600/20 rounded-full -top-24 -right-24 blur-3xl"></div>
                <div class="absolute w-64 h-64 bg-blue-500/10 rounded-full bottom-0 left-1/4 blur-2xl"></div>
            </div>

            <div class="max-w-7xl mx-auto relative z-10">
                <div class="flex items-center gap-4 mb-3">
                    <div class="p-3 bg-white/10 rounded-2xl backdrop-blur-md border border-white/10">
                        <ClipboardDocumentCheckIcon class="w-7 h-7 text-white" />
                    </div>
                    <div>
                        <h1 class="text-3xl font-black tracking-tight">{{ $t('Reception Service Request') }}</h1>
                        <p class="text-slate-400 text-sm mt-1">{{ $t('Order clinical services directly for walk-in and scheduled patients.') }}</p>
                    </div>
                </div>

                <!-- Flash Banner -->
                <div v-if="$page.props.flash?.success" class="mt-6 bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 px-5 py-3 rounded-xl text-sm font-bold flex items-center gap-3">
                    <CheckCircleIcon class="w-5 h-5 flex-shrink-0" />
                    {{ $page.props.flash.success }}
                </div>
                <div v-if="$page.props.flash?.error" class="mt-6 bg-red-500/20 border border-red-400/30 text-red-300 px-5 py-3 rounded-xl text-sm font-bold flex items-center gap-3">
                    <XMarkIcon class="w-5 h-5 flex-shrink-0" />
                    {{ $page.props.flash.error }}
                </div>
            </div>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-16 pb-20 relative z-10">
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">

                <!-- === LEFT: PATIENT + SERVICES === -->
                <div class="xl:col-span-2 space-y-6">

                    <!-- STEP 1: Patient Search -->
                    <div class="bg-white rounded-3xl shadow-xl border border-slate-100 p-6">
                        <h2 class="text-sm font-black text-slate-400 uppercase tracking-widest mb-4 flex items-center gap-2">
                            <span class="w-6 h-6 bg-slate-900 text-white rounded-full flex items-center justify-center text-xs font-black">1</span>
                            {{ $t('Step 1: Select Patient') }}
                        </h2>

                        <!-- Patient Selected State -->
                        <div v-if="selectedPatient" class="flex items-center justify-between gap-4 bg-indigo-50 border border-indigo-200 rounded-2xl p-4">
                            <div class="flex items-center gap-4">
                                <div class="relative flex-shrink-0">
                                    <img v-if="selectedPatient.photo_url" :src="selectedPatient.photo_url" class="w-14 h-14 rounded-2xl object-cover border-2 border-indigo-200 shadow" />
                                    <div v-else class="w-14 h-14 rounded-2xl bg-indigo-600 flex items-center justify-center shadow">
                                        <span class="text-xl font-black text-white uppercase">{{ selectedPatient.first_name[0] }}{{ selectedPatient.last_name[0] }}</span>
                                    </div>
                                    <div class="absolute -bottom-1 -right-1 w-4 h-4 bg-emerald-500 border-2 border-white rounded-full"></div>
                                </div>
                                <div>
                                    <div class="font-black text-slate-900 text-lg">{{ selectedPatient.first_name }} {{ selectedPatient.last_name }}</div>
                                    <div class="flex items-center gap-3 mt-1 text-xs font-bold">
                                        <span class="bg-white px-2 py-0.5 rounded-lg border border-indigo-200 text-indigo-700 font-mono">{{ selectedPatient.uhid }}</span>
                                        <span class="text-slate-500">{{ patientAge(selectedPatient.date_of_birth) }} {{ $t('years') }}</span>
                                        <span class="text-slate-500">{{ selectedPatient.gender }}</span>
                                    </div>
                                </div>
                            </div>
                            <button @click="clearPatient" class="p-2.5 bg-white border border-slate-200 text-slate-400 hover:text-red-500 hover:border-red-200 rounded-xl transition" :title="$t('Change Patient')">
                                <XMarkIcon class="w-5 h-5" />
                            </button>
                        </div>

                        <!-- Patient Search Input -->
                        <div v-else class="relative">
                            <MagnifyingGlassIcon class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-slate-400 pointer-events-none" />
                            <input v-model="patientQuery" type="text"
                                   :placeholder="$t('Search Patient by Name or UHID...')"
                                   class="w-full pl-12 pr-5 py-4 rounded-2xl border-2 border-slate-200 focus:border-indigo-500 focus:ring-0 text-sm font-bold text-slate-800 placeholder:text-slate-400 transition" />
                            <ArrowPathIcon v-if="isSearching" class="absolute right-4 top-1/2 -translate-y-1/2 w-5 h-5 text-indigo-400 animate-spin" />

                            <!-- Dropdown Results -->
                            <div v-if="patientResults.length > 0" class="absolute top-full left-0 right-0 mt-2 bg-white rounded-2xl shadow-2xl border border-slate-100 z-50 overflow-hidden">
                                <button v-for="p in patientResults" :key="p.id" @click="selectPatient(p)"
                                        class="w-full flex items-center gap-4 px-5 py-3.5 hover:bg-indigo-50 transition text-left border-b border-slate-50 last:border-0">
                                    <div class="w-10 h-10 rounded-xl flex-shrink-0" :class="p.photo_url ? '' : 'bg-slate-800 flex items-center justify-center'">
                                        <img v-if="p.photo_url" :src="p.photo_url" class="w-full h-full rounded-xl object-cover" />
                                        <span v-else class="text-xs font-black text-white uppercase">{{ p.first_name[0] }}{{ p.last_name[0] }}</span>
                                    </div>
                                    <div>
                                        <div class="font-bold text-slate-800 text-sm">{{ p.first_name }} {{ p.last_name }}</div>
                                        <div class="text-xs text-slate-400 font-mono">{{ p.uhid }} · {{ patientAge(p.date_of_birth) }}y · {{ p.gender }}</div>
                                    </div>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- STEP 2: Service Catalog -->
                    <div class="bg-white rounded-3xl shadow-xl border border-slate-100 overflow-hidden">
                        <div class="p-6 pb-0">
                            <h2 class="text-sm font-black text-slate-400 uppercase tracking-widest mb-4 flex items-center gap-2">
                                <span class="w-6 h-6 bg-slate-900 text-white rounded-full flex items-center justify-center text-xs font-black">2</span>
                                {{ $t('Step 2: Browse Services') }}
                            </h2>

                            <!-- Department Tabs -->
                            <div class="flex gap-2 overflow-x-auto pb-3 no-scrollbar">
                                <button @click="selectedDept = 'All'"
                                    class="px-4 py-2 rounded-full text-xs font-black uppercase tracking-widest transition whitespace-nowrap flex-shrink-0"
                                    :class="selectedDept === 'All' ? 'bg-slate-900 text-white shadow-lg' : 'bg-slate-100 text-slate-500 hover:bg-slate-200'">
                                    {{ $t('All Departments') }}
                                </button>
                                <button v-for="dept in departments" :key="dept" @click="selectedDept = dept"
                                    class="px-4 py-2 rounded-full text-xs font-black uppercase tracking-widest transition whitespace-nowrap flex-shrink-0 flex items-center gap-1.5"
                                    :class="selectedDept === dept ? `${getDeptColor(dept).bg} text-white shadow-lg` : `${getDeptColor(dept).light} ${getDeptColor(dept).text} border`">
                                    <span class="w-2 h-2 rounded-full" :class="getDeptColor(dept).dot"></span>
                                    {{ $t(dept) }}
                                </button>
                            </div>

                            <!-- Service Search -->
                            <div class="relative mt-2 mb-4">
                                <MagnifyingGlassIcon class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none" />
                                <input v-model="serviceSearch" type="text"
                                       :placeholder="$t('Search services...')"
                                       class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 focus:border-indigo-400 focus:ring-0 text-sm font-medium text-slate-700 placeholder:text-slate-300 transition" />
                            </div>
                        </div>

                        <!-- Service Cards Grid -->
                        <div class="px-6 pb-6 max-h-[460px] overflow-y-auto">
                            <div v-if="filteredServices.length === 0" class="py-14 text-center">
                                <BeakerIcon class="w-10 h-10 text-slate-200 mx-auto mb-3" />
                                <p class="text-slate-400 font-bold text-sm">{{ $t('No services found.') }}</p>
                            </div>
                            <div v-else class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div v-for="service in filteredServices" :key="service.id"
                                     class="group relative border-2 rounded-2xl p-4 transition-all duration-300 hover:-translate-y-0.5 hover:shadow-md cursor-pointer"
                                     :class="isInCart(service.id)
                                        ? `${getDeptColor(service.department).light} border-2 border-current ${getDeptColor(service.department).text}`
                                        : 'bg-white border-slate-100 hover:border-slate-200'"
                                     @click="addToCart(service)">

                                    <div class="flex justify-between items-start">
                                        <div class="flex-1 min-w-0 pr-3">
                                            <div class="font-black text-slate-900 text-sm leading-tight">{{ service.name }}</div>
                                            <div class="text-[10px] font-mono text-slate-400 mt-0.5">{{ service.code }}</div>
                                        </div>
                                        <div class="flex-shrink-0 text-right">
                                            <div class="font-black text-slate-900 text-sm">${{ parseFloat(service.price).toFixed(2) }}</div>
                                            <span class="text-[9px] font-black uppercase tracking-widest px-1.5 py-0.5 rounded-full" :class="getDeptColor(service.department).badge">
                                                {{ service.department }}
                                            </span>
                                        </div>
                                    </div>

                                    <div class="mt-3 flex items-center justify-end">
                                        <div v-if="isInCart(service.id)" class="flex items-center gap-1.5 text-xs font-black" :class="getDeptColor(service.department).text">
                                            <CheckCircleIcon class="w-4 h-4" /> {{ $t('Added') }}
                                        </div>
                                        <div v-else class="text-xs font-black text-slate-400 group-hover:text-indigo-600 flex items-center gap-1 transition">
                                            <PlusIcon class="w-4 h-4" /> {{ $t('Add to Cart') }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- === RIGHT: ORDER CART === -->
                <div class="xl:col-span-1">
                    <div class="bg-white rounded-3xl shadow-xl border border-slate-100 overflow-hidden sticky top-6">
                        <div class="bg-slate-900 px-6 py-5 flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <ShoppingCartIcon class="w-6 h-6 text-white" />
                                <h3 class="text-white font-black text-lg">{{ $t('Order Cart') }}</h3>
                            </div>
                            <span class="bg-indigo-600 text-white font-black text-xs px-2.5 py-1 rounded-full">
                                {{ cart.length }} {{ cart.length === 1 ? $t('item') : $t('items') }}
                            </span>
                        </div>

                        <!-- Empty Cart -->
                        <div v-if="cart.length === 0" class="px-6 py-14 text-center">
                            <div class="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                <ShoppingCartIcon class="w-8 h-8 text-slate-300" />
                            </div>
                            <p class="text-slate-400 font-bold text-sm">{{ $t('Your cart is empty.') }}</p>
                            <p class="text-slate-300 text-xs mt-1">{{ $t('Select a patient and add services to begin.') }}</p>
                        </div>

                        <!-- Cart Items -->
                        <div v-else class="divide-y divide-slate-50">
                            <div v-for="item in cart" :key="item.id" class="px-5 py-4 flex items-center justify-between gap-3">
                                <div class="flex-1 min-w-0">
                                    <div class="font-bold text-slate-800 text-sm leading-tight truncate">{{ item.name }}</div>
                                    <div class="flex items-center gap-2 mt-1">
                                        <span class="text-[9px] font-black uppercase tracking-widest px-1.5 py-0.5 rounded-full" :class="getDeptColor(item.department).badge">{{ item.department }}</span>
                                        <span class="text-xs font-mono text-slate-400">{{ item.code }}</span>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 flex-shrink-0">
                                    <div class="text-sm font-black text-slate-900">${{ parseFloat(item.price).toFixed(2) }}</div>
                                    <button @click="removeFromCart(item.id)" class="p-1.5 bg-red-50 hover:bg-red-100 text-red-400 hover:text-red-600 rounded-lg transition">
                                        <TrashIcon class="w-4 h-4" />
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Cart Footer: Notes + Total + Submit -->
                        <div class="border-t border-slate-100 p-5 space-y-4">

                            <textarea v-model="notes" rows="2"
                                      :placeholder="$t('Add any special instructions...')"
                                      class="w-full text-sm rounded-xl border border-slate-200 focus:border-indigo-400 focus:ring-0 placeholder:text-slate-300 resize-none font-medium p-3"></textarea>

                            <div class="flex justify-between items-center font-black">
                                <span class="text-slate-500 text-sm uppercase tracking-wider">{{ $t('Total Amount') }}</span>
                                <span class="text-2xl text-slate-900">${{ cartTotal }}</span>
                            </div>

                            <button @click="openConfirm"
                                    :disabled="!selectedPatient || cart.length === 0"
                                    class="w-full py-3.5 bg-indigo-600 hover:bg-indigo-700 text-white font-black rounded-2xl uppercase tracking-widest text-sm flex items-center justify-center gap-2 shadow-xl shadow-indigo-200 transition active:scale-95 disabled:opacity-40 disabled:cursor-not-allowed disabled:shadow-none">
                                <DocumentCheckIcon class="w-5 h-5" />
                                {{ $t('Submit Order') }}
                            </button>

                            <p v-if="!selectedPatient" class="text-center text-[10px] text-slate-400 font-bold">
                                ← {{ $t('No patient selected') }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Confirmation Modal -->
        <Teleport to="body">
            <div v-if="showConfirmModal" class="fixed inset-0 bg-slate-900/70 backdrop-blur-sm z-50 flex items-center justify-center p-4">
                <div class="bg-white rounded-3xl w-full max-w-lg shadow-2xl overflow-hidden animate-in zoom-in-95">

                    <div class="bg-gradient-to-br from-slate-900 to-indigo-900 px-6 py-5 flex items-center gap-4">
                        <div class="p-2.5 bg-white/10 rounded-2xl">
                            <SparklesIcon class="w-6 h-6 text-white" />
                        </div>
                        <div>
                            <h3 class="text-white font-black text-xl">{{ $t('Confirm Order') }}</h3>
                            <p class="text-slate-400 text-xs mt-0.5">{{ $t('All services will be billed to the patient automatically.') }}</p>
                        </div>
                        <button @click="showConfirmModal = false" class="ml-auto p-2 bg-white/10 hover:bg-white/20 rounded-xl text-white transition">
                            <XMarkIcon class="w-5 h-5" />
                        </button>
                    </div>

                    <div class="p-6 space-y-5">
                        <!-- Patient Summary -->
                        <div class="flex items-center gap-4 p-4 bg-slate-50 rounded-2xl border border-slate-100">
                            <div class="w-12 h-12 rounded-xl flex-shrink-0" :class="selectedPatient?.photo_url ? '' : 'bg-indigo-600 flex items-center justify-center'">
                                <img v-if="selectedPatient?.photo_url" :src="selectedPatient.photo_url" class="w-full h-full rounded-xl object-cover" />
                                <span v-else class="text-sm font-black text-white uppercase">{{ selectedPatient?.first_name[0] }}{{ selectedPatient?.last_name[0] }}</span>
                            </div>
                            <div>
                                <div class="font-black text-slate-900">{{ selectedPatient?.first_name }} {{ selectedPatient?.last_name }}</div>
                                <div class="text-xs text-slate-400 font-mono">{{ selectedPatient?.uhid }}</div>
                            </div>
                        </div>

                        <!-- Services List -->
                        <div>
                            <div class="text-xs font-black text-slate-500 uppercase tracking-widest mb-2">{{ $t('Services Requested') }} ({{ cart.length }})</div>
                            <div class="max-h-44 overflow-y-auto space-y-2">
                                <div v-for="item in cart" :key="item.id" class="flex items-center justify-between text-sm py-2 px-3 rounded-xl" :class="getDeptColor(item.department).light">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full" :class="getDeptColor(item.department).dot"></span>
                                        <span class="font-bold" :class="getDeptColor(item.department).text">{{ item.name }}</span>
                                    </div>
                                    <span class="font-black text-slate-900">${{ parseFloat(item.price).toFixed(2) }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Total -->
                        <div class="flex justify-between items-center px-3 py-3 bg-indigo-50 rounded-2xl border border-indigo-100">
                            <span class="text-sm font-black text-indigo-700 uppercase tracking-wider">{{ $t('Total Amount') }}</span>
                            <span class="text-2xl font-black text-indigo-900">${{ cartTotal }}</span>
                        </div>
                    </div>

                    <div class="border-t border-slate-100 px-6 py-4 flex gap-3 justify-end">
                        <button @click="showConfirmModal = false" class="px-5 py-2.5 text-sm font-bold text-slate-600 hover:bg-slate-50 rounded-xl transition">
                            {{ $t('Cancel') }}
                        </button>
                        <button @click="submitOrder" :disabled="form.processing"
                                class="px-7 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-black rounded-xl shadow-lg flex items-center gap-2 transition active:scale-95 disabled:opacity-50">
                            <ArrowPathIcon v-if="form.processing" class="w-4 h-4 animate-spin" />
                            <CheckCircleIcon v-else class="w-4 h-4" />
                            {{ $t('Confirm & Submit') }}
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>

    </AuthenticatedLayout>
</template>

<style scoped>
.animate-in { animation: zoom-in 0.2s cubic-bezier(0.16, 1, 0.3, 1); }
@keyframes zoom-in { from { opacity: 0; transform: scale(0.95); } to { opacity: 1; transform: scale(1); } }
.no-scrollbar::-webkit-scrollbar { display: none; }
</style>
