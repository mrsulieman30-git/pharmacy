<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({
    settings: Object, // { hospital_name: 'X', ... }
});

const form = useForm({
    hospital_name: props.settings.hospital_name || '',
    hospital_address: props.settings.hospital_address || '',
    hospital_phone: props.settings.hospital_phone || '',
    hospital_email: props.settings.hospital_email || '',
    currency_symbol: props.settings.currency_symbol || '$',
    // hospital_logo: null // handle file upload if needed
});

const submit = () => {
    form.post(route('admin.settings.update'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="System Settings" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">System Settings</h2>
        </template>

        <div class="py-12">
            <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white shadow sm:rounded-lg">
                    <form @submit.prevent="submit" class="p-6 space-y-6">

                        <div>
                            <h3 class="text-lg font-medium text-gray-900">General Configuration</h3>
                            <p class="text-sm text-gray-500">These details appear on printed reports and invoices.</p>
                        </div>

                        <div class="grid grid-cols-1 gap-6">
                            <div>
                                <InputLabel for="name" value="Hospital Name" />
                                <TextInput id="name" type="text" class="mt-1 block w-full" v-model="form.hospital_name" />
                            </div>

                            <div>
                                <InputLabel for="address" value="Address" />
                                <TextInput id="address" type="text" class="mt-1 block w-full" v-model="form.hospital_address" />
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <InputLabel for="phone" value="Phone" />
                                    <TextInput id="phone" type="text" class="mt-1 block w-full" v-model="form.hospital_phone" />
                                </div>
                                <div>
                                    <InputLabel for="email" value="Email" />
                                    <TextInput id="email" type="email" class="mt-1 block w-full" v-model="form.hospital_email" />
                                </div>
                            </div>

                             <div>
                                <InputLabel for="currency" value="Currency Symbol" />
                                <TextInput id="currency" type="text" class="mt-1 block w-20" v-model="form.currency_symbol" />
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                                Save Settings
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
