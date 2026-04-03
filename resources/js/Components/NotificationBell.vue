<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { usePage, Link } from '@inertiajs/vue3';
import { BellIcon, XMarkIcon, CheckIcon } from '@heroicons/vue/24/outline';
import {
    CheckCircleIcon,
    ExclamationTriangleIcon,
    InformationCircleIcon,
    XCircleIcon,
} from '@heroicons/vue/24/solid';
import axios from 'axios';

const page = usePage();
const notifications = ref([]);
const unreadCount = ref(0);
const isOpen = ref(false);
const toastQueue = ref([]);

let sseConnected = false;

const fetchNotifications = async () => {
    if (!page.props.auth || !page.props.auth.user) return;
    try {
        const { data } = await axios.get(route('notifications.index'));
        notifications.value = data.notifications || [];
        unreadCount.value = data.unread_count || 0;
    } catch (e) {
        if (e.response && e.response.status !== 401) {
            console.error("Notification fetch failed", e);
        }
    }
};

const markAsRead = async (id) => {
    await axios.post(route('notifications.read', id));
    fetchNotifications();
};

const markAllRead = async () => {
    await axios.post(route('notifications.readAll'));
    fetchNotifications();
};

function showToast(notification) {
    const toast = {
        id: Date.now(),
        title: notification.data?.title || 'Notification',
        message: notification.data?.message || '',
        type: notification.data?.type || 'info',
    };
    toastQueue.value.push(toast);
    setTimeout(() => {
        toastQueue.value = toastQueue.value.filter(t => t.id !== toast.id);
    }, 4000);
}

function getIconComponent(type) {
    switch (type) {
        case 'success': return CheckCircleIcon;
        case 'warning': return ExclamationTriangleIcon;
        case 'error': return XCircleIcon;
        default: return InformationCircleIcon;
    }
}

function getIconColor(type) {
    switch (type) {
        case 'success': return 'text-emerald-500';
        case 'warning': return 'text-amber-500';
        case 'error': return 'text-red-500';
        default: return 'text-indigo-500';
    }
}

function getToastBg(type) {
    switch (type) {
        case 'success': return 'bg-emerald-50 border-emerald-200';
        case 'warning': return 'bg-amber-50 border-amber-200';
        case 'error': return 'bg-red-50 border-red-200';
        default: return 'bg-indigo-50 border-indigo-200';
    }
}

// Listen for SSE notification events from ChatWidget's stream
function handleSSENotification(e) {
    const data = JSON.parse(e.data);
    showToast(data);
    fetchNotifications();
}

let pollInterval = null;

onMounted(() => {
    fetchNotifications();
    // Poll every 15 seconds as fallback
    pollInterval = setInterval(fetchNotifications, 15000);

    // Close dropdown when clicking outside
    document.addEventListener('click', handleOutsideClick);
});

onUnmounted(() => {
    if (pollInterval) clearInterval(pollInterval);
    document.removeEventListener('click', handleOutsideClick);
});

function handleOutsideClick(e) {
    const bell = document.getElementById('notification-bell-wrapper');
    if (bell && !bell.contains(e.target)) {
        isOpen.value = false;
    }
}
</script>

<template>
    <div id="notification-bell-wrapper" class="relative">
        <!-- Bell Button -->
        <button
            @click.stop="isOpen = !isOpen"
            class="relative p-2 rounded-full hover:bg-slate-100 transition text-slate-500 hover:text-slate-700"
        >
            <BellIcon class="w-6 h-6" />
            <span
                v-if="unreadCount > 0"
                class="absolute top-0.5 right-0.5 flex items-center justify-center h-4 min-w-[16px] px-1 bg-red-500 text-white text-[9px] font-black rounded-full ring-2 ring-white"
            >
                {{ unreadCount > 99 ? '99+' : unreadCount }}
            </span>
        </button>

        <!-- Dropdown -->
        <transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0 scale-95 -translate-y-1"
            enter-to-class="opacity-100 scale-100 translate-y-0"
            leave-active-class="transition duration-100 ease-in"
            leave-from-class="opacity-100 scale-100"
            leave-to-class="opacity-0 scale-95"
        >
            <div
                v-if="isOpen"
                class="absolute right-0 mt-2 w-80 bg-white rounded-2xl shadow-2xl border border-slate-100 overflow-hidden z-50"
            >
                <!-- Header -->
                <div class="px-4 py-3 bg-gradient-to-r from-slate-50 to-white border-b border-slate-100 flex justify-between items-center">
                    <div class="flex items-center gap-2">
                        <h3 class="font-bold text-sm text-slate-800">Notifications</h3>
                        <span v-if="unreadCount > 0" class="bg-red-100 text-red-600 text-[10px] font-black px-1.5 py-0.5 rounded-full">
                            {{ unreadCount }}
                        </span>
                    </div>
                    <button
                        @click="markAllRead"
                        class="flex items-center gap-1 text-[10px] font-bold text-indigo-600 hover:text-indigo-800 transition"
                    >
                        <CheckIcon class="h-3 w-3" />
                        Mark all read
                    </button>
                </div>

                <!-- Notifications List -->
                <div class="max-h-80 overflow-y-auto divide-y divide-slate-50">
                    <div v-if="notifications.length === 0" class="p-8 text-center">
                        <BellIcon class="h-10 w-10 mx-auto text-slate-200 mb-2" />
                        <p class="text-sm text-slate-400 font-bold">All caught up!</p>
                        <p class="text-xs text-slate-300 mt-1">No notifications</p>
                    </div>
                    <Link
                        v-for="n in notifications"
                        :key="n.id"
                        :href="n.data?.action_url || n.data?.link || '#'"
                        @click="isOpen = false; markAsRead(n.id)"
                        class="flex gap-3 px-4 py-3 hover:bg-slate-50 transition"
                        :class="{ 'bg-indigo-50/40': !n.read_at }"
                    >
                        <div class="pt-0.5 flex-shrink-0">
                            <div class="h-8 w-8 rounded-full flex items-center justify-center"
                                 :class="{
                                    'bg-emerald-100': n.data?.type === 'success',
                                    'bg-amber-100': n.data?.type === 'warning',
                                    'bg-red-100': n.data?.type === 'error',
                                    'bg-indigo-100': !n.data?.type || n.data?.type === 'info',
                                 }">
                                <component
                                    :is="getIconComponent(n.data?.type)"
                                    class="h-4 w-4"
                                    :class="getIconColor(n.data?.type)"
                                />
                            </div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-bold text-slate-800 truncate">{{ n.data?.title || 'Notification' }}</p>
                            <p class="text-xs text-slate-500 mt-0.5 line-clamp-2">{{ n.data?.message || '' }}</p>
                            <p class="text-[10px] text-slate-400 mt-1">{{ new Date(n.created_at).toLocaleString([], {month: 'short', day: 'numeric', hour: '2-digit', minute:'2-digit'}) }}</p>
                        </div>
                        <div v-if="!n.read_at" class="pt-2">
                            <div class="h-2 w-2 rounded-full bg-indigo-500"></div>
                        </div>
                    </Link>
                </div>
            </div>
        </transition>

        <!-- Toast Notifications -->
        <div class="fixed top-4 right-4 z-[10000] space-y-3 pointer-events-none" style="max-width: 360px;">
            <transition-group
                enter-active-class="transition duration-300 ease-out"
                enter-from-class="translate-x-full opacity-0"
                enter-to-class="translate-x-0 opacity-100"
                leave-active-class="transition duration-200 ease-in"
                leave-from-class="translate-x-0 opacity-100"
                leave-to-class="translate-x-full opacity-0"
            >
                <div
                    v-for="toast in toastQueue"
                    :key="toast.id"
                    class="pointer-events-auto rounded-xl shadow-lg border p-3 flex items-start gap-3 backdrop-blur-sm"
                    :class="getToastBg(toast.type)"
                >
                    <component
                        :is="getIconComponent(toast.type)"
                        class="h-5 w-5 flex-shrink-0 mt-0.5"
                        :class="getIconColor(toast.type)"
                    />
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-bold text-slate-800">{{ toast.title }}</p>
                        <p class="text-xs text-slate-600 mt-0.5 line-clamp-2">{{ toast.message }}</p>
                    </div>
                </div>
            </transition-group>
        </div>
    </div>
</template>
