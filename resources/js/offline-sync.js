import { ref, onMounted, onUnmounted } from 'vue';

export function useOfflineSync() {
    const isOnline = ref(navigator.onLine);

    const updateOnlineStatus = () => {
        isOnline.value = navigator.onLine;
        
        if (isOnline.value) {
            console.log("Internet restored. Background sync will automatically push queued requests.");
            // In a real application, you might want to dispatch an event or trigger a toast notification here
            // toast.success("You are back online. Synchronizing data...");
        } else {
            console.log("Internet connection lost. Working in offline mode.");
            // toast.warning("You are currently offline. Changes will be saved locally and synced later.");
        }
    };

    onMounted(() => {
        window.addEventListener('online', updateOnlineStatus);
        window.addEventListener('offline', updateOnlineStatus);
    });

    onUnmounted(() => {
        window.removeEventListener('online', updateOnlineStatus);
        window.removeEventListener('offline', updateOnlineStatus);
    });

    return {
        isOnline
    };
}
