<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import Pagination from '@/Components/Pagination.vue';
import {
    PencilIcon,
    TrashIcon,
    PlusIcon,
    MagnifyingGlassIcon,
    ExclamationTriangleIcon,
    XMarkIcon,
    SwatchIcon,
    BeakerIcon,
    CurrencyDollarIcon // Added
} from '@heroicons/vue/24/solid';
import { computed, ref, watch } from 'vue';
import { debounce } from 'lodash';

const props = defineProps({
    labTests: Object,
    filters: Object
});

const search = ref(props.filters.search || '');
const page = usePage();

// Delete Modal State
const showDeleteModal = ref(false);
const itemToDeleteId = ref(null);

// Backend Error State
const showBackendErrorModal = ref(false);
const backendErrorMessage = ref('');

// Permission check
const canModify = computed(() => {
    const role = (page.props.auth.user.role || '').toLowerCase();
    return role === 'admin' || role === 'lab_manager';
});

// Watch for backend errors
watch(() => page.props.errors, (newErrors) => {
    if (newErrors.deletion_error) {
        backendErrorMessage.value = newErrors.deletion_error;
        showBackendErrorModal.value = true;
        showDeleteModal.value = false;
    }
}, { deep: true });

watch(search, debounce((value) => {
    router.get(route('test-catalogue.index'), { search: value }, {
        preserveState: true,
        preserveScroll: true,
    });
}, 300));

// --- Delete Logic ---
const confirmDelete = (id) => {
    itemToDeleteId.value = id;
    showDeleteModal.value = true;
};

const proceedDelete = () => {
    if (itemToDeleteId.value) {
        router.delete(route('test-catalogue.destroy', itemToDeleteId.value), {
            onFinish: () => {
                showDeleteModal.value = false;
                itemToDeleteId.value = null;
            },
            onError: (errors) => {
                if (errors.deletion_error) {
                    backendErrorMessage.value = errors.deletion_error;
                    showBackendErrorModal.value = true;
                }
            }
        });
    }
};

const closeBackendError = () => {
    showBackendErrorModal.value = false;
    // Clear error from props to prevent reappearance
    if(page.props.errors) page.props.errors.deletion_error = null;
};
</script>

<template>
    <Head title="Test Catalogue" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Test Catalogue</h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-2xl border border-gray-100">
                    <div class="p-6 bg-white border-b border-gray-200 relative">

                        <div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
                            <div class="relative w-full md:w-80">
                                <input v-model="search" type="text" placeholder="Search tests, code..." class="w-full pl-10 pr-4 py-2.5 border border-gray-300 rounded-xl focus:ring-indigo-500 focus:border-indigo-500 shadow-sm transition">
                                <MagnifyingGlassIcon class="w-5 h-5 text-gray-400 absolute left-3 top-3"/>
                            </div>

                            <div class="flex items-center gap-3">
                                <span class="text-xs font-bold text-gray-500 uppercase tracking-wide mr-2">Total: <span class="text-gray-900">{{ labTests.total }}</span></span>
                                <Link v-if="canModify" :href="route('test-catalogue.create')" class="bg-gray-900 text-white px-5 py-2.5 rounded-xl hover:bg-black flex items-center font-bold text-sm shadow-lg transition transform hover:-translate-y-0.5">
                                    <PlusIcon class="w-4 h-4 mr-2"/> Add New Test
                                </Link>
                            </div>
                        </div>

                        <div class="overflow-x-auto rounded-xl border border-gray-200">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Code</th>
                                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Name</th>
                                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Category</th>
                                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Type</th>
                                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Price</th>
                                        <th class="px-6 py-3.5 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <tr v-for="test in labTests.data" :key="test.id" class="hover:bg-gray-50 transition duration-150">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-mono text-gray-500 bg-gray-50/50 border-r border-gray-100">{{ test.code }}</td>

                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm font-bold text-gray-900">{{ test.name }}</div>
                                            <div v-if="test.specimen_type" class="text-xs text-gray-400 mt-0.5">{{ test.specimen_type }}</div>
                                        </td>

                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-bold bg-gray-100 text-gray-700 border border-gray-200">
                                                {{ test.category }}
                                            </span>
                                        </td>

                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            <span v-if="test.lab_test?.is_panel || test.is_panel" class="bg-indigo-50 text-indigo-700 text-xs px-2.5 py-1 rounded-full font-bold inline-flex items-center border border-indigo-100">
                                                <SwatchIcon class="w-3 h-3 mr-1.5"/> Panel
                                            </span>
                                            <span v-else class="bg-blue-50 text-blue-700 text-xs px-2.5 py-1 rounded-full font-bold inline-flex items-center border border-blue-100">
                                                <BeakerIcon class="w-3 h-3 mr-1.5"/> Single
                                            </span>
                                        </td>

                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-green-700 font-bold">
                                            <div class="flex items-center">
                                                <CurrencyDollarIcon class="w-4 h-4 mr-1 text-green-500"/> {{ test.price }}
                                            </div>
                                        </td>

                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <div v-if="canModify" class="flex justify-end gap-2">
                                                <Link :href="route('test-catalogue.edit', test.id)" class="text-indigo-600 hover:text-indigo-900 p-2 bg-indigo-50 rounded-lg transition hover:bg-indigo-100 border border-transparent hover:border-indigo-200">
                                                    <PencilIcon class="w-4 h-4"/>
                                                </Link>
                                                <button @click="confirmDelete(test.id)" class="text-red-600 hover:text-red-900 p-2 bg-red-50 rounded-lg transition hover:bg-red-100 border border-transparent hover:border-red-200">
                                                    <TrashIcon class="w-4 h-4"/>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr v-if="labTests.data.length === 0">
                                        <td colspan="6" class="px-6 py-12 text-center text-gray-400 italic">
                                            <div class="flex flex-col items-center">
                                                <MagnifyingGlassIcon class="w-12 h-12 mb-3 opacity-20"/>
                                                <p>No tests found matching your search.</p>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-6">
                            <Pagination :links="labTests.links" />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <Teleport to="body">
            <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center perspective-1000" role="dialog">
                <div class="absolute inset-0 bg-gray-900/30 backdrop-blur-sm transition-opacity" @click="showDeleteModal = false"></div>

                <div class="bg-white border border-gray-200 p-6 rounded-2xl shadow-2xl w-96 transform transition-all animate-pop-in relative z-10">
                    <div class="flex flex-col items-center text-center">
                        <div class="bg-red-50 p-4 rounded-full mb-4 border border-red-100">
                            <TrashIcon class="w-8 h-8 text-red-500" />
                        </div>
                        <h3 class="text-lg font-black text-gray-900 mb-2">Delete Definition?</h3>
                        <p class="text-sm text-gray-500 mb-6 leading-relaxed px-4">
                            Are you sure? This action cannot be undone and may affect historical reporting if not archived properly.
                        </p>
                        <div class="flex gap-3 w-full">
                            <button @click="showDeleteModal = false" class="flex-1 px-4 py-2.5 bg-gray-100 text-gray-700 rounded-xl text-sm font-bold hover:bg-gray-200 transition">
                                Cancel
                            </button>
                            <button @click="proceedDelete" class="flex-1 px-4 py-2.5 bg-red-600 text-white rounded-xl text-sm font-bold shadow-lg hover:bg-red-700 transition transform active:scale-95">
                                Delete
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </Teleport>

        <Teleport to="body">
            <div v-if="showBackendErrorModal" class="fixed inset-0 z-50 flex items-center justify-center perspective-1000" aria-modal="true">
                <div class="absolute inset-0 bg-gray-900 bg-opacity-40 backdrop-blur-sm transition-opacity" @click="closeBackendError"></div>
                <div class="relative bg-white rounded-2xl shadow-2xl max-w-md w-full transform transition-all scale-100 rotate-x-0 animate-pop-in border-t-4 border-red-500">

                    <button @click="closeBackendError" class="absolute top-3 right-3 text-gray-400 hover:text-gray-600">
                        <XMarkIcon class="w-5 h-5"/>
                    </button>

                    <div class="p-8 text-center">
                        <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-red-50 mb-4 border border-red-100">
                            <ExclamationTriangleIcon class="h-8 w-8 text-red-600" />
                        </div>
                        <h3 class="text-xl font-black text-gray-900 mb-2">Action Blocked</h3>
                        <p class="text-sm text-gray-600 leading-relaxed">
                            {{ backendErrorMessage }}
                        </p>
                    </div>
                    <div class="bg-gray-50 px-6 py-4 flex justify-center rounded-b-2xl border-t border-gray-100">
                        <button @click="closeBackendError" class="w-full inline-flex justify-center rounded-xl border border-transparent shadow-sm px-4 py-3 bg-red-600 text-base font-bold text-white hover:bg-red-700 focus:outline-none sm:text-sm transition transform hover:-translate-y-0.5 active:translate-y-0">
                            Understood
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>

    </AuthenticatedLayout>
</template>

<style scoped>
.perspective-1000 { perspective: 1000px; }
@keyframes pop-in {
    0% { opacity: 0; transform: scale(0.95) translateY(10px); }
    100% { opacity: 1; transform: scale(1) translateY(0); }
}
.animate-pop-in { animation: pop-in 0.2s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
</style>
