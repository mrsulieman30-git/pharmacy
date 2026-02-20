<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeftIcon, BuildingOfficeIcon, CheckCircleIcon } from '@heroicons/vue/24/solid';

const form = useForm({
    name: '',
    contact_person: '',
    phone: '',
    email: '',
});

const submit = () => {
    form.post(route('insurance-providers.store'));
};
</script>

<template>
    <Head title="Add Insurance Provider" />

    <AuthenticatedLayout>
        <div class="min-h-screen flex flex-col items-center justify-center py-12 px-4 sm:px-6 lg:px-8">

            <div class="max-w-lg w-full space-y-8 bg-white p-10 rounded-3xl shadow-2xl border border-gray-100 relative overflow-hidden">
                <!-- Decorative Background -->
                <div class="absolute top-0 left-0 w-full h-2 bg-gradient-to-r from-blue-500 to-indigo-600"></div>

                <div class="flex justify-between items-center">
                    <div>
                        <h2 class="text-3xl font-black text-gray-900">New Provider</h2>
                        <p class="mt-1 text-sm text-gray-500">Register a new insurance company.</p>
                    </div>
                    <div class="h-12 w-12 bg-indigo-50 rounded-2xl flex items-center justify-center text-indigo-600">
                        <BuildingOfficeIcon class="w-6 h-6"/>
                    </div>
                </div>

                <form class="mt-8 space-y-6" @submit.prevent="submit">
                    <div class="rounded-md shadow-sm -space-y-px">
                        <div class="mb-5">
                            <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Provider Name</label>
                            <input id="name" v-model="form.name" type="text" required
                                   class="appearance-none relative block w-full px-4 py-3 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-xl focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 focus:z-10 sm:text-sm shadow-sm"
                                   placeholder="e.g. Blue Cross">
                        </div>
                        <div class="mb-5">
                            <label for="contact_person" class="block text-sm font-medium text-gray-700 mb-1">Contact Person</label>
                            <input id="contact_person" v-model="form.contact_person" type="text"
                                   class="appearance-none relative block w-full px-4 py-3 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-xl focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 focus:z-10 sm:text-sm shadow-sm">
                        </div>
                        <div class="grid grid-cols-2 gap-5 mb-5">
                            <div>
                                <label for="phone" class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                                <input id="phone" v-model="form.phone" type="text"
                                       class="appearance-none relative block w-full px-4 py-3 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-xl focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 focus:z-10 sm:text-sm shadow-sm">
                            </div>
                            <div>
                                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                                <input id="email" v-model="form.email" type="email"
                                       class="appearance-none relative block w-full px-4 py-3 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-xl focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 focus:z-10 sm:text-sm shadow-sm">
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-4">
                        <Link :href="route('insurance-providers.index')" class="flex items-center text-sm font-medium text-gray-600 hover:text-gray-900 transition">
                            <ArrowLeftIcon class="w-4 h-4 mr-1"/> Back
                        </Link>

                        <button type="submit" :disabled="form.processing"
                                class="group relative w-auto flex justify-center py-3 px-6 border border-transparent text-sm font-bold rounded-xl text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 shadow-lg transition transform hover:-translate-y-0.5 disabled:opacity-50">
                            <span class="absolute left-0 inset-y-0 flex items-center pl-3">
                                <CheckCircleIcon class="h-5 w-5 text-indigo-500 group-hover:text-indigo-400" aria-hidden="true" />
                            </span>
                            Create Provider
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
