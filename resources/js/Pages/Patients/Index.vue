<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { MagnifyingGlassIcon, UserPlusIcon, EyeIcon, PencilSquareIcon } from '@heroicons/vue/24/outline';
import debounce from 'lodash/debounce';

const props = defineProps({
    patients: Object,
    filters: Object,
});

const search = ref(props.filters.search);

watch(search, debounce((value) => {
    router.get(route('patients.index'), { search: value }, { preserveState: true, replace: true });
}, 300));
</script>

<template>
    <Head title="Patients" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $t('Patient Registry') }}</h2>
        </template>

        <div class="py-6">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
                    <div class="relative w-full md:w-1/2">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <MagnifyingGlassIcon class="h-5 w-5 text-gray-400" />
                        </div>
                        <input v-model="search" type="text" class="block w-full pl-10 border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500" :placeholder="$t('Search by Name, UHID, or Phone...')" />
                    </div>
                    <Link :href="route('patients.create')" class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 focus:bg-blue-700 active:bg-blue-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                        <UserPlusIcon class="h-4 w-4 mr-2" />
                        {{ $t('Register New Patient') }}
                    </Link>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 bg-white border-b border-gray-200 overflow-x-auto">
                        <!-- Desktop Table -->
                        <table class="min-w-full divide-y divide-gray-200 max-md:hidden">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ $t('Patient Info') }}</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ $t('UHID / MRN') }}</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ $t('Contact') }}</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ $t('Age / Gender') }}</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">{{ $t('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr v-for="patient in patients.data" :key="patient.id" class="hover:bg-gray-50 transition">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0 h-10 w-10">
                                                <img class="h-10 w-10 rounded-full object-cover border" :src="patient.photo_url" alt="" />
                                            </div>
                                            <div class="ml-4">
                                                <div class="text-sm font-medium text-gray-900">{{ patient.first_name }} {{ patient.last_name }}</div>
                                                <div class="text-xs text-gray-500">Reg: {{ new Date(patient.created_at).toLocaleDateString() }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-900 font-bold">{{ patient.uhid }}</div>
                                        <div class="text-xs text-gray-500">{{ patient.mrn || '-' }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-900">{{ patient.primary_phone }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="text-sm text-gray-900">{{ patient.age_display }}</span>
                                        <span class="ml-2 px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">
                                            {{ patient.gender }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <Link :href="route('patients.show', patient.id)" class="text-indigo-600 hover:text-indigo-900 mr-3 inline-flex items-center">
                                            <EyeIcon class="h-4 w-4 mr-1" /> {{ $t('View') }}
                                        </Link>
                                        <Link :href="route('patients.edit', patient.id)" class="text-blue-600 hover:text-blue-900 inline-flex items-center">
                                            <PencilSquareIcon class="h-4 w-4 mr-1" /> {{ $t('Edit') }}
                                        </Link>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                        
                        <!-- Mobile Cards List -->
                        <div class="md:hidden grid grid-cols-1 gap-4">
                            <div v-for="patient in patients.data" :key="'mob-'+patient.id" class="bg-white border rounded-xl p-4 shadow-sm flex flex-col gap-3">
                                <div class="flex items-center gap-3">
                                    <img class="h-12 w-12 rounded-full object-cover border" :src="patient.photo_url" alt="" />
                                    <div>
                                        <div class="text-base font-bold text-gray-900">{{ patient.first_name }} {{ patient.last_name }}</div>
                                        <div class="text-xs text-gray-500 font-mono font-bold">{{ patient.uhid }}</div>
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-2 text-sm bg-gray-50 p-3 rounded-lg border border-gray-100">
                                    <div>
                                        <div class="text-[10px] text-gray-400 font-bold uppercase tracking-widest">{{ $t('Demographic') }}</div>
                                        <div class="font-medium text-gray-800">{{ patient.age_display }} • {{ patient.gender }}</div>
                                    </div>
                                    <div>
                                        <div class="text-[10px] text-gray-400 font-bold uppercase tracking-widest">{{ $t('Contact') }}</div>
                                        <div class="font-medium text-gray-800">{{ patient.primary_phone || '-' }}</div>
                                    </div>
                                </div>
                                <div class="flex justify-between gap-3 mt-1 pt-3 border-t border-gray-100">
                                    <Link :href="route('patients.show', patient.id)" class="text-indigo-600 hover:text-indigo-900 flex-1 text-center bg-indigo-50 py-2 rounded-lg font-bold text-xs uppercase tracking-wider flex items-center justify-center">
                                        <EyeIcon class="h-4 w-4 mr-1" /> {{ $t('View') }}
                                    </Link>
                                    <Link :href="route('patients.edit', patient.id)" class="text-blue-600 hover:text-blue-900 flex-1 text-center bg-blue-50 py-2 rounded-lg font-bold text-xs uppercase tracking-wider flex items-center justify-center">
                                        <PencilSquareIcon class="h-4 w-4 mr-1" /> {{ $t('Edit') }}
                                    </Link>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4">
                            <Pagination :links="patients.links" />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
