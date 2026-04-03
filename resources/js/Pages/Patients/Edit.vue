<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref, watch, onMounted } from 'vue';
import { Country, State, City } from 'country-state-city';
import Modal from '@/Components/Modal.vue';
import {
    UserIcon,
    PhotoIcon,
    PhoneIcon,
    HomeIcon,
    ShieldCheckIcon,
    ArrowLeftIcon,
    CheckCircleIcon,
    ExclamationTriangleIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    patient: Object,
    providers: {
        type: Array,
        default: () => [],
    },
});

// pick primary insurance policy if available
const primaryPolicy = props.patient?.insurance_policies?.find(p => p.is_primary) || null;

// safe extraction of phone without country prefix
const phoneWithoutCountry = (() => {
  if (!props.patient?.primary_phone) return '';
  const cc = props.patient?.primary_phone_country_code || '';
  try {
    if (cc && props.patient.primary_phone.startsWith(cc)) {
      return props.patient.primary_phone.slice(cc.length);
    }
  } catch (e) { /* fallback below */ }
  return props.patient.primary_phone;
})();

const form = useForm({
    _method: 'put',
    full_name: `${props.patient?.first_name || ''} ${props.patient?.last_name || ''}`.trim(),
    date_of_birth: props.patient?.date_of_birth ? props.patient.date_of_birth.split('T')[0] : '',
    gender: props.patient?.gender || 'Male',
    blood_group: props.patient?.blood_group || '',
    primary_phone_country_code: props.patient?.primary_phone_country_code || '+252',
    primary_phone: phoneWithoutCountry || '',
    email: props.patient?.email || '',
    addresses: props.patient?.addresses?.length
        ? JSON.parse(JSON.stringify(props.patient.addresses))
        : [{ type: 'Home', street: '', city: '', state: '', postal_code: '', country: 'Somalia', country_iso: 'SO' }],
    allergies: props.patient?.allergies ? props.patient.allergies.join(', ') : '',
    insurance_provider_id: primaryPolicy?.insurance_provider_id || null,
    policy_number: primaryPolicy?.policy_number || '',
    start_date: primaryPolicy?.start_date ? primaryPolicy.start_date.split('T')[0] : '',
    end_date: primaryPolicy?.end_date ? primaryPolicy.end_date.split('T')[0] : '',
    photo: null,
});

// --- Country/State/City Logic ---
const countries = ref([]);
const states = ref([]);
const cities = ref([]);

onMounted(() => {
    countries.value = Country.getAllCountries();
    
    // Auto-select existing country
    const existingCountryIso = form.addresses[0]?.country_iso || 'SO';
    states.value = State.getStatesOfCountry(existingCountryIso) || [];
    
    // Load existing cities if state exists
    const existingState = form.addresses[0]?.state || null;
    if (existingState && states.value.length) {
        // finding the iso code of the state Name
        const foundStateObj = states.value.find(s => s.name === existingState);
        if (foundStateObj) {
            cities.value = City.getCitiesOfState(existingCountryIso, foundStateObj.isoCode) || [];
        }
    }
});

function onCountryChange() {
    const isoString = form.addresses[0].country_iso;
    if (isoString) {
        const cObj = countries.value.find(c => c.isoCode === isoString);
        form.addresses[0].country = cObj ? cObj.name : '';
        states.value = State.getStatesOfCountry(isoString) || [];
        cities.value = [];
        form.addresses[0].state = '';
        form.addresses[0].city = '';
    }
}

function onStateChange() {
    const stateName = form.addresses[0].state;
    if (stateName) {
        const sObj = states.value.find(s => s.name === stateName);
        if (sObj) {
            cities.value = City.getCitiesOfState(form.addresses[0].country_iso, sObj.isoCode) || [];
            form.addresses[0].city = '';
        }
    } else {
        cities.value = [];
        form.addresses[0].city = '';
    }
}

// --- Photo Capture Logic ---
const showCameraModal = ref(false);
const photoPreviewUrl = ref(null);
const videoRef = ref(null);
const canvasRef = ref(null);
const streamRef = ref(null);

function onFileChange(event) {
    const file = event.target.files[0];
    if (file) {
        form.photo = file;
        const reader = new FileReader();
        reader.onload = (e) => { photoPreviewUrl.value = e.target.result; };
        reader.readAsDataURL(file);
    }
}

async function openCameraModal() {
    showCameraModal.value = true;
    try {
        streamRef.value = await navigator.mediaDevices.getUserMedia({ video: true });
        setTimeout(() => {
            if (videoRef.value) videoRef.value.srcObject = streamRef.value;
        }, 100);
    } catch (err) {
        alert("Could not access camera. Please check permissions.");
        showCameraModal.value = false;
    }
}

function closeCamera() {
    if (streamRef.value) {
        streamRef.value.getTracks().forEach(track => track.stop());
    }
    showCameraModal.value = false;
}

function capturePhoto() {
    const video = videoRef.value;
    const canvas = canvasRef.value;
    const context = canvas.getContext('2d');
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    context.drawImage(video, 0, 0, canvas.width, canvas.height);

    const dataUrl = canvas.toDataURL('image/jpeg');
    photoPreviewUrl.value = dataUrl;

    canvas.toBlob((blob) => {
        form.photo = new File([blob], 'patient_photo.jpg', { type: 'image/jpeg' });
    }, 'image/jpeg');

    closeCamera();
}

function clearPhotoPreview() {
    form.photo = null;
    photoPreviewUrl.value = null;
}

function triggerFileUpload() {
    document.getElementById('photo_upload').click();
}

const submit = () => {
    // Manually construct FormData because using standard form.post with nested arrays + Files can sometimes fail structure conversion
    const formData = new FormData();
    formData.append('_method', 'put');
    formData.append('full_name', form.full_name);
    formData.append('date_of_birth', form.date_of_birth);
    formData.append('gender', form.gender);
    if (form.blood_group) formData.append('blood_group', form.blood_group);
    formData.append('primary_phone_country_code', form.primary_phone_country_code);
    formData.append('primary_phone', form.primary_phone);
    if (form.email) formData.append('email', form.email);
    if (form.allergies) formData.append('allergies', form.allergies);
    if (form.insurance_provider_id) formData.append('insurance_provider_id', form.insurance_provider_id);
    if (form.policy_number) formData.append('policy_number', form.policy_number);
    if (form.start_date) formData.append('start_date', form.start_date);
    if (form.end_date) formData.append('end_date', form.end_date);

    // Append nested address properly
    form.addresses.forEach((addr, i) => {
        formData.append(`addresses[${i}][type]`, addr.type || 'Home');
        formData.append(`addresses[${i}][street]`, addr.street || '');
        formData.append(`addresses[${i}][city]`, addr.city || '');
        formData.append(`addresses[${i}][state]`, addr.state || '');
        formData.append(`addresses[${i}][country]`, addr.country || '');
        formData.append(`addresses[${i}][country_iso]`, addr.country_iso || '');
    });

    if (form.photo) {
        formData.append('photo', form.photo);
    }

    // Use router.post with formData
    router.post(route('patients.update', props.patient.id), formData, {
        forceFormData: true,
        onSuccess: () => { }
    });
};
</script>

<template>
    <Head title="Edit Patient" />

    <AuthenticatedLayout>
        <div class="py-8 max-w-5xl mx-auto sm:px-6 lg:px-8">

            <form @submit.prevent="submit" class="bg-white overflow-hidden shadow-xl sm:rounded-2xl border border-gray-100">

                <!-- Header Banner -->
                <div class="bg-gradient-to-r from-blue-600 to-indigo-700 p-6 flex flex-col md:flex-row justify-between items-center gap-4">
                    <div class="flex items-center gap-4">
                        <div class="bg-white/20 p-3 rounded-xl backdrop-blur-sm shadow-inner">
                            <UserIcon class="w-8 h-8 text-white"/>
                        </div>
                        <div>
                            <h2 class="text-2xl font-black text-white">Edit Patient Record</h2>
                            <p class="text-blue-100 text-sm">Update {{ patient.first_name }} {{ patient.last_name }}'s details.</p>
                        </div>
                    </div>
                    <Link :href="route('patients.show', patient.id)" class="bg-white/20 hover:bg-white/30 backdrop-blur-md text-white px-4 py-2 rounded-lg text-sm font-bold flex items-center transition">
                        <ArrowLeftIcon class="w-4 h-4 mr-2"/> Back to Patient
                    </Link>
                </div>

                <!-- Global Validation Error Alert -->
                <div v-if="Object.keys(form.errors).length > 0" class="mx-8 mt-6 bg-red-50 border border-red-200 rounded-xl p-4 flex items-start gap-4 shadow-sm">
                    <ExclamationTriangleIcon class="w-6 h-6 text-red-500 flex-shrink-0 mt-0.5" />
                    <div>
                        <h4 class="text-sm font-bold text-red-800">Please correct the following errors:</h4>
                        <ul class="text-xs text-red-600 mt-2 space-y-1 list-disc list-inside">
                            <li v-for="(error, field) in form.errors" :key="field">{{ error }}</li>
                        </ul>
                    </div>
                </div>

                <div class="p-8 space-y-8">

                    <!-- 1. Photo & Basic Info -->
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">

                        <!-- Photo Section -->
                        <div class="lg:col-span-3 flex flex-col items-center space-y-4">
                            <div class="w-32 h-32 rounded-full bg-gray-100 border-4 border-white shadow-lg overflow-hidden relative group">
                                <img v-if="photoPreviewUrl" :src="photoPreviewUrl" class="w-full h-full object-cover">
                                <div v-else class="w-full h-full flex items-center justify-center text-gray-400">
                                    <UserIcon class="w-16 h-16"/>
                                </div>
                                <div class="absolute inset-0 bg-black/40 hidden group-hover:flex items-center justify-center transition cursor-pointer" @click="triggerFileUpload">
                                    <PhotoIcon class="w-8 h-8 text-white"/>
                                </div>
                            </div>

                            <div class="flex flex-col gap-2 w-full">
                                <input id="photo_upload" type="file" @input="onFileChange" accept="image/*" class="hidden">
                                <button type="button" @click="openCameraModal" class="w-full py-2 bg-indigo-50 text-indigo-700 rounded-lg text-xs font-bold hover:bg-indigo-100 transition">
                                    Use Camera
                                </button>
                                <button v-if="photoPreviewUrl" type="button" @click="clearPhotoPreview" class="w-full py-1 text-red-500 hover:text-red-700 text-xs font-bold">
                                    Remove
                                </button>
                            </div>
                            <div v-if="form.errors.photo" class="text-red-500 text-xs">{{ form.errors.photo }}</div>
                        </div>

                        <!-- Personal Info -->
                        <div class="lg:col-span-9 grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="md:col-span-2">
                                <label class="block text-sm font-bold text-gray-700 mb-1">{{ $t('Full Name') }} <span class="text-red-500">*</span></label>
                                <input v-model="form.full_name" type="text" class="w-full rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm transition" required placeholder="First Middle Last">
                                <div v-if="form.errors.full_name" class="text-red-500 text-xs mt-1">{{ form.errors.full_name }}</div>
                            </div>

                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-1">{{ $t('Date of Birth') }} <span class="text-red-500">*</span></label>
                                <input v-model="form.date_of_birth" type="date" class="w-full rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm transition" required>
                                <div v-if="form.errors.date_of_birth" class="text-red-500 text-xs mt-1">{{ form.errors.date_of_birth }}</div>
                            </div>

                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-1">{{ $t('Gender') }} <span class="text-red-500">*</span></label>
                                <select v-model="form.gender" class="w-full rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm transition" required>
                                    <option value="Male">{{ $t('Male') }}</option>
                                    <option value="Female">{{ $t('Female') }}</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-1">{{ $t('Blood Group') }}</label>
                                <select v-model="form.blood_group" class="w-full rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm transition">
                                    <option value="">{{ $t('Unknown') }}</option>
                                    <option value="A+">A+</option>
                                    <option value="A-">A-</option>
                                    <option value="B+">B+</option>
                                    <option value="B-">B-</option>
                                    <option value="AB+">AB+</option>
                                    <option value="AB-">AB-</option>
                                    <option value="O+">O+</option>
                                    <option value="O-">O-</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-1">{{ $t('Primary Phone') }} <span class="text-red-500">*</span></label>
                                <div class="flex rounded-lg shadow-sm">
                                    <input v-model="form.primary_phone_country_code" type="text" class="w-20 rounded-l-lg border-gray-300 bg-gray-50 text-center focus:ring-indigo-500 focus:border-indigo-500">
                                    <input v-model="form.primary_phone" type="tel" class="flex-1 rounded-r-lg border-l-0 border-gray-300 focus:ring-indigo-500 focus:border-indigo-500" required placeholder="90...">
                                </div>
                                <div v-if="form.errors.primary_phone" class="text-red-500 text-xs mt-1">{{ form.errors.primary_phone }}</div>
                            </div>

                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-1">{{ $t('Email') }}</label>
                                <input v-model="form.email" type="email" class="w-full rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm transition" placeholder="patient@example.com">
                                <div v-if="form.errors.email" class="text-red-500 text-xs mt-1">{{ form.errors.email }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Medical Details (Allergies) -->
                    <div class="border-t border-gray-100 pt-6">
                        <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-4 flex items-center">
                            <ExclamationTriangleIcon class="w-4 h-4 mr-2 text-gray-400"/> Medical Info
                        </h4>
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-1">{{ $t('Allergies') }} (Comma separated)</label>
                            <input v-model="form.allergies" type="text" class="w-full rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm transition" placeholder="e.g. Penicillin, Peanuts">
                        </div>
                    </div>

                    <!-- 2. Address Info -->
                    <div class="border-t border-gray-100 pt-6">
                        <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-4 flex items-center">
                            <HomeIcon class="w-4 h-4 mr-2 text-gray-400"/> Address Details
                        </h4>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-1">Country</label>
                                <select v-model="form.addresses[0].country_iso" @change="onCountryChange" class="w-full rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm" required>
                                    <option value="" disabled>Select...</option>
                                    <option v-for="c in countries" :key="c.isoCode" :value="c.isoCode">{{ c.name }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-1">State / Region</label>
                                <select v-model="form.addresses[0].state" @change="onStateChange" class="w-full rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm" :disabled="!states.length">
                                    <option value="">Select...</option>
                                    <option v-for="s in states" :key="s.isoCode" :value="s.name">{{ s.name }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-1">City</label>
                                <select v-if="cities.length" v-model="form.addresses[0].city" class="w-full rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm">
                                    <option value="" disabled>Select...</option>
                                    <option v-for="city in cities" :key="city.name" :value="city.name">{{ city.name }}</option>
                                </select>
                                <input v-else v-model="form.addresses[0].city" type="text" class="w-full rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm" placeholder="Enter City">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-bold text-gray-700 mb-1">Street / Address</label>
                                <input v-model="form.addresses[0].street" type="text" class="w-full rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm" required>
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-1">Postal Code</label>
                                <input v-model="form.addresses[0].postal_code" type="text" class="w-full rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm">
                            </div>
                        </div>
                    </div>

                    <!-- 3. Insurance -->
                    <div class="border-t border-gray-100 pt-6">
                        <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-4 flex items-center">
                            <ShieldCheckIcon class="w-4 h-4 mr-2 text-gray-400"/> Insurance (Optional)
                        </h4>
                        <div class="bg-blue-50 border border-blue-100 rounded-xl p-5 grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="md:col-span-2">
                                <label class="block text-sm font-bold text-blue-800 mb-1">Provider</label>
                                <select v-model="form.insurance_provider_id" class="w-full rounded-lg border-blue-200 focus:ring-blue-500 focus:border-blue-500 shadow-sm">
                                    <option :value="null">Self-Pay / None</option>
                                    <option v-for="provider in props.providers" :key="provider.id" :value="provider.id">{{ provider.name }}</option>
                                </select>
                            </div>
                            <template v-if="form.insurance_provider_id">
                                <div>
                                    <label class="block text-sm font-bold text-blue-800 mb-1">Policy Number</label>
                                    <input v-model="form.policy_number" type="text" class="w-full rounded-lg border-blue-200 focus:ring-blue-500 focus:border-blue-500 shadow-sm">
                                </div>
                                <div>
                                    <label class="block text-sm font-bold text-blue-800 mb-1">Group Number</label>
                                    <input type="text" class="w-full rounded-lg border-blue-200 focus:ring-blue-500 focus:border-blue-500 shadow-sm" placeholder="Optional">
                                </div>
                                <div>
                                    <label class="block text-sm font-bold text-blue-800 mb-1">Start Date</label>
                                    <input v-model="form.start_date" type="date" class="w-full rounded-lg border-blue-200 focus:ring-blue-500 focus:border-blue-500 shadow-sm">
                                </div>
                                <div>
                                    <label class="block text-sm font-bold text-blue-800 mb-1">End Date</label>
                                    <input v-model="form.end_date" type="date" class="w-full rounded-lg border-blue-200 focus:ring-blue-500 focus:border-blue-500 shadow-sm">
                                </div>
                            </template>
                        </div>
                    </div>

                </div>

                <!-- Footer -->
                <div class="bg-gray-50 px-8 py-6 border-t border-gray-100 flex justify-end items-center gap-4">
                    <Link :href="route('patients.show', patient.id)" class="text-sm font-bold text-gray-600 hover:text-gray-900">Cancel</Link>
                    <button type="submit" :disabled="form.processing" class="bg-indigo-600 text-white px-8 py-3 rounded-xl font-bold shadow-lg hover:bg-indigo-700 transition transform hover:-translate-y-0.5 disabled:opacity-50 flex items-center">
                        <CheckCircleIcon v-if="!form.processing" class="w-5 h-5 mr-2"/>
                        <span v-else class="animate-spin rounded-full h-4 w-4 border-2 border-white border-t-transparent mr-2"></span>
                        Update Record
                    </button>
                </div>

            </form>
        </div>

        <!-- CAMERA MODAL -->
        <Modal :show="showCameraModal" @close="closeCamera" maxWidth="md">
            <div class="p-4 bg-black rounded-lg overflow-hidden">
                <div class="relative bg-black rounded-lg overflow-hidden aspect-square border-2 border-gray-700">
                    <video ref="videoRef" autoplay playsinline class="w-full h-full object-cover"></video>
                    <canvas ref="canvasRef" class="hidden"></canvas>
                </div>
                <div class="mt-4 flex justify-center gap-4">
                    <button @click="closeCamera" type="button" class="px-6 py-2 text-sm font-bold text-white bg-gray-800 rounded-full border border-gray-600 hover:bg-gray-700">Cancel</button>
                    <button @click="capturePhoto" type="button" class="px-8 py-2 text-sm font-bold bg-white text-black rounded-full hover:bg-gray-200 shadow-lg transform active:scale-95 transition">
                        Capture
                    </button>
                </div>
            </div>
        </Modal>

    </AuthenticatedLayout>
</template>
