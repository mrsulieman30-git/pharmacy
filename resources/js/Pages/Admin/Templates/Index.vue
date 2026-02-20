<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { DocumentDuplicateIcon, PencilSquareIcon, TrashIcon, PlusIcon } from '@heroicons/vue/24/outline';

defineProps({
    templates: Object,
});

const deleteTemplate = (id) => {
    if(confirm('Delete this template? Existing notes using it will be preserved, but new notes cannot use it.')) {
        router.delete(route('templates.destroy', id));
    }
};
</script>

<template>
    <Head title="Clinical Templates" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Template Manager</h2>
        </template>

        <div class="py-6">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

                <div class="flex justify-end mb-6">
                    <Link :href="route('templates.create')" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700">
                        <PlusIcon class="w-4 h-4 mr-2"/> Create Template
                    </Link>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Fields Count</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <tr v-for="template in templates.data" :key="template.id" class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap font-medium text-gray-900">{{ template.name }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ template.type }}</td>
                                <td class="px-6 py-4 text-center text-sm text-gray-500">{{ template.fields_count || template.fields?.length || 0 }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <Link :href="route('templates.edit', template.id)" class="text-indigo-600 hover:text-indigo-900 mr-4"><PencilSquareIcon class="w-5 h-5 inline"/></Link>
                                    <button @click="deleteTemplate(template.id)" class="text-red-600 hover:text-red-900"><TrashIcon class="w-5 h-5 inline"/></button>
                                </td>
                            </tr>
                            <tr v-if="templates.data.length === 0">
                                <td colspan="4" class="px-6 py-10 text-center text-gray-500">No templates found.</td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="p-4 border-t">
                        <Pagination :links="templates.links" />
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
