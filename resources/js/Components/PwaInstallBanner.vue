<script setup>
import { ref, onMounted } from 'vue';
import { XMarkIcon, ArrowDownTrayIcon } from '@heroicons/vue/24/solid';

const showBanner = ref(false);
const deferredPrompt = ref(null);

onMounted(() => {
    // Check if app is already installed
    if (window.matchMedia('(display-mode: standalone)').matches) {
        return;
    }

    // Check localStorage if user dismissed it
    if (localStorage.getItem('pwa_banner_dismissed') === 'true') {
        return;
    }

    window.addEventListener('beforeinstallprompt', (e) => {
        // Prevent Chrome 67 and earlier from automatically showing the prompt
        e.preventDefault();
        // Stash the event so it can be triggered later.
        deferredPrompt.value = e;
        // Update UI notify the user they can install the PWA
        showBanner.value = true;
    });

    window.addEventListener('appinstalled', () => {
        showBanner.value = false;
        deferredPrompt.value = null;
    });
});

const triggerInstall = async () => {
    if (!deferredPrompt.value) return;

    // Show the install prompt
    deferredPrompt.value.prompt();

    // Wait for the user to respond to the prompt
    const { outcome } = await deferredPrompt.value.userChoice;

    if (outcome === 'accepted') {
        showBanner.value = false;
    }
    deferredPrompt.value = null;
};

const dismissBanner = () => {
    showBanner.value = false;
    localStorage.setItem('pwa_banner_dismissed', 'true');
};
</script>

<template>
    <transition
        enter-active-class="transform ease-out duration-300 transition"
        enter-from-class="translate-y-10 opacity-0"
        enter-to-class="translate-y-0 opacity-100"
        leave-active-class="transition ease-in duration-200"
        leave-from-class="translate-y-0 opacity-100"
        leave-to-class="translate-y-10 opacity-0"
    >
        <div v-if="showBanner" class="fixed bottom-16 md:bottom-6 left-1/2 -translate-x-1/2 max-w-sm w-[90%] bg-indigo-600 border border-indigo-700 rounded-2xl p-4 shadow-2xl z-50 flex items-center justify-between gap-3 text-white">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center flex-shrink-0">
                    <ArrowDownTrayIcon class="w-5 h-5" />
                </div>
                <div>
                    <h4 class="font-bold text-sm">Install App</h4>
                    <p class="text-xs text-indigo-100">Add to home screen for offline access.</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button @click="triggerInstall" class="px-3 py-1.5 bg-white text-indigo-600 font-bold text-xs rounded-lg shadow hover:bg-slate-100 transition whitespace-nowrap">
                    Install
                </button>
                <button @click="dismissBanner" class="text-indigo-200 hover:text-white p-1">
                    <XMarkIcon class="w-5 h-5" />
                </button>
            </div>
        </div>
    </transition>
</template>
