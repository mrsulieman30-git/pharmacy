<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import {
    ShieldCheckIcon,
    BanknotesIcon,
    CheckCircleIcon,
    ArrowLeftIcon,
    AdjustmentsHorizontalIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    provider: Object,
    services: Array,
});

// Initialize contracts
const initializeContracts = () => {
    return props.services.map(service => {
        const existing = props.provider.contracts.find(c => c.service_id === service.id);
        return {
            service_id: service.id,
            service_name: service.name,
            category: service.department,
            price: service.price,
            // Default to 0 coverage if not set
            coverage_percentage: existing ? existing.coverage_percentage : 0,
            co_pay_amount: existing ? existing.co_pay_amount : 0,
            requires_pre_authorization: existing ? !!existing.requires_pre_authorization : false,
        };
    });
};

const form = useForm({
    contracts: initializeContracts(),
});

const activeCategory = ref('Laboratory');
const categories = computed(() => [...new Set(props.services.map(s => s.department))].sort());

const filteredContracts = computed(() => {
    return form.contracts.filter(c => c.category === activeCategory.value);
});

// Bulk update helper
const setCategoryCoverage = (percent) => {
    form.contracts.forEach(c => {
        if (c.category === activeCategory.value) {
            c.coverage_percentage = percent;
        }
    });
};

const submit = () => {
    form.put(route('insurance-contracts.update', props.provider.id), {
        preserveScroll: true,
        onSuccess: () => {
            // Optional: Toast handling
        },
    });
};
</script>

<template>
    <Head :title="`${provider.name} Contracts`" />

    <AuthenticatedLayout>
        <div class="py-6 max-w-[98%] mx-auto">

            <!-- Header -->
            <div class="flex flex-col md:flex-row justify-between items-center mb-6 bg-white p-4 rounded-2xl shadow-sm border border-gray-200">
                <div class="flex items-center gap-4">
                    <Link :href="route('insurance-providers.index')" class="p-2 rounded-full hover:bg-gray-100 text-gray-500 transition">
                        <ArrowLeftIcon class="w-5 h-5"/>
                    </Link>
                    <div>
                        <h2 class="text-2xl font-bold text-gray-900 flex items-center">
                            <ShieldCheckIcon class="w-6 h-6 mr-2 text-indigo-600"/>
                            {{ provider.name }}
                        </h2>
                        <p class="text-sm text-gray-500">Manage coverage rules and co-pays.</p>
                    </div>
                </div>

                <button @click="submit" :disabled="form.processing"
                        class="bg-indigo-600 text-white px-6 py-2.5 rounded-xl font-bold shadow-lg hover:bg-indigo-700 transition transform hover:-translate-y-0.5 flex items-center disabled:opacity-50">
                    <CheckCircleIcon class="w-5 h-5 mr-2"/> Save Changes
                </button>
            </div>

            <div class="flex flex-col lg:flex-row gap-6">

                <!-- Sidebar Categories -->
                <div class="w-full lg:w-1/5">
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden sticky top-6">
                        <div class="p-4 border-b border-gray-100 bg-gray-50">
                            <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Departments</h3>
                        </div>
                        <div class="flex flex-col p-2 space-y-1">
                            <button v-for="cat in categories" :key="cat"
                                @click="activeCategory = cat"
                                class="text-left px-4 py-2.5 rounded-lg text-sm font-medium transition flex justify-between items-center"
                                :class="activeCategory === cat ? 'bg-indigo-50 text-indigo-700' : 'text-gray-600 hover:bg-gray-50'">
                                {{ cat }}
                                <span class="text-xs bg-white px-2 py-0.5 rounded border" :class="activeCategory === cat ? 'border-indigo-200' : 'border-gray-200'">
                                    {{ form.contracts.filter(c => c.category === cat).length }}
                                </span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Main Contract Editor -->
                <div class="w-full lg:w-4/5">
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden min-h-[600px] flex flex-col">

                        <!-- Toolbar -->
                        <div class="p-4 border-b border-gray-200 flex flex-wrap justify-between items-center gap-4 bg-gray-50/50">
                            <h3 class="font-bold text-gray-800 flex items-center">
                                <AdjustmentsHorizontalIcon class="w-5 h-5 mr-2 text-gray-500"/>
                                {{ activeCategory }} Services
                            </h3>

                            <div class="flex items-center gap-2">
                                <span class="text-xs font-medium text-gray-500 mr-2">Quick Set Coverage:</span>
                                <button @click="setCategoryCoverage(100)" class="px-3 py-1 bg-white border border-gray-300 rounded-lg text-xs font-bold hover:bg-green-50 hover:text-green-700 hover:border-green-200 transition">100%</button>
                                <button @click="setCategoryCoverage(80)" class="px-3 py-1 bg-white border border-gray-300 rounded-lg text-xs font-bold hover:bg-blue-50 hover:text-blue-700 hover:border-blue-200 transition">80%</button>
                                <button @click="setCategoryCoverage(50)" class="px-3 py-1 bg-white border border-gray-300 rounded-lg text-xs font-bold hover:bg-yellow-50 hover:text-yellow-700 hover:border-yellow-200 transition">50%</button>
                                <button @click="setCategoryCoverage(0)" class="px-3 py-1 bg-white border border-gray-300 rounded-lg text-xs font-bold hover:bg-red-50 hover:text-red-700 hover:border-red-200 transition">0%</button>
                            </div>
                        </div>

                        <!-- Table -->
                        <div class="flex-1 overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-100">
                                <thead class="bg-gray-50 text-xs font-bold text-gray-500 uppercase">
                                    <tr>
                                        <th class="px-6 py-3 text-left w-1/3">Service Name</th>
                                        <th class="px-4 py-3 text-right w-24">Base Price</th>
                                        <th class="px-4 py-3 text-center w-48">Insurance Covers (%)</th>
                                        <th class="px-4 py-3 text-center w-32">Patient Pays (%)</th>
                                        <th class="px-4 py-3 text-center w-40">Fixed Co-Pay ($)</th>
                                        <th class="px-4 py-3 text-center w-24">Auth Req.</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-100">
                                    <tr v-for="contract in filteredContracts" :key="contract.service_id" class="hover:bg-blue-50/30 transition">
                                        <td class="px-6 py-4">
                                            <div class="text-sm font-bold text-gray-800">{{ contract.service_name }}</div>
                                        </td>
                                        <td class="px-4 py-4 text-right font-mono text-sm text-gray-600">
                                            ${{ contract.price }}
                                        </td>
                                        <td class="px-4 py-4">
                                            <div class="flex items-center justify-center">
                                                <input type="number" v-model="contract.coverage_percentage" min="0" max="100"
                                                    class="w-20 text-center border-gray-300 rounded-lg text-sm font-bold focus:ring-indigo-500 focus:border-indigo-500 shadow-sm">
                                                <span class="ml-2 text-gray-400">%</span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-4 text-center">
                                            <!-- Auto-calculated visual aid -->
                                            <span class="inline-block w-16 text-center py-1.5 rounded-lg text-xs font-bold"
                                                :class="contract.coverage_percentage == 100 ? 'bg-green-100 text-green-800' : (contract.coverage_percentage == 0 ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800')">
                                                {{ 100 - contract.coverage_percentage }}%
                                            </span>
                                        </td>
                                        <td class="px-4 py-4">
                                            <div class="relative max-w-[100px] mx-auto">
                                                <span class="absolute left-2 top-2 text-gray-400 text-xs">$</span>
                                                <input type="number" v-model="contract.co_pay_amount" min="0"
                                                    class="w-full pl-5 text-center border-gray-300 rounded-lg text-sm focus:ring-indigo-500 focus:border-indigo-500 shadow-sm"
                                                    placeholder="0">
                                            </div>
                                            <div v-if="contract.co_pay_amount > 0" class="text-[10px] text-center text-indigo-600 mt-1 font-medium">Overrides %</div>
                                        </td>
                                        <td class="px-4 py-4 text-center">
                                            <input type="checkbox" v-model="contract.requires_pre_authorization"
                                                class="h-5 w-5 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded cursor-pointer transition">
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
