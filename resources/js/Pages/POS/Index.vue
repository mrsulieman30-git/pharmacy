<template>
  <div class="h-screen flex flex-col bg-slate-900 text-white font-sans overflow-hidden">
    <!-- Header -->
    <header class="flex justify-between items-center px-6 py-4 bg-slate-800 border-b border-slate-700 shadow-xl z-10">
      <div class="flex items-center gap-4">
        <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-emerald-400 to-cyan-500 flex items-center justify-center shadow-[0_0_15px_rgba(52,211,153,0.5)]">
          <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"></path></svg>
        </div>
        <h1 class="text-2xl font-bold tracking-wider text-slate-100">SEHTECH <span class="text-emerald-400 font-light">POS</span></h1>
      </div>
      <div class="flex items-center gap-6">
        <div class="flex flex-col text-right">
          <span class="text-sm text-slate-400">Pharmacist on Duty</span>
          <span class="font-semibold text-emerald-400">Dr. Ahmed</span>
        </div>
        <button class="bg-slate-700 hover:bg-slate-600 transition p-2 rounded-full">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
        </button>
      </div>
    </header>

    <!-- Main Layout -->
    <div class="flex-1 flex overflow-hidden">
      
      <!-- Left Column: Search & Catalog -->
      <div class="w-2/3 flex flex-col border-r border-slate-800 bg-slate-900 shadow-inner overflow-hidden relative">
        <!-- AI Background Glow -->
        <div class="absolute top-0 right-0 w-96 h-96 bg-cyan-500/10 rounded-full blur-[100px] pointer-events-none"></div>

        <div class="p-6">
          <div class="relative group">
            <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none">
               <svg class="w-6 h-6 text-emerald-500 group-focus-within:text-emerald-400 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            </div>
            <input 
              type="text" 
              autofocus
              v-model="searchQuery"
              class="w-full bg-slate-800 border-2 border-slate-700 focus:border-emerald-400 text-white text-xl rounded-2xl block pl-12 p-4 shadow-[0_0_15px_rgba(0,0,0,0.2)] focus:shadow-[0_0_20px_rgba(52,211,153,0.2)] transition-all outline-none" 
              placeholder="Scan Barcode or Search Drug Name (F2)" 
            >
            <div class="absolute inset-y-0 right-4 flex items-center gap-2">
              <button title="Scan via Mobile Camera" class="bg-indigo-500/20 text-indigo-400 p-2 rounded-lg hover:bg-indigo-500/40 transition">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
              </button>
            </div>
          </div>
        </div>

        <!-- Drug Grid -->
        <div class="flex-1 overflow-y-auto px-6 pb-6 custom-scrollbar">
          <div class="grid grid-cols-3 gap-4">
            <!-- Sample Drug Card representing beautiful UI -->
            <div v-for="i in 9" :key="i" class="group bg-slate-800/80 backdrop-blur border border-slate-700 hover:border-emerald-400 rounded-2xl p-4 cursor-pointer transition-all hover:-translate-y-1 hover:shadow-[0_10px_20px_rgba(0,0,0,0.3)]">
              <div class="text-xs font-bold tracking-widest text-slate-500 mb-1">PARACETAMOL</div>
              <div class="text-lg font-bold text-white mb-2 group-hover:text-emerald-400 transition">Panadol Advance 500mg</div>
              <div class="flex justify-between items-center mt-4">
                <span class="bg-slate-700 px-2 py-1 rounded text-xs font-mono text-cyan-300">STOCK: 124</span>
                <span class="text-xl font-bold text-white">$4.50</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Right Column: Cart & Checkout -->
      <div class="w-1/3 bg-slate-800 flex flex-col relative overflow-hidden shadow-[-10px_0_30px_rgba(0,0,0,0.5)] z-20">
        <!-- AI Interaction Warning (Hidden by default) -->
        <div v-if="aiWarning" class="bg-gradient-to-r from-red-500 to-rose-600 p-4 shadow-lg flex items-center gap-3 animate-pulse absolute top-0 w-full z-50">
          <svg class="w-6 h-6 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
          <span class="text-white text-sm font-medium">AI Alert: Potential interaction between Aspirin and Warfarin detected!</span>
        </div>

        <div class="p-6 border-b border-slate-700">
          <h2 class="text-xl font-bold flex justify-between items-center">
            Current Order
            <span class="bg-emerald-500/20 text-emerald-400 text-sm px-3 py-1 rounded-full font-mono">INV-8392</span>
          </h2>
        </div>

        <!-- Cart Items -->
        <div class="flex-1 overflow-y-auto p-4 custom-scrollbar">
          <div class="flex flex-col gap-3">
             <!-- Sample Cart Item -->
             <div class="bg-slate-700/50 rounded-xl p-3 flex justify-between items-center border border-transparent hover:border-slate-600 transition group">
                <div class="flex-1">
                  <div class="font-bold text-white text-sm">Panadol Advance 500mg</div>
                  <div class="text-slate-400 text-xs">Paracetamol</div>
                </div>
                <div class="flex items-center gap-3">
                  <div class="flex items-center bg-slate-800 rounded-lg overflow-hidden border border-slate-600">
                    <button class="px-2 py-1 hover:bg-slate-700 hover:text-emerald-400 font-bold transition">-</button>
                    <span class="px-2 text-sm font-mono w-8 text-center">2</span>
                    <button class="px-2 py-1 hover:bg-slate-700 hover:text-emerald-400 font-bold transition">+</button>
                  </div>
                  <div class="font-bold text-white">$9.00</div>
                  <button class="text-slate-500 hover:text-red-400 transition"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg></button>
                </div>
             </div>
          </div>
        </div>

        <!-- Checkout Total & Actions -->
        <div class="bg-slate-900 p-6 shadow-[0_-10px_40px_rgba(0,0,0,0.3)]">
          <div class="flex justify-between items-center mb-2 text-slate-400 font-medium">
            <span>Subtotal</span>
            <span>$9.00</span>
          </div>
          <div class="flex justify-between items-center mb-4 text-slate-400 font-medium">
            <span>Tax (5%)</span>
            <span>$0.45</span>
          </div>
          <div class="flex justify-between items-center mb-6">
            <span class="text-2xl font-bold text-white">Total</span>
            <span class="text-4xl font-black text-emerald-400 font-mono tracking-tight">$9.45</span>
          </div>
          
          <button class="w-full bg-gradient-to-r from-emerald-500 to-teal-400 hover:from-emerald-400 hover:to-teal-300 text-slate-900 font-bold text-lg py-4 rounded-xl shadow-[0_0_20px_rgba(16,185,129,0.4)] hover:shadow-[0_0_30px_rgba(16,185,129,0.6)] transform hover:-translate-y-1 transition-all flex justify-center items-center gap-2">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
            Checkout (Enter)
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
const searchQuery = ref('');
const aiWarning = ref(true); // Example state
</script>

<style>
.custom-scrollbar::-webkit-scrollbar { width: 6px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background-color: #334155; border-radius: 10px; }
</style>
