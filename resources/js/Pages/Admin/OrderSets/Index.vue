<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { DocumentTextIcon, PlusIcon, PencilSquareIcon, TrashIcon } from '@heroicons/vue/24/outline';

defineProps({
    orderSets: Object
});

const deleteSet = (id) => {
    if(confirm('Delete this order set?')) router.delete(route('order-sets.destroy', id));
};
</script>

<template>
    <Head title="Order Sets" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Order Sets (Protocols)</h2>
        </template>

        <div class="py-6">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

                <div class="flex justify-end mb-6">
                    <Link :href="route('order-sets.create')" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700">
                        <PlusIcon class="w-4 h-4 mr-2"/> Create New Set
                    </Link>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Items Count</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <tr v-for="set in orderSets.data" :key="set.id" class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap font-medium text-gray-900">{{ set.name }}</td>
                                <td class="px-6 py-4 text-sm text-gray-500">{{ set.description || '-' }}</td>
                                <td class="px-6 py-4 text-center">
                                    <span class="bg-gray-100 text-gray-800 text-xs font-medium px-2.5 py-0.5 rounded border border-gray-200">
                                        {{ set.items_count || set.items?.length || 0 }} Items
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <Link :href="route('order-sets.edit', set.id)" class="text-indigo-600 hover:text-indigo-900 mr-3"><PencilSquareIcon class="w-5 h-5 inline"/></Link>
                                    <button @click="deleteSet(set.id)" class="text-red-600 hover:text-red-900"><TrashIcon class="w-5 h-5 inline"/></button>
                                </td>
                            </tr>
                            <tr v-if="orderSets.data.length === 0">
                                <td colspan="4" class="px-6 py-10 text-center text-gray-500">No order sets defined.</td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="p-4 border-t">
                        <Pagination :links="orderSets.links" />
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
