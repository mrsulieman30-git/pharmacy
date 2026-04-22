<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { CogIcon, BuildingOfficeIcon, ReceiptRefundIcon, ShieldCheckIcon, BeakerIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
    settings: Object,
});

const activeTab = ref('general');

const form = useForm({
    // General
    hospital_name: props.settings.hospital_name || '',
    hospital_address: props.settings.hospital_address || '',
    hospital_phone: props.settings.hospital_phone || '',
    hospital_email: props.settings.hospital_email || '',
    hospital_website: props.settings.hospital_website || '',
    hospital_slogan: props.settings.hospital_slogan || '',
    hospital_logo: null,

    // Financial
    // Financial
    currency_symbol: props.settings.currency_symbol || '$',
    tax_rate: props.settings.tax_rate || '0',
    invoice_prefix: props.settings.invoice_prefix || 'INV-',
    payment_methods: JSON.parse(props.settings.payment_methods || '["Cash", "Credit Card", "Insurance", "Mobile Money"]'),
    payment_terms: props.settings.payment_terms || 'Due on receipt',
    allow_credit: props.settings.allow_credit || 'no',

    // Lab & Clinical
    lab_report_prefix: props.settings.lab_report_prefix || 'LAB-',
    lab_director_name: props.settings.lab_director_name || '',
    lab_director_credentials: props.settings.lab_director_credentials || '',
    auto_verify_normal_labs: props.settings.auto_verify_normal_labs || 'no',
    prescription_validity_days: props.settings.prescription_validity_days || '30',

    // System
    timezone: props.settings.timezone || 'UTC',
    date_format: props.settings.date_format || 'Y-m-d',
    time_format: props.settings.time_format || 'H:i',
    pagination_limit: props.settings.pagination_limit || '15',
    enable_patient_portal: props.settings.enable_patient_portal || 'yes',
    maintenance_mode: props.settings.maintenance_mode || 'no',
    '2fa_enabled': props.settings['2fa_enabled'] || '0',

    // CBC Specific
    lab_cbc_analyzer_type: props.settings.lab_cbc_analyzer_type || '5-part',
    lab_cbc_enabled_params: JSON.parse(props.settings.lab_cbc_enabled_params || '["RBC", "WBC", "Hb", "Hct", "MCV", "MCH", "MCHC", "Platelets", "RDW-CV", "Neutrophils %", "Lymphocytes %", "Monocytes %", "Eosinophils %", "Basophils %"]')
});

const newMethod = ref('');
const addMethod = () => {
    const val = newMethod.value.trim();
    if (val && !form.payment_methods.includes(val)) {
        form.payment_methods.push(val);
        newMethod.value = '';
    }
};

const logoPreview = ref(props.settings.hospital_logo ? `/storage/${props.settings.hospital_logo}` : null);

const handleLogoUpload = (e) => {
    const file = e.target.files[0];
    if (file) {
        form.hospital_logo = file;
        logoPreview.value = URL.createObjectURL(file);
    }
};

const submit = () => {
    form.post(route('admin.settings.update'), {
        preserveScroll: true,
        forceFormData: true,
    });
};
</script>

<template>
    <Head title="System Settings" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Master Configuration</h2>
        </template>

        <div class="py-8 max-w-7xl mx-auto sm:px-6 lg:px-8 flex gap-8">

            <!-- Settings Sidebar -->
            <div class="w-64 shrink-0">
                <nav class="space-y-1">
                    <button @click="activeTab='general'" :class="activeTab==='general'?'bg-indigo-50 text-indigo-700':'text-gray-600 hover:bg-gray-50'" class="w-full flex items-center px-4 py-3 text-sm font-medium rounded-xl transition">
                        <BuildingOfficeIcon class="w-5 h-5 mr-3"/> General Information
                    </button>
                    <button @click="activeTab='finance'" :class="activeTab==='finance'?'bg-indigo-50 text-indigo-700':'text-gray-600 hover:bg-gray-50'" class="w-full flex items-center px-4 py-3 text-sm font-medium rounded-xl transition">
                        <ReceiptRefundIcon class="w-5 h-5 mr-3"/> Billing & Finance
                    </button>
                    <button @click="activeTab='clinical'" :class="activeTab==='clinical'?'bg-indigo-50 text-indigo-700':'text-gray-600 hover:bg-gray-50'" class="w-full flex items-center px-4 py-3 text-sm font-medium rounded-xl transition">
                        <BeakerIcon class="w-5 h-5 mr-3"/> Clinical & Lab
                    </button>
                    <button @click="activeTab='system'" :class="activeTab==='system'?'bg-indigo-50 text-indigo-700':'text-gray-600 hover:bg-gray-50'" class="w-full flex items-center px-4 py-3 text-sm font-medium rounded-xl transition">
                        <CogIcon class="w-5 h-5 mr-3"/> System Behavior
                    </button>
                </nav>
            </div>

            <!-- Settings Content -->
            <div class="flex-1 bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                <form @submit.prevent="submit" class="divide-y divide-gray-100">

                    <!-- General Settings -->
                    <div v-show="activeTab==='general'" class="p-8 space-y-6">
                        <h3 class="text-lg font-black text-gray-900 mb-4">Facility Information</h3>

                        <div class="flex items-start gap-6 mb-6 pb-6 border-b border-gray-100">
                            <div class="shrink-0">
                                <div class="w-32 h-32 border-2 border-dashed border-gray-300 rounded-xl flex items-center justify-center bg-gray-50 overflow-hidden relative group">
                                    <img v-if="logoPreview" :src="logoPreview" class="w-full h-full object-contain p-2"/>
                                    <div v-else class="text-gray-400 text-xs text-center p-4">No Logo<br>Upload PNG/JPG</div>
                                    <input type="file" @change="handleLogoUpload" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" accept="image/*">
                                    <div class="absolute inset-x-0 bottom-0 bg-black/50 text-white text-[10px] text-center py-1 opacity-0 group-hover:opacity-100 transition pointer-events-none">Change</div>
                                </div>
                            </div>
                            <div class="flex-1 space-y-4">
                                <div><InputLabel value="Hospital / Clinic Name" /><TextInput v-model="form.hospital_name" class="mt-1 block w-full" /></div>
                                <div><InputLabel value="Slogan / Tagline" /><TextInput v-model="form.hospital_slogan" class="mt-1 block w-full" placeholder="e.g. Caring for life" /></div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-6">
                            <div class="col-span-2"><InputLabel value="Official Address" /><textarea v-model="form.hospital_address" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" rows="2"></textarea></div>
                            <div><InputLabel value="Primary Phone" /><TextInput v-model="form.hospital_phone" class="mt-1 block w-full" /></div>
                            <div><InputLabel value="Support Email" /><TextInput v-model="form.hospital_email" class="mt-1 block w-full" /></div>
                            <div><InputLabel value="Website URL" /><TextInput v-model="form.hospital_website" class="mt-1 block w-full" /></div>
                        </div>
                    </div>

                    <!-- Finance Settings -->
                    <div v-show="activeTab==='finance'" class="p-8 space-y-6">
                        <h3 class="text-lg font-black text-gray-900 mb-4">Financial Configuration</h3>
                        <div class="grid grid-cols-2 gap-6">
                            <div><InputLabel value="Default Currency Symbol" /><TextInput v-model="form.currency_symbol" class="mt-1 block w-full" placeholder="$" /></div>
                            <div><InputLabel value="Standard Tax Rate (%)" /><TextInput v-model="form.tax_rate" type="number" step="0.01" class="mt-1 block w-full" /></div>
                            <div><InputLabel value="Invoice Prefix" /><TextInput v-model="form.invoice_prefix" class="mt-1 block w-full" placeholder="INV-" /></div>
                            <div>
                                <InputLabel value="Allow Credit/Unpaid Bills" />
                                <select v-model="form.allow_credit" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    <option value="yes">Yes</option>
                                    <option value="no">No</option>
                                </select>
                            </div>
                            <div class="col-span-2">
                                <InputLabel value="Accepted Payment Methods" />
                                <div class="mt-2 p-4 bg-gray-50 rounded-xl border border-gray-200">
                                    <div class="flex flex-wrap gap-2 mb-4">
                                        <div v-for="(method, idx) in form.payment_methods" :key="idx" class="flex items-center px-3 py-1 bg-indigo-100 text-indigo-700 rounded-lg font-bold text-sm">
                                            {{ method }}
                                            <button @click.prevent="form.payment_methods.splice(idx, 1)" class="ml-2 hover:text-indigo-900">&times;</button>
                                        </div>
                                    </div>
                                    <div class="flex gap-2">
                                        <TextInput v-model="newMethod" @keyup.enter.prevent="addMethod" class="flex-1 text-sm pt-2 pb-2 h-10" placeholder="Type and press Enter to add method (e.g. PayPal, Bank Transfer)" />
                                        <button @click.prevent="addMethod" class="px-4 bg-indigo-600 text-white rounded-lg text-sm font-bold hover:bg-indigo-700 h-10">Add</button>
                                    </div>
                                </div>
                            </div>
                            <div class="col-span-2"><InputLabel value="Default Payment Terms (Invoice Footer)" /><textarea v-model="form.payment_terms" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" rows="2"></textarea></div>
                        </div>
                    </div>

                    <!-- Clinical Settings -->
                    <div v-show="activeTab==='clinical'" class="p-8 space-y-6">
                        <h3 class="text-lg font-black text-gray-900 mb-4">Clinical Defaults</h3>
                        <div class="grid grid-cols-2 gap-6">
                            <div class="col-span-2 border-b border-gray-100 pb-4 mb-2"><h4 class="font-bold text-sm text-gray-700">Laboratory Options</h4></div>
                            <div><InputLabel value="Lab Report Prefix" /><TextInput v-model="form.lab_report_prefix" class="mt-1 block w-full" placeholder="LAB-" /></div>
                            <div>
                                <InputLabel value="Auto-Verify Normal Results" />
                                <select v-model="form.auto_verify_normal_labs" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    <option value="no">Disabled (Manual Verification Required)</option>
                                    <option value="yes">Enabled</option>
                                </select>
                            </div>
                            <div><InputLabel value="Lab Director Name" /><TextInput v-model="form.lab_director_name" class="mt-1 block w-full" /></div>
                            <div><InputLabel value="Lab Director Credentials" /><TextInput v-model="form.lab_director_credentials" class="mt-1 block w-full" placeholder="MD, PhD" /></div>

                            <div class="col-span-2 border-b border-gray-100 pb-4 mb-2 mt-4"><h4 class="font-bold text-sm text-gray-700 italic underline">CBC Analyzer & Parameters</h4></div>
                            <div>
                                <InputLabel value="CBC Analyzer Type" />
                                <select v-model="form.lab_cbc_analyzer_type" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                                    <option value="3-part">3-Part (WBC, Lym, Mid, Gran)</option>
                                    <option value="5-part">5-Part (WBC, Lym, Mon, Eos, Bas, Neu)</option>
                                </select>
                                <p class="text-[10px] text-gray-500 mt-1">3-Part mode will automatically distribute 'Mid' cells into Monocytes/Eosinophils.</p>
                            </div>
                            <div class="col-span-2">
                                <InputLabel value="Enabled Optional CBC Parameters" />
                                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-2 p-4 bg-gray-50 rounded-xl border border-gray-100">
                                    <label v-for="param in ['RDW-SD', 'MPV', 'NRBCs', 'Reticulocytes', 'Blasts']" :key="param" class="flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" :value="param" v-model="form.lab_cbc_enabled_params" class="rounded text-indigo-600 focus:ring-indigo-500">
                                        <span class="text-xs font-bold text-gray-600">{{ param }}</span>
                                    </label>
                                </div>
                            </div>

                            <div class="col-span-2 border-b border-gray-100 pb-4 mb-2 mt-4"><h4 class="font-bold text-sm text-gray-700">Pharmacy Options</h4></div>
                            <div><InputLabel value="Prescription Validity (Days)" /><TextInput v-model="form.prescription_validity_days" type="number" class="mt-1 block w-full" /></div>
                        </div>
                    </div>

                    <!-- System Settings -->
                    <div v-show="activeTab==='system'" class="p-8 space-y-6">
                        <h3 class="text-lg font-black text-gray-900 mb-4">System Parameters</h3>
                        <div class="grid grid-cols-2 gap-6">
                            <div>
                                <InputLabel value="Timezone" />
                                <select v-model="form.timezone" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    <option value="UTC">UTC</option>
                                    <option value="America/New_York">Eastern Time (ET)</option>
                                    <option value="Europe/London">London (GMT)</option>
                                    <option value="Asia/Riyadh">Riyadh (AST)</option>
                                    <option value="Asia/Dubai">Dubai (AST)</option>
                                </select>
                            </div>
                            <div><InputLabel value="Pagination Limit (Rows/Page)" /><TextInput v-model="form.pagination_limit" type="number" class="mt-1 block w-full" /></div>

                            <div class="col-span-2 border-b border-gray-100 pb-4 mb-2 mt-4"><h4 class="font-bold text-sm text-gray-700">Feature Toggles</h4></div>

                            <div>
                                <InputLabel value="Patient Portal Access" />
                                <select v-model="form.enable_patient_portal" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    <option value="yes">Active</option>
                                    <option value="no">Disabled</option>
                                </select>
                            </div>

                             <div>
                                <InputLabel value="Maintenance Mode" />
                                <select v-model="form.maintenance_mode" class="mt-1 block w-full border-red-300 text-red-700 focus:border-red-500 focus:ring-red-500 rounded-md shadow-sm">
                                    <option value="no">Off (System Live)</option>
                                    <option value="yes">On (Lockout Users)</option>
                                </select>
                            </div>

                            <div>
                                <InputLabel value="Two-Factor Authentication (2FA)" />
                                <select v-model="form['2fa_enabled']" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    <option value="0">Disabled</option>
                                    <option value="1">Enabled (Require Email PIN)</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="p-6 bg-gray-50 flex justify-end">
                        <PrimaryButton :class="{ 'opacity-50': form.processing }" :disabled="form.processing" class="px-8 py-3">
                            <span v-if="form.processing">Saving...</span>
                            <span v-else>Save Configuration</span>
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
