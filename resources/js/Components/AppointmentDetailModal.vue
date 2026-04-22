<script setup>
import { computed, onMounted, onBeforeUnmount, ref } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import { 
    CalendarIcon, UserIcon, BanknotesIcon, HeartIcon, ClockIcon, 
    MapPinIcon, XMarkIcon, ExclamationTriangleIcon 
} from '@heroicons/vue/24/outline';

const props = defineProps({
  show: { type: Boolean, default: false },
  appointment: { type: Object, default: () => ({}) },
});
const emit = defineEmits(['close', 'edit']);

const showCancelConfirmation = ref(false);

const safeRoute = (name, ...params) => { try { return route(name, ...params); } catch (e) { return null; } };

const formattedTime = computed(() => {
  const t = props.appointment?.appointment_time;
  if (!t) return '';
  return new Date(t).toLocaleString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric', hour: 'numeric', minute: '2-digit' });
});

const statusClass = (status) => {
  const map = {
    Completed: 'bg-green-100 text-green-800 border-green-200',
    Scheduled: 'bg-blue-100 text-blue-800 border-blue-200',
    Cancelled: 'bg-red-100 text-red-800 border-red-200',
    'In Progress': 'bg-yellow-100 text-yellow-800 border-yellow-200',
  };
  return map[status] || 'bg-gray-100 text-gray-800 border-gray-200';
};

const billStatus = computed(() => {
    if (!props.appointment?.bill) return 'No Bill';
    return props.appointment.bill.status; 
});

const billClass = computed(() => {
    if (billStatus.value === 'Paid') return 'bg-green-100 text-green-800';
    if (billStatus.value === 'Unpaid') return 'bg-red-100 text-red-800';
    return 'bg-gray-100 text-gray-800';
});

const updateStatus = (status) => {
  if (!props.appointment?.id) return;
  router.patch(route('appointments.updateStatus', props.appointment.id), { status }, { 
      preserveScroll: true, 
      onSuccess: () => {
          showCancelConfirmation.value = false;
          emit('close');
      } 
  });
};

const generateBill = () => {
  if (!props.appointment?.id) return;
  const url = safeRoute('billing.store', props.appointment.id); // Adjusted to billing.store based on context
  if (!url) return;
  
  if (!confirm('Generate bill for this appointment?')) return;
  
  router.post(url, {}, {
    preserveScroll: true,
    onSuccess: () => emit('close'),
  });
};

const confirmCancel = () => {
    showCancelConfirmation.value = true;
};

const abortCancel = () => {
    showCancelConfirmation.value = false;
};

const onKeyDown = (e) => { if (e.key === 'Escape') emit('close'); };
onMounted(() => document.addEventListener('keydown', onKeyDown));
onBeforeUnmount(() => document.removeEventListener('keydown', onKeyDown));
</script>

<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center px-4 py-6">
    <div class="absolute inset-0 bg-gray-900 bg-opacity-60 backdrop-blur-sm transition-opacity" @click="emit('close')"></div>

    <div class="relative z-10 bg-white rounded-2xl shadow-2xl w-full max-w-2xl mx-auto overflow-hidden transform transition-all scale-100 flex flex-col max-h-[90vh] animate-pop-up">
      
      <!-- Header -->
      <div class="flex items-start justify-between p-6 border-b bg-gray-50 flex-shrink-0">
        <div class="flex items-center">
            <div class="h-12 w-12 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center text-xl font-bold mr-4 border border-blue-200 shadow-sm">
                {{ appointment.patient?.first_name?.charAt(0) }}
            </div>
            <div>
                <h3 class="text-xl font-bold text-gray-900">{{ appointment.patient?.first_name }} {{ appointment.patient?.last_name }}</h3>
                <p class="text-sm text-gray-500 flex items-center mt-0.5">
                    <span class="font-mono bg-white border rounded px-1.5 mr-2 text-xs font-bold text-gray-700">{{ appointment.patient?.uhid }}</span>
                    {{ appointment.patient?.gender }} <span class="mx-1">•</span> {{ appointment.patient?.age_display || 'Unknown Age' }}
                </p>
            </div>
        </div>
        <button @click="emit('close')" class="text-gray-400 hover:text-gray-600 p-2 rounded-full hover:bg-gray-200 transition"><XMarkIcon class="w-6 h-6"/></button>
      </div>

      <div class="p-6 space-y-6 overflow-y-auto relative">
        
        <!-- Status Bar -->
        <div class="flex flex-wrap gap-4">
            <div class="flex-1 bg-white border rounded-xl p-3 flex items-center shadow-sm">
                <div class="p-2 bg-blue-50 rounded-lg mr-3"><ClockIcon class="w-5 h-5 text-blue-600"/></div>
                <div>
                    <div class="text-[10px] text-gray-500 uppercase font-bold tracking-wide">Time</div>
                    <div class="text-sm font-medium text-gray-900">{{ formattedTime }}</div>
                </div>
            </div>
            <div class="flex-1 bg-white border rounded-xl p-3 flex items-center shadow-sm">
                <div class="p-2 bg-purple-50 rounded-lg mr-3"><UserIcon class="w-5 h-5 text-purple-600"/></div>
                <div>
                    <div class="text-[10px] text-gray-500 uppercase font-bold tracking-wide">Doctor</div>
                    <div class="text-sm font-medium text-gray-900">{{ appointment.clinician?.name || 'Unassigned' }}</div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Details -->
            <div class="space-y-4">
                <div>
                    <h4 class="text-sm font-bold text-gray-900 mb-2 uppercase tracking-wide">Visit Details</h4>
                    <div class="bg-gray-50 rounded-xl p-4 border border-gray-100">
                        <div class="mb-3">
                            <span class="text-xs text-gray-500 block mb-1">Status</span>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold border" :class="statusClass(appointment.status)">{{ appointment.status }}</span>
                        </div>
                        <div>
                            <span class="text-xs text-gray-500 block mb-1">Reason for Visit</span>
                            <p class="text-sm text-gray-800 leading-relaxed">{{ appointment.reason_for_visit || 'No reason provided.' }}</p>
                        </div>

                        <!-- Allergies Alert -->
                        <div v-if="appointment.patient?.allergies?.length > 0" class="mt-4 p-3 bg-red-50 border border-red-200 rounded-xl">
                            <h5 class="text-[10px] font-black text-red-600 uppercase tracking-widest mb-2 flex items-center">
                                <ExclamationTriangleIcon class="w-3.5 h-3.5 mr-1.5"/> Allergies
                            </h5>
                            <ul class="list-disc pl-4 text-xs font-bold text-red-700 space-y-1">
                                <li v-for="(alg, idx) in appointment.patient.allergies" :key="idx">
                                    {{ typeof alg === 'string' ? alg : (alg.name || alg) }}
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Financial & Vitals -->
            <div class="space-y-4">
                <div>
                    <h4 class="text-sm font-bold text-gray-900 mb-2 uppercase tracking-wide">Financial</h4>
                    <div class="flex items-center justify-between bg-white border rounded-xl p-3 shadow-sm">
                        <div class="flex items-center">
                            <BanknotesIcon class="w-5 h-5 text-gray-400 mr-2"/>
                            <span class="text-sm text-gray-600">Bill Status</span>
                        </div>
                        <span class="px-2.5 py-0.5 text-xs font-bold rounded-md uppercase" :class="billClass">{{ billStatus }}</span>
                    </div>
                </div>
                
                <!-- Vitals Mini Preview (If data exists) -->
                 <div v-if="appointment.patient?.vitals?.length > 0">
                    <h4 class="text-sm font-bold text-gray-900 mb-2 uppercase tracking-wide">Latest Vitals</h4>
                    <div class="bg-rose-50 border border-rose-100 rounded-xl p-3 flex items-center justify-between">
                        <div class="flex items-center text-rose-800">
                            <HeartIcon class="w-5 h-5 mr-2"/>
                            <span class="text-sm font-bold">{{ appointment.patient.vitals[0].bp_systolic }}/{{ appointment.patient.vitals[0].bp_diastolic }}</span>
                        </div>
                        <span class="text-xs font-bold text-rose-600 bg-rose-100 px-2 py-0.5 rounded">{{ appointment.patient.vitals[0].heart_rate }} BPM</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Cancellation Overlay -->
        <div v-if="showCancelConfirmation" class="absolute inset-0 bg-white/95 backdrop-blur-sm z-20 flex flex-col items-center justify-center p-6 animate-fade-in">
            <div class="bg-red-50 p-4 rounded-full mb-4">
                <ExclamationTriangleIcon class="w-8 h-8 text-red-600"/>
            </div>
            <h3 class="text-xl font-bold text-gray-900 mb-2">Cancel Appointment?</h3>
            <p class="text-sm text-gray-500 text-center max-w-xs mb-8">
                Are you sure you want to cancel this appointment? This action cannot be undone.
            </p>
            <div class="flex gap-3 w-full max-w-xs">
                <button @click="abortCancel" class="flex-1 px-4 py-2 bg-white border border-gray-300 rounded-lg text-gray-700 font-bold hover:bg-gray-50 transition">
                    No, Keep It
                </button>
                <button @click="updateStatus('Cancelled')" class="flex-1 px-4 py-2 bg-red-600 text-white rounded-lg font-bold hover:bg-red-700 shadow-lg transition transform hover:-translate-y-0.5">
                    Yes, Cancel
                </button>
            </div>
        </div>

      </div>

      <footer class="flex flex-col sm:flex-row items-center justify-between p-4 border-t bg-gray-50 gap-3 flex-shrink-0">
        <button @click="emit('close')" class="w-full sm:w-auto px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium hover:bg-gray-50 transition text-gray-700">Close</button>
        
        <div class="flex gap-2 w-full sm:w-auto" v-if="!showCancelConfirmation">
            <button v-if="appointment.status === 'Scheduled' || appointment.status === 'In Progress'" @click="emit('edit')" class="flex-1 sm:flex-none px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg text-sm font-bold hover:bg-gray-50 transition">Edit</button>
            <button v-if="appointment.status === 'Scheduled' || appointment.status === 'In Progress'" @click="confirmCancel" class="flex-1 sm:flex-none px-4 py-2 bg-white border border-red-200 text-red-600 rounded-lg text-sm font-bold hover:bg-red-50 transition">Cancel</button>
            
            <Link v-if="appointment.status === 'Scheduled' || appointment.status === 'In Progress'" :href="safeRoute('consultation.create', appointment.id)" class="flex-1 sm:flex-none px-5 py-2 bg-indigo-600 text-white rounded-lg text-sm font-bold hover:bg-indigo-700 shadow-md transition flex justify-center items-center">
                {{ appointment.status === 'In Progress' ? 'Resume Consult' : 'Start Consult' }}
            </Link>
            
            <button v-if="appointment.status === 'Scheduled' || appointment.status === 'In Progress'" @click="updateStatus('Completed')" class="flex-1 sm:flex-none px-4 py-2 bg-green-600 text-white rounded-lg text-sm font-bold hover:bg-green-700 shadow-md transition">Mark Done</button>
            
            <button v-if="appointment.status === 'Completed' && appointment.id" @click="generateBill" class="flex-1 sm:flex-none px-4 py-2 bg-purple-600 text-white rounded-lg text-sm font-bold hover:bg-purple-700 shadow-md transition">Generate Bill</button>
        </div>
      </footer>
    </div>
  </div>
</template>

<style scoped>
@keyframes pop-up {
    0% { opacity: 0; transform: scale(0.9) translateY(10px); }
    100% { opacity: 1; transform: scale(1) translateY(0); }
}
.animate-pop-up {
    animation: pop-up 0.25s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
}

@keyframes fade-in {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}
.animate-fade-in {
    animation: fade-in 0.2s ease-out forwards;
}
</style>