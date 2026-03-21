<script setup>
import { ref, onMounted } from 'vue';
import { usePage, Link } from '@inertiajs/vue3';
import { BellIcon } from '@heroicons/vue/24/outline';
import axios from 'axios';

const page = usePage();
const notifications = ref([]);
const unreadCount = ref(0);
const isOpen = ref(false);

const fetchNotifications = async () => {
    // Only attempt to fetch if the user is logged in
    if (!page.props.auth || !page.props.auth.user) {
        return;
    }

    try {
        const { data } = await axios.get(route('notifications.index'));
        // The controller returns an object { unread_count: 0, notifications: [] }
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

// Real-time Listener (Mockup for Echo, replace with actual if configured)
// if (window.Echo) {
//     window.Echo.private(`App.Models.User.${page.props.auth.user.id}`)
//         .notification((notification) => {
//             fetchNotifications();
//             // Trigger Toast here
//         });
// }

onMounted(() => {
    fetchNotifications();
    // Polling fallback
    setInterval(fetchNotifications, 60000);
});
</script>

<template>
    <div class="relative">
        <button @click="isOpen = !isOpen" class="relative p-2 rounded-full hover:bg-slate-100 transition text-slate-500 hover:text-slate-700">
            <BellIcon class="w-6 h-6" />
            <span v-if="unreadCount > 0" class="absolute top-1 right-1 w-2.5 h-2.5 bg-red-500 rounded-full border-2 border-white"></span>
        </button>

        <div v-if="isOpen" class="absolute right-0 mt-2 w-80 bg-white rounded-xl shadow-xl border border-slate-100 py-2 z-50 origin-top-right transform transition-all">
            <div class="px-4 py-2 border-b border-slate-50 flex justify-between items-center">
                <h3 class="font-bold text-sm text-slate-800">Notifications</h3>
                <button @click="markAllRead" class="text-[10px] font-bold text-indigo-600 hover:underline">Mark all read</button>
            </div>

            <div class="max-h-80 overflow-y-auto">
                <div v-if="notifications.length === 0" class="p-8 text-center text-slate-400 text-xs">
                    No notifications.
                </div>
                <div v-else>
                    <Link
                        v-for="n in notifications"
                        :key="n.id"
                        :href="n.data?.link || '#'"
                        @click="markAsRead(n.id)"
                        class="block px-4 py-3 hover:bg-slate-50 transition border-b border-slate-50 last:border-0"
                        :class="{'bg-indigo-50/30': !n.read_at}"
                    >
                        <div class="flex gap-3">
                            <div class="mt-1">
                                <div class="w-2 h-2 rounded-full" :class="!n.read_at ? 'bg-indigo-500' : 'bg-slate-300'"></div>
                            </div>
                            <div>
                                <p class="text-sm font-bold text-slate-800">{{ n.data?.type || 'Notification' }}</p>
                                <p class="text-xs text-slate-500 mt-0.5">{{ n.data?.message || 'You have a new alert.' }}</p>
                                <p class="text-[10px] text-slate-400 mt-1">{{ new Date(n.created_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'}) }}</p>
                            </div>
                        </div>
                    </Link>
                </div>
            </div>
        </div>

        <!-- Backdrop -->
        <div v-if="isOpen" @click="isOpen = false" class="fixed inset-0 z-40 bg-transparent"></div>
    </div>
</template>
