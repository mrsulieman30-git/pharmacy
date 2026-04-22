<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import {
    PrinterIcon,
    CurrencyDollarIcon,
    TagIcon,
    ArrowLeftIcon,
    NoSymbolIcon,
    DocumentTextIcon,
    ShieldCheckIcon,
    UserIcon,
    CalendarDaysIcon,
    BanknotesIcon,
    CheckCircleIcon,
    BuildingStorefrontIcon // Added
} from '@heroicons/vue/24/solid';

const props = defineProps({
    bill: Object,
    flash: Object,
});

// --- UI State ---
const showPaymentModal = ref(false);
const showDiscountModal = ref(false);

// --- Helpers ---
import { usePage } from '@inertiajs/vue3';
const page = usePage();
const currencySymbol = computed(() => page.props.settings?.currency_symbol || '$');

const formatCurrency = (value) => {
    const number = parseFloat(value);
    if (isNaN(number)) return `${currencySymbol.value}0.00`;
    const formatted = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(number);
    return `${currencySymbol.value}${formatted}`;
};

const formatDate = (dateString) => {
    if (!dateString) return '-';
    return new Date(dateString).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
};

// --- Computed Logic ---
const balanceDue = computed(() => {
    if (props.bill.balance_due !== undefined && props.bill.balance_due !== null) {
        return parseFloat(props.bill.balance_due);
    }
    const total = parseFloat(props.bill.total_amount || 0);
    const insurance = parseFloat(props.bill.insurance_amount || 0);
    const discount = parseFloat(props.bill.discount_amount || 0);
    const paid = parseFloat(props.bill.paid_amount || 0);
    return Math.max(0, total - insurance - discount - paid);
});

const isPaid = computed(() => props.bill.status === 'Paid');
const isVoid = computed(() => props.bill.status === 'Void');

const statusColor = computed(() => {
    const colors = {
        'Paid': 'bg-green-100 text-green-800 border-green-200',
        'Unpaid': 'bg-red-100 text-red-800 border-red-200',
        'Partial': 'bg-yellow-100 text-yellow-800 border-yellow-200',
        'Void': 'bg-gray-100 text-gray-600 border-gray-200'
    };
    return colors[props.bill.status] || 'bg-gray-100 text-gray-600';
});

const printRoute = computed(() => {
    try { return route('print.billInvoice', { bill: props.bill.id }); }
    catch (e) { return '#'; }
});

// --- Forms ---
const paymentForm = useForm({
    paid_amount: '',
    payment_method: page.props.settings?.payment_methods?.[0] || 'Cash',
});

const discountForm = useForm({
    discount_amount: '',
    discount_reason: '',
});

// --- Actions ---
function openPaymentModal() {
    paymentForm.paid_amount = balanceDue.value > 0 ? balanceDue.value : 0;
    showPaymentModal.value = true;
}

function submitPayment() {
    paymentForm.post(route('billing.recordPayment', props.bill.id), {
        onSuccess: () => showPaymentModal.value = false,
    });
}

function submitDiscount() {
    if (Number(discountForm.discount_amount) <= 0 || Number(discountForm.discount_amount) > balanceDue.value) {
        discountForm.setError('discount_amount', 'Invalid amount.');
        return;
    }
    discountForm.post(route('billing.applyDiscount', props.bill.id), {
        onSuccess: () => {
            showDiscountModal.value = false;
            discountForm.reset();
        },
    });
}

function voidBill() {
    if (confirm('Are you sure you want to void this bill? This action cannot be undone.')) {
        router.delete(route('billing.destroy', { bill: props.bill.id }));
    }
}

// Close on Escape
const onKeyDown = (e) => {
    if (e.key === 'Escape') {
        showPaymentModal.value = false;
        showDiscountModal.value = false;
    }
};
onMounted(() => document.addEventListener('keydown', onKeyDown));
onBeforeUnmount(() => document.removeEventListener('keydown', onKeyDown));
</script>

<template>
    <Head :title="`Invoice #${String(bill.id).padStart(6, '0')}`" />

    <AuthenticatedLayout>
        <!-- Top Bar -->
        <div class="bg-white border-b px-6 py-4 sticky top-0 z-20 shadow-sm">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 max-w-7xl mx-auto">
                <div class="flex items-center gap-4">
                    <Link :href="route('billing.index')" class="p-2 rounded-full hover:bg-gray-100 text-gray-500 transition">
                        <ArrowLeftIcon class="h-5 w-5"/>
                    </Link>
                    <div>
                        <div class="flex items-center gap-3">
                            <h2 class="font-black text-2xl text-gray-900 leading-none tracking-tight">
                                Invoice #{{ String(bill.id).padStart(6, '0') }}
                            </h2>

                            <!-- Status Badge -->
                            <span class="px-2.5 py-0.5 text-[10px] font-bold rounded-full uppercase tracking-wider border" :class="statusColor">
                                {{ bill.status }}
                            </span>

                            <!-- Partner Badge (Top) -->
                             <span v-if="bill.lab_partner" class="px-2.5 py-0.5 text-[10px] font-bold rounded-full uppercase tracking-wider border bg-purple-100 text-purple-800 border-purple-200 flex items-center">
                                <BuildingStorefrontIcon class="w-3 h-3 mr-1"/> {{ bill.lab_partner.name }}
                            </span>
                        </div>
                        <div class="flex items-center text-xs text-gray-500 mt-1 font-medium">
                            <CalendarDaysIcon class="w-3 h-3 mr-1"/> {{ new Date(bill.created_at).toLocaleString() }}
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a :href="printRoute" target="_blank" class="inline-flex items-center justify-center px-4 py-2 bg-white border border-gray-300 rounded-lg font-bold text-xs text-gray-700 uppercase tracking-wider shadow-sm hover:bg-gray-50 transition transform hover:-translate-y-0.5">
                        <PrinterIcon class="h-4 w-4 mr-2"/> Print
                    </a>

                    <template v-if="!isPaid && !isVoid">
                        <button @click="showDiscountModal = true" class="inline-flex items-center justify-center px-4 py-2 bg-amber-50 border border-amber-200 rounded-lg font-bold text-xs text-amber-700 uppercase tracking-wider hover:bg-amber-100 transition transform hover:-translate-y-0.5">
                            <TagIcon class="h-4 w-4 mr-2"/> Discount
                        </button>

                        <button @click="openPaymentModal" class="inline-flex items-center justify-center px-4 py-2 bg-indigo-600 border border-transparent rounded-lg font-bold text-xs text-white uppercase tracking-wider hover:bg-indigo-700 shadow-md transition transform hover:-translate-y-0.5">
                            <CurrencyDollarIcon class="h-4 w-4 mr-2"/> Pay Now
                        </button>
                    </template>

                    <button v-if="$page.props.auth.user.role === 'admin' && !isVoid" @click="voidBill" class="inline-flex items-center justify-center px-3 py-2 text-red-600 hover:bg-red-50 border border-transparent hover:border-red-100 rounded-lg transition ml-2" title="Void Bill">
                        <NoSymbolIcon class="h-5 w-5"/>
                    </button>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="py-8 bg-gray-50 min-h-screen">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

                <div v-if="flash?.success" class="mb-6 p-4 bg-green-100 border-l-4 border-green-500 text-green-800 rounded-r-lg shadow-sm font-medium flex items-center animate-fade-in-down">
                    <CheckCircleIcon class="w-5 h-5 mr-2"/> {{ flash.success }}
                </div>

                <div class="bg-white shadow-lg rounded-2xl overflow-hidden border border-gray-200">

                    <!-- Info Grid -->
                    <div class="grid grid-cols-1 lg:grid-cols-3 border-b border-gray-100">

                        <!-- Billed To (Patient OR Partner) -->
                        <div class="p-6 lg:p-8 lg:col-span-2 border-b lg:border-b-0 lg:border-r border-gray-100">

                            <!-- Logic to show Partner Info prominently if exists -->
                            <div v-if="bill.lab_partner" class="mb-6 bg-purple-50 border border-purple-100 rounded-xl p-4">
                                <h3 class="text-xs font-bold text-purple-600 uppercase tracking-wider mb-2 flex items-center">
                                    <BuildingStorefrontIcon class="w-4 h-4 mr-1"/> Lab Referral (B2B)
                                </h3>
                                <div class="text-lg font-bold text-purple-900">{{ bill.lab_partner.name }}</div>
                                <div class="text-sm text-purple-700 mt-1">
                                    {{ bill.lab_partner.contact_person }} • {{ bill.lab_partner.phone }}
                                </div>
                                <div class="text-xs text-purple-500 mt-2 font-medium uppercase">Discount Applied: {{ bill.lab_partner.discount_percentage }}%</div>
                            </div>

                            <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-4 flex items-center">
                                <UserIcon class="w-4 h-4 mr-1"/> Patient Details
                            </h3>
                            <div v-if="bill.patient" class="flex items-start gap-4">
                                <div class="h-12 w-12 rounded-full bg-gradient-to-br from-blue-100 to-indigo-100 text-indigo-600 flex items-center justify-center text-xl font-bold border border-white shadow-sm">
                                    {{ bill.patient.first_name.charAt(0) }}
                                </div>
                                <div>
                                    <Link :href="route('patients.show', bill.patient.id)" class="text-xl font-bold text-gray-900 hover:text-indigo-600 transition">
                                        {{ bill.patient.first_name }} {{ bill.patient.last_name }}
                                    </Link>
                                    <div class="text-sm text-gray-500 mt-1 font-mono bg-gray-100 inline-block px-2 py-0.5 rounded text-xs">{{ bill.patient.uhid }}</div>
                                    <div class="text-sm text-gray-500 mt-1">{{ bill.patient.primary_phone || 'No Phone' }}</div>
                                </div>
                            </div>
                            <div v-else class="text-gray-500 italic p-4 bg-gray-50 rounded-lg text-center">Unknown Patient / Walk-in Customer</div>
                        </div>

                        <!-- Financial Summary -->
                        <div class="p-6 lg:p-8 bg-slate-50">
                            <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-4 flex items-center">
                                <BanknotesIcon class="w-4 h-4 mr-1"/> Summary
                            </h3>
                            <div class="space-y-3">
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600">Total Services</span>
                                    <span class="font-bold text-gray-900">{{ formatCurrency(bill.total_amount) }}</span>
                                </div>
                                <div class="flex justify-between text-sm" v-if="bill.insurance_amount > 0">
                                    <span class="text-blue-600 flex items-center"><ShieldCheckIcon class="w-3 h-3 mr-1"/> Insurance</span>
                                    <span class="font-bold text-blue-600">-{{ formatCurrency(bill.insurance_amount) }}</span>
                                </div>
                                <div class="flex justify-between text-sm" v-if="bill.discount_amount > 0">
                                    <span class="text-amber-600">Discount</span>
                                    <span class="font-bold text-amber-600">-{{ formatCurrency(bill.discount_amount) }}</span>
                                </div>
                                <div class="flex justify-between text-sm" v-if="bill.paid_amount > 0">
                                    <span class="text-green-600">Paid</span>
                                    <span class="font-bold text-green-600">-{{ formatCurrency(bill.paid_amount) }}</span>
                                </div>
                                <div class="pt-3 mt-1 border-t border-gray-200 flex justify-between items-center">
                                    <span class="text-sm font-bold text-gray-800">Balance Due</span>
                                    <span class="text-2xl font-black" :class="balanceDue > 0 ? 'text-red-600' : 'text-green-600'">
                                        {{ formatCurrency(balanceDue) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Line Items Table -->
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-100">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider w-1/2">Description</th>
                                    <th class="px-4 py-4 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Qty</th>
                                    <th class="px-4 py-4 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Unit Price</th>
                                    <th class="px-4 py-4 text-right text-xs font-bold text-gray-500 uppercase tracking-wider text-blue-600">Insurance</th>
                                    <th class="px-4 py-4 text-right text-xs font-bold text-gray-500 uppercase tracking-wider text-gray-800">Patient</th>
                                    <th class="px-6 py-4 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Total</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-50">
                                <tr v-for="item in bill.items" :key="item.id" class="hover:bg-gray-50/80 transition-colors">
                                    <td class="px-6 py-4">
                                        <div class="font-bold text-sm text-gray-900">{{ item.service?.name || 'Unknown Item' }}</div>
                                        <div class="text-xs text-gray-400 uppercase tracking-wide mt-0.5">{{ item.service?.department || 'General' }}</div>
                                    </td>
                                    <td class="px-4 py-4 text-sm text-gray-600 text-center font-medium">{{ item.quantity }}</td>
                                    <td class="px-4 py-4 text-sm text-gray-600 text-right font-mono">{{ formatCurrency(item.unit_price) }}</td>
                                    <td class="px-4 py-4 text-sm text-right font-mono">
                                        <span v-if="Number(item.insurance_amount) > 0" class="text-blue-600 font-bold bg-blue-50 px-1.5 py-0.5 rounded text-xs">
                                            -{{ formatCurrency(item.insurance_amount) }}
                                        </span>
                                        <span v-else class="text-gray-300">-</span>
                                    </td>
                                    <td class="px-4 py-4 text-sm font-bold text-gray-800 text-right font-mono">{{ formatCurrency(item.patient_co_pay) }}</td>
                                    <td class="px-6 py-4 text-sm font-black text-gray-900 text-right font-mono">{{ formatCurrency(item.total_price) }}</td>
                                </tr>
                                <tr v-if="!bill.items || bill.items.length === 0">
                                    <td colspan="6" class="px-6 py-12 text-center text-gray-400 italic">
                                        <DocumentTextIcon class="w-12 h-12 mx-auto mb-2 opacity-20"/>
                                        No items found on this invoice.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="bg-gray-50 px-6 py-4 text-xs text-gray-400 text-center border-t border-gray-100">
                        Invoice generated automatically by the system.
                    </div>
                </div>

            </div>
        </div>

        <!-- Payment Modal (Glassy iOS Style) -->
        <Teleport to="body">
            <div v-if="showPaymentModal" class="fixed inset-0 z-[9000] flex items-center justify-center px-4" aria-modal="true">
                <!-- Backdrop with Blur -->
                <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm transition-opacity" @click="showPaymentModal = false"></div>

                <!-- Modal Content with Spring Animation -->
                <div class="relative bg-white/95 backdrop-blur-xl rounded-2xl shadow-2xl w-full max-w-sm p-6 transform transition-all scale-100 animate-pop-up border border-white/20">
                    <div class="text-center mb-6">
                        <div class="h-14 w-14 bg-indigo-100 rounded-full flex items-center justify-center mx-auto mb-3 shadow-inner">
                            <CurrencyDollarIcon class="w-8 h-8 text-indigo-600"/>
                        </div>
                        <h2 class="text-xl font-bold text-gray-900">Record Payment</h2>
                        <p class="text-sm text-gray-500">Enter the amount received below.</p>
                    </div>

                    <form @submit.prevent="submitPayment" class="space-y-4">
                        <div class="p-3 bg-blue-50 border border-blue-100 rounded-xl flex justify-between items-center">
                            <span class="text-xs font-bold text-blue-600 uppercase">Outstanding</span>
                            <span class="text-lg font-black text-blue-800">{{ formatCurrency(balanceDue) }}</span>
                        </div>

                        <div>
                            <InputLabel value="Payment Method" class="mb-1 ml-1 text-xs uppercase text-gray-500"/>
                            <select v-model="paymentForm.payment_method" class="block w-full border-gray-300 rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option v-for="method in page.props.settings?.payment_methods" :key="method" :value="method">
                                    {{ method }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <InputLabel value="Amount Received" class="mb-1 ml-1 text-xs uppercase text-gray-500"/>
                            <div class="relative">
                                <span class="absolute left-3 top-2.5 text-gray-500">{{ currencySymbol }}</span>
                                <input type="number" step="0.01" v-model="paymentForm.paid_amount" class="block w-full pl-7 border-gray-300 rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-lg font-bold" autofocus>
                            </div>
                            <InputError :message="paymentForm.errors.paid_amount" class="mt-1"/>
                        </div>

                        <div class="flex gap-3 pt-2">
                            <button type="button" @click="showPaymentModal = false" class="flex-1 py-3 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl font-bold transition">Cancel</button>
                            <button type="submit" :disabled="paymentForm.processing" class="flex-1 py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-bold shadow-lg transition transform active:scale-95">Confirm</button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>

        <!-- Discount Modal -->
        <Teleport to="body">
            <div v-if="showDiscountModal" class="fixed inset-0 z-[9000] flex items-center justify-center px-4" aria-modal="true">
                <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm transition-opacity" @click="showDiscountModal = false"></div>
                <div class="relative bg-white/95 backdrop-blur-xl rounded-2xl shadow-2xl w-full max-w-sm p-6 transform transition-all animate-pop-up border border-white/20">
                    <div class="text-center mb-6">
                        <div class="h-14 w-14 bg-amber-100 rounded-full flex items-center justify-center mx-auto mb-3 shadow-inner">
                            <TagIcon class="w-8 h-8 text-amber-600"/>
                        </div>
                        <h2 class="text-xl font-bold text-gray-900">Apply Discount</h2>
                        <p class="text-sm text-gray-500">Reduce the total payable amount.</p>
                    </div>

                    <form @submit.prevent="submitDiscount" class="space-y-4">
                        <div>
                            <InputLabel value="Discount Amount ($)" class="mb-1 ml-1 text-xs uppercase text-gray-500"/>
                            <input type="number" step="0.01" v-model="discountForm.discount_amount" class="block w-full border-gray-300 rounded-xl shadow-sm focus:border-amber-500 focus:ring-amber-500 text-lg font-bold">
                            <InputError :message="discountForm.errors.discount_amount" class="mt-1"/>
                        </div>

                        <div>
                            <InputLabel value="Reason" class="mb-1 ml-1 text-xs uppercase text-gray-500"/>
                            <input type="text" v-model="discountForm.discount_reason" placeholder="e.g. Staff, Charity" class="block w-full border-gray-300 rounded-xl shadow-sm focus:border-amber-500 focus:ring-amber-500">
                            <InputError :message="discountForm.errors.discount_reason" class="mt-1"/>
                        </div>

                        <div class="flex gap-3 pt-2">
                            <button type="button" @click="showDiscountModal = false" class="flex-1 py-3 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl font-bold transition">Cancel</button>
                            <button type="submit" :disabled="discountForm.processing" class="flex-1 py-3 bg-amber-500 hover:bg-amber-600 text-white rounded-xl font-bold shadow-lg transition transform active:scale-95">Apply</button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>

    </AuthenticatedLayout>
</template>

<style scoped>
@keyframes pop-up {
    0% { opacity: 0; transform: scale(0.95) translateY(10px); }
    100% { opacity: 1; transform: scale(1) translateY(0); }
}
.animate-pop-up {
    animation: pop-up 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
}
@keyframes fade-in-down {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}
.animate-fade-in-down {
    animation: fade-in-down 0.3s ease-out forwards;
}
</style>
