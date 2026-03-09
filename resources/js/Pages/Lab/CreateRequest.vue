<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ServiceSelector from '@/Components/ServiceSelector.vue';
import OrderCart from '@/Components/OrderCart.vue';
import { ArrowLeftIcon } from '@heroicons/vue/24/solid';

const props = defineProps({
    patient: Object,
    services: Array, // Ignored, as ServiceSelector fetches via API
});

const cartItems = ref([]);

const addToCart = (item) => {
    const existing = cartItems.value.find(i => i.id === item.id && i.type === item.type);
    if (existing) {
        existing.quantity++;
    } else {
        cartItems.value.push({
            ...item,
            quantity: 1
        });
    }
};

const form = useForm({
    items: [],
    context: 'Lab Page'
});

const submitOrder = () => {
    if (cartItems.value.length === 0) return;

    form.items = cartItems.value.map(item => ({
        service_id: item.id,
        quantity: item.quantity,
        type: item.type
    }));

    form.post(route('unified.orders.store', props.patient.id), {
        onSuccess: () => {
            // Redirect logic handled by backend or Inertia
        }
    });
};
</script>

<template>
    <Head title="Order Lab Tests" />

    <AuthenticatedLayout>
        <div class="h-[calc(100vh-65px)] flex flex-col bg-slate-50 font-sans">

            <div class="bg-white border-b px-6 py-4 flex justify-between items-center shadow-sm z-20">
                <div class="flex items-center gap-4">
                    <button @click="() => window.history.back()" class="p-2 rounded-lg hover:bg-slate-100 transition text-slate-500">
                        <ArrowLeftIcon class="w-5 h-5"/>
                    </button>
                    <div>
                        <h1 class="text-xl font-black text-slate-800 tracking-tight">New Lab Request</h1>
                        <p class="text-slate-500 text-sm font-medium">
                            Ordering for <span class="font-bold text-slate-700">{{ patient.first_name }} {{ patient.last_name }}</span>
                        </p>
                    </div>
                </div>
            </div>

            <div class="flex-1 flex overflow-hidden">
                <!-- Left: Service Selector (Lab Only) -->
                <div class="w-full md:w-2/3 p-6 border-r border-slate-200 bg-white flex flex-col">
                    <ServiceSelector
                        :allowed-categories="['Laboratory']"
                        @add-to-cart="addToCart"
                    />
                </div>

                <!-- Right: Cart -->
                <div class="w-full md:w-1/3 p-6 bg-slate-50 flex flex-col shadow-inner">
                    <OrderCart
                        v-model:items="cartItems"
                        @checkout="submitOrder"
                    />
                </div>
            </div>

        </div>
    </AuthenticatedLayout>
</template>
