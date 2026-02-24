<script setup>
import { ref, watch, onMounted } from 'vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import {
    CloudArrowUpIcon,
    PhotoIcon,
    DocumentTextIcon,
    ArrowLeftIcon,
    XMarkIcon,
    ComputerDesktopIcon,
    ArrowPathIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    orderItem: Object,
    templates: Array,
});

const form = useForm({
    radiology_template_id: '',
    report_text: '',
    sections: [], // { title: '', content: '' }
    modality: '',
    study_instance_uid: '',
    images: [],
});

const imagePreviews = ref([]);
const isSimulatingDevice = ref(false);

// Template Change Handler
const onTemplateChange = () => {
    if (!form.radiology_template_id) return;
    const template = props.templates.find(t => t.id === form.radiology_template_id);
    if (template) {
        form.modality = template.modality;
        form.report_text = template.content;
        form.sections = template.sections ? JSON.parse(JSON.stringify(template.sections)) : [];
    }
};

// Image Upload Handler
const handleFileUpload = (event) => {
    const files = Array.from(event.target.files);
    addFiles(files);
};

const addFiles = (files) => {
    files.forEach(file => {
        form.images.push(file);

        // Preview Logic
        const reader = new FileReader();
        reader.onload = (e) => {
            imagePreviews.value.push({
                name: file.name,
                url: e.target.result,
                isDicom: file.name.toLowerCase().endsWith('.dcm')
            });
        };
        reader.readAsDataURL(file);
    });
};

const removeImage = (index) => {
    form.images.splice(index, 1);
    imagePreviews.value.splice(index, 1);
};

// Device Simulation
const simulateDeviceFetch = () => {
    isSimulatingDevice.value = true;
    setTimeout(() => {
        // Mock fetching data
        form.study_instance_uid = '1.2.840.113619.2.55.3.4271045733.996';
        alert('Connected to X-Ray Device. Study UID fetched.');
        isSimulatingDevice.value = false;
    }, 1500);
};

const submit = () => {
    form.post(route('radiology.report.store', props.orderItem.id), {
        forceFormData: true,
    });
};
</script>

<template>
    <Head title="Write Radiology Report" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-slate-50 flex flex-col">

            <!-- Header -->
            <div class="bg-white border-b px-6 py-4 flex justify-between items-center shadow-sm sticky top-0 z-20">
                <div class="flex items-center gap-4">
                    <Link :href="route('radiology.index')" class="p-2 rounded-lg hover:bg-slate-100 transition text-slate-500">
                        <ArrowLeftIcon class="w-5 h-5"/>
                    </Link>
                    <div>
                        <h1 class="text-xl font-black text-slate-800 tracking-tight">Radiology Reporting</h1>
                        <p class="text-slate-500 text-sm font-medium flex items-center gap-2">
                            <span>{{ orderItem.order.patient.first_name }} {{ orderItem.order.patient.last_name }}</span>
                            <span class="w-1 h-1 rounded-full bg-slate-300"></span>
                            <span class="font-bold text-indigo-600">{{ orderItem.service.name }}</span>
                        </p>
                    </div>
                </div>
                <div class="flex gap-3">
                    <SecondaryButton @click="simulateDeviceFetch" :disabled="isSimulatingDevice">
                        <ArrowPathIcon class="w-4 h-4 mr-2" :class="{'animate-spin': isSimulatingDevice}"/>
                        Fetch from Device
                    </SecondaryButton>
                    <PrimaryButton @click="submit" :disabled="form.processing">
                        Finalize Report
                    </PrimaryButton>
                </div>
            </div>

            <div class="flex-1 flex overflow-hidden">

                <!-- Left: Editor -->
                <div class="w-2/3 overflow-y-auto p-8 custom-scrollbar">

                    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 mb-6">
                        <div class="grid grid-cols-2 gap-6 mb-6">
                            <div>
                                <InputLabel value="Select Template" class="mb-1" />
                                <select v-model="form.radiology_template_id" @change="onTemplateChange" class="w-full rounded-xl border-slate-200 focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="" disabled>Choose a template...</option>
                                    <option v-for="t in templates" :key="t.id" :value="t.id">{{ t.name }} ({{ t.modality }})</option>
                                </select>
                            </div>
                            <div>
                                <InputLabel value="Modality" class="mb-1" />
                                <TextInput v-model="form.modality" class="w-full" placeholder="e.g. X-Ray, CT" />
                            </div>
                        </div>

                        <!-- Dynamic Sections -->
                        <div v-if="form.sections.length > 0" class="space-y-6">
                            <div v-for="(section, idx) in form.sections" :key="idx" class="bg-slate-50 p-4 rounded-xl border border-slate-100">
                                <InputLabel :value="section.title" class="mb-2 text-slate-700 font-bold uppercase text-xs tracking-wider"/>
                                <textarea v-model="section.content" rows="3" class="w-full rounded-xl border-slate-200 bg-white focus:ring-indigo-500 focus:border-indigo-500 text-sm"></textarea>
                            </div>
                        </div>

                        <!-- Fallback Text Area -->
                        <div v-else>
                            <InputLabel value="Report Findings & Impression" class="mb-2" />
                            <textarea v-model="form.report_text" rows="15" class="w-full rounded-xl border-slate-200 focus:ring-indigo-500 focus:border-indigo-500 text-sm leading-relaxed p-4" placeholder="Type report here..."></textarea>
                        </div>
                    </div>

                </div>

                <!-- Right: Images -->
                <div class="w-1/3 bg-slate-100 border-l border-slate-200 overflow-y-auto p-6 flex flex-col custom-scrollbar">

                    <div class="mb-6">
                        <h3 class="font-bold text-slate-700 mb-4 flex items-center">
                            <PhotoIcon class="w-5 h-5 mr-2 text-slate-400"/> Attached Images
                        </h3>

                        <!-- Dropzone -->
                        <label class="block w-full h-32 border-2 border-dashed border-slate-300 rounded-2xl flex flex-col items-center justify-center cursor-pointer hover:border-indigo-400 hover:bg-indigo-50 transition bg-white">
                            <CloudArrowUpIcon class="w-8 h-8 text-slate-400 mb-2"/>
                            <span class="text-xs font-bold text-slate-500 uppercase">Click or Drop Images</span>
                            <input type="file" multiple @change="handleFileUpload" class="hidden" accept="image/*,.dcm">
                        </label>
                    </div>

                    <!-- Previews -->
                    <div class="space-y-4">
                        <div v-for="(img, idx) in imagePreviews" :key="idx" class="relative group bg-white p-2 rounded-xl shadow-sm border border-slate-200">
                            <button @click="removeImage(idx)" class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full p-1 opacity-0 group-hover:opacity-100 transition shadow-sm z-10">
                                <XMarkIcon class="w-3 h-3"/>
                            </button>

                            <div v-if="img.isDicom" class="h-32 bg-gray-900 rounded-lg flex items-center justify-center text-white flex-col">
                                <ComputerDesktopIcon class="w-8 h-8 opacity-50 mb-2"/>
                                <span class="text-[10px] font-mono">DICOM FILE</span>
                                <span class="text-[10px] opacity-60">{{ img.name }}</span>
                            </div>
                            <img v-else :src="img.url" class="w-full h-auto rounded-lg" />

                            <div class="mt-2 px-1">
                                <p class="text-xs truncate font-medium text-slate-600">{{ img.name }}</p>
                            </div>
                        </div>
                    </div>

                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar { width: 6px; }
.custom-scrollbar::-webkit-scrollbar-thumb { @apply bg-slate-300 rounded-full; }
</style>
