<script setup>
import { ref, computed, onMounted, onUnmounted, nextTick, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import axios from 'axios';
import {
    ChatBubbleLeftRightIcon,
    XMarkIcon,
    PaperAirplaneIcon,
    PaperClipIcon,
    MagnifyingGlassIcon,
    PlusIcon,
    ArrowLeftIcon,
    DocumentIcon,
    PhotoIcon,
    UserIcon,
    BeakerIcon,
    ClipboardDocumentIcon,
} from '@heroicons/vue/24/outline';

const page = usePage();
const userId = computed(() => page.props.auth?.user?.id);

// --- State ---
const isOpen = ref(false);
const conversations = ref([]);
const activeConversation = ref(null);
const messages = ref([]);
const messageInput = ref('');
const isLoading = ref(false);
const isSending = ref(false);
const searchQuery = ref('');
const showNewChat = ref(false);
const userSearchQuery = ref('');
const searchedUsers = ref([]);
const totalUnread = ref(0);
const fileInput = ref(null);
const selectedFiles = ref([]);
const messagesContainer = ref(null);
const inputField = ref(null);

// Mention state
const showMentionDropdown = ref(false);
const mentionQuery = ref('');
const mentionResults = ref([]);
const mentionStartIndex = ref(-1);
const mentionLoading = ref(false);

// SSE
let eventSource = null;
let pollTimer = null;

// --- Computed ---
const filteredConversations = computed(() => {
    if (!searchQuery.value) return conversations.value;
    const q = searchQuery.value.toLowerCase();
    return conversations.value.filter(c =>
        c.name?.toLowerCase().includes(q) ||
        c.role?.toLowerCase().includes(q)
    );
});

// --- SSE Real-time ---
function connectSSE() {
    if (eventSource) eventSource.close();
    try {
        eventSource = new EventSource('/api/chat/stream');
        eventSource.addEventListener('message', (e) => {
            const data = JSON.parse(e.data);
            if (activeConversation.value && data.conversation_id === activeConversation.value.id) {
                const exists = messages.value.find(m => m.id === data.id);
                if (!exists) {
                    messages.value.push(data);
                    nextTick(scrollToBottom);
                    markConversationRead(activeConversation.value.id);
                }
            }
            fetchConversations();
        });
        eventSource.addEventListener('connected', () => {});
        eventSource.onerror = () => {
            eventSource.close();
            setTimeout(connectSSE, 5000);
        };
    } catch (err) {
        startPolling();
    }
}

function startPolling() {
    if (pollTimer) clearInterval(pollTimer);
    pollTimer = setInterval(() => {
        fetchConversations();
        if (activeConversation.value) fetchMessages(activeConversation.value.id, true);
    }, 3000);
}

// --- API Calls ---
async function fetchConversations() {
    try {
        const { data } = await axios.get('/api/chat/conversations');
        conversations.value = data;
        totalUnread.value = data.reduce((sum, c) => sum + (c.unread_count || 0), 0);
    } catch (e) { /* silent */ }
}

async function fetchMessages(conversationId, silent = false) {
    if (!silent) isLoading.value = true;
    try {
        const { data } = await axios.get(`/api/chat/conversations/${conversationId}/messages`);
        messages.value = (data.data || []).reverse();
        if (!silent) nextTick(scrollToBottom);
    } catch (e) { console.error('Failed to fetch messages', e); }
    finally { isLoading.value = false; }
}

async function openConversation(conv) {
    activeConversation.value = conv;
    showNewChat.value = false;
    await fetchMessages(conv.id);
    markConversationRead(conv.id);
    nextTick(() => inputField.value?.focus());
}

async function markConversationRead(convId) {
    try {
        await axios.post(`/api/chat/conversations/${convId}/read`);
        const conv = conversations.value.find(c => c.id === convId);
        if (conv) conv.unread_count = 0;
        totalUnread.value = conversations.value.reduce((sum, c) => sum + (c.unread_count || 0), 0);
    } catch (e) { /* silent */ }
}

async function sendMessage() {
    const body = messageInput.value.trim();
    const hasFiles = selectedFiles.value.length > 0;
    if (!body && !hasFiles) return;
    if (!activeConversation.value) return;

    // --- OPTIMISTIC UI ---
    const tempId = 'temp-' + Date.now();
    const tempMessage = {
        id: tempId,
        body: body,
        sender_id: userId.value,
        sender: { id: userId.value, name: page.props.auth.user.name },
        created_at: new Date().toISOString(),
        isPending: true,
        attachments: selectedFiles.value.map(f => ({
            id: Math.random(),
            file_name: f.name,
            file_size: f.size,
            file_type: f.type,
            url: URL.createObjectURL(f)
        }))
    };
    
    messages.value.push(tempMessage);
    const originalInput = messageInput.value;
    const originalFiles = [...selectedFiles.value];
    
    messageInput.value = '';
    selectedFiles.value = [];
    nextTick(scrollToBottom);

    isSending.value = true;
    try {
        const formData = new FormData();
        if (body) formData.append('body', body);
        formData.append('type', 'text');
        if (hasFiles) {
            originalFiles.forEach((f) => formData.append('attachments[]', f));
        }
        const { data } = await axios.post(
            `/api/chat/conversations/${activeConversation.value.id}/messages`,
            formData, { headers: { 'Content-Type': 'multipart/form-data' } }
        );
        
        // Replace temp message with real data
        const index = messages.value.findIndex(m => m.id === tempId);
        if (index !== -1) {
            messages.value[index] = data;
        }
        fetchConversations();
    } catch (e) {
        console.error('Failed to send message', e);
        // Rollback on error
        messages.value = messages.value.filter(m => m.id !== tempId);
        messageInput.value = originalInput;
        selectedFiles.value = originalFiles;
        if (e.response?.data?.errors?.['attachments.0']) alert('File too large. Maximum size is 5MB.');
    } finally { 
        isSending.value = false; 
    }
}

async function searchUsers() {
    if (!userSearchQuery.value) { searchedUsers.value = []; return; }
    try {
        const { data } = await axios.get('/api/chat/users', { params: { q: userSearchQuery.value } });
        searchedUsers.value = data;
    } catch (e) { /* silent */ }
}

async function startConversation(user) {
    try {
        const { data } = await axios.post('/api/chat/conversations', { user_ids: [user.id] });
        showNewChat.value = false;
        userSearchQuery.value = '';
        searchedUsers.value = [];
        await fetchConversations();
        const conv = conversations.value.find(c => c.id === data.id);
        if (conv) openConversation(conv);
    } catch (e) { console.error('Failed to create conversation', e); }
}

// --- File Handling ---
function triggerFileInput() { fileInput.value?.click(); }

function handleFileSelect(event) {
    const files = Array.from(event.target.files);
    const validFiles = files.filter(f => {
        if (f.size > 5 * 1024 * 1024) { alert(`"${f.name}" exceeds the 5MB limit.`); return false; }
        return true;
    });
    selectedFiles.value = [...selectedFiles.value, ...validFiles].slice(0, 5);
    event.target.value = '';
}

function removeFile(index) { selectedFiles.value.splice(index, 1); }

// --- Mention System ---
function handleInput(e) {
    const val = messageInput.value;
    const cursorPos = e.target.selectionStart;
    const beforeCursor = val.substring(0, cursorPos);
    const atPos = beforeCursor.lastIndexOf('@');
    if (atPos >= 0) {
        const afterAt = beforeCursor.substring(atPos + 1);
        if (afterAt.length >= 0 && !afterAt.includes('\n')) {
            mentionQuery.value = afterAt;
            mentionStartIndex.value = atPos;
            showMentionDropdown.value = true;
            searchMentions(afterAt);
            return;
        }
    }
    showMentionDropdown.value = false;
}

async function searchMentions(q) {
    if (q.length < 1) { mentionResults.value = []; return; }
    mentionLoading.value = true;
    try {
        const { data } = await axios.get('/api/chat/mentions/search', { params: { q } });
        mentionResults.value = data;
    } catch (e) { mentionResults.value = []; }
    finally { mentionLoading.value = false; }
}

function selectMention(mention) {
    const before = messageInput.value.substring(0, mentionStartIndex.value);
    const after = messageInput.value.substring(mentionStartIndex.value + mentionQuery.value.length + 1);
    messageInput.value = before + `[@${mention.label}](/chat/link/${mention.type}/${mention.id})` + after + ' ';
    showMentionDropdown.value = false;
    mentionResults.value = [];
    nextTick(() => inputField.value?.focus());
}

// --- Helpers ---
function scrollToBottom() {
    if (messagesContainer.value) messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight;
}

function formatTime(dateStr) {
    if (!dateStr) return '';
    return new Date(dateStr).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
}

function isMyMessage(msg) {
    return msg.sender_id === userId.value || msg.sender?.id === userId.value;
}

function renderMessageBody(body) {
    if (!body) return '';
    return body.replace(
        /\[@([^\]]+)\]\(\/chat\/link\/(\w+)\/(\d+)\)/g,
        '<a href="/chat/link/$2/$3" target="_blank" class="inline-flex items-center gap-1 px-2 py-0.5 bg-indigo-100 text-indigo-700 rounded-full text-xs font-bold hover:bg-indigo-200 transition no-underline">@$1</a>'
    );
}

function toggleOpen() {
    isOpen.value = !isOpen.value;
    if (isOpen.value) {
        fetchConversations();
        connectSSE();
    } else {
        if (eventSource) eventSource.close();
        activeConversation.value = null;
    }
}

// --- Lifecycle ---
onMounted(() => {
    fetchConversations();
    setInterval(fetchConversations, 30000);
    document.addEventListener('click', handleOutsideClick);
});

onUnmounted(() => {
    if (eventSource) eventSource.close();
    if (pollTimer) clearInterval(pollTimer);
    document.removeEventListener('click', handleOutsideClick);
});

function handleOutsideClick(e) {
    const wrapper = document.getElementById('chat-widget-wrapper');
    if (wrapper && !wrapper.contains(e.target)) {
        isOpen.value = false;
        activeConversation.value = null;
        if (eventSource) eventSource.close();
    }
}

watch(userSearchQuery, () => searchUsers());
</script>

<template>
    <div id="chat-widget-wrapper" class="relative">
        <!-- Header Chat Button (like notification bell) -->
        <button
            @click.stop="toggleOpen"
            class="relative p-2 rounded-full hover:bg-slate-100 transition text-slate-500 hover:text-slate-700"
            title="Messages"
        >
            <ChatBubbleLeftRightIcon class="w-6 h-6" />
            <span
                v-if="totalUnread > 0"
                class="absolute top-0.5 right-0.5 flex items-center justify-center h-4 min-w-[16px] px-1 bg-red-500 text-white text-[9px] font-black rounded-full ring-2 ring-white"
            >
                {{ totalUnread > 99 ? '99+' : totalUnread }}
            </span>
        </button>

        <!-- Chat Dropdown Panel -->
        <transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0 scale-95 -translate-y-1"
            enter-to-class="opacity-100 scale-100 translate-y-0"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100 scale-100"
            leave-to-class="opacity-0 scale-95"
        >
            <div
                v-if="isOpen"
                class="absolute right-0 mt-12 w-[380px] bg-white rounded-2xl shadow-2xl border border-slate-200/80 flex flex-col overflow-hidden z-[9999]"
                style="height: 520px;"
                @click.stop
            >
                <!-- Header -->
                <div class="h-12 bg-gradient-to-r from-indigo-600 to-blue-500 flex items-center justify-between px-4 flex-shrink-0">
                    <div class="flex items-center gap-2">
                        <button v-if="activeConversation" @click="activeConversation = null" class="text-white/80 hover:text-white transition">
                            <ArrowLeftIcon class="h-4 w-4" />
                        </button>
                        <h3 class="text-white font-bold text-sm truncate max-w-[180px]">
                            {{ activeConversation ? activeConversation.name : 'Messages' }}
                        </h3>
                        <span v-if="activeConversation" class="text-blue-200 text-[9px] font-bold uppercase">
                            {{ activeConversation.role }}
                        </span>
                    </div>
                    <button @click="toggleOpen" class="text-white/60 hover:text-white transition">
                        <XMarkIcon class="h-4 w-4" />
                    </button>
                </div>

                <!-- Conversation List -->
                <div v-if="!activeConversation" class="flex-1 flex flex-col overflow-hidden">
                    <div class="p-2.5 border-b border-slate-100 space-y-2">
                        <div class="flex gap-2">
                            <div class="relative flex-1">
                                <MagnifyingGlassIcon class="absolute left-2.5 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-slate-400" />
                                <input v-model="searchQuery" type="text" placeholder="Search..."
                                    class="w-full pl-8 pr-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none transition" />
                            </div>
                            <button @click="showNewChat = !showNewChat" class="h-8 w-8 rounded-lg bg-indigo-50 text-indigo-600 hover:bg-indigo-100 flex items-center justify-center transition" title="New Chat">
                                <PlusIcon class="h-4 w-4" />
                            </button>
                        </div>
                        <!-- New Chat Panel -->
                        <div v-if="showNewChat" class="bg-slate-50 rounded-lg p-2 border border-slate-200">
                            <input v-model="userSearchQuery" type="text" placeholder="Search staff by name, role..."
                                class="w-full px-2.5 py-1.5 text-xs bg-white border border-slate-200 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none" autofocus />
                            <div class="mt-1.5 max-h-32 overflow-y-auto space-y-0.5">
                                <button v-for="u in searchedUsers" :key="u.id" @click="startConversation(u)"
                                    class="w-full flex items-center gap-2 px-2 py-1.5 rounded-lg hover:bg-white transition text-left">
                                    <div class="h-7 w-7 rounded-full bg-gradient-to-br from-indigo-500 to-blue-400 flex items-center justify-center text-white text-[10px] font-bold flex-shrink-0">
                                        {{ u.avatar_initial }}
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-xs font-bold text-slate-800 truncate">{{ u.name }}</p>
                                        <p class="text-[9px] text-slate-500 uppercase font-bold">{{ u.role }} · {{ u.department || 'General' }}</p>
                                    </div>
                                </button>
                                <p v-if="userSearchQuery && searchedUsers.length === 0" class="text-[10px] text-slate-400 text-center py-1.5">No users found</p>
                            </div>
                        </div>
                    </div>

                    <div class="flex-1 overflow-y-auto">
                        <div v-if="conversations.length === 0" class="flex flex-col items-center justify-center h-full text-slate-400 p-6">
                            <ChatBubbleLeftRightIcon class="h-10 w-10 mb-2 text-slate-300" />
                            <p class="text-xs font-bold">No conversations yet</p>
                            <p class="text-[10px] mt-1">Click + to start a new chat</p>
                        </div>
                        <button v-for="conv in filteredConversations" :key="conv.id" @click="openConversation(conv)"
                            class="w-full flex items-center gap-3 px-3 py-2.5 hover:bg-slate-50 transition border-b border-slate-50 text-left"
                            :class="{ 'bg-indigo-50/50': conv.unread_count > 0 }">
                            <div class="relative flex-shrink-0">
                                <div class="h-9 w-9 rounded-full bg-gradient-to-br from-indigo-500 to-blue-400 flex items-center justify-center text-white text-xs font-bold">
                                    {{ conv.avatar_initial }}
                                </div>
                                <div v-if="conv.unread_count > 0" class="absolute -top-0.5 -right-0.5 h-3.5 w-3.5 bg-red-500 text-white text-[7px] font-black rounded-full flex items-center justify-center ring-2 ring-white">
                                    {{ conv.unread_count > 9 ? '9+' : conv.unread_count }}
                                </div>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between">
                                    <p class="text-xs font-bold text-slate-800 truncate" :class="{ 'text-indigo-700': conv.unread_count > 0 }">{{ conv.name }}</p>
                                    <span class="text-[9px] text-slate-400 ml-2 flex-shrink-0">{{ conv.latest_message?.created_at }}</span>
                                </div>
                                <p class="text-[11px] text-slate-500 truncate" :class="{ 'text-slate-700 font-semibold': conv.unread_count > 0 }">
                                    {{ conv.latest_message?.body || 'No messages yet' }}
                                </p>
                                <p class="text-[8px] text-slate-400 uppercase font-bold mt-0.5">{{ conv.role }}</p>
                            </div>
                        </button>
                    </div>
                </div>

                <!-- Active Chat Thread -->
                <div v-else class="flex-1 flex flex-col overflow-hidden">
                    <div ref="messagesContainer" class="flex-1 overflow-y-auto p-3 space-y-2.5 bg-slate-50/50">
                        <div v-if="isLoading" class="flex items-center justify-center h-full">
                            <div class="animate-spin h-5 w-5 border-2 border-indigo-500 border-t-transparent rounded-full"></div>
                        </div>
                        <div v-else-if="messages.length === 0" class="flex flex-col items-center justify-center h-full text-slate-400">
                            <ChatBubbleLeftRightIcon class="h-8 w-8 mb-2 text-slate-300" />
                            <p class="text-[10px]">Send the first message</p>
                        </div>
                        <template v-else>
                            <div v-for="msg in messages" :key="msg.id" class="flex" :class="isMyMessage(msg) ? 'justify-end' : 'justify-start'">
                                <div class="max-w-[80%]">
                                    <p v-if="!isMyMessage(msg)" class="text-[9px] text-slate-400 font-bold mb-0.5 ml-1">
                                        {{ msg.sender?.name || 'Unknown' }}
                                    </p>
                                    <div class="px-3 py-2 rounded-2xl text-[13px] leading-relaxed shadow-sm"
                                        :class="isMyMessage(msg)
                                            ? 'bg-gradient-to-br from-indigo-600 to-blue-500 text-white rounded-br-md'
                                            : 'bg-white text-slate-800 rounded-bl-md border border-slate-100'">
                                        <div v-if="msg.body" v-html="renderMessageBody(msg.body)" class="break-words [&_a]:no-underline"></div>
                                        <div v-if="msg.attachments && msg.attachments.length" class="mt-1.5 space-y-1.5">
                                            <div v-for="att in msg.attachments" :key="att.id">
                                                <a v-if="att.file_type?.startsWith('image/')" :href="att.url" target="_blank" class="block">
                                                    <img :src="att.url" :alt="att.file_name" class="max-w-full rounded-lg max-h-40 object-cover" />
                                                </a>
                                                <a v-else :href="att.url" target="_blank"
                                                   class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-[10px] font-bold transition"
                                                   :class="isMyMessage(msg) ? 'bg-white/20 text-white hover:bg-white/30' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'">
                                                    <DocumentIcon class="h-3.5 w-3.5 flex-shrink-0" />
                                                    <span class="truncate">{{ att.file_name }}</span>
                                                    <span class="text-[9px] opacity-70 flex-shrink-0">{{ (att.file_size / 1024).toFixed(0) }}KB</span>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                    <p class="text-[8px] mt-0.5 ml-1" :class="isMyMessage(msg) ? 'text-right text-slate-400' : 'text-slate-400'">
                                        {{ formatTime(msg.created_at) }}
                                    </p>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- File Preview -->
                    <div v-if="selectedFiles.length > 0" class="px-2.5 py-1.5 bg-amber-50 border-t border-amber-200 flex gap-1.5 overflow-x-auto">
                        <div v-for="(file, i) in selectedFiles" :key="i" class="flex items-center gap-1 bg-white rounded-md px-1.5 py-0.5 text-[10px] border border-amber-200 flex-shrink-0">
                            <PhotoIcon v-if="file.type?.startsWith('image/')" class="h-3 w-3 text-amber-600" />
                            <DocumentIcon v-else class="h-3 w-3 text-amber-600" />
                            <span class="truncate max-w-[80px]">{{ file.name }}</span>
                            <button @click="removeFile(i)" class="text-red-400 hover:text-red-600"><XMarkIcon class="h-3 w-3" /></button>
                        </div>
                    </div>

                    <!-- Mention Dropdown -->
                    <div v-if="showMentionDropdown && mentionResults.length > 0" class="border-t border-slate-100 bg-white max-h-32 overflow-y-auto shadow-inner">
                        <button v-for="mention in mentionResults" :key="`${mention.type}-${mention.id}`" @click="selectMention(mention)"
                            class="w-full flex items-center gap-2.5 px-3 py-2 hover:bg-indigo-50 transition text-left border-b border-slate-50">
                            <div class="h-6 w-6 rounded-full flex items-center justify-center flex-shrink-0"
                                 :class="{ 'bg-blue-100 text-blue-600': mention.type === 'patient', 'bg-emerald-100 text-emerald-600': mention.type === 'lab_result', 'bg-purple-100 text-purple-600': mention.type === 'service' }">
                                <UserIcon v-if="mention.type === 'patient'" class="h-3.5 w-3.5" />
                                <BeakerIcon v-else-if="mention.type === 'lab_result'" class="h-3.5 w-3.5" />
                                <ClipboardDocumentIcon v-else class="h-3.5 w-3.5" />
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-bold text-slate-800 truncate">{{ mention.label }}</p>
                                <p class="text-[9px] text-slate-400 uppercase font-bold">{{ mention.type.replace('_', ' ') }}</p>
                            </div>
                        </button>
                    </div>

                    <!-- Input -->
                    <div class="p-2.5 border-t border-slate-100 bg-white">
                        <div class="flex items-end gap-1.5">
                            <button @click="triggerFileInput" class="h-8 w-8 rounded-lg bg-slate-100 text-slate-500 hover:bg-slate-200 flex items-center justify-center transition flex-shrink-0 mb-0.5" title="Attach file (max 5MB)">
                                <PaperClipIcon class="h-4 w-4" />
                            </button>
                            <input ref="fileInput" type="file" class="hidden" multiple accept="image/jpeg,image/png,image/gif,image/webp,.pdf,.doc,.docx,.xls,.xlsx" @change="handleFileSelect" />
                            <div class="flex-1 relative">
                                <textarea ref="inputField" v-model="messageInput" @input="handleInput" @keydown.enter.exact.prevent="sendMessage"
                                    placeholder="Message... @ to mention" rows="1"
                                    class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none resize-none transition"
                                    style="max-height: 80px;"></textarea>
                            </div>
                            <button @click="sendMessage" :disabled="isSending || (!messageInput.trim() && selectedFiles.length === 0)"
                                class="h-8 w-8 rounded-lg bg-gradient-to-br from-indigo-600 to-blue-500 text-white flex items-center justify-center transition flex-shrink-0 mb-0.5 disabled:opacity-40 disabled:cursor-not-allowed hover:shadow-lg">
                                <div v-if="isSending" class="animate-spin h-3.5 w-3.5 border-2 border-white border-t-transparent rounded-full"></div>
                                <PaperAirplaneIcon v-else class="h-3.5 w-3.5" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </transition>
    </div>
</template>
