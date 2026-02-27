<script setup>
import { ref, computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ServiceSelector from '@/Components/ServiceSelector.vue';
import OrderCart from '@/Components/OrderCart.vue';
import ReceiptModal from '@/Components/ReceiptModal.vue'; // New Component
import { ShoppingBagIcon, ArrowLeftIcon } from '@heroicons/vue/24/solid';

const page = usePage();
const cartItems = ref([]);
const customerName = ref('');
const paymentMethod = ref('Cash');
const showReceipt = ref(false);
const lastSale = ref(null);

const addToCart = (item) => {
    // Check stock if available in item
    // ServiceSelector returns item from search.
    // If it's a Service, it might not have 'id' of inventory item.
    // For POS, we need to map Service ID to Inventory Logic.
    // We'll pass service_id and let backend handle batch picking.

    const existing = cartItems.value.find(i => i.id === item.id);
    if (existing) {
        existing.quantity++;
    } else {
        cartItems.value.push({
            ...item,
            quantity: 1,
            type: 'Pharmacy',
            // Defaults
            dose: '',
            frequency: '1',
            duration: '1'
        });
    }
};

const form = useForm({
    customer_name: '',
    payment_method: 'Cash',
    cart: []
});

const submitSale = () => {
    if (cartItems.value.length === 0) return;

    form.customer_name = customerName.value || 'Walk-in Customer';
    form.payment_method = paymentMethod.value;
    form.cart = cartItems.value.map(item => ({
        service_id: item.id,
        name: item.name, // Pass for immediate receipt generation if needed, though backend returns it
        quantity: item.quantity,
        dosage: `${item.dose || ''} ${item.frequency || ''} ${item.duration ? 'x'+item.duration+'days' : ''}`.trim(),
        instructions: item.instructions || '' // New field
    }));

    form.post(route('pharmacy.direct-sale.store'), {
        onSuccess: (page) => {
            // Extract sale data from flash or props for Receipt
            // Ideally backend returns the sale object in flash or we assume success
            // Let's mock the receipt data from frontend state for immediate feedback + timestamp
            lastSale.value = {
                id: 'POS-' + Date.now().toString().slice(-6),
                customer: form.customer_name,
                cashier: page.props.auth.user.name,
                date: new Date().toLocaleString(),
                total: cartItems.value.reduce((s, i) => s + (i.price * i.quantity), 0).toFixed(2),
                items: cartItems.value.map(i => ({
                    id: i.id,
                    name: i.name,
                    quantity: i.quantity,
                    total: (i.price * i.quantity).toFixed(2),
                    dosage: `${i.dose || ''} ${i.frequency || ''}`,
                    instructions: i.instructions
                }))
            };

            showReceipt.value = true;
            cartItems.value = [];
            customerName.value = '';
            paymentMethod.value = 'Cash';
        },
        onError: (e) => {
            alert('Sale failed. Check stock or inputs.');
            console.error(e);
        }
    });
};
</script>

<template>
    <ReceiptModal
        :show="showReceipt"
        :sale-data="lastSale"
        :hospital-name="$page.props.hospital_name || 'HMS Hospital'"
        @close="showReceipt = false"
    />
    <Head title="Pharmacy POS" />

    <AuthenticatedLayout>
        <div class="h-[calc(100vh-65px)] flex flex-col bg-slate-50 font-sans">

            <!-- Header -->
            <div class="bg-white border-b px-6 py-4 flex justify-between items-center shadow-sm z-20">
                <div class="flex items-center gap-4">
                    <Link :href="route('pharmacy.index')" class="p-2 rounded-lg hover:bg-slate-100 transition text-slate-500">
                        <ArrowLeftIcon class="w-5 h-5"/>
                    </Link>
                    <div>
                        <h1 class="text-xl font-black text-slate-800 tracking-tight flex items-center">
                            <ShoppingBagIcon class="w-6 h-6 mr-2 text-emerald-600"/>
                            Point of Sale
                        </h1>
                        <p class="text-slate-500 text-sm font-medium">Direct Dispense & Bill</p>
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <div class="flex items-center bg-slate-100 rounded-lg p-1">
                        <input v-model="customerName" placeholder="Guest Name (Optional)" class="bg-transparent border-none text-sm w-48 focus:ring-0">
                    </div>
                    <select v-model="paymentMethod" class="rounded-lg border-slate-200 text-sm font-bold bg-slate-50">
                        <option>Cash</option>
                        <option>Card</option>
                        <option>Mobile</option>
                    </select>
                </div>
            </div>

            <div class="flex-1 flex overflow-hidden">
                <!-- Left: Catalog -->
                <div class="w-full md:w-2/3 p-6 border-r border-slate-200 bg-white flex flex-col">
                    <ServiceSelector
                        :allowed-categories="['Pharmacy']"
                        @add-to-cart="addToCart"
                    />
                </div>

                <!-- Right: Cart -->
                <div class="w-full md:w-1/3 p-6 bg-emerald-50/30 flex flex-col shadow-inner">
                    <OrderCart
                        v-model:items="cartItems"
                        @checkout="submitSale"
                    />
                </div>
            </div>

        </div>
    </AuthenticatedLayout>
</template>
