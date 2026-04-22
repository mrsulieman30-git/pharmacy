<template>
  <div class="min-h-screen bg-slate-50 font-sans relative pb-20">
    <!-- Navbar -->
    <nav class="bg-white/80 backdrop-blur-lg sticky top-0 z-50 border-b border-slate-200">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-20 items-center">
          <div class="flex items-center gap-3">
             <div class="w-12 h-12 bg-emerald-500 rounded-2xl flex items-center justify-center transform rotate-3 hover:rotate-6 transition cursor-pointer shadow-lg shadow-emerald-500/30">
                <svg class="w-7 h-7 text-white -rotate-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"></path></svg>
             </div>
             <span class="text-2xl font-black text-slate-800 tracking-tight">SEHTECH <span class="text-emerald-500 font-light">Pharmacy</span></span>
          </div>
          <div class="flex items-center gap-6">
            <a href="#" class="text-slate-500 hover:text-emerald-500 font-medium transition">Categories</a>
            <a href="#" class="text-slate-500 hover:text-emerald-500 font-medium transition">About Us</a>
            <!-- Cart Icon -->
            <button class="relative p-2 text-slate-800 hover:text-emerald-500 transition">
              <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
              <span class="absolute top-0 right-0 w-5 h-5 bg-emerald-500 text-white text-xs font-bold flex items-center justify-center rounded-full border-2 border-white">2</span>
            </button>
            <button class="bg-emerald-500 hover:bg-emerald-600 text-white px-6 py-2.5 rounded-xl font-bold shadow-lg shadow-emerald-500/30 transition transform hover:-translate-y-0.5">
              Sign In
            </button>
          </div>
        </div>
      </div>
    </nav>

    <!-- Hero Section -->
    <div class="relative overflow-hidden bg-white">
      <div class="absolute inset-0 z-0">
        <div class="absolute rounded-full w-[800px] h-[800px] bg-emerald-100/50 -top-[200px] -right-[200px] blur-[80px]"></div>
        <div class="absolute rounded-full w-[600px] h-[600px] bg-cyan-100/50 bottom-0 left-[10%] blur-[80px]"></div>
      </div>
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 pt-20 pb-24 text-center">
         <h1 class="text-5xl md:text-7xl font-black text-slate-900 tracking-tight mb-8">
           Your Health, <br/>
           <span class="text-transparent bg-clip-text bg-gradient-to-r from-emerald-500 to-cyan-500">Delivered Intelligently.</span>
         </h1>
         <p class="text-xl text-slate-600 mb-12 max-w-2xl mx-auto font-medium">
           Search our comprehensive inventory, upload your prescription for AI analysis, or chat instantly with our pharmacy expert.
         </p>

         <!-- Search & Upload Box -->
         <div class="max-w-3xl mx-auto bg-white p-4 rounded-3xl shadow-[0_20px_50px_rgba(0,0,0,0.05)] border border-slate-100 flex flex-col md:flex-row items-center gap-4 relative z-20">
           <div class="flex-1 w-full relative flex items-center pl-4">
             <svg class="w-6 h-6 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
             <input type="text" class="w-full border-none outline-none focus:ring-0 text-xl py-3 px-4 text-slate-800 placeholder-slate-400" placeholder="Search for medications...">
           </div>
           
           <div class="h-10 w-px bg-slate-200 hidden md:block"></div>
           
           <button class="w-full md:w-auto px-6 py-3 rounded-xl bg-slate-50 hover:bg-slate-100 text-slate-700 font-semibold flex items-center justify-center gap-2 transition group border border-slate-200">
             <svg class="w-5 h-5 text-indigo-500 group-hover:scale-110 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
             Upload Prescription
           </button>
           
           <button class="w-full md:w-auto px-8 py-4 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold transition shadow-lg shadow-emerald-500/30">
             Find Medicine
           </button>
         </div>
      </div>
    </div>

    <!-- Features Section -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20">
      <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
        <div class="bg-white p-8 rounded-3xl shadow-sm border border-slate-100 hover:shadow-xl hover:border-emerald-200 transition duration-300">
           <div class="w-14 h-14 bg-emerald-100 rounded-2xl flex items-center justify-center mb-6">
              <svg class="w-7 h-7 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
           </div>
           <h3 class="text-xl font-bold text-slate-800 mb-3">AI Interaction Safety</h3>
           <p class="text-slate-500">Every order is checked across millions of datapoints to ensure the medications you mix are completely safe.</p>
        </div>
        <div class="bg-white p-8 rounded-3xl shadow-sm border border-slate-100 hover:shadow-xl hover:cyan-200 transition duration-300">
           <div class="w-14 h-14 bg-cyan-100 rounded-2xl flex items-center justify-center mb-6">
              <svg class="w-7 h-7 text-cyan-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
           </div>
           <h3 class="text-xl font-bold text-slate-800 mb-3">Intelligent OCR</h3>
           <p class="text-slate-500">Upload a handwritten prescription and let our trained Pharmacy AI read and process the order accurately.</p>
        </div>
        <div class="bg-white p-8 rounded-3xl shadow-sm border border-slate-100 hover:shadow-xl hover:indigo-200 transition duration-300">
           <div class="w-14 h-14 bg-indigo-100 rounded-2xl flex items-center justify-center mb-6">
              <svg class="w-7 h-7 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"></path></svg>
           </div>
           <h3 class="text-xl font-bold text-slate-800 mb-3">24/7 AI Chatbot</h3>
           <p class="text-slate-500">Have questions about your meds? Our intelligent assistant is strictly trained to answer your health queries.</p>
        </div>
      </div>
    </div>

    <!-- AI Chat Widget Bubbles (Fixed to bottom right) -->
    <div class="fixed bottom-6 right-6 z-50 flex flex-col items-end">
      <!-- Chat Window (Collapsible) -->
      <div v-show="chatOpen" class="bg-white w-80 mb-4 rounded-2xl shadow-2xl border border-slate-100 overflow-hidden flex flex-col h-96 transition-all origin-bottom-right">
         <div class="bg-slate-800 p-4 flex justify-between items-center text-white">
            <div class="flex items-center gap-2">
              <div class="w-2 h-2 bg-emerald-400 rounded-full animate-pulse"></div>
              <span class="font-bold">Pharmacy AI</span>
            </div>
            <button @click="chatOpen = false" class="text-slate-400 hover:text-white transition"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg></button>
         </div>
         <div class="flex-1 p-4 overflow-y-auto bg-slate-50 flex flex-col gap-3">
            <div class="bg-slate-200 self-start p-3 rounded-2xl rounded-tl-sm text-sm text-slate-700 max-w-[85%]">
              Hello! I am the SEHTECH Pharmacy AI assistant. How can I help you find medication or understand your prescription today?
            </div>
            <!-- More messages would go here -->
         </div>
         <div class="p-3 bg-white border-t border-slate-100 flex items-center gap-2">
            <input type="text" class="flex-1 bg-slate-100 border-none rounded-xl text-sm px-3 py-2 focus:ring-0 outline-none" placeholder="Ask something...">
            <button class="bg-emerald-500 text-white p-2 rounded-xl hover:bg-emerald-600 transition"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg></button>
         </div>
      </div>

      <!-- Toggle Button -->
      <button @click="chatOpen = !chatOpen" class="bg-emerald-500 text-white w-14 h-14 rounded-full flex items-center justify-center shadow-lg shadow-emerald-500/40 hover:bg-emerald-600 hover:scale-110 transition duration-300">
         <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"></path></svg>
      </button>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
const chatOpen = ref(false);
</script>
