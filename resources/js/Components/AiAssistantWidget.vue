<script setup>
import { ref } from 'vue';
import { SparklesIcon, XMarkIcon, PaperAirplaneIcon } from '@heroicons/vue/24/solid';
import axios from 'axios';

const isOpen = ref(false);
const messages = ref([
    { role: 'system', text: 'Hello! I am your AI Medical Assistant. I can explain terms, check interactions, or summarize text. I do not see patient data.' }
]);
const input = ref('');
const isLoading = ref(false);

const toggle = () => isOpen.value = !isOpen.value;

const sendMessage = async () => {
    if (!input.value.trim()) return;

    const userText = input.value;
    messages.value.push({ role: 'user', text: userText });
    input.value = '';
    isLoading.value = true;

    try {
        const { data } = await axios.post(route('api.ai.ask'), {
            prompt: userText,
            type: 'general' // Default to general
        });
        messages.value.push({ role: 'ai', text: data.answer });
    } catch (e) {
        messages.value.push({ role: 'ai', text: 'Sorry, I encountered an error connecting to the AI service.' });
    } finally {
        isLoading.value = false;
    }
};
</script>

<template>
    <div class="fixed bottom-6 right-6 z-50 flex flex-col items-end">
        <!-- Chat Window -->
        <transition enter-active-class="transition ease-out duration-200" enter-from-class="opacity-0 translate-y-4" enter-to-class="opacity-100 translate-y-0" leave-active-class="transition ease-in duration-150" leave-from-class="opacity-100 translate-y-0" leave-to-class="opacity-0 translate-y-4">
            <div v-if="isOpen" class="mb-4 w-80 md:w-96 bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col h-[500px]">
                <!-- Header -->
                <div class="bg-gradient-to-r from-violet-600 to-indigo-600 p-4 flex justify-between items-center text-white">
                    <div class="flex items-center gap-2">
                        <SparklesIcon class="w-5 h-5"/>
                        <h3 class="font-bold text-sm">AI Assistant</h3>
                    </div>
                    <button @click="toggle" class="hover:bg-white/20 rounded-full p-1 transition"><XMarkIcon class="w-5 h-5"/></button>
                </div>

                <!-- Messages -->
                <div class="flex-1 overflow-y-auto p-4 space-y-4 bg-slate-50">
                    <div v-for="(msg, i) in messages" :key="i" class="flex" :class="msg.role === 'user' ? 'justify-end' : 'justify-start'">
                        <div class="max-w-[85%] rounded-2xl p-3 text-sm leading-relaxed shadow-sm"
                             :class="msg.role === 'user' ? 'bg-indigo-600 text-white rounded-tr-none' : 'bg-white border border-slate-200 text-slate-700 rounded-tl-none'">
                            <p v-if="msg.role === 'ai'" class="text-[10px] font-bold text-indigo-500 mb-1 uppercase tracking-wider">AI Helper</p>
                            {{ msg.text }}
                        </div>
                    </div>
                    <div v-if="isLoading" class="flex justify-start">
                        <div class="bg-white border border-slate-200 rounded-2xl rounded-tl-none p-3 shadow-sm">
                            <div class="flex gap-1">
                                <span class="w-2 h-2 bg-indigo-400 rounded-full animate-bounce"></span>
                                <span class="w-2 h-2 bg-indigo-400 rounded-full animate-bounce delay-75"></span>
                                <span class="w-2 h-2 bg-indigo-400 rounded-full animate-bounce delay-150"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Input -->
                <div class="p-3 bg-white border-t border-slate-200">
                    <form @submit.prevent="sendMessage" class="flex gap-2">
                        <input v-model="input" placeholder="Ask a question..." class="flex-1 rounded-xl border-slate-200 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                        <button type="submit" :disabled="isLoading || !input" class="bg-indigo-600 text-white p-2 rounded-xl hover:bg-indigo-700 disabled:opacity-50 transition shadow-lg shadow-indigo-200">
                            <PaperAirplaneIcon class="w-5 h-5"/>
                        </button>
                    </form>
                    <p class="text-[10px] text-center text-slate-400 mt-2">Do not enter patient names or IDs.</p>
                </div>
            </div>
        </transition>

        <!-- Toggle Button -->
        <button @click="toggle" class="bg-violet-600 hover:bg-violet-700 text-white p-4 rounded-full shadow-xl shadow-violet-300 transition-transform hover:scale-110 active:scale-95 group">
            <SparklesIcon v-if="!isOpen" class="w-6 h-6 group-hover:animate-spin-slow"/>
            <XMarkIcon v-else class="w-6 h-6"/>
        </button>
    </div>
</template>

<style scoped>
.animate-spin-slow { animation: spin 3s linear infinite; }
@keyframes spin { 100% { transform: rotate(360deg); } }
</style>
