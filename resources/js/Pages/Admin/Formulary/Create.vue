<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const form = useForm({
    name: '',
    code: '',
    price: 0,
    units: 'Tablet',
    formulary_status: 'Formulary',
    is_controlled_substance: false,
});

const submit = () => {
    form.post(route('formulary.store'));
};
</script>

<template>
    <Head title="Add Medication" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800">Add to Master Formulary</h2>
        </template>

        <div class="py-12">
            <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white shadow rounded-lg p-6">
                    <form @submit.prevent="submit" class="space-y-6">

                        <div>
                            <label class="block font-bold text-gray-700">Medication Name</label>
                            <input v-model="form.name" type="text" class="w-full border-gray-300 rounded-lg" placeholder="e.g. Paracetamol 500mg" required>
                            <p class="text-xs text-gray-500 mt-1">This is the name Doctors will see.</p>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block font-bold text-gray-700">Base Selling Price ($)</label>
                                <input v-model="form.price" type="number" step="0.01" class="w-full border-gray-300 rounded-lg" required>
                            </div>
                            <div>
                                <label class="block font-bold text-gray-700">Dispensing Unit</label>
                                <input v-model="form.units" type="text" class="w-full border-gray-300 rounded-lg" list="units">
                                <datalist id="units"><option>Tablet</option><option>Capsule</option><option>Bottle</option><option>Vial</option></datalist>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block font-bold text-gray-700">Formulary Status</label>
                                <select v-model="form.formulary_status" class="w-full border-gray-300 rounded-lg">
                                    <option>Formulary</option>
                                    <option>Non-Formulary</option>
                                    <option>Restricted</option>
                                </select>
                            </div>
                            <div class="flex items-center mt-6">
                                <label class="flex items-center cursor-pointer">
                                    <input type="checkbox" v-model="form.is_controlled_substance" class="rounded border-gray-300 text-red-600 focus:ring-red-500">
                                    <span class="ml-2 font-bold text-red-600">Controlled Substance?</span>
                                </label>
                            </div>
                        </div>

                        <div class="flex justify-end gap-3 pt-4 border-t">
                            <Link :href="route('formulary.index')" class="px-4 py-2 border rounded-lg text-gray-600">Cancel</Link>
                            <PrimaryButton :disabled="form.processing">Add Medication</PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
