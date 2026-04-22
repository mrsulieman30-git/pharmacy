<template>
  <div class="flex h-screen bg-slate-50 font-sans overflow-hidden">
    <!-- Sidebar -->
    <aside class="w-64 bg-slate-900 text-slate-300 flex flex-col h-full shadow-2xl z-20">
      <div class="h-20 flex items-center px-6 border-b border-slate-800">
         <div class="w-10 h-10 bg-emerald-500 rounded-xl flex items-center justify-center mr-3 shadow-lg shadow-emerald-500/20">
            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"></path></svg>
         </div>
         <span class="text-xl font-bold text-white tracking-wide">PMS <span class="text-emerald-400 font-light">Admin</span></span>
      </div>
      
      <div class="p-4 flex-1 overflow-y-auto">
        <ul class="space-y-2">
          <li>
            <a href="#" class="flex items-center gap-3 px-4 py-3 bg-emerald-500/10 text-emerald-400 rounded-xl font-semibold transition">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
              Overview
            </a>
          </li>
          <li>
            <a href="#" class="flex items-center gap-3 px-4 py-3 hover:bg-slate-800 rounded-xl font-medium transition">
              <svg class="w-5 h-5 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
              Inventory Tracking
            </a>
          </li>
          <li>
            <a href="#" class="flex items-center gap-3 px-4 py-3 hover:bg-slate-800 rounded-xl font-medium transition">
              <svg class="w-5 h-5 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
              Sales Logs
            </a>
          </li>
          <li>
            <a href="#" class="flex items-center gap-3 px-4 py-3 hover:bg-slate-800 rounded-xl font-medium transition">
              <svg class="w-5 h-5 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
              Staff & Roles
            </a>
          </li>
          <li>
            <a href="#" class="flex items-center gap-3 px-4 py-3 hover:bg-slate-800 rounded-xl font-medium transition mt-10 text-cyan-400">
              <svg class="w-5 h-5 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"></path></svg>
              Print Settings
            </a>
          </li>
        </ul>
      </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 flex flex-col h-full overflow-hidden relative">
      <div class="absolute inset-0 bg-slate-50 z-0 overflow-y-auto">
        <!-- HeaderBar -->
        <header class="h-20 bg-white/80 backdrop-blur border-b border-slate-200 flex justify-between items-center px-8 sticky top-0 z-10">
          <h2 class="text-2xl font-bold text-slate-800">Dashboard Overview</h2>
          <div class="flex items-center gap-4">
             <button class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center text-slate-500 hover:text-emerald-500 transition">
               <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
             </button>
             <div class="w-10 h-10 rounded-full bg-gradient-to-tr from-indigo-500 to-purple-500 flex items-center justify-center text-white font-bold shadow-md cursor-pointer hover:shadow-lg transition">S</div>
          </div>
        </header>

        <!-- Dynamic Content -->
        <div class="p-8">
           <!-- Key Metrics Grid -->
           <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
             <!-- Metric Card 1 -->
             <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-100 flex items-center gap-5 hover:shadow-md transition cursor-pointer">
                <div class="w-14 h-14 rounded-2xl bg-emerald-50 flex items-center justify-center shrink-0">
                   <svg class="w-7 h-7 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
                <div>
                   <p class="text-sm text-slate-500 font-medium">Daily Sales</p>
                   <h3 class="text-2xl font-black text-slate-800">$4,289.00</h3>
                </div>
             </div>
             
             <!-- Metric Card 2 -->
             <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-100 flex items-center gap-5 hover:shadow-md transition cursor-pointer">
                <div class="w-14 h-14 rounded-2xl bg-amber-50 flex items-center justify-center shrink-0">
                   <svg class="w-7 h-7 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                </div>
                <div>
                   <p class="text-sm text-slate-500 font-medium">Online Orders</p>
                   <h3 class="text-2xl font-black text-slate-800">42 <span class="text-sm font-normal text-amber-500">Pending</span></h3>
                </div>
             </div>

             <!-- Metric Card 3 -->
             <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-100 flex items-center gap-5 hover:shadow-md transition cursor-pointer">
                <div class="w-14 h-14 rounded-2xl bg-cyan-50 flex items-center justify-center shrink-0">
                   <svg class="w-7 h-7 text-cyan-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                </div>
                <div>
                   <p class="text-sm text-slate-500 font-medium">Stock Items</p>
                   <h3 class="text-2xl font-black text-slate-800">1,820</h3>
                </div>
             </div>

             <!-- Metric Card 4 -->
             <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-100 flex items-center gap-5 hover:shadow-md transition cursor-pointer">
                <div class="w-14 h-14 rounded-2xl bg-rose-50 flex items-center justify-center shrink-0">
                   <svg class="w-7 h-7 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                </div>
                <div>
                   <p class="text-sm text-slate-500 font-medium">Expiring Soon</p>
                   <h3 class="text-2xl font-black text-slate-800">14 <span class="text-sm font-normal text-rose-500">Lots</span></h3>
                </div>
             </div>
           </div>

           <!-- Two Column Layout below metrics -->
           <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
             
             <!-- AI Box OCR Panel -->
             <div class="lg:col-span-2 bg-white rounded-3xl border border-slate-100 shadow-sm overflow-hidden flex flex-col">
               <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
                 <h3 class="text-lg font-bold text-slate-800 flex items-center gap-2">
                   <svg class="w-5 h-5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                   AI Stock Ingestion Tool
                 </h3>
               </div>
               <div class="p-8 flex flex-col items-center justify-center flex-1 border-2 border-dashed border-slate-200 m-6 rounded-2xl bg-slate-50 hover:bg-slate-100 transition cursor-pointer group">
                  <div class="w-16 h-16 bg-white rounded-full shadow flex items-center justify-center mb-4 group-hover:scale-110 transition">
                    <svg class="w-8 h-8 text-indigo-500 transform group-hover:-translate-y-1 transition duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                  </div>
                  <p class="text-slate-800 font-bold mb-1">Click to Upload Medicine Box Photo</p>
                  <p class="text-slate-500 text-sm text-center">AI will automatically extract the Brand, Formula, and Category to speed up your inventory entry.</p>
               </div>
             </div>

             <!-- Recent Sales Activity -->
             <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6 overflow-hidden flex flex-col">
               <h3 class="text-lg font-bold text-slate-800 mb-6">Recent POS Transactions</h3>
               <div class="flex-1 overflow-y-auto pr-2 custom-scrollbar space-y-4">
                 
                 <!-- Sale Item -->
                 <div v-for="i in 5" :key="i" class="flex justify-between items-center pb-4 border-b border-slate-50 last:border-0 last:pb-0">
                    <div>
                      <div class="text-slate-800 font-bold">INV-8{{i}}9{{i+1}}</div>
                      <div class="text-slate-500 text-xs mt-0.5">2 mins ago • Dr. Ahmed</div>
                    </div>
                    <div class="text-right">
                      <div class="text-emerald-500 font-bold">$12.50</div>
                      <span class="px-2 py-0.5 rounded bg-slate-100 text-[10px] font-bold text-slate-500 uppercase">Paid</span>
                    </div>
                 </div>

               </div>
               <button class="mt-4 w-full py-3 rounded-xl border border-slate-200 text-slate-600 font-medium hover:bg-slate-50 transition">
                 View All Reports
               </button>
             </div>
           </div>
        </div>
      </div>
    </main>
  </div>
</template>

<script setup>
</script>

<style>
.custom-scrollbar::-webkit-scrollbar { width: 5px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background-color: #cbd5e1; border-radius: 10px; }
</style>
