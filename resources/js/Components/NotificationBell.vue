<script setup>
import { ref, onMounted, onUnmounted, computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import axios from 'axios';
import {
    BellIcon,
    CheckCircleIcon,
    ExclamationTriangleIcon,
    XCircleIcon,
    InformationCircleIcon,
    ClockIcon
} from '@heroicons/vue/24/outline';

const notifications = ref([]);
const unreadCount = ref(0);
const showDropdown = ref(false);
const pollingInterval = ref(null);
const dropdownRef = ref(null);
const triggerRef = ref(null);

// Map backend strings to actual Vue components
const iconMap = {
    'CheckCircleIcon': CheckCircleIcon,
    'ExclamationTriangleIcon': ExclamationTriangleIcon,
    'XCircleIcon': XCircleIcon,
    'InformationCircleIcon': InformationCircleIcon,
    'ClockIcon': ClockIcon
};

const getIcon = (iconName) => {
    return iconMap[iconName] || InformationCircleIcon;
};

const getIconColor = (type) => {
    switch (type) {
        case 'success': return 'text-green-500 bg-green-50';
        case 'warning': return 'text-orange-500 bg-orange-50';
        case 'error': return 'text-red-500 bg-red-50';
        default: return 'text-blue-500 bg-blue-50';
    }
};

const fetchNotifications = async () => {
    try {
        // Ensure route exists before calling
        if (typeof route === 'function' && route().has('notifications.index')) {
            const response = await axios.get(route('notifications.index'));
            notifications.value = response.data.notifications;
            unreadCount.value = response.data.unread_count;
        }
    } catch (error) {
        // Silent fail to not clutter console during dev refresh
        // console.error('Notification fetch error', error);
    }
};

const markAsRead = async (notification) => {
    // Optimistic update
    if (!notification.read_at) {
        notification.read_at = new Date().toISOString();
        unreadCount.value = Math.max(0, unreadCount.value - 1);

        try {
            await axios.post(route('notifications.read', notification.id));
        } catch (e) {
            console.error(e);
        }
    }

    // Navigate if URL exists
    if (notification.data.action_url) {
        showDropdown.value = false; // Close before navigating
        window.location.href = notification.data.action_url;
    }
};

const markAllRead = async () => {
    notifications.value.forEach(n => n.read_at = new Date());
    unreadCount.value = 0;
    try {
        await axios.post(route('notifications.readAll'));
    } catch (e) {
        console.error(e);
    }
};

// Handle clicking outside to close
const handleClickOutside = (event) => {
    if (showDropdown.value &&
        dropdownRef.value &&
        !dropdownRef.value.contains(event.target) &&
        triggerRef.value &&
        !triggerRef.value.contains(event.target)) {
        showDropdown.value = false;
    }
};

// Setup & Teardown
onMounted(() => {
    fetchNotifications();
    // Poll every 15 seconds
    pollingInterval.value = setInterval(fetchNotifications, 15000);
    document.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
    if (pollingInterval.value) clearInterval(pollingInterval.value);
    document.removeEventListener('click', handleClickOutside);
});
</script>

<template>
    <div class="relative">
        <!-- Bell Button -->
        <button
            ref="triggerRef"
            @click="showDropdown = !showDropdown"
            class="relative p-2 rounded-full hover:bg-gray-100/50 transition focus:outline-none active:scale-95 duration-150"
            :class="showDropdown ? 'bg-gray-100 text-gray-900' : 'text-gray-500'"
        >
            <BellIcon class="w-6 h-6" />
            <span v-if="unreadCount > 0" class="absolute top-1.5 right-1.5 flex h-4 w-4 items-center justify-center rounded-full bg-red-500 text-[10px] font-bold text-white ring-2 ring-white shadow-sm animate-pulse">
                {{ unreadCount > 9 ? '9+' : unreadCount }}
            </span>
        </button>

        <!-- Dropdown Menu -->
        <transition
            enter-active-class="transition ease-out duration-200"
            enter-from-class="opacity-0 translate-y-1 scale-95"
            enter-to-class="opacity-100 translate-y-0 scale-100"
            leave-active-class="transition ease-in duration-150"
            leave-from-class="opacity-100 translate-y-0 scale-100"
            leave-to-class="opacity-0 translate-y-1 scale-95"
        >
            <div
                v-if="showDropdown"
                ref="dropdownRef"
                class="absolute right-0 mt-3 w-80 sm:w-96 bg-white rounded-2xl shadow-2xl border border-gray-100 z-50 overflow-hidden origin-top-right"
            >
                <!-- Header -->
                <div class="px-5 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50/80 backdrop-blur-md">
                    <h3 class="text-sm font-bold text-gray-900">Notifications</h3>
                    <button
                        v-if="unreadCount > 0"
                        @click="markAllRead"
                        class="text-xs text-indigo-600 hover:text-indigo-800 font-bold hover:bg-indigo-50 px-2 py-1 rounded transition"
                    >
                        Mark all read
                    </button>
                </div>

                <!-- List -->
                <div class="max-h-[400px] overflow-y-auto scrollbar-hide">
                    <div v-if="notifications.length === 0" class="flex flex-col items-center justify-center py-12 text-gray-400">
                        <BellIcon class="w-12 h-12 mb-2 opacity-20"/>
                        <span class="text-sm font-medium">No new notifications</span>
                    </div>

                    <div v-else class="divide-y divide-gray-50">
                        <div
                            v-for="notification in notifications"
                            :key="notification.id"
                            @click="markAsRead(notification)"
                            class="px-5 py-4 hover:bg-gray-50 cursor-pointer transition group relative"
                        >
                            <!-- Unread Indicator Dot -->
                            <div v-if="!notification.read_at" class="absolute left-2 top-1/2 -translate-y-1/2 w-1.5 h-1.5 bg-blue-500 rounded-full"></div>

                            <div class="flex gap-4">
                                <!-- Icon -->
                                <div class="flex-shrink-0 mt-0.5">
                                    <div class="p-2 rounded-full" :class="getIconColor(notification.data.type)">
                                        <component :is="getIcon(notification.data.icon || 'InformationCircleIcon')" class="w-5 h-5"/>
                                    </div>
                                </div>

                                <!-- Content -->
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-bold text-gray-900 group-hover:text-indigo-600 transition-colors">
                                        {{ notification.data.title }}
                                    </p>
                                    <p class="text-xs text-gray-500 mt-1 leading-relaxed line-clamp-2">
                                        {{ notification.data.message }}
                                    </p>
                                    <p class="text-[10px] text-gray-400 mt-2 font-medium">
                                        {{ new Date(notification.created_at).toLocaleString([], {month: 'short', day: 'numeric', hour: '2-digit', minute:'2-digit'}) }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="bg-gray-50 p-2 text-center border-t border-gray-100 hidden">
                    <Link href="#" class="text-xs text-gray-500 hover:text-gray-900 font-medium block py-1">View all history</Link>
                </div>
            </div>
        </transition>
    </div>
</template>

<style scoped>
.scrollbar-hide::-webkit-scrollbar {
    display: none;
}
.scrollbar-hide {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
</style>
