<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import {
    UserIcon,
    BriefcaseIcon,
    CameraIcon,
    CheckBadgeIcon,
    ArrowLeftIcon,
    KeyIcon,
    BuildingOfficeIcon,
    SparklesIcon
} from '@heroicons/vue/24/solid';
import InputError from '@/Components/InputError.vue';
import axios from 'axios';

const props = defineProps({
    user: Object,
    clinics: Array, // Passed from controller
    labDepartments: Array,
    hospitalLabMode: Boolean
});

// We use POST with _method: 'PUT' to handle file uploads correctly in Laravel
const form = useForm({
    _method: 'PUT',
    name: props.user.name,
    email: props.user.email,
    role: props.user.role,
    speciality: props.user.speciality,
    consultation_fee: props.user.consultation_fee,
    bio: props.user.bio || '',
    qualifications: props.user.qualifications || '',
    experience_years: props.user.experience_years || 0,
    ai_summary: props.user.ai_summary || '',
    photo: null,
    password: '',
    password_confirmation: '',
    // HR Fields
    employment_type: props.user.employment_type,
    compensation_type: props.user.compensation_type,
    fixed_salary: props.user.fixed_salary,
    commission_percentage: props.user.commission_percentage,
    shift_rate: props.user.shift_rate,
    salary_due_day: props.user.salary_due_day,
    // Clinic Assignment
    assigned_clinics: props.user.clinics ? props.user.clinics.map(c => c.id) : []
});

const previewPhoto = ref(props.user.photo_url);

const handlePhoto = (e) => {
    const file = e.target.files[0];
    if (file) {
        form.photo = file;
        previewPhoto.value = URL.createObjectURL(file);
    }
};

const submit = () => {
    form.post(route('users.update', props.user.id), {
        forceFormData: true,
        preserveScroll: true,
    });
};

const isGenerating = ref(false);
const generateAiSummary = async () => {
    if (!props.user.id) return;
    isGenerating.value = true;
    try {
        const response = await axios.post(route('users.generate_summary', props.user.id));
        if (response.data.success) {
            form.ai_summary = response.data.ai_summary;
        } else {
            alert('Failed to generate summary: ' + response.data.message);
        }
    } catch (e) {
        alert('Failed to connect to AI service. Ensure keys are configured.');
    } finally {
        isGenerating.value = false;
    }
};
</script>

<template>
    <Head title="Edit Profile" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-[#F8FAFC] p-6 lg:p-10 flex justify-center font-sans">
            <div class="w-full max-w-5xl">

                <div class="flex items-center justify-between mb-8">
                    <div class="flex items-center gap-4">
                        <Link :href="route('users.index')" class="p-2 bg-white rounded-xl shadow-sm border border-slate-200 hover:bg-slate-50 transition text-slate-500">
                            <ArrowLeftIcon class="w-5 h-5"/>
                        </Link>
                        <div>
                            <h1 class="text-3xl font-black text-slate-800 tracking-tight">Edit Profile</h1>
                            <p class="text-slate-500 font-medium">Update details for {{ user.name }}</p>
                        </div>
                    </div>
                    <Link :href="route('users.index')" class="text-sm font-bold text-slate-400 hover:text-slate-600 transition">Cancel</Link>
                </div>

                <form @submit.prevent="submit" class="bg-white rounded-3xl shadow-[0_20px_50px_rgba(8,_112,_184,_0.07)] border border-slate-100 overflow-hidden">

                    <div class="p-8 lg:p-10 grid grid-cols-1 lg:grid-cols-12 gap-10">

                        <div class="lg:col-span-4 flex flex-col items-center text-center space-y-6 border-b lg:border-b-0 lg:border-r border-slate-100 pb-8 lg:pb-0 lg:pr-8">

                            <div class="relative group">
                                <div class="w-48 h-48 rounded-full p-1 border-4 border-slate-50 shadow-xl overflow-hidden bg-slate-100 relative">
                                    <img :src="previewPhoto" class="w-full h-full object-cover rounded-full" />
                                    <div class="absolute inset-0 bg-black/30 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                                        <CameraIcon class="w-10 h-10 text-white"/>
                                    </div>
                                </div>
                                <input type="file" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" @change="handlePhoto" accept="image/*">
                                <div class="absolute bottom-2 right-4 bg-blue-600 text-white p-2.5 rounded-xl shadow-lg pointer-events-none">
                                    <CameraIcon class="w-5 h-5"/>
                                </div>
                            </div>

                            <div class="w-full space-y-4">
                                <div>
                                    <label class="label">System Role</label>
                                    <select v-model="form.role" class="input-field text-center font-black text-slate-700 bg-slate-50 border-transparent focus:bg-white">
                                        <option value="admin">Administrator</option>
                                        <option value="doctor">Doctor</option>
                                        <option value="nurse">Nurse</option>
                                        <option value="pharmacy">Pharmacist</option>
                                        <option value="lab">Lab Technician</option>
                                        <option value="radiology">Radiologist</option>
                                        <option value="clerk">Front Desk</option>
                                        <option value="ot_manager">OT Manager</option>
                                    </select>
                                    <InputError :message="form.errors.role" class="mt-1" />
                                </div>

                                <p class="text-xs text-slate-400 px-4">
                                    Changing the role updates permissions immediately. Ensure the user is logged out before major changes.
                                </p>
                            </div>
                        </div>

                        <div class="lg:col-span-8 space-y-8">

                            <div class="space-y-4">
                                <h3 class="text-lg font-black text-slate-800 flex items-center gap-2">
                                    <UserIcon class="w-5 h-5 text-blue-500"/> Personal Information
                                </h3>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                    <div>
                                        <label class="label">Full Name</label>
                                        <input v-model="form.name" type="text" class="input-field" required>
                                        <InputError :message="form.errors.name" class="mt-1" />
                                    </div>
                                    <div>
                                        <label class="label">Email Address (Read-only)</label>
                                        <input v-model="form.email" type="email" class="input-field bg-slate-100 cursor-not-allowed" readonly>
                                        <InputError :message="form.errors.email" class="mt-1" />
                                    </div>
                                </div>

                                <div v-if="['doctor', 'clinician'].includes(form.role)" class="grid grid-cols-1 md:grid-cols-2 gap-5 bg-indigo-50/50 p-5 rounded-2xl border border-indigo-100 mt-4">
                                    <div>
                                        <label class="label text-indigo-900">Medical Speciality</label>
                                        <input v-model="form.speciality" type="text" class="input-field bg-white border-indigo-200 focus:border-indigo-500" placeholder="e.g. Cardiology">
                                    </div>
                                    <div>
                                        <label class="label text-indigo-900">Consultation Fee ($)</label>
                                        <input v-model="form.consultation_fee" type="number" step="0.01" class="input-field bg-white border-indigo-200 focus:border-indigo-500" placeholder="0.00">
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="label text-indigo-900">Qualifications</label>
                                        <input v-model="form.qualifications" type="text" class="input-field bg-white border-indigo-200 focus:border-indigo-500" placeholder="e.g. MD, PhD, FACC">
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="label text-indigo-900">Professional Bio</label>
                                        <textarea v-model="form.bio" rows="3" class="input-field bg-white border-indigo-200 focus:border-indigo-500" placeholder="Brief professional background..."></textarea>
                                    </div>
                                    <div>
                                        <label class="label text-indigo-900">Years of Experience</label>
                                        <input v-model="form.experience_years" type="number" min="0" step="0.5" class="input-field bg-white border-indigo-200 focus:border-indigo-500" placeholder="0">
                                    </div>
                                    <div class="md:col-span-2 mt-4 pt-4 border-t border-indigo-100">
                                        <div class="flex items-center justify-between mb-2">
                                            <label class="label text-indigo-900 !mb-0 flex items-center gap-1.5"><SparklesIcon class="w-4 h-4 text-indigo-500"/> Patient-Facing AI Summary</label>
                                            <button type="button" @click="generateAiSummary" :disabled="isGenerating" class="text-xs bg-indigo-500 text-white px-3 py-1.5 rounded-lg hover:bg-indigo-600 font-bold transition flex items-center gap-1 shadow-sm disabled:opacity-50">
                                                <SparklesIcon class="w-3 h-3" :class="{'animate-spin': isGenerating}"/>
                                                {{ isGenerating ? 'Generating...' : 'Auto-Generate' }}
                                            </button>
                                        </div>
                                        <textarea v-model="form.ai_summary" rows="4" class="input-field bg-white border-indigo-200 focus:border-indigo-500" placeholder="A warm, professional summary for the patient portal..."></textarea>
                                        <p class="text-xs text-indigo-500 mt-1 font-medium">This formatted summary is what patients will read on the portal.</p>
                                    </div>
                                </div>

                                <div v-if="form.role === 'lab' && hospitalLabMode" class="grid grid-cols-1 md:grid-cols-2 gap-5 bg-teal-50/50 p-5 rounded-2xl border border-teal-100 mt-4 text-left">
                                    <div class="md:col-span-2">
                                        <label class="label text-teal-900">Assigned Laboratory Department</label>
                                        <select v-model="form.speciality" class="input-field bg-white border-teal-200 focus:border-teal-500">
                                            <option value="">-- All Departments (General Lab Staff) --</option>
                                            <option v-for="dept in labDepartments" :key="dept" :value="dept">{{ dept }}</option>
                                        </select>
                                        <p class="text-xs text-teal-700 mt-1 font-bold">This staff member will only be able to enter results for tests in this specific department.</p>
                                    </div>
                                </div>
                            </div>

                            <hr class="border-slate-100">

                            <!-- CLINIC ASSIGNMENT -->
                            <div class="space-y-4">
                                <h3 class="text-lg font-black text-slate-800 flex items-center gap-2">
                                    <BuildingOfficeIcon class="w-5 h-5 text-emerald-500"/> Clinic Assignments
                                </h3>
                                <div class="bg-emerald-50/50 p-5 rounded-2xl border border-emerald-100">
                                    <label class="label text-emerald-800 mb-2">Assign to Clinics</label>
                                    <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                                        <label v-for="clinic in clinics" :key="clinic.id" class="flex items-center p-3 bg-white rounded-lg border border-emerald-100 shadow-sm cursor-pointer hover:border-emerald-300">
                                            <input type="checkbox" :value="clinic.id" v-model="form.assigned_clinics" class="rounded text-emerald-600 focus:ring-emerald-500 mr-2">
                                            <span class="text-sm font-bold text-slate-700">{{ clinic.name }}</span>
                                        </label>
                                    </div>
                                    <p class="text-xs text-emerald-600/70 mt-2 font-medium">User will see data related to these clinics only.</p>
                                </div>
                            </div>

                            <hr class="border-slate-100">

                            <div class="space-y-4">
                                <h3 class="text-lg font-black text-slate-800 flex items-center gap-2">
                                    <BriefcaseIcon class="w-5 h-5 text-amber-500"/> HR & Compensation
                                </h3>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                    <div>
                                        <label class="label">Employment Type</label>
                                        <select v-model="form.employment_type" class="input-field">
                                            <option>Full-time</option><option>Part-time</option><option>Contract</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="label">Compensation Model</label>
                                        <select v-model="form.compensation_type" class="input-field">
                                            <option>Salary</option><option>Commission</option><option>Salary + Commission</option><option>Per Shift</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                                    <div v-if="form.compensation_type.includes('Salary')">
                                        <label class="label">Monthly Salary</label>
                                        <div class="relative">
                                            <span class="absolute left-3 top-3 text-slate-400 text-sm font-bold">$</span>
                                            <input v-model="form.fixed_salary" type="number" class="input-field pl-7">
                                        </div>
                                    </div>
                                    <div v-if="form.compensation_type.includes('Commission')">
                                        <label class="label">Commission %</label>
                                        <div class="relative">
                                            <input v-model="form.commission_percentage" type="number" step="0.1" class="input-field pr-8">
                                            <span class="absolute right-3 top-3 text-slate-400 text-sm font-bold">%</span>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="label">Salary Due Day</label>
                                        <input v-model="form.salary_due_day" type="number" min="1" max="31" class="input-field" placeholder="Day (1-31)">
                                    </div>
                                </div>
                            </div>

                            <hr class="border-slate-100">

                            <div class="space-y-4">
                                <h3 class="text-lg font-black text-slate-800 flex items-center gap-2">
                                    <KeyIcon class="w-5 h-5 text-slate-400"/> Security
                                </h3>
                                <div class="bg-slate-50 p-5 rounded-2xl border border-slate-100">
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                        <div>
                                            <label class="label">New Password</label>
                                            <input v-model="form.password" type="password" class="input-field bg-white" placeholder="Leave blank to keep current">
                                            <InputError :message="form.errors.password" class="mt-1" />
                                        </div>
                                        <div>
                                            <label class="label">Confirm New Password</label>
                                            <input v-model="form.password_confirmation" type="password" class="input-field bg-white" placeholder="Retype password">
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                    <div class="px-10 py-6 bg-slate-50 border-t border-slate-100 flex justify-end gap-4">
                        <Link :href="route('users.index')" class="px-6 py-3 rounded-xl font-bold text-slate-500 hover:text-slate-700 hover:bg-slate-100 transition">
                            Cancel
                        </Link>
                        <button @click="submit" :disabled="form.processing" class="px-8 py-3 bg-blue-600 hover:bg-blue-500 text-white rounded-xl font-bold shadow-lg shadow-blue-500/30 flex items-center transition-all transform active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed">
                            <CheckBadgeIcon class="w-5 h-5 mr-2"/> Save Changes
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.label {
    @apply block text-xs font-bold text-slate-400 uppercase mb-1.5 ml-1 tracking-wide;
}
.input-field {
    @apply w-full rounded-xl border-slate-200 focus:border-blue-500 focus:ring-blue-500 bg-white font-semibold text-slate-700 shadow-sm transition-all py-2.5;
}
select.input-field {
    @apply pr-8;
}
</style>
