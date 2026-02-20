<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { PlusCircleIcon, XMarkIcon, ArchiveBoxIcon } from '@heroicons/vue/24/solid';

const props = defineProps({
    orderSet: { type: Object, default: null }, // If editing
    services: Array, // All available services
});

const form = useForm({
    name: props.orderSet?.name || '',
    description: props.orderSet?.description || '',
    service_ids: props.orderSet?.items.map(i => i.service_id) || [],
});

const searchService = ref('');

// Filter services for the picker
const filteredServices = computed(() => {
    if (!searchService.value) return [];
    const q = searchService.value.toLowerCase();
    return props.services.filter(s => s.name.toLowerCase().includes(q)).slice(0, 5);
});

const addService = (service) => {
    if (!form.service_ids.includes(service.id)) {
        form.service_ids.push(service.id);
    }
    searchService.value = ''; // Clear search after add
};

const removeService = (id) => {
    form.service_ids = form.service_ids.filter(sid => sid !== id);
};

const getServiceDetails = (id) => {
    return props.services.find(s => s.id === id);
};

const submit = () => {
    if (props.orderSet) {
        form.put(route('order-sets.update', props.orderSet.id));
    } else {
        form.post(route('order-sets.store'));
    }
};
</script>

<template>
    <Head title="Order Set Builder" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ orderSet ? 'Edit Order Set' : 'Create Order Set' }}
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white shadow sm:rounded-lg p-6">

                    <form @submit.prevent="submit" class="space-y-6">

                        <div>
                            <InputLabel value="Protocol Name" />
                            <TextInput v-model="form.name" type="text" class="mt-1 block w-full" placeholder="e.g. Pre-Op Assessment" required />
                        </div>

                        <div>
                            <InputLabel value="Description" />
                            <textarea v-model="form.description" rows="2" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm"></textarea>
                        </div>

                        <div class="border-t pt-4">
                            <h3 class="font-medium text-gray-900 mb-2">Included Services</h3>

                            <div class="relative mb-4">
                                <TextInput v-model="searchService" type="text" class="w-full" placeholder="Type to search services (Labs, Meds, etc)..." />

                                <div v-if="filteredServices.length > 0" class="absolute z-10 w-full bg-white border border-gray-200 rounded-md shadow-lg mt-1 max-h-48 overflow-y-auto">
                                    <div v-for="service in filteredServices" :key="service.id"
                                         @click="addService(service)"
                                         class="px-4 py-2 hover:bg-indigo-50 cursor-pointer flex justify-between items-center">
                                        <span>{{ service.name }}</span>
                                        <span class="text-xs text-gray-500 uppercase">{{ service.department }}</span>
                                    </div>
                                </div>
                            </div>

                            <div v-if="form.service_ids.length > 0" class="space-y-2 bg-gray-50 p-4 rounded-md">
                                <div v-for="id in form.service_ids" :key="id" class="flex justify-between items-center bg-white p-2 rounded border">
                                    <div class="flex items-center">
                                        <ArchiveBoxIcon class="w-4 h-4 text-gray-400 mr-2"/>
                                        <span class="text-sm font-medium">{{ getServiceDetails(id)?.name || 'Unknown' }}</span>
                                    </div>
                                    <button type="button" @click="removeService(id)" class="text-red-500 hover:text-red-700">
                                        <XMarkIcon class="w-5 h-5"/>
                                    </button>
                                </div>
                            </div>
                            <div v-else class="text-sm text-gray-500 italic text-center py-4 border-2 border-dashed rounded-md">
                                No services added to this set yet.
                            </div>
                        </div>

                        <div class="flex justify-end gap-3">
                            <Link :href="route('order-sets.index')" class="px-4 py-2 bg-white border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">Cancel</Link>
                            <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                                Save Order Set
                            </PrimaryButton>
                        </div>

                    </form>

                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
