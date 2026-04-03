<script setup>
import { ref, computed } from 'vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { 
    PlusIcon, 
    PencilSquareIcon, 
    TrashIcon, 
    MagnifyingGlassIcon,
    XMarkIcon,
    DocumentDuplicateIcon
} from '@heroicons/vue/24/outline';

const props = defineProps({
    templates: Array
});

const searchQuery = ref('');
const selectedCategory = ref('All');
const showModal = ref(false);
const isEditing = ref(false);
const currentTemplateId = ref(null);

const categories = computed(() => {
    const cats = new Set(props.templates.map(t => t.category).filter(Boolean));
    return ['All', 'General', 'Laboratory', 'Radiology', 'Pharmacy', 'Consultation', 'IPD', 'Emergency', ...cats];
});

const filteredTemplates = computed(() => {
    return props.templates.filter(t => {
        const matchesSearch = t.title.toLowerCase().includes(searchQuery.value.toLowerCase()) || 
                              t.content.toLowerCase().includes(searchQuery.value.toLowerCase());
        const matchesCategory = selectedCategory.value === 'All' || t.category === selectedCategory.value;
        return matchesSearch && matchesCategory;
    });
});

const form = useForm({
    title: '',
    content: '',
    category: 'General',
    shortcut: '',
    is_active: true
});

const openModal = (template = null) => {
    if (template) {
        isEditing.value = true;
        currentTemplateId.value = template.id;
        form.title = template.title;
        form.content = template.content;
        form.category = template.category || 'General';
        form.shortcut = template.shortcut || '';
        form.is_active = template.is_active;
    } else {
        isEditing.value = false;
        currentTemplateId.value = null;
        form.reset();
        form.category = selectedCategory.value !== 'All' ? selectedCategory.value : 'General';
    }
    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
    form.reset();
    form.clearErrors();
};

const submitForm = () => {
    if (isEditing.value) {
        form.put(route('system-templates.update', currentTemplateId.value), {
            onSuccess: () => closeModal()
        });
    } else {
        form.post(route('system-templates.store'), {
            onSuccess: () => closeModal()
        });
    }
};

const deleteTemplate = (id) => {
    if (confirm('Are you sure you want to delete this template?')) {
        router.delete(route('system-templates.destroy', id));
    }
};
</script>

<template>
    <Head title="System Templates" />

    <AuthenticatedLayout>
        <template #header>
            Global Templates Center
        </template>

        <div class="max-w-7xl mx-auto py-6">
            
            <!-- Controls -->
            <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex-1 flex items-center gap-4">
                    <div class="relative w-full max-w-md">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <MagnifyingGlassIcon class="h-5 w-5 text-gray-400" />
                        </div>
                        <input
                            v-model="searchQuery"
                            type="text"
                            class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-xl bg-white shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm transition-all"
                            placeholder="Search templates..."
                        />
                    </div>
                </div>
                <div class="flex items-center gap-3 w-full md:w-auto overflow-x-auto pb-1 no-scrollbar">
                    <button 
                        v-for="cat in categories" 
                        :key="cat"
                        @click="selectedCategory = cat"
                        :class="[
                            selectedCategory === cat ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-50',
                            'px-4 py-2 rounded-xl text-sm font-medium border border-gray-200 shadow-sm transition-colors whitespace-nowrap'
                        ]"
                    >
                        {{ cat }}
                    </button>
                </div>
                <div>
                    <button @click="openModal()" class="flex items-center px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-xl shadow-[0_4px_12px_rgba(79,70,229,0.3)] hover:shadow-[0_6px_16px_rgba(79,70,229,0.4)] hover:-translate-y-0.5 transition-all">
                        <PlusIcon class="h-5 w-5 mr-2" />
                        Create Template
                    </button>
                </div>
            </div>

            <!-- Grid -->
            <div v-if="filteredTemplates.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div v-for="template in filteredTemplates" :key="template.id" class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_4px_24px_rgba(0,0,0,0.02)] hover:shadow-[0_8px_32px_rgba(0,0,0,0.04)] transition-all group flex flex-col">
                    <div class="flex justify-between items-start mb-3">
                        <h3 class="font-bold text-gray-900 group-hover:text-indigo-600 transition-colors">{{ template.title }}</h3>
                        <div class="flex items-center gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                            <button @click="openModal(template)" class="p-1.5 text-blue-500 hover:bg-blue-50 rounded-lg transition-colors">
                                <PencilSquareIcon class="h-4 w-4" />
                            </button>
                            <button @click="deleteTemplate(template.id)" class="p-1.5 text-red-500 hover:bg-red-50 rounded-lg transition-colors">
                                <TrashIcon class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                    
                    <div class="flex items-center gap-2 mb-3">
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-indigo-50 text-indigo-600">
                            {{ template.category || 'General' }}
                        </span>
                        <span v-if="template.shortcut" class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-gray-100 text-gray-600 font-mono">
                            {{ template.shortcut }}
                        </span>
                        <span v-if="!template.is_active" class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-red-50 text-red-600">
                            INACTIVE
                        </span>
                    </div>

                    <div class="flex-1 bg-gray-50/50 rounded-xl p-3 border border-gray-100">
                        <p class="text-sm text-gray-600 line-clamp-4 whitespace-pre-wrap font-mono text-[13px] leading-relaxed">{{ template.content }}</p>
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div v-else class="text-center py-20 bg-white rounded-3xl border border-dashed border-gray-300">
                <DocumentDuplicateIcon class="mx-auto h-12 w-12 text-gray-300 mb-3" />
                <h3 class="text-lg font-medium text-gray-900">No templates found</h3>
                <p class="text-sm text-gray-500 mt-1">Get started by creating a new text template.</p>
                <button @click="openModal()" class="mt-4 inline-flex items-center px-4 py-2 bg-indigo-50 text-indigo-700 text-sm font-medium rounded-xl hover:bg-indigo-100 transition-colors">
                    <PlusIcon class="h-5 w-5 mr-2" />
                    Create Template
                </button>
            </div>
        </div>

        <!-- Create/Edit Modal -->
        <div v-if="showModal" class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-gray-900/40 backdrop-blur-sm transition-opacity" @click="closeModal"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                
                <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full">
                    <form @submit.prevent="submitForm">
                        <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4 border-b border-gray-100">
                            <div class="flex items-center justify-between mb-5">
                                <h3 class="text-xl font-bold text-gray-900" id="modal-title">
                                    {{ isEditing ? 'Edit Template' : 'Create New Template' }}
                                </h3>
                                <button type="button" @click="closeModal" class="text-gray-400 hover:text-gray-500 bg-gray-50 p-1.5 rounded-full transition-colors">
                                    <XMarkIcon class="h-6 w-6" />
                                </button>
                            </div>
                            
                            <div class="space-y-5">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-bold text-gray-700 mb-1">Title <span class="text-red-500">*</span></label>
                                        <input type="text" v-model="form.title" class="block w-full border-gray-300 rounded-xl shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm bg-gray-50" placeholder="E.g., Normal Chest X-Ray" required>
                                        <div v-if="form.errors.title" class="text-red-500 text-xs mt-1">{{ form.errors.title }}</div>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-bold text-gray-700 mb-1">Category</label>
                                        <select v-model="form.category" class="block w-full border-gray-300 rounded-xl shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm bg-gray-50">
                                            <option value="General">General</option>
                                            <option value="Laboratory">Laboratory</option>
                                            <option value="Radiology">Radiology</option>
                                            <option value="Pharmacy">Pharmacy</option>
                                            <option value="Consultation">Consultation</option>
                                            <option value="IPD">IPD</option>
                                            <option value="Emergency">Emergency</option>
                                        </select>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-sm font-bold text-gray-700 mb-1">Content <span class="text-red-500">*</span></label>
                                    <textarea v-model="form.content" rows="6" class="block w-full border-gray-300 rounded-xl shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm font-mono text-[13px] bg-gray-50" placeholder="Type the template text here..." required></textarea>
                                    <div v-if="form.errors.content" class="text-red-500 text-xs mt-1">{{ form.errors.content }}</div>
                                    <p class="text-xs text-gray-500 mt-2">This text will be injected into textareas where templates are supported.</p>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-bold text-gray-700 mb-1">Shortcut / Tag (Optional)</label>
                                        <input type="text" v-model="form.shortcut" class="block w-full border-gray-300 rounded-xl shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm bg-gray-50 font-mono text-xs" placeholder="e.g., /normal-cxr">
                                    </div>
                                    <div class="flex items-center pt-6">
                                        <div class="flex items-center h-5">
                                            <input id="is_active" v-model="form.is_active" type="checkbox" class="focus:ring-indigo-500 h-4 w-4 text-indigo-600 border-gray-300 rounded">
                                        </div>
                                        <div class="ml-3 text-sm">
                                            <label for="is_active" class="font-medium text-gray-700">Active</label>
                                            <p class="text-gray-500 text-xs">Users can see and insert this template</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="bg-gray-50 rounded-b-2xl px-4 py-4 sm:px-6 sm:flex sm:flex-row-reverse border-t border-gray-100">
                            <button type="submit" :disabled="form.processing" class="w-full inline-flex justify-center rounded-xl border border-transparent shadow-sm px-6 py-2 bg-indigo-600 text-base font-medium text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:ml-3 sm:w-auto sm:text-sm transition-colors disabled:opacity-50">
                                {{ isEditing ? 'Save Changes' : 'Create Template' }}
                            </button>
                            <button type="button" @click="closeModal" class="mt-3 w-full inline-flex justify-center rounded-xl border border-gray-300 shadow-sm px-6 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm transition-colors">
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
