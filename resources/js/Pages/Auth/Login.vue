<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm, usePage, router } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const page = usePage();
const hospitalName = computed(() => page.props.hospital_name || 'HMS Hospital');
const hospitalLogo = computed(() => page.props.hospital_logo);
const currentLocale = computed(() => page.props.locale || 'en');

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};

const switchLanguage = (lang) => {
    router.get(route('language.switch', lang));
};
</script>

<template>
    <div class="min-h-screen bg-gradient-to-br from-slate-900 via-indigo-900 to-slate-900 flex items-center justify-center p-6 relative overflow-hidden" :dir="currentLocale === 'ar' ? 'rtl' : 'ltr'">
        <Head title="Log in" />

        <!-- Background Elements -->
        <div class="absolute top-0 left-0 w-full h-full overflow-hidden pointer-events-none">
            <div class="absolute top-[-10%] right-[-10%] w-[500px] h-[500px] bg-indigo-600/20 rounded-full blur-[100px]"></div>
            <div class="absolute bottom-[-10%] left-[-10%] w-[500px] h-[500px] bg-blue-600/20 rounded-full blur-[100px]"></div>
        </div>

        <div class="w-full max-w-md bg-white/95 backdrop-blur-xl rounded-3xl shadow-2xl overflow-hidden relative z-10 border border-white/20">

            <!-- Language Switcher -->
            <div class="absolute top-4 right-4 rtl:right-auto rtl:left-4 z-20">
                <div class="flex gap-2">
                    <button
                        @click="switchLanguage('en')"
                        class="px-2 py-1 text-xs font-bold rounded transition-colors"
                        :class="currentLocale === 'en' ? 'bg-indigo-600 text-white' : 'text-gray-500 hover:bg-gray-100'"
                    >
                        EN
                    </button>
                    <button
                        @click="switchLanguage('ar')"
                        class="px-2 py-1 text-xs font-bold rounded transition-colors"
                        :class="currentLocale === 'ar' ? 'bg-indigo-600 text-white' : 'text-gray-500 hover:bg-gray-100'"
                    >
                        عربي
                    </button>
                </div>
            </div>

            <!-- Header / Logo -->
            <div class="pt-10 pb-6 px-8 text-center border-b border-gray-100 bg-gradient-to-b from-white to-gray-50/50">
                <div v-if="hospitalLogo" class="mb-6 flex justify-center">
                    <img :src="hospitalLogo" alt="Logo" class="h-20 w-auto object-contain drop-shadow-md transition-transform hover:scale-105 duration-300">
                </div>
                <div v-else class="mb-6 flex justify-center">
                    <div class="h-20 w-20 bg-indigo-600 rounded-2xl flex items-center justify-center text-white text-3xl font-black shadow-lg shadow-indigo-500/30">
                        H
                    </div>
                </div>

                <h1 class="text-2xl font-black text-gray-900 tracking-tight">{{ hospitalName }}</h1>
                <p class="text-gray-500 text-sm mt-2 font-medium">{{ $t('Enter your credentials to access your account') }}</p>
            </div>

            <div class="p-8">
                <div v-if="status" class="mb-4 text-sm font-medium text-green-600 bg-green-50 p-3 rounded-lg border border-green-200">
                    {{ status }}
                </div>

                <form @submit.prevent="submit" class="space-y-5">
                    <div>
                        <InputLabel for="email" :value="$t('Email')" class="ml-1 mb-1.5" />
                        <TextInput
                            id="email"
                            type="email"
                            class="block w-full h-12 px-4 rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm transition-all"
                            v-model="form.email"
                            required
                            autofocus
                            autocomplete="username"
                            placeholder="doctor@hospital.com"
                        />
                        <InputError class="mt-2" :message="form.errors.email" />
                    </div>

                    <div>
                        <InputLabel for="password" :value="$t('Password')" class="ml-1 mb-1.5" />
                        <TextInput
                            id="password"
                            type="password"
                            class="block w-full h-12 px-4 rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm transition-all"
                            v-model="form.password"
                            required
                            autocomplete="current-password"
                            placeholder="••••••••"
                        />
                        <InputError class="mt-2" :message="form.errors.password" />
                    </div>

                    <div class="flex items-center justify-between">
                        <label class="flex items-center cursor-pointer group">
                            <Checkbox name="remember" v-model:checked="form.remember" class="text-indigo-600 focus:ring-indigo-500 rounded border-gray-300" />
                            <span class="ms-2 text-sm text-gray-600 group-hover:text-gray-900 transition-colors">{{ $t('Remember me') }}</span>
                        </label>

                        <Link
                            v-if="canResetPassword"
                            :href="route('password.request')"
                            class="text-sm text-indigo-600 hover:text-indigo-800 font-bold transition-colors hover:underline"
                        >
                            {{ $t('Forgot your password?') }}
                        </Link>
                    </div>

                    <div class="pt-2">
                        <PrimaryButton
                            class="w-full justify-center h-12 text-base font-bold bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 shadow-lg shadow-indigo-200 transition-all transform hover:-translate-y-0.5"
                            :class="{ 'opacity-75 cursor-not-allowed': form.processing }"
                            :disabled="form.processing"
                        >
                            <span v-if="form.processing" class="mr-2">
                                <svg class="animate-spin h-4 w-4 text-white inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                            </span>
                            {{ $t('Log in') }}
                        </PrimaryButton>
                    </div>
                </form>
            </div>

            <div class="bg-gray-50 p-4 text-center text-xs text-gray-400 font-medium">
                &copy; {{ new Date().getFullYear() }} {{ hospitalName }}. All rights reserved.
            </div>
        </div>
    </div>
</template>
