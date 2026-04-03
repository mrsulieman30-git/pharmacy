<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Chat" />

    <AuthenticatedLayout>
        <template #header>
            💬 Internal Chat
        </template>

        <div class="max-w-4xl mx-auto">
            <div class="bg-white/80 backdrop-blur-xl rounded-2xl shadow-sm border border-white/50 p-12 text-center">
                <div class="h-16 w-16 mx-auto bg-gradient-to-br from-indigo-500 to-blue-400 rounded-2xl flex items-center justify-center text-white mb-6">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-8 h-8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 0 1-.825-.242m9.345-8.334a2.126 2.126 0 0 0-.476-.095 48.64 48.64 0 0 0-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0 0 11.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155" />
                    </svg>
                </div>
                <h2 class="text-2xl font-bold text-slate-800 mb-3">Internal Messaging</h2>
                <p class="text-slate-500 max-w-md mx-auto">
                    Use the floating chat widget in the bottom-right corner to start conversations with your colleagues.
                    You can share files, link patients and lab results using <strong>@mentions</strong>.
                </p>
                <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-4 max-w-xl mx-auto">
                    <div class="bg-slate-50 rounded-xl p-4 border border-slate-100">
                        <div class="text-2xl mb-2">💬</div>
                        <p class="text-xs font-bold text-slate-700">Real-time Chat</p>
                        <p class="text-[10px] text-slate-400 mt-1">Instant messaging with colleagues</p>
                    </div>
                    <div class="bg-slate-50 rounded-xl p-4 border border-slate-100">
                        <div class="text-2xl mb-2">📎</div>
                        <p class="text-xs font-bold text-slate-700">File Sharing</p>
                        <p class="text-[10px] text-slate-400 mt-1">Images & documents up to 5MB</p>
                    </div>
                    <div class="bg-slate-50 rounded-xl p-4 border border-slate-100">
                        <div class="text-2xl mb-2">@</div>
                        <p class="text-xs font-bold text-slate-700">Smart Mentions</p>
                        <p class="text-[10px] text-slate-400 mt-1">Link patients, tests & services</p>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
