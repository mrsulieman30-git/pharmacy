import { ref, onMounted } from 'vue';
import { router } from '@inertiajs/vue3';

export function useOfflineQueue(storageKey = 'lab_offline_collection_queue') {
    const queue = ref([]);
    const isOnline = ref(window.navigator.onLine);

    const loadQueue = () => {
        const stored = localStorage.getItem(storageKey);
        queue.value = stored ? JSON.parse(stored) : [];
    };

    const saveQueue = () => {
        localStorage.setItem(storageKey, JSON.stringify(queue.value));
    };

    const addToQueue = (data) => {
        queue.value.push({
            id: Date.now(),
            data: data,
            timestamp: new Date().toISOString()
        });
        saveQueue();
    };

    const removeFromQueue = (id) => {
        queue.value = queue.value.filter(item => item.id !== id);
        saveQueue();
    };

    const syncQueue = async () => {
        if (!isOnline.value || queue.value.length === 0) return;

        // Clone queue so we can process safely
        const itemsToSync = [...queue.value];

        for (const item of itemsToSync) {
            try {
                // Submit item via standard Inertia or axios post
                // Since this uses API, let's use standard fetch/axios if available.
                // Or better, standard Inertia post with preserveScroll to trigger sync.
                // Wait, Inertia post might cause redirects. We can use Axios.
                await axios.post(route('lab.offline-sync'), item.data);
                removeFromQueue(item.id);
            } catch (error) {
                console.error('Failed to sync item:', item.id, error);
                // Break to retry later
                break;
            }
        }
    };

    onMounted(() => {
        loadQueue();

        window.addEventListener('online', () => {
            isOnline.value = true;
            syncQueue();
        });

        window.addEventListener('offline', () => {
            isOnline.value = false;
        });

        // Trigger sync immediately if online
        if (isOnline.value) {
            syncQueue();
        }
    });

    return {
        queue,
        isOnline,
        addToQueue,
        removeFromQueue,
        syncQueue
    };
}
