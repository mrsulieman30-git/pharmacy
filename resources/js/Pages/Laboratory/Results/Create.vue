<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    orderItem: Object,
});

const form = useForm({
    result_value: '',
    result_numeric: null,
    notes: '',
});

// Reference Range Logic (Same as before)
const applicableRange = computed(() => {
    const patient = props.orderItem?.order?.patient;
    if (!patient || !props.orderItem.service?.reference_ranges) return null;

    return props.orderItem.service.reference_ranges.find(range =>
        patient.age >= range.age_min &&
        patient.age <= range.age_max &&
        (range.gender === 'All' || range.gender === patient.gender)
    );
});

const resultFlag = computed(() => {
    if (form.result_numeric === null || !applicableRange.value) return null;
    const value = parseFloat(form.result_numeric);
    if (applicableRange.value.critical_low && value <= applicableRange.value.critical_low) return 'Critical Low';
    if (applicableRange.value.critical_high && value >= applicableRange.value.critical_high) return 'Critical High';
    if (applicableRange.value.range_low && value < applicableRange.value.range_low) return 'Low';
    if (applicableRange.value.range_high && value > applicableRange.value.range_high) return 'High';
    return 'Normal';
});

const submit = () => {
    form.result_value = form.result_numeric !== null ? form.result_numeric.toString() : form.result_value;

    // FIX: Changed 'lab-results.store' to 'lab.results.store' to match web.php
    form.post(route('lab.results.store', props.orderItem.id));
};
</script>

<template>
    <Head title="Enter Lab Result" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Enter Result: {{ orderItem.service.name }}
            </h2>
        </template>
        <div class="py-12">
            <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <form @submit.prevent="submit">
                        <div class="mb-4">
                            <label class="block font-medium text-sm text-gray-700">Result</label>
                            <input type="number" step="any" v-model="form.result_numeric" class="block w-full rounded-md border-gray-300 mt-1">
                        </div>

                        <div v-if="resultFlag" class="mb-4">
                            <span class="px-2 py-1 rounded text-xs font-bold"
                                :class="{
                                    'bg-red-100 text-red-800': resultFlag.includes('Critical'),
                                    'bg-yellow-100 text-yellow-800': ['High','Low'].includes(resultFlag),
                                    'bg-green-100 text-green-800': resultFlag === 'Normal'
                                }">
                                {{ resultFlag }}
                            </span>
                        </div>

                        <div class="mb-4">
                            <label class="block font-medium text-sm text-gray-700">Notes</label>
                            <textarea v-model="form.notes" class="block w-full rounded-md border-gray-300 mt-1"></textarea>
                        </div>

                        <div class="flex justify-end">
                            <Link :href="route('lab.index')" class="text-gray-600 mr-4">Cancel</Link>
                            <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded">Save</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
