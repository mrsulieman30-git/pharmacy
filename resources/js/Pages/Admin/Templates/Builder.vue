<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { PlusIcon, TrashIcon, Bars3Icon } from '@heroicons/vue/24/outline';

const props = defineProps({
    template: Object, // If editing
});

const form = useForm({
    name: props.template?.name || '',
    type: props.template?.type || 'Clinical Note',
    is_active: props.template?.is_active ?? true,
    fields: props.template?.fields || [
        { label: 'Chief Complaint', type: 'textarea', options: '', is_required: true }
    ],
});

const addField = () => {
    form.fields.push({ label: '', type: 'text', options: '', is_required: false });
};

const removeField = (index) => {
    form.fields.splice(index, 1);
};

const submit = () => {
    if (props.template) {
        form.put(route('templates.update', props.template.id));
    } else {
        form.post(route('templates.store'));
    }
};
</script>

<template>
    <Head title="Template Builder" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ template ? 'Edit Template' : 'Create Clinical Template' }}
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <form @submit.prevent="submit" class="bg-white shadow rounded-lg overflow-hidden">

                    <div class="p-6 bg-gray-50 border-b border-gray-200 grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <InputLabel value="Template Name" />
                            <TextInput v-model="form.name" type="text" class="mt-1 block w-full" placeholder="e.g. General Consultation" required />
                        </div>
                        <div>
                            <InputLabel value="Type" />
                            <select v-model="form.type" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                                <option>Clinical Note</option>
                                <option>Discharge Summary</option>
                                <option>Operative Note</option>
                            </select>
                        </div>
                    </div>

                    <div class="p-6 space-y-4">
                        <h3 class="text-lg font-medium text-gray-900">Form Fields</h3>
                        <p class="text-sm text-gray-500 mb-4">Define the fields doctors will see when using this template.</p>

                        <div v-for="(field, index) in form.fields" :key="index" class="flex items-start gap-3 p-4 border rounded-lg bg-gray-50 group">
                            <div class="mt-3 cursor-move text-gray-400">
                                <Bars3Icon class="w-5 h-5"/>
                            </div>

                            <div class="flex-1 grid grid-cols-1 md:grid-cols-3 gap-3">
                                <div>
                                    <InputLabel value="Label" />
                                    <TextInput v-model="field.label" type="text" class="w-full" placeholder="e.g. Temperature" required />
                                </div>
                                <div>
                                    <InputLabel value="Input Type" />
                                    <select v-model="field.type" class="w-full border-gray-300 rounded-md shadow-sm">
                                        <option value="text">Single Line Text</option>
                                        <option value="textarea">Paragraph / Text Area</option>
                                        <option value="number">Number</option>
                                        <option value="dropdown">Dropdown Selection</option>
                                        <option value="checkbox">Checkbox (Yes/No)</option>
                                    </select>
                                </div>
                                <div v-if="field.type === 'dropdown'">
                                    <InputLabel value="Options (Comma separated)" />
                                    <TextInput v-model="field.options" type="text" class="w-full" placeholder="e.g. Mild, Moderate, Severe" />
                                </div>
                            </div>

                            <button type="button" @click="removeField(index)" class="mt-3 text-red-500 hover:text-red-700 p-1">
                                <TrashIcon class="w-5 h-5"/>
                            </button>
                        </div>

                        <button type="button" @click="addField" class="w-full py-3 border-2 border-dashed border-gray-300 rounded-lg text-gray-500 hover:border-indigo-500 hover:text-indigo-600 flex justify-center items-center transition">
                            <PlusIcon class="w-5 h-5 mr-2"/> Add Field
                        </button>
                    </div>

                    <div class="px-6 py-4 bg-gray-50 border-t border-gray-200 flex justify-end gap-3">
                        <Link :href="route('templates.index')" class="px-4 py-2 bg-white border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">Cancel</Link>
                        <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                            Save Template
                        </PrimaryButton>
                    </div>

                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
