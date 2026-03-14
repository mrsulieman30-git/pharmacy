<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import Modal from '@/Components/Modal.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import { ExclamationTriangleIcon, ArrowPathIcon } from '@heroicons/vue/24/solid';
import { ref } from 'vue';

const props = defineProps({
    orderItem: Object,
    inventory: Array, // These are InventoryItem models
});

const isControlled = props.orderItem.service.is_controlled_substance;

const form = useForm({
    inventory_item_id: '', // FIX: Updated to match controller/model
    quantity_dispensed: 1,
    verifier_email: '',
    verifier_password: '',
});

const showReturnModal = ref(false);
const returnForm = useForm({
    dispensation_id: props.orderItem.dispensation?.id || '',
    quantity_returned: 1,
    reason_code: 'Wrong Item',
    restock: true,
    notes: ''
});

const submit = () => {
    form.post(route('pharmacy.dispense.store', props.orderItem.id));
};

const submitReturn = () => {
    returnForm.post(route('pharmacy.return.store'), {
        onSuccess: () => showReturnModal.value = false
    });
};
</script>

<template>
    <Head title="Dispense Medication" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Dispense Medication</h2>

                <SecondaryButton v-if="orderItem.status === 'Completed'" @click="showReturnModal = true" class="text-orange-600 border-orange-200 bg-orange-50 hover:bg-orange-100">
                    <ArrowPathIcon class="w-4 h-4 mr-2" />
                    Process Return
                </SecondaryButton>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white shadow overflow-hidden sm:rounded-lg">
                    <div class="p-6 border-b border-gray-200 bg-gray-50">
                        <h3 class="text-lg font-bold text-gray-900">{{ orderItem.service.name }}</h3>
                        <p class="text-sm text-gray-600 mt-1">
                            Patient: {{ orderItem.order.patient.first_name }} {{ orderItem.order.patient.last_name }}
                        </p>

                        <!-- Controlled Substance Warning -->
                        <div v-if="isControlled" class="mt-4 p-3 bg-red-50 border border-red-200 rounded-md flex items-start">
                            <ExclamationTriangleIcon class="h-5 w-5 text-red-500 mr-2 flex-shrink-0"/>
                            <div class="text-sm text-red-700">
                                <strong>Controlled Substance Alert:</strong> This medication requires dual-verification.
                                Another authorized user must enter their credentials below to proceed.
                            </div>
                        </div>
                    </div>

                    <form @submit.prevent="submit" class="p-6 space-y-6">

                        <!-- Batch Selection -->
                        <div>
                            <InputLabel for="inventory_item_id" value="Select Stock Batch" />
                            <select id="inventory_item_id" v-model="form.inventory_item_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                <option value="" disabled>Select a batch...</option>
                                <option v-for="batch in inventory" :key="batch.id" :value="batch.id">
                                    Batch: {{ batch.batch_number || 'N/A' }} | Exp: {{ batch.expiry_date || 'N/A' }} | Stock: {{ batch.quantity_in_stock }}
                                </option>
                            </select>
                            <InputError :message="form.errors.inventory_item_id" class="mt-2" />
                        </div>

                        <!-- Quantity -->
                        <div>
                            <InputLabel for="quantity" value="Quantity to Dispense" />
                            <TextInput id="quantity" type="number" class="mt-1 block w-full" v-model="form.quantity_dispensed" min="1" />
                            <InputError :message="form.errors.quantity_dispensed" class="mt-2" />
                        </div>

                        <!-- Verifier Section (Only for Controlled Substances) -->
                        <div v-if="isControlled" class="border-t pt-4 mt-4">
                            <h4 class="font-bold text-gray-700 mb-4">Witness / Verifier Verification</h4>

                            <div class="mb-4">
                                <InputLabel for="v_email" value="Verifier Email" />
                                <TextInput id="v_email" type="email" class="mt-1 block w-full" v-model="form.verifier_email" placeholder="Witness email" />
                                <InputError :message="form.errors.verifier_email" class="mt-2" />
                            </div>

                            <div class="mb-4">
                                <InputLabel for="v_pass" value="Verifier Password" />
                                <TextInput id="v_pass" type="password" class="mt-1 block w-full" v-model="form.verifier_password" placeholder="Witness password" />
                                <InputError :message="form.errors.verifier_password" class="mt-2" />
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <Link :href="route('pharmacy.index')" class="mr-4 flex items-center text-gray-600 hover:underline">Cancel</Link>
                            <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                                Confirm & Dispense
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <Modal :show="showReturnModal" @close="showReturnModal = false">
            <div class="p-6">
                <h2 class="text-lg font-bold text-gray-900 mb-4">Return Medication</h2>

                <form @submit.prevent="submitReturn" class="space-y-4">
                    <div v-if="orderItem.dispensation">
                        <InputLabel value="Quantity to Return" />
                        <TextInput type="number" v-model="returnForm.quantity_returned" class="w-full mt-1" :max="orderItem.dispensation.quantity_dispensed" min="1" required />
                        <InputError :message="returnForm.errors.quantity_returned" class="mt-1" />
                        <p class="text-xs text-gray-500 mt-1">Max available to return: {{ orderItem.dispensation.quantity_dispensed }}</p>
                    </div>

                    <div>
                        <InputLabel value="Reason Code" />
                        <select v-model="returnForm.reason_code" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm">
                            <option>Wrong Item</option>
                            <option>Patient Discharge</option>
                            <option>Expired</option>
                            <option>Damaged</option>
                            <option>Refused by Patient</option>
                        </select>
                        <InputError :message="returnForm.errors.reason_code" class="mt-1" />
                    </div>

                    <div>
                        <InputLabel value="Notes (Optional)" />
                        <TextInput type="text" v-model="returnForm.notes" class="w-full mt-1" />
                        <InputError :message="returnForm.errors.notes" class="mt-1" />
                    </div>

                    <div class="flex items-center mt-4">
                        <input type="checkbox" id="restock" v-model="returnForm.restock" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        <label for="restock" class="ml-2 text-sm text-gray-600">Restock to Inventory</label>
                    </div>

                    <div class="flex justify-end gap-3 pt-4">
                        <SecondaryButton @click="showReturnModal = false">Cancel</SecondaryButton>
                        <PrimaryButton :class="{ 'opacity-50': returnForm.processing }" :disabled="returnForm.processing || !orderItem.dispensation">Confirm Return</PrimaryButton>
                    </div>

                    <div v-if="!orderItem.dispensation" class="text-red-500 text-sm mt-2">
                        Dispensation record not found. Cannot process return.
                    </div>
                </form>
            </div>
        </Modal>

    </AuthenticatedLayout>
</template>
