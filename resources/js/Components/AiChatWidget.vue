<script setup>
import { ref, watch, nextTick, onMounted } from 'vue';
import { usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { 
    ChatBubbleLeftRightIcon, 
    XMarkIcon, 
    PaperAirplaneIcon,
    SparklesIcon
} from '@heroicons/vue/24/solid';

const props = defineProps({
    patientId: {
        type: Number,
        required: true
    }
});

const page = usePage();
const isOpen = ref(false);
const isTyping = ref(false);
const messageInput = ref('');
const messagesContainer = ref(null);

const messages = ref([
    {
        id: 1,
        sender: 'ai',
        text: `Hello ${page.props.auth?.user?.name || 'there'}! I am your AI Hospital Assistant. I can help you check your appointments, summarize your lab reports, or answer general medical questions. How can I help you today?`,
        time: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
    }
]);

const toggleChat = () => {
    isOpen.value = !isOpen.value;
    if (isOpen.value) {
        scrollToBottom();
    }
};

const scrollToBottom = async () => {
    await nextTick();
    if (messagesContainer.value) {
        messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight;
    }
};

const sendMessage = async () => {
    if (!messageInput.value.trim() || isTyping.value) return;

    const userText = messageInput.value.trim();
    messageInput.value = '';

    messages.value.push({
        id: Date.now(),
        sender: 'user',
        text: userText,
        time: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
    });

    scrollToBottom();
    isTyping.value = true;

    try {
        const response = await axios.post('/api/ai/ask', {
            prompt: userText,
            patient_id: props.patientId,
            type: 'patient_context'
        });

        messages.value.push({
            id: Date.now(),
            sender: 'ai',
            text: response.data.answer,
            time: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
        });
    } catch (error) {
        console.error("AI Chat Error:", error);
        messages.value.push({
            id: Date.now(),
            sender: 'ai',
            text: 'I apologize, but I am currently experiencing technical difficulties connecting to the hospital servers. Please try again later or contact reception.',
            time: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
            isError: true
        });
    } finally {
        isTyping.value = false;
        scrollToBottom();
    }
};

onMounted(() => {
    // Optionally load previous chat history from localStorage or API
});

// A simple utility to render markdown-like bold/italic in AI responses
const formatMessage = (text) => {
    if (!text) return '';
    // Replace markdown bold
    let formatted = text.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
    // Replace newlines with <br>
    formatted = formatted.replace(/\n/g, '<br/>');
    return formatted;
};
</script>

<template>
    <div class="fixed bottom-6 right-6 z-50 font-sans">
        <!-- Floating Action Button -->
        <button 
            v-if="!isOpen"
            @click="toggleChat"
            class="w-14 h-14 bg-gradient-to-r from-indigo-600 to-blue-500 rounded-full shadow-2xl flex items-center justify-center hover:scale-105 transition-transform duration-300 focus:outline-none focus:ring-4 focus:ring-blue-300 border-2 border-white"
        >
            <SparklesIcon class="w-6 h-6 text-white absolute top-3 right-3 animate-pulse opacity-50" />
            <ChatBubbleLeftRightIcon class="w-7 h-7 text-white" />
        </button>

        <!-- Chat Window -->
        <transition 
            enter-active-class="transition ease-out duration-300 transform"
            enter-from-class="opacity-0 translate-y-10 scale-95"
            enter-to-class="opacity-100 translate-y-0 scale-100"
            leave-active-class="transition ease-in duration-200 transform"
            leave-from-class="opacity-100 translate-y-0 scale-100"
            leave-to-class="opacity-0 translate-y-10 scale-95"
        >
            <div 
                v-if="isOpen"
                class="absolute bottom-0 right-0 w-80 sm:w-96 bg-white rounded-2xl shadow-2xl overflow-hidden border border-slate-100 flex flex-col h-[500px] max-h-[80vh]"
            >
                <!-- Header -->
                <div class="bg-gradient-to-r from-indigo-600 to-blue-500 p-4 flex items-center justify-between text-white shadow-md relative z-10">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-white/20 rounded-full flex items-center justify-center backdrop-blur-sm relative">
                            <SparklesIcon class="w-5 h-5 text-white" />
                            <div class="absolute bottom-0 right-0 w-3 h-3 bg-green-400 rounded-full border-2 border-indigo-600"></div>
                        </div>
                        <div>
                            <h3 class="font-bold text-sm tracking-wide">HMS Assistant</h3>
                            <p class="text-[10px] text-indigo-100 flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-green-400 animate-pulse"></span> Online
                            </p>
                        </div>
                    </div>
                    <button @click="toggleChat" class="p-1.5 hover:bg-white/20 rounded-lg transition-colors">
                        <XMarkIcon class="w-5 h-5" />
                    </button>
                </div>

                <!-- Messages Area -->
                <div 
                    ref="messagesContainer"
                    class="flex-1 overflow-y-auto p-4 space-y-4 bg-slate-50"
                >
                    <div class="text-xs text-center text-slate-400 mb-4 bg-white py-1 rounded-full w-max mx-auto px-4 shadow-sm border border-slate-100">
                        Today
                    </div>

                    <div 
                        v-for="msg in messages" 
                        :key="msg.id"
                        class="flex flex-col max-w-[85%]"
                        :class="[msg.sender === 'user' ? 'ml-auto items-end' : 'mr-auto items-start']"
                    >
                        <div 
                            class="px-4 py-2.5 rounded-2xl text-sm shadow-sm"
                            :class="[
                                msg.sender === 'user' 
                                    ? 'bg-blue-600 text-white rounded-br-sm' 
                                    : 'bg-white text-slate-700 rounded-bl-sm border border-slate-100 ',
                                msg.isError ? '!bg-red-50 !border-red-100 !text-red-600' : ''
                            ]"
                        >
                            <span v-html="formatMessage(msg.text)" class="leading-relaxed whitespace-pre-line break-words"></span>
                        </div>
                        <span class="text-[10px] text-slate-400 mt-1 px-1" :class="[msg.sender === 'user' ? 'text-right' : 'text-left']">
                            {{ msg.time }}
                        </span>
                    </div>

                    <!-- Typing Indicator -->
                    <div v-if="isTyping" class="mr-auto items-start flex flex-col max-w-[85%]">
                        <div class="px-5 py-3.5 bg-white border border-slate-100 rounded-2xl rounded-bl-sm shadow-sm flex gap-1 items-center">
                            <span class="w-1.5 h-1.5 bg-slate-300 rounded-full animate-bounce"></span>
                            <span class="w-1.5 h-1.5 bg-slate-300 rounded-full animate-bounce" style="animation-delay: 0.15s"></span>
                            <span class="w-1.5 h-1.5 bg-slate-300 rounded-full animate-bounce" style="animation-delay: 0.3s"></span>
                        </div>
                    </div>
                </div>

                <!-- Input Area -->
                <div class="p-3 bg-white border-t border-slate-100">
                    <form @submit.prevent="sendMessage" class="flex gap-2 relative">
                        <input 
                            v-model="messageInput"
                            type="text" 
                            placeholder="Ask about your appointments or labs..."
                            class="flex-1 bg-slate-50 border-transparent focus:border-indigo-300 focus:bg-white focus:ring-0 rounded-xl text-sm py-3 px-4 shadow-inner pr-12 transition-all"
                            :disabled="isTyping"
                        />
                        <button 
                            type="submit"
                            :disabled="!messageInput.trim() || isTyping"
                            class="absolute right-1.5 top-1.5 bottom-1.5 w-10 flex items-center justify-center bg-indigo-600 hover:bg-indigo-700 disabled:bg-slate-300 text-white rounded-lg transition-colors shadow-sm"
                        >
                            <PaperAirplaneIcon class="w-4 h-4 -mr-0.5" />
                        </button>
                    </form>
                    <div class="text-[9px] text-center text-slate-400 mt-2 font-medium">
                        AI can make mistakes. Check important information.
                    </div>
                </div>
            </div>
        </transition>
    </div>
</template>

<style scoped>
/* Scrollbar styling */
::-webkit-scrollbar {
    width: 6px;
}
::-webkit-scrollbar-track {
    background: transparent;
}
::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 10px;
}
::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}
</style>
