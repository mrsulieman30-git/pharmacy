<template>
  <div>
    <div v-if="scanning" class="fixed inset-0 z-[100] bg-slate-900/90 backdrop-blur flex flex-col items-center justify-center">
      <div class="relative w-full max-w-sm aspect-[3/4] bg-black rounded-3xl overflow-hidden shadow-2xl border-4 border-slate-700">
        <!-- Camera Stream Placeholder (Native APIs would inject here) -->
        <video ref="video" class="w-full h-full object-cover" autoplay playsinline></video>
        
        <!-- Scanner Guidelines Overlay -->
        <div class="absolute inset-0 z-10 flex flex-col pointer-events-none">
          <div class="flex-1 bg-black/40"></div>
          <div class="flex">
            <div class="w-12 bg-black/40"></div>
            <div class="flex-1 border-2 border-emerald-500 shadow-[0_0_20px_rgba(16,185,129,0.5)] bg-emerald-500/10 relative h-32">
               <!-- Laser line -->
               <div class="absolute h-0.5 bg-red-500 w-full top-1/2 left-0 shadow-[0_0_10px_red] animate-[scan_2s_ease-in-out_infinite]"></div>
            </div>
            <div class="w-12 bg-black/40"></div>
          </div>
          <div class="flex-1 bg-black/40"></div>
        </div>

        <div class="absolute bottom-6 left-0 right-0 flex justify-center z-20">
           <button @click="stopScanning" class="bg-red-500 hover:bg-red-600 text-white font-bold py-3 px-8 rounded-full shadow-lg">Cancel Scan</button>
        </div>
      </div>
      <p class="text-white mt-8 font-medium">Align the barcode within the frame</p>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue';

const scanning = ref(false);
const video = ref(null);
let stream = null;

const emit = defineEmits(['scanned']);

// Start WebRTC Camera
const startScanning = async () => {
    scanning.value = true;
    try {
        stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
        if (video.value) {
            video.value.srcObject = stream;
        }
        
        // Mock successful scan for demo
        setTimeout(() => {
           handleScan('123456789012');
        }, 3000);
    } catch (err) {
        console.error("Camera error:", err);
        alert("Unable to access camera or Mobile Barcode scanner API not supported.");
        stopScanning();
    }
};

const stopScanning = () => {
    scanning.value = false;
    if (stream) {
        stream.getTracks().forEach(track => track.stop());
    }
};

const handleScan = (code) => {
    // Play beep sound potentially
    emit('scanned', code);
    stopScanning();
};

defineExpose({ startScanning });
</script>

<style>
@keyframes scan {
  0% { transform: translateY(-50px); }
  50% { transform: translateY(50px); }
  100% { transform: translateY(-50px); }
}
</style>
