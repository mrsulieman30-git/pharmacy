<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import {
    ArrowLeftIcon, CurrencyDollarIcon, BanknotesIcon,
    DocumentTextIcon, ExclamationCircleIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    partner: Object,
    recentBills: Array,
    stats: Object
});

const showPaymentModal = ref(false);
const paymentForm = useForm({
    amount: ''
});

const submitPayment = () => {
    paymentForm.post(route('lab-partners.payment', props.partner.id), {
        onSuccess: () => {
            showPaymentModal.value = false;
            paymentForm.reset();
        }
    });
};

const formatCurrency = (val) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(val);
</script>

<template>
    <Head :title="partner.name" />

    <AuthenticatedLayout>
        <div class="py-8 max-w-[98%] mx-auto">

            <!-- Header -->
            <div class="flex justify-between items-center mb-6 bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
                <div class="flex items-center gap-4">
                    <Link :href="route('lab-partners.index')" class="p-2 rounded-full hover:bg-gray-100 text-gray-500 transition">
                        <ArrowLeftIcon class="w-5 h-5"/>
                    </Link>
                    <div>
                        <h1 class="text-2xl font-black text-gray-900">{{ partner.name }}</h1>
                        <p class="text-sm text-gray-500">
                            {{ partner.contact_person }} • {{ partner.phone }} • {{ partner.email }}
                        </p>
                    </div>
                </div>
                <button @click="showPaymentModal = true" class="bg-green-600 text-white px-6 py-2.5 rounded-xl font-bold shadow-lg hover:bg-green-700 transition flex items-center transform hover:-translate-y-0.5">
                    <CurrencyDollarIcon class="w-5 h-5 mr-2"/> Record Payment
                </button>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- Stats Cards -->
                <div class="space-y-6">
                    <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
                        <div class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Current Balance</div>
                        <div class="text-4xl font-black" :class="stats.is_over_limit ? 'text-red-600' : 'text-gray-900'">
                            {{ formatCurrency(stats.total_due) }}
                        </div>
                        <div v-if="stats.is_over_limit" class="mt-2 flex items-center text-xs font-bold text-red-600 bg-red-50 px-2 py-1 rounded">
                            <ExclamationCircleIcon class="w-4 h-4 mr-1"/> Credit Limit Exceeded
                        </div>
                    </div>

                    <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
                        <div class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Terms</div>
                        <div class="flex justify-between items-center py-2 border-b border-gray-100">
                            <span class="text-sm text-gray-600">Credit Limit</span>
                            <span class="font-bold text-gray-900">{{ formatCurrency(partner.credit_limit) }}</span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-gray-100">
                            <span class="text-sm text-gray-600">Discount</span>
                            <span class="font-bold text-green-600">{{ partner.discount_percentage }}%</span>
                        </div>
                        <div class="flex justify-between items-center py-2">
                            <span class="text-sm text-gray-600">Billing Cycle</span>
                            <span class="font-bold text-indigo-600">{{ partner.billing_cycle }}</span>
                        </div>
                    </div>
                </div>

                <!-- Transactions -->
                <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 bg-gray-50 flex items-center gap-2">
                        <DocumentTextIcon class="w-5 h-5 text-gray-400"/>
                        <h3 class="font-bold text-gray-800">Recent Transactions</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="text-xs text-gray-500 uppercase bg-gray-50/50">
                                <tr>
                                    <th class="px-6 py-3">Date</th>
                                    <th class="px-6 py-3">Patient</th>
                                    <th class="px-6 py-3 text-right">Amount</th>
                                    <th class="px-6 py-3 text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="bill in recentBills" :key="bill.id" class="hover:bg-gray-50">
                                    <td class="px-6 py-4 text-gray-500">{{ new Date(bill.created_at).toLocaleDateString() }}</td>
                                    <td class="px-6 py-4 font-bold text-gray-900">{{ bill.patient.first_name }} {{ bill.patient.last_name }}</td>
                                    <td class="px-6 py-4 text-right font-mono">{{ formatCurrency(bill.balance_due) }}</td>
                                    <td class="px-6 py-4 text-center">
                                        <span class="px-2 py-1 rounded text-xs font-bold"
                                              :class="bill.status === 'Paid' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'">
                                            {{ bill.status }}
                                        </span>
                                    </td>
                                </tr>
                                <tr v-if="recentBills.length === 0">
                                    <td colspan="4" class="px-6 py-8 text-center text-gray-400">No recent activity.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Payment Modal -->
        <Modal :show="showPaymentModal" @close="showPaymentModal = false" maxWidth="sm">
            <div class="p-6">
                <h2 class="text-xl font-bold text-gray-900 mb-2">Receive Payment</h2>
                <p class="text-sm text-gray-500 mb-6">
                    This will automatically settle the oldest outstanding bills for {{ partner.name }} up to the amount entered.
                </p>

                <form @submit.prevent="submitPayment">
                    <div class="mb-4">
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Amount ($)</label>
                        <input v-model="paymentForm.amount" type="number" step="0.01" class="w-full rounded-lg border-gray-300 focus:ring-green-500 focus:border-green-500 text-lg font-bold" placeholder="0.00" autofocus>
                    </div>

                    <div class="flex justify-end gap-3 mt-6">
                        <button type="button" @click="showPaymentModal = false" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg font-bold hover:bg-gray-200">Cancel</button>
                        <button type="submit" :disabled="paymentForm.processing" class="px-6 py-2 bg-green-600 text-white rounded-lg font-bold hover:bg-green-700 shadow">Confirm Payment</button>
                    </div>
                </form>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
