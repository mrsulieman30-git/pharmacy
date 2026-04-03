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
    KeyIcon
} from '@heroicons/vue/24/solid';
import InputError from '@/Components/InputError.vue';

const props = defineProps({
    clinics: Array,
    labDepartments: Array,
    hospitalLabMode: Boolean
});

const form = useForm({
    name: '',
    email: '',
    role: 'doctor', // Default role
    speciality: '',
    consultation_fee: 0,
    bio: '',
    qualifications: '',
    experience_years: 0,
    photo: null,
    password: '',
    password_confirmation: '',
    // HR Fields
    employment_type: 'Full-time',
    compensation_type: 'Salary',
    fixed_salary: 0,
    commission_percentage: 0,
    shift_rate: 0,
    salary_due_day: 1,
});

const previewPhoto = ref(null);

const handlePhoto = (e) => {
    const file = e.target.files[0];
    if (file) {
        form.photo = file;
        previewPhoto.value = URL.createObjectURL(file);
    }
};

const submit = () => {
    form.post(route('users.store'), {
        forceFormData: true,
    });
};
</script>

<template>
    <Head title="Create User" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-[#F8FAFC] p-6 lg:p-10 flex justify-center font-sans">
            <div class="w-full max-w-5xl">

                <div class="flex items-center justify-between mb-8">
                    <div class="flex items-center gap-4">
                        <Link :href="route('users.index')" class="p-2 bg-white rounded-xl shadow-sm border border-slate-200 hover:bg-slate-50 transition text-slate-500">
                            <ArrowLeftIcon class="w-5 h-5"/>
                        </Link>
                        <div>
                            <h1 class="text-3xl font-black text-slate-800 tracking-tight">New Staff Member</h1>
                            <p class="text-slate-500 font-medium">Create account and assign permissions</p>
                        </div>
                    </div>
                    <Link :href="route('users.index')" class="text-sm font-bold text-slate-400 hover:text-slate-600 transition">Cancel</Link>
                </div>

                <form @submit.prevent="submit" class="bg-white rounded-3xl shadow-[0_20px_50px_rgba(8,_112,_184,_0.07)] border border-slate-100 overflow-hidden">

                    <div class="p-8 lg:p-10 grid grid-cols-1 lg:grid-cols-12 gap-10">

                        <div class="lg:col-span-4 flex flex-col items-center text-center space-y-6 border-b lg:border-b-0 lg:border-r border-slate-100 pb-8 lg:pb-0 lg:pr-8">

                            <div class="relative group">
                                <div class="w-48 h-48 rounded-full p-1 border-4 border-slate-50 shadow-xl overflow-hidden bg-slate-50 relative flex items-center justify-center">
                                    <img v-if="previewPhoto" :src="previewPhoto" class="w-full h-full object-cover rounded-full" />
                                    <UserIcon v-else class="w-20 h-20 text-slate-300"/>

                                    <div class="absolute inset-0 bg-black/30 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity duration-300 rounded-full">
                                        <CameraIcon class="w-10 h-10 text-white"/>
                                    </div>
                                </div>
                                <input type="file" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer rounded-full" @change="handlePhoto" accept="image/*">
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
                                    Assigning the correct role is critical for system security and access control.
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
                                        <input v-model="form.name" type="text" class="input-field" required placeholder="e.g. Dr. Sarah Smith">
                                        <InputError :message="form.errors.name" class="mt-1" />
                                    </div>
                                    <div>
                                        <label class="label">Email Address</label>
                                        <input v-model="form.email" type="email" class="input-field" required placeholder="staff@hospital.com">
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
                                    <div class="md:col-span-2">
                                        <label class="label text-indigo-900">Years of Experience</label>
                                        <input v-model="form.experience_years" type="number" min="0" step="0.5" class="input-field bg-white border-indigo-200 focus:border-indigo-500" placeholder="0">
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
                                            <label class="label">Password</label>
                                            <input v-model="form.password" type="password" class="input-field bg-white" required placeholder="Strong password">
                                            <InputError :message="form.errors.password" class="mt-1" />
                                        </div>
                                        <div>
                                            <label class="label">Confirm Password</label>
                                            <input v-model="form.password_confirmation" type="password" class="input-field bg-white" required placeholder="Retype password">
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
                            <CheckBadgeIcon class="w-5 h-5 mr-2"/> Create Account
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
/* Ensure disabled select state looks correct */
select.input-field {
    @apply pr-8;
}
</style>
