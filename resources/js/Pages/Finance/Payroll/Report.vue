<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { ArrowLeftIcon, PrinterIcon, BanknotesIcon, CalendarDaysIcon } from '@heroicons/vue/24/solid';

const props = defineProps({
    report: Array,
    filters: Object
});

const startDate = ref(props.filters.start);
const endDate = ref(props.filters.end);

const applyFilter = () => {
    router.get(route('payroll.report'), { start: startDate.value, end: endDate.value }, { preserveState: true });
};

const print = () => window.print();

const formatCurrency = (val) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(val);
</script>

<template>
    <Head title="Contractor Performance Report" />

    <AuthenticatedLayout>
        <div class="py-8 max-w-[98%] mx-auto print:p-0 print:max-w-none">

            <!-- Screen Controls -->
            <div class="flex justify-between items-center mb-8 bg-white p-6 rounded-2xl shadow-sm border border-gray-200 print:hidden">
                <div class="flex items-center gap-4">
                    <Link :href="route('payroll.index')" class="p-2 rounded-full hover:bg-gray-100 text-gray-500 transition">
                        <ArrowLeftIcon class="w-5 h-5"/>
                    </Link>
                    <div>
                        <h2 class="text-2xl font-black text-gray-900">Performance Report</h2>
                        <p class="text-sm text-gray-500">Revenue generation by contractors and doctors.</p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <div class="flex items-center gap-2 bg-gray-50 p-2 rounded-lg border">
                        <CalendarDaysIcon class="w-4 h-4 text-gray-400"/>
                        <input type="date" v-model="startDate" class="border-none bg-transparent text-sm p-0 w-24 focus:ring-0">
                        <span class="text-gray-400">-</span>
                        <input type="date" v-model="endDate" class="border-none bg-transparent text-sm p-0 w-24 focus:ring-0">
                        <button @click="applyFilter" class="bg-indigo-600 text-white text-xs px-3 py-1 rounded font-bold">Go</button>
                    </div>
                    <button @click="print" class="bg-gray-800 text-white px-4 py-2 rounded-xl font-bold shadow hover:bg-gray-700 flex items-center">
                        <PrinterIcon class="w-5 h-5 mr-2"/> Print
                    </button>
                </div>
            </div>

            <!-- Printable Report -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden print:shadow-none print:border-none">
                <div class="p-8 border-b border-gray-100 text-center print:text-left">
                    <h1 class="text-3xl font-black text-gray-900 uppercase tracking-tight">Contractor Revenue Report</h1>
                    <p class="text-gray-500 mt-2">Period: {{ startDate }} to {{ endDate }}</p>
                </div>

                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-bold">
                        <tr>
                            <th class="px-8 py-4">Contractor / Doctor</th>
                            <th class="px-8 py-4">Type</th>
                            <th class="px-8 py-4 text-right">Appts/Orders</th>
                            <th class="px-8 py-4 text-right">Revenue Generated</th>
                            <th class="px-8 py-4 text-right">Comm. %</th>
                            <th class="px-8 py-4 text-right">Est. Payout</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="row in report" :key="row.id">
                            <td class="px-8 py-4 font-bold text-gray-900">{{ row.name }}</td>
                            <td class="px-8 py-4 text-gray-500">{{ row.employment_type }}</td>
                            <td class="px-8 py-4 text-right">{{ row.appointment_count }}</td>
                            <td class="px-8 py-4 text-right font-mono">{{ formatCurrency(row.revenue_generated) }}</td>
                            <td class="px-8 py-4 text-right text-gray-500">{{ row.commission_percentage }}%</td>
                            <td class="px-8 py-4 text-right font-black text-green-600">{{ formatCurrency(row.projected_commission) }}</td>
                        </tr>
                        <tr v-if="report.length === 0">
                            <td colspan="6" class="px-8 py-12 text-center text-gray-400">No revenue data found for this period.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
@media print {
    .print\:hidden { display: none !important; }
    .print\:p-0 { padding: 0 !important; }
    .print\:max-w-none { max-width: none !important; }
    .print\:shadow-none { box-shadow: none !important; }
    .print\:border-none { border: none !important; }
}
</style>
