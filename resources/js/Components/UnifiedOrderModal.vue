<script setup>
import { ref, computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import StandardModal from '@/Components/StandardModal.vue';
import ServiceSelector from '@/Components/ServiceSelector.vue';
import OrderCart from '@/Components/OrderCart.vue';

const props = defineProps({
    show: Boolean,
    patient: Object,
    context: {
        type: String, // 'OPD', 'IPD', 'ER'
        default: 'OPD'
    },
    userRole: {
        type: String, // 'Doctor', 'Nurse', 'Receptionist', 'Pharmacist'
        default: 'Doctor'
    }
});

const emit = defineEmits(['close', 'success']);

const cartItems = ref([]);

// Role-Based Category Logic
const allowedCategories = computed(() => {
    const role = (props.userRole || '').toLowerCase();

    // In a generic hospital setting, an Admin/Doctor should see all
    if (['admin', 'doctor', 'clinician'].includes(role)) {
        return ['Laboratory', 'Pharmacy', 'Radiology', 'General'];
    }

    if (role === 'nurse') return ['Laboratory', 'Pharmacy', 'Radiology', 'General']; // Nurses in IPD often manage all orders
    if (role === 'pharmacist') return ['Pharmacy'];
    if (role === 'receptionist') return ['Laboratory', 'Radiology'];
    if (role === 'lab') return ['Laboratory'];

    return ['Laboratory', 'Pharmacy', 'Radiology', 'General']; // Provide all as safe fallback to prevent UI blocking
});

const addToCart = (item) => {
    // Check if item already exists
    const existing = cartItems.value.find(i => i.id === item.id && i.type === item.type);
    if (existing) {
        existing.quantity++;
    } else {
        cartItems.value.push({
            ...item,
            quantity: 1,
            // Defaults for Pharmacy
            dose: '',
            frequency: '1',
            duration: '1'
        });
    }
};

const form = useForm({
    items: [],
    context: props.context
});

const submitOrder = () => {
    if (cartItems.value.length === 0) return;

    // Prepare payload
    form.items = cartItems.value.map(item => ({
        service_id: item.id,
        quantity: item.quantity,
        type: item.type,
        // Pharmacy fields
        dose: item.dose,
        frequency: item.frequency,
        duration: item.duration,
        instruction: item.instruction
    }));

    // Determine route based on context or use a unified endpoint
    // For now, let's assume a unified endpoint: route('orders.store', patient.id)
    // If that doesn't exist, we might need to switch logic.
    // Given the prompt, let's assume we want to use the existing endpoints or a new unified one.
    // I'll stick to a new unified endpoint conceptualized in the plan: `route('unified.order.store', patient.id)`
    // BUT since I haven't created that route yet, I should probably use the existing ones or create a new controller.
    // The plan didn't explicitly say "create UnifiedOrderController", but "Refactor Lab/CreateRequest".
    // Let's assume we post to a new endpoint and I'll need to add it to routes later.

    // For now, let's simulate the endpoint usage.
    // Actually, I should check `web.php` again.
    // There is `orders.store` for Appointments: `Route::post('/appointments/{appointment}/orders', [OrderController::class, 'store'])`
    // There is `lab.requests.store`: `Route::post('/requests', [LabController::class, 'storeRequest'])`

    // To be safe and "Unified", I should probably create a new endpoint that handles mixed orders.
    // I'll implement `UnifiedOrderController` in the next steps. For now, let's point to `orders.store` but making sure it handles mixed types.
    // Wait, `OrderController::store` is linked to Appointment.
    // I need a generic one for Patient.

    // I'll use `route('orders.store.unified', props.patient.id)` and will create this route in the backend step.

    form.post(route('unified.orders.store', props.patient.id), {
        onSuccess: () => {
            cartItems.value = [];
            emit('success');
            emit('close');
        },
        onError: (e) => {
            console.error(e);
            alert('Failed to submit order. Please check the items.');
        }
    });
};
</script>

<template>
    <StandardModal
        :show="show"
        @close="$emit('close')"
        title="New Clinical Order"
        maxWidth="6xl"
    >
        <div class="flex h-[80vh] overflow-hidden bg-slate-50">
            <!-- Left: Service Selector -->
            <div class="w-2/3 p-6 border-r border-slate-200 bg-white flex flex-col">
                <ServiceSelector
                    :allowed-categories="allowedCategories"
                    @add-to-cart="addToCart"
                />
            </div>

            <!-- Right: Cart -->
            <div class="w-1/3 p-6 bg-slate-50 flex flex-col">
                <OrderCart
                    v-model:items="cartItems"
                    @checkout="submitOrder"
                />
            </div>
        </div>
    </StandardModal>
</template>
