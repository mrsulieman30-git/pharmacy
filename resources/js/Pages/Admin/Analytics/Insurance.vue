<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { CheckCircleIcon, ExclamationTriangleIcon, ShieldExclamationIcon } from '@heroicons/vue/24/solid';

const props = defineProps({
    summary: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const period = ref(props.filters.period ?? 'month');

const navigate = (p) => {
    period.value = p;
    router.get(route('analytics.insurance'), { period: p }, { preserveScroll: true });
};

const totals = computed(() => ({
    claims:    props.summary.reduce((s, p) => s + p.total_claims, 0),
    amount:    props.summary.reduce((s, p) => s + p.total_amount, 0),
    collected: props.summary.reduce((s, p) => s + p.collected, 0),
    pending:   props.summary.reduce((s, p) => s + p.pending, 0),
}));

const rateColor = (rate) => rate >= 80 ? 'text-emerald-600' : rate >= 50 ? 'text-amber-600' : 'text-red-600';

const periods = [
    { key: 'month', label: 'Month' }, { key: 'quarter', label: 'Quarter' }, { key: 'year', label: 'Year' }
];
</script>

<template>
    <Head title="Insurance Claims Analytics" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <a :href="route('analytics.index')" class="text-slate-400 hover:text-slate-600 text-sm font-medium">Analytics</a>
                <span class="text-slate-300">/</span>
                <h2 class="font-bold text-lg text-gray-800">🏥 Insurance Claims Analytics</h2>
            </div>
        </template>

        <div class="py-6 max-w-[98%] mx-auto space-y-6">

            <!-- Period Filter -->
            <div class="flex gap-2">
                <button v-for="p in periods" :key="p.key" @click="navigate(p.key)"
                    :class="['px-4 py-1.5 rounded-full text-sm font-bold transition', period === p.key ? 'bg-indigo-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:border-indigo-300']">
                    {{ p.label }}
                </button>
            </div>

            <!-- Overall Totals -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-indigo-50 rounded-2xl p-5">
                    <p class="text-xs font-bold text-indigo-500 uppercase mb-1">Total Claims</p>
                    <p class="text-3xl font-black text-indigo-700">{{ totals.claims.toLocaleString() }}</p>
                </div>
                <div class="bg-slate-50 rounded-2xl p-5">
                    <p class="text-xs font-bold text-slate-500 uppercase mb-1">Total Billed</p>
                    <p class="text-3xl font-black text-slate-700">{{ totals.amount.toLocaleString(undefined, {minimumFractionDigits: 2}) }}</p>
                </div>
                <div class="bg-emerald-50 rounded-2xl p-5">
                    <p class="text-xs font-bold text-emerald-500 uppercase mb-1">Collected</p>
                    <p class="text-3xl font-black text-emerald-700">{{ totals.collected.toLocaleString(undefined, {minimumFractionDigits: 2}) }}</p>
                </div>
                <div class="bg-red-50 rounded-2xl p-5">
                    <p class="text-xs font-bold text-red-500 uppercase mb-1">Pending</p>
                    <p class="text-3xl font-black text-red-700">{{ totals.pending.toLocaleString(undefined, {minimumFractionDigits: 2}) }}</p>
                </div>
            </div>

            <!-- Per-Provider Table -->
            <div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100">
                    <h3 class="font-bold text-slate-800">Provider Breakdown</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
                            <tr>
                                <th class="px-5 py-3 text-left">Provider</th>
                                <th class="px-5 py-3 text-right">Claims</th>
                                <th class="px-5 py-3 text-right">Billed (SAR)</th>
                                <th class="px-5 py-3 text-right">Collected</th>
                                <th class="px-5 py-3 text-right">Pending</th>
                                <th class="px-5 py-3 text-center">Collection Rate</th>
                                <th class="px-5 py-3 text-left" colspan="4">Aging (SAR)</th>
                            </tr>
                            <tr class="bg-slate-100 text-slate-400 text-xs">
                                <th class="px-5 py-1" colspan="6"></th>
                                <th class="px-3 py-1 text-right">0-30d</th>
                                <th class="px-3 py-1 text-right">31-60d</th>
                                <th class="px-3 py-1 text-right">61-90d</th>
                                <th class="px-3 py-1 text-right">90d+</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="p in summary" :key="p.id" class="border-t border-slate-50 hover:bg-slate-50">
                                <td class="px-5 py-3 font-semibold text-slate-800">{{ p.name }}</td>
                                <td class="px-5 py-3 text-right text-slate-600">{{ p.total_claims }}</td>
                                <td class="px-5 py-3 text-right text-slate-700">{{ p.total_amount.toLocaleString(undefined, {minimumFractionDigits:2}) }}</td>
                                <td class="px-5 py-3 text-right text-emerald-700 font-semibold">{{ p.collected.toLocaleString(undefined, {minimumFractionDigits:2}) }}</td>
                                <td class="px-5 py-3 text-right text-red-600 font-semibold">{{ p.pending.toLocaleString(undefined, {minimumFractionDigits:2}) }}</td>
                                <td class="px-5 py-3 text-center">
                                    <div class="flex flex-col items-center gap-1">
                                        <span :class="['font-black text-base', rateColor(p.collection_rate)]">{{ p.collection_rate }}%</span>
                                        <div class="w-20 bg-slate-200 rounded-full h-1.5">
                                            <div class="h-1.5 rounded-full bg-emerald-500 transition-all" :style="{ width: p.collection_rate + '%' }"></div>
                                        </div>
                                    </div>
                                </td>
                                <!-- Aging buckets -->
                                <td class="px-3 py-3 text-right text-slate-600 text-xs">{{ p.aging['0-30'].toLocaleString(undefined, {minimumFractionDigits:2}) }}</td>
                                <td class="px-3 py-3 text-right text-amber-600 text-xs">{{ p.aging['31-60'].toLocaleString(undefined, {minimumFractionDigits:2}) }}</td>
                                <td class="px-3 py-3 text-right text-orange-600 text-xs">{{ p.aging['61-90'].toLocaleString(undefined, {minimumFractionDigits:2}) }}</td>
                                <td class="px-3 py-3 text-right text-red-700 font-semibold text-xs">{{ p.aging['90+'].toLocaleString(undefined, {minimumFractionDigits:2}) }}</td>
                            </tr>
                            <tr v-if="!summary.length">
                                <td colspan="10" class="px-6 py-10 text-center text-slate-400">No insurance claims in this period.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Legend -->
            <div class="flex items-center gap-6 text-xs text-slate-500 px-2">
                <div class="flex items-center gap-1.5"><CheckCircleIcon class="w-4 h-4 text-emerald-500"/>Collection Rate ≥ 80% = Good</div>
                <div class="flex items-center gap-1.5"><ExclamationTriangleIcon class="w-4 h-4 text-amber-500"/>50–79% = At Risk</div>
                <div class="flex items-center gap-1.5"><ShieldExclamationIcon class="w-4 h-4 text-red-500"/>Below 50% = Critical — Escalate</div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
