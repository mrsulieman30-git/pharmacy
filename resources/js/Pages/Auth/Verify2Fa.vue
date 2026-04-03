<script setup>
import { useForm, Head } from '@inertiajs/vue3';
import { ref } from 'vue';

const form = useForm({
    code: '',
});

const error = ref('');

const submit = () => {
    form.post(route('2fa.verify'), {
        onError: (err) => {
            error.value = err.code || 'Invalid verification code.';
        }
    });
};
</script>

<template>
    <Head title="Two-Factor Authentication" />

    <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-slate-50">
        <div class="w-full sm:max-w-md mt-6 px-6 py-8 bg-white shadow-xl rounded-3xl border border-slate-100">
            
            <div class="text-center mb-6">
                <div class="w-16 h-16 bg-indigo-50 rounded-2xl flex items-center justify-center mx-auto mb-4 border border-indigo-100">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-8 h-8 text-indigo-600">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>
                </div>
                <h2 class="font-black text-xl text-slate-800">Security Verification</h2>
                <p class="text-xs text-slate-500 mt-1">We sent a 4-digit code to your email. Enter it below.</p>
            </div>

            <form @submit.prevent="submit" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase">Verification Code</label>
                    <input 
                        v-model="form.code" 
                        required 
                        autofocus 
                        type="text" 
                        maxlength="4"
                        placeholder="0000" 
                        class="mt-1 block w-full text-center text-2xl tracking-[0.5em] font-black rounded-2xl border border-slate-200 focus:border-indigo-400 focus:ring-indigo-100" 
                    />
                </div>

                <div v-if="error" class="text-red-500 text-xs font-bold text-center">
                    {{ error }}
                </div>

                <button 
                    type="submit" 
                    :disabled="form.processing"
                    class="w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm rounded-2xl shadow-indigo-200/50 shadow-lg hover:shadow-xl transition flex items-center justify-center"
                >
                    <span v-if="form.processing">Verifying...</span>
                    <span v-else>Verify & Continue</span>
                </button>
            </form>

            <div class="mt-6 text-center">
                <Link :href="route('logout')" method="post" as="button" class="text-xs text-slate-400 hover:text-slate-600 underline">
                    Log out representing current login
                </Link>
            </div>

        </div>
    </div>
</template>
