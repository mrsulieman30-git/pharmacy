<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    BuildingOfficeIcon,
    PlusIcon,
    PencilSquareIcon,
    DocumentCheckIcon,
    ArchiveBoxIcon
} from '@heroicons/vue/24/solid';

defineProps({
    providers: Object,
});
</script>

<template>
    <Head title="Insurance Providers" />
    <AuthenticatedLayout>
        <div class="py-6 max-w-[98%] mx-auto">

            <!-- Header -->
            <div class="flex flex-col md:flex-row justify-between items-center mb-6 bg-white p-4 rounded-2xl shadow-sm border border-gray-200">
                <div class="flex items-center gap-4">
                    <div class="h-12 w-12 bg-indigo-50 rounded-xl flex items-center justify-center text-indigo-600 shadow-sm">
                        <BuildingOfficeIcon class="w-6 h-6"/>
                    </div>
                    <div>
                        <h2 class="text-2xl font-bold text-gray-900">Insurance Providers</h2>
                        <p class="text-sm text-gray-500">Manage payers, contracts, and claims.</p>
                    </div>
                </div>
                <Link :href="route('insurance-providers.create')" class="bg-indigo-600 text-white px-6 py-2.5 rounded-xl font-bold shadow-lg hover:bg-indigo-700 transition transform hover:-translate-y-0.5 flex items-center">
                    <PlusIcon class="w-5 h-5 mr-2"/> Add Provider
                </Link>
            </div>

            <!-- Grid List -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div v-for="provider in providers.data" :key="provider.id" class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 hover:shadow-md transition duration-200 flex flex-col">

                    <div class="flex justify-between items-start mb-4">
                        <div>
                            <h3 class="text-lg font-bold text-gray-900">{{ provider.name }}</h3>
                            <p class="text-sm text-gray-500 flex items-center mt-1" v-if="provider.contact_person">
                                Contact: {{ provider.contact_person }}
                            </p>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold" :class="provider.is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600'">
                            {{ provider.is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </div>

                    <div class="text-sm text-gray-600 space-y-1 mb-6 flex-1">
                        <p v-if="provider.phone">Phone: <span class="font-mono">{{ provider.phone }}</span></p>
                        <p v-if="provider.email">Email: {{ provider.email }}</p>
                    </div>

                    <div class="flex gap-2 pt-4 border-t border-gray-100">
                        <Link :href="route('insurance-contracts.edit', provider.id)" class="flex-1 text-center bg-indigo-50 text-indigo-700 py-2 rounded-lg text-xs font-bold hover:bg-indigo-100 transition flex items-center justify-center">
                            <DocumentCheckIcon class="w-4 h-4 mr-1"/> Contracts
                        </Link>
                        <Link :href="route('insurance-providers.claims', provider.id)" class="flex-1 text-center bg-blue-50 text-blue-700 py-2 rounded-lg text-xs font-bold hover:bg-blue-100 transition flex items-center justify-center">
                            <ArchiveBoxIcon class="w-4 h-4 mr-1"/> Claims
                        </Link>
                        <Link :href="route('insurance-providers.edit', provider.id)" class="p-2 bg-gray-100 text-gray-600 rounded-lg hover:bg-gray-200 transition">
                            <PencilSquareIcon class="w-4 h-4"/>
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Pagination -->
            <div class="mt-6">
                <Pagination :links="providers.links" />
            </div>

        </div>
    </AuthenticatedLayout>
</template>
