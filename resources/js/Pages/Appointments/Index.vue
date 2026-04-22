<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SearchPatient from '@/Components/SearchPatient.vue';
import Modal from '@/Components/Modal.vue';
import AppointmentDetailModal from '@/Components/AppointmentDetailModal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm, router, usePage } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import { debounce } from 'lodash';
import {
    PlusIcon,
    CalendarIcon,
    ClockIcon,
    ChevronLeftIcon,
    ChevronRightIcon,
    MagnifyingGlassIcon,
    UserIcon,
    BuildingOfficeIcon
} from '@heroicons/vue/24/outline';

// FIX: Import XMarkIcon from solid to match usage in Modals
import { XMarkIcon } from '@heroicons/vue/24/solid';

const props = defineProps({
    appointments: { type: Array, default: () => [] },
    searchResults: { type: Array, default: () => [] },
    clinicians: { type: Array, default: () => [] },
    clinics: { type: Array, default: () => [] }, // Available clinics
    currentDate: {
        type: Object,
        default: () => {
            const now = new Date();
            return { year: now.getFullYear(), month: now.getMonth() + 1, monthName: now.toLocaleString('default', { month: 'long' }) };
        },
    },
    filters: { type: Object, default: () => ({ search: '', clinic_id: '' }) },
});

// --- State ---
const showBookModal = ref(false);
const showDayModal = ref(false);
const showDetailModal = ref(false);
const isEditing = ref(false);
const selectedPatient = ref(null);
const selectedDay = ref(null);
const selectedAppointment = ref(null);

const search = ref(props.filters.search || '');
const selectedClinicId = ref(props.filters.clinic_id || ''); // Filter state

const isSearching = computed(() => search.value && search.value.length > 0);

const page = usePage();
const user = computed(() => page.props.auth.user);
const isDoctor = computed(() => ['doctor', 'clinician'].includes(user.value.role?.toLowerCase()));

const pageTitle = computed(() => isDoctor.value ? 'Appointment Requests' : 'Appointment Scheduling');
const bookButtonText = computed(() => isDoctor.value ? 'Request Appointment' : 'Book Appointment');
const confirmButtonText = computed(() => isDoctor.value ? 'Send Request' : 'Confirm Booking');

const bookingForm = useForm({
    patient_id: '',
    clinician_id: '',
    clinic_id: '', // New field
    appointment_time: '',
    duration_minutes: 15,
    reason_for_visit: '',
});

// --- Watchers for Filtering ---
const updateFilters = debounce(() => {
    router.get(
        route('appointments.index'),
        {
            search: search.value,
            month: props.currentDate.month,
            year: props.currentDate.year,
            clinic_id: selectedClinicId.value
        },
        { preserveState: true, replace: true, preserveScroll: true }
    );
}, 400);

watch(search, updateFilters);
watch(selectedClinicId, updateFilters);

// --- Calendar Logic ---
const daysOfWeek = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
const today = new Date();

const jumpMonth = ref(props.currentDate.month);
const jumpYear = ref(props.currentDate.year);

const appointmentsByDay = computed(() => {
    const acc = {};
    props.appointments.forEach((apt) => {
        if (!apt || !apt.appointment_time) return;
        const d = new Date(apt.appointment_time);
        if (isNaN(d.getTime())) return;
        const day = d.getDate();
        if (!acc[day]) acc[day] = [];
        acc[day].push(apt);
    });
    return acc;
});

const firstDayOfMonth = computed(() => new Date(props.currentDate.year, props.currentDate.month - 1, 1).getDay());
const daysInMonth = computed(() => new Date(props.currentDate.year, props.currentDate.month, 0).getDate());

const changeMonth = (offset) => {
    let newMonth = props.currentDate.month + offset;
    let newYear = props.currentDate.year;
    if (newMonth > 12) { newMonth = 1; newYear++; }
    else if (newMonth < 1) { newMonth = 12; newYear--; }
    goToDate(newMonth, newYear);
};

const goToDate = (month, year) => {
    router.get(
        route('appointments.index'),
        { month: month, year: year, search: search.value, clinic_id: selectedClinicId.value },
        { preserveState: true, preserveScroll: true }
    );
};

// --- Detail Modal Logic ---
const openAppointmentDetail = (apt) => {
    selectedAppointment.value = apt;
    showDetailModal.value = true;
    showDayModal.value = false;
};

const closeDetailModal = () => {
    showDetailModal.value = false;
    selectedAppointment.value = null;
};

// --- Day Modal Logic ---
const selectedDayAppointments = computed(() => {
    if (!selectedDay.value) return [];
    const apps = appointmentsByDay.value[selectedDay.value] || [];
    return apps.sort((a, b) => new Date(a.appointment_time) - new Date(b.appointment_time));
});

const openDayModal = (day) => {
    selectedDay.value = day;
    showDayModal.value = true;
};

const closeDayModal = () => {
    showDayModal.value = false;
    selectedDay.value = null;
};

// --- Booking Logic ---
const openBookModal = (day = null) => {
    isEditing.value = false;
    bookingForm.reset();
    selectedPatient.value = null;

    // Auto-select clinic if only one available or filter is active
    if (selectedClinicId.value) {
        bookingForm.clinic_id = selectedClinicId.value;
    } else if (props.clinics.length === 1) {
        bookingForm.clinic_id = props.clinics[0].id;
    }

    // Determine default time
    const now = new Date();
    let targetDate = new Date();

    if (day) {
        targetDate = new Date(props.currentDate.year, props.currentDate.month - 1, day);
        if (day === now.getDate() && props.currentDate.month === now.getMonth() + 1) {
             targetDate.setHours(now.getHours(), now.getMinutes());
        } else {
             targetDate.setHours(9, 0, 0, 0);
        }
    } else {
        targetDate.setMinutes(now.getMinutes() - now.getTimezoneOffset());
    }

    const year = targetDate.getFullYear();
    const month = String(targetDate.getMonth() + 1).padStart(2, '0');
    const d = String(targetDate.getDate()).padStart(2, '0');
    const hours = String(targetDate.getHours()).padStart(2, '0');
    const minutes = String(targetDate.getMinutes()).padStart(2, '0');

    bookingForm.appointment_time = `${year}-${month}-${d}T${hours}:${minutes}`;

    showBookModal.value = true;
    if (showDayModal.value) showDayModal.value = false;
};

const closeBookModal = () => {
    showBookModal.value = false;
    bookingForm.reset();
    bookingForm.clearErrors();
};

const onPatientSelected = (patient) => {
    selectedPatient.value = patient;
    bookingForm.patient_id = patient.id;
};

const openEditModal = () => {
    const apt = selectedAppointment.value;
    if (!apt) return;
    
    isEditing.value = true;
    
    const targetDate = new Date(apt.appointment_time);
    const year = targetDate.getFullYear();
    const month = String(targetDate.getMonth() + 1).padStart(2, '0');
    const d = String(targetDate.getDate()).padStart(2, '0');
    const hours = String(targetDate.getHours()).padStart(2, '0');
    const minutes = String(targetDate.getMinutes()).padStart(2, '0');

    bookingForm.patient_id = apt.patient_id;
    bookingForm.clinician_id = apt.clinician_id || '';
    bookingForm.clinic_id = apt.clinic_id || '';
    bookingForm.appointment_time = `${year}-${month}-${d}T${hours}:${minutes}`;
    bookingForm.duration_minutes = apt.duration_minutes || 15;
    bookingForm.reason_for_visit = apt.reason_for_visit || '';
    
    selectedPatient.value = apt.patient;

    showDetailModal.value = false;
    showBookModal.value = true;
};

const submitBooking = () => {
    if (isEditing.value) {
        bookingForm.put(route('appointments.update', selectedAppointment.value.id), {
            onSuccess: () => closeBookModal(),
        });
    } else {
        bookingForm.post(route('appointments.store'), {
            onSuccess: () => closeBookModal(),
        });
    }
};

// --- Helpers ---
const formatTime = (dateString) => new Date(dateString).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
const formatDateFull = (dateString) => new Date(dateString).toLocaleDateString([], { weekday: 'short', year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });

const getStatusColor = (status) => {
    const colors = {
        'Scheduled': 'bg-blue-100 text-blue-800 border-blue-200',
        'Requested': 'bg-purple-100 text-purple-800 border-purple-200',
        'Completed': 'bg-green-100 text-green-800 border-green-200',
        'Cancelled': 'bg-red-100 text-red-800 border-red-200',
        'No Show': 'bg-gray-100 text-gray-800 border-gray-200',
        'In Progress': 'bg-yellow-100 text-yellow-800 border-yellow-200',
    };
    return colors[status] || 'bg-gray-100 text-gray-800 border-gray-200';
};

const isToday = (day) => {
    return day === today.getDate() &&
           props.currentDate.month === (today.getMonth() + 1) &&
           props.currentDate.year === today.getFullYear();
};

const getDotColor = (status) => {
    const colors = {
        'Scheduled': 'bg-blue-500',
        'Requested': 'bg-purple-500',
        'Completed': 'bg-green-500',
        'Cancelled': 'bg-red-500',
        'No Show': 'bg-gray-500',
        'In Progress': 'bg-yellow-500',
    };
    return colors[status] || 'bg-gray-500';
};
</script>

<template>
    <Head :title="pageTitle" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ pageTitle }}</h2>
                <a :href="route('queue.display', 'clinic')" target="_blank" class="flex items-center gap-2 px-3 py-2 text-sm font-bold text-blue-700 bg-blue-50 border border-blue-200 rounded-lg hover:bg-blue-100 transition shadow-sm">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4"><path stroke-linecap="round" stroke-linejoin="round" d="M6 20.25h12m-7.5-3v3m3-3v3m-10.125-3h17.25c.621 0 1.125-.504 1.125-1.125V4.125c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v12c0 .621.504 1.125 1.125 1.125Z" /></svg>
                    📺 Queue Display
                </a>
            </div>
        </template>

        <div class="py-6">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

                <!-- Filter Bar -->
                <div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4 bg-white p-4 rounded-xl shadow-sm border border-gray-200">
                    <div class="flex gap-4 w-full md:w-2/3">
                        <div class="relative flex-1">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <MagnifyingGlassIcon class="h-5 w-5 text-gray-400" />
                            </div>
                            <input
                                id="appointment-search"
                                name="appointment-search"
                                v-model="search"
                                type="text"
                                class="block w-full pl-10 border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 text-sm"
                                placeholder="Search Patient / UHID..."
                            />
                        </div>

                        <!-- Clinic Dropdown Filter -->
                        <div v-if="clinics.length > 1" class="relative w-48">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <BuildingOfficeIcon class="h-5 w-5 text-gray-400" />
                            </div>
                            <select id="clinic-filter" name="clinic-filter" v-model="selectedClinicId" class="block w-full pl-10 border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 text-sm">
                                <option value="">All Clinics</option>
                                <option v-for="clinic in clinics" :key="clinic.id" :value="clinic.id">{{ clinic.name }}</option>
                            </select>
                        </div>
                    </div>

                    <PrimaryButton @click="openBookModal()" class="shadow-lg hover:shadow-xl transition-all transform hover:-translate-y-0.5 whitespace-nowrap">
                        <PlusIcon class="h-5 w-5 mr-2" />
                        {{ bookButtonText }}
                    </PrimaryButton>
                </div>

                <div v-if="isSearching" class="bg-white shadow-lg rounded-xl border border-gray-200 overflow-hidden">
                    <div class="px-6 py-4 bg-gray-50 border-b border-gray-200 flex justify-between items-center">
                        <h3 class="text-lg font-bold text-gray-800">Search Results</h3>
                        <button @click="search = ''" class="text-sm text-blue-600 hover:text-blue-800 font-medium hover:underline">Close Search</button>
                    </div>

                    <div v-if="searchResults.length === 0" class="p-10 text-center text-gray-500 flex flex-col items-center">
                        <MagnifyingGlassIcon class="w-12 h-12 mb-3 text-gray-300"/>
                        No appointments found matching "{{ search }}".
                    </div>

                    <ul v-else class="divide-y divide-gray-100">
                        <li v-for="apt in searchResults" :key="apt.id" class="hover:bg-gray-50 transition-colors cursor-pointer" @click="openAppointmentDetail(apt)">
                            <div class="px-6 py-4 flex items-center justify-between">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-10 w-10 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 font-bold">
                                        {{ apt.patient.first_name.charAt(0) }}
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-bold text-gray-900">
                                            {{ apt.patient.first_name }} {{ apt.patient.last_name }}
                                            <span class="text-gray-400 font-normal text-xs ml-1">({{ apt.patient.uhid }})</span>
                                        </div>
                                        <div class="flex items-center text-xs text-gray-500 mt-0.5">
                                            <CalendarIcon class="flex-shrink-0 mr-1 h-3.5 w-3.5 text-gray-400" />
                                            {{ formatDateFull(apt.appointment_time) }}
                                            <span v-if="apt.clinic" class="ml-2 px-1.5 py-0.5 bg-gray-100 rounded text-gray-600 border border-gray-200">{{ apt.clinic.name }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex items-center">
                                    <span class="px-3 py-1 text-xs font-semibold rounded-full border" :class="getStatusColor(apt.status)">
                                        {{ apt.status }}
                                    </span>
                                    <ChevronRightIcon class="h-5 w-5 text-gray-400 ml-3" />
                                </div>
                            </div>
                        </li>
                    </ul>
                </div>

                <div v-else>
                    <div class="flex flex-col sm:flex-row justify-between items-center mb-4 bg-white p-3 rounded-lg shadow-sm border border-gray-200">
                        <div class="flex items-center space-x-4">
                            <button @click="changeMonth(-1)" class="p-2 rounded-full hover:bg-gray-100 text-gray-600 transition"><ChevronLeftIcon class="w-5 h-5" /></button>
                            <h3 class="text-xl font-bold text-gray-800 w-48 text-center select-none">
                                {{ props.currentDate.monthName }} {{ props.currentDate.year }}
                            </h3>
                            <button @click="changeMonth(1)" class="p-2 rounded-full hover:bg-gray-100 text-gray-600 transition"><ChevronRightIcon class="w-5 h-5" /></button>
                        </div>
                        <div class="flex items-center space-x-2 mt-2 sm:mt-0">
                            <button @click="goToDate(new Date().getMonth() + 1, new Date().getFullYear())" class="px-3 py-1 text-blue-600 hover:bg-blue-50 rounded-md text-sm font-medium transition">Today</button>
                            <select id="jump-month" name="jump-month" v-model="jumpMonth" @change="goToDate(jumpMonth, jumpYear)" class="text-sm border-gray-300 rounded-md py-1 focus:ring-blue-500 focus:border-blue-500">
                                <option v-for="m in 12" :key="m" :value="m">{{ new Date(0, m-1).toLocaleString('default', { month: 'short' }) }}</option>
                            </select>
                            <input id="jump-year" name="jump-year" v-model="jumpYear" @change="goToDate(jumpMonth, jumpYear)" type="number" class="text-sm border-gray-300 rounded-md py-1 w-20 focus:ring-blue-500 focus:border-blue-500" placeholder="Year" />
                        </div>
                    </div>

                    <div class="bg-white shadow-lg rounded-xl overflow-hidden border border-gray-200">
                        <div class="grid grid-cols-7 bg-gray-50 border-b border-gray-200">
                            <div v-for="day in daysOfWeek" :key="day" class="py-2 md:py-3 text-center text-[10px] md:text-xs font-bold text-gray-500 uppercase tracking-widest truncate">
                                <span class="max-md:hidden">{{ day }}</span>
                                <span class="md:hidden">{{ day.charAt(0) }}</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-7 auto-rows-fr bg-gray-200 gap-px">
                            <div v-for="i in firstDayOfMonth" :key="'blank-' + i" class="bg-white max-md:min-h-[60px] max-md:aspect-square md:min-h-[120px] bg-gray-50/30"></div>

                            <div v-for="day in daysInMonth" :key="day"
                                 @click="openDayModal(day)"
                                 class="bg-white max-md:min-h-[60px] max-md:aspect-square md:min-h-[120px] p-1 md:p-2 transition hover:bg-blue-50/50 cursor-pointer group relative flex flex-col items-center md:items-stretch justify-start"
                                 :class="{ 'bg-blue-50 ring-2 ring-inset ring-blue-400 z-10': isToday(day) }">

                                <div class="flex max-md:flex-col justify-between items-center md:items-start w-full mb-1">
                                    <span class="text-sm font-medium rounded-full w-6 h-6 md:w-7 md:h-7 flex items-center justify-center"
                                          :class="isToday(day) ? 'bg-blue-600 text-white shadow-md' : 'text-gray-700'">
                                        {{ day }}
                                    </span>
                                    <span v-if="appointmentsByDay[day]" class="max-md:hidden inline-block text-[10px] font-bold bg-blue-100 text-blue-700 px-1.5 py-0.5 rounded-full border">
                                        {{ appointmentsByDay[day].length }}
                                    </span>
                                </div>

                                <div class="max-md:hidden flex-1 flex flex-col gap-1 overflow-hidden">
                                    <div v-for="apt in appointmentsByDay[day]?.slice(0, 3)" :key="apt.id"
                                         @click.stop="openAppointmentDetail(apt)"
                                         class="text-[10px] px-2 py-1 rounded border shadow-sm truncate transition hover:shadow-md hover:-translate-y-0.5"
                                         :class="getStatusColor(apt.status)">
                                        <span class="font-bold mr-1">{{ formatTime(apt.appointment_time) }}</span>
                                        {{ apt.patient?.first_name }}
                                        <span v-if="clinics.length > 1 && apt.clinic" class="ml-1 opacity-60 text-[9px] uppercase">({{ apt.clinic.code }})</span>
                                    </div>
                                    <div v-if="appointmentsByDay[day]?.length > 3" class="text-[10px] text-gray-400 text-center mt-auto">
                                        +{{ appointmentsByDay[day].length - 3 }} more
                                    </div>
                                </div>
                                
                                <div class="md:hidden flex flex-wrap gap-[2px] justify-center w-full px-[2px] max-h-[20px] overflow-hidden">
                                    <span v-for="(apt, index) in appointmentsByDay[day] || []" :key="'dot-'+index" 
                                          class="w-[6px] h-[6px] rounded-full shadow-sm"
                                          :class="getDotColor(apt.status)"></span>
                                </div>

                                <div class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity bg-white/80 backdrop-blur-[1px] z-20"
                                     v-if="!appointmentsByDay[day] || appointmentsByDay[day].length === 0">
                                    <button
                                        @click.stop="openBookModal(day)"
                                        class="text-blue-600 font-bold text-sm flex items-center bg-white px-3 py-1.5 rounded-full shadow-md hover:bg-blue-50"
                                    >
                                        <PlusIcon class="w-4 h-4 mr-1"/> Add
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <Modal :show="showDayModal" @close="closeDayModal" maxWidth="3xl">
            <div class="p-6 h-[80vh] flex flex-col">
                <div class="flex justify-between items-center mb-4 border-b pb-4 flex-shrink-0">
                    <h2 class="text-2xl font-bold text-gray-900 flex items-center">
                        <CalendarIcon class="w-6 h-6 mr-2 text-gray-400"/>
                        {{ props.currentDate.monthName }} {{ selectedDay }}, {{ props.currentDate.year }}
                        <span v-if="selectedDayAppointments.length" class="text-sm font-normal text-gray-500 ml-2">({{ selectedDayAppointments.length }})</span>
                    </h2>

                    <div class="flex items-center gap-2">
                        <button @click="openBookModal(selectedDay)" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-bold hover:bg-blue-700 flex items-center">
                            <PlusIcon class="w-4 h-4 mr-1"/> {{ isDoctor ? 'Request New' : 'Book New' }}
                        </button>
                        <button @click="closeDayModal" class="text-gray-400 hover:text-gray-600"><XMarkIcon class="w-6 h-6"/></button>
                    </div>
                </div>

                <div v-if="selectedDayAppointments.length === 0" class="text-center py-20 text-gray-400 flex flex-col items-center flex-1">
                    <CalendarIcon class="w-16 h-16 mb-4 opacity-20"/>
                    <p>No appointments scheduled for this day.</p>
                </div>

                <div v-else class="flex-1 overflow-y-auto space-y-3 pr-2">
                    <div v-for="apt in selectedDayAppointments" :key="apt.id"
                         @click="openAppointmentDetail(apt)"
                         class="flex items-center justify-between p-4 rounded-xl border border-gray-200 hover:border-blue-300 hover:shadow-md transition cursor-pointer bg-white group">

                        <div class="flex items-center">
                            <div class="w-16 text-center border-r border-gray-100 pr-4 mr-4">
                                <div class="text-lg font-bold text-gray-800">{{ formatTime(apt.appointment_time) }}</div>
                                <div class="text-[10px] text-gray-400 uppercase font-bold">{{ apt.duration_minutes }} min</div>
                            </div>
                            <div>
                                <h4 class="text-base font-bold text-gray-900">{{ apt.patient?.first_name }} {{ apt.patient?.last_name }}</h4>
                                <div class="text-sm text-gray-500 flex items-center gap-2">
                                    <UserIcon class="w-3 h-3"/> Dr. {{ apt.clinician?.name }}
                                    <span v-if="apt.clinic" class="px-1.5 py-0.5 bg-blue-50 text-blue-700 rounded text-xs border border-blue-100 ml-1">{{ apt.clinic.name }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-3">
                            <span class="px-3 py-1 text-xs font-bold rounded-full border" :class="getStatusColor(apt.status)">
                                {{ apt.status }}
                            </span>
                            <ChevronRightIcon class="w-5 h-5 text-gray-300 group-hover:text-blue-500 transition-colors"/>
                        </div>
                    </div>
                </div>
            </div>
        </Modal>

        <Modal :show="showBookModal" @close="closeBookModal">
            <div class="p-6">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-lg font-bold text-gray-900">{{ isEditing ? 'Edit Appointment' : bookButtonText }}</h2>
                    <button @click="closeBookModal" class="text-gray-400 hover:text-gray-600"><XMarkIcon class="w-5 h-5"/></button>
                </div>

                <form @submit.prevent="submitBooking" class="space-y-5">
                    <div>
                        <InputLabel value="Patient" class="mb-1" />
                        <SearchPatient v-if="!isEditing" @selected="onPatientSelected" />

                        <div v-if="selectedPatient" class="mt-2 p-3 bg-green-50 border border-green-200 rounded-lg flex items-center">
                            <div class="flex-shrink-0 h-8 w-8 mr-3 bg-green-200 rounded-full flex items-center justify-center text-green-700 font-bold">
                                {{ selectedPatient.first_name.charAt(0) }}
                            </div>
                            <div>
                                <div class="text-sm font-bold text-green-800">{{ selectedPatient.first_name }} {{ selectedPatient.last_name }}</div>
                                <div class="text-xs text-green-600">UHID: {{ selectedPatient.uhid }}</div>
                            </div>
                        </div>
                        <InputError :message="bookingForm.errors.patient_id" class="mt-1" />
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <InputLabel for="clinic" value="Clinic" />
                            <select id="clinic" v-model="bookingForm.clinic_id" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm">
                                <option value="">Select Clinic (Optional)</option>
                                <option v-for="clinic in clinics" :key="clinic.id" :value="clinic.id">{{ clinic.name }}</option>
                            </select>
                            <InputError :message="bookingForm.errors.clinic_id" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel for="clinician" value="Clinician" />
                            <select id="clinician" v-model="bookingForm.clinician_id" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm">
                                <option value="" disabled>Select Doctor</option>
                                <option v-for="doc in clinicians" :key="doc.id" :value="doc.id">{{ doc.name }} ({{ doc.speciality || 'GP' }})</option>
                            </select>
                            <InputError :message="bookingForm.errors.clinician_id" class="mt-1" />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="col-span-2">
                            <InputLabel for="time" value="Date & Time" />
                            <TextInput id="time" type="datetime-local" class="mt-1 block w-full" v-model="bookingForm.appointment_time" />
                            <InputError :message="bookingForm.errors.appointment_time" class="mt-1" />
                        </div>
                    </div>

                    <div>
                        <InputLabel for="reason" value="Reason" />
                        <TextInput id="reason" type="text" class="mt-1 block w-full" v-model="bookingForm.reason_for_visit" placeholder="e.g., Annual Checkup" />
                        <InputError :message="bookingForm.errors.reason_for_visit" class="mt-1" />
                    </div>

                    <div class="flex justify-end pt-2">
                        <SecondaryButton @click="closeBookModal" class="mr-3">Cancel</SecondaryButton>
                        <PrimaryButton :class="{ 'opacity-50': bookingForm.processing }" :disabled="bookingForm.processing || !bookingForm.patient_id">
                            {{ isEditing ? 'Save Changes' : confirmButtonText }}
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </Modal>

        <AppointmentDetailModal
            :show="showDetailModal"
            :appointment="selectedAppointment"
            @close="closeDetailModal"
            @edit="openEditModal"
        />

    </AuthenticatedLayout>
</template>
