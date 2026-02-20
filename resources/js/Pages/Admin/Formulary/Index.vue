<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { Head, Link } from '@inertiajs/vue3';
import { PlusIcon } from '@heroicons/vue/24/solid';

defineProps({
    medications: Object,
});
</script>

<template>
    <Head title="Formulary Management" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Formulary Management</h2>

                <Link :href="route('formulary.create')" class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm font-bold shadow hover:bg-indigo-700 flex items-center">
                    <PlusIcon class="w-4 h-4 mr-2"/> Add New Medication
                </Link>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

                <div v-if="$page.props.flash && $page.props.flash.success" class="mb-4 p-4 bg-green-100 text-green-700 rounded border border-green-200">
                    {{ $page.props.flash.success }}
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 bg-white border-b border-gray-200">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-semibold text-gray-900">All Pharmacy Medications</h3>
                            </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Medication Name</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Formulary Status</th>
                                        <th class="relative px-6 py-3"><span class="sr-only">Edit</span></th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <tr v-for="med in medications.data" :key="med.id" class="hover:bg-gray-50 transition">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="font-medium text-gray-900">{{ med.name }}</div>
                                            <div class="text-xs text-gray-500">{{ med.units || 'N/A' }}</div>
                                            <span v-if="med.is_controlled_substance" class="mt-1 inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-red-100 text-red-800">
                                                Controlled Substance
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full"
                                                  :class="{
                                                      'bg-green-100 text-green-800': med.formulary_status === 'Formulary',
                                                      'bg-yellow-100 text-yellow-800': med.formulary_status === 'Non-Formulary',
                                                      'bg-red-100 text-red-800': med.formulary_status === 'Restricted',
                                                      'bg-gray-100 text-gray-800': !med.formulary_status,
                                                  }">
                                                {{ med.formulary_status || 'Not Set' }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <Link :href="route('formulary.edit', med.id)" class="text-indigo-600 hover:text-indigo-900 font-bold">Edit</Link>
                                        </td>
                                    </tr>
                                    <tr v-if="medications.data.length === 0">
                                        <td colspan="3" class="px-6 py-10 text-center text-gray-500 italic">
                                            No medications found. Click "Add New" to define your formulary.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-6">
                            <Pagination :links="medications.links" />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
