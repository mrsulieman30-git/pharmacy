<script setup>
import PatientPortalLayout from '@/Layouts/PatientPortalLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    bills: Object,
});

const currency = (val) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(val);
</script>

<template>
    <Head title="My Bills" />

    <PatientPortalLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">My Bills</h2>
        </template>

        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Invoice #</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Balance</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Status</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <tr v-for="bill in bills.data" :key="bill.id">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-mono text-indigo-600">
                                #{{ String(bill.id).padStart(6, '0') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                {{ new Date(bill.created_at).toLocaleDateString() }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right">
                                {{ currency(bill.total_amount) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-bold" :class="bill.balance_due > 0 ? 'text-red-600' : 'text-green-600'">
                                {{ currency(bill.balance_due) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full"
                                    :class="bill.status === 'Paid' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'">
                                    {{ bill.status }}
                                </span>
                            </td>
                        </tr>
                        <tr v-if="bills.data.length === 0">
                            <td colspan="5" class="px-6 py-8 text-center text-gray-500">No billing history found.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t">
                <Pagination :links="bills.links" />
            </div>
        </div>
    </PatientPortalLayout>
</template>
