<template>
  <!-- 
    Dynamic Print Container
    Classes change width dynamically based on desired format:
    thermal: max-w-[80mm] or [58mm]
    a6: w-[105mm]
    a5: w-[148mm] 
    a4: w-[210mm]
  -->
  <div :class="printClasses" class="font-sans text-black bg-white mx-auto print:m-0 print:shadow-none p-4 shadow-lg border border-slate-200">
     
     <!-- Header -->
     <div class="text-center mb-6">
        <h1 class="text-2xl font-black mb-1 flex items-center justify-center gap-2">
          <span>+</span> SEHTECH PHARMACY
        </h1>
        <p class="text-sm text-slate-600">123 Health Ave, Medical District</p>
        <p class="text-sm text-slate-600">Phone: +252 90 524 3072</p>
        <div class="border-b-2 border-dashed border-slate-400 my-4"></div>
     </div>

     <!-- Meta -->
     <div class="flex justify-between text-xs mb-4">
        <div>
           <p><span class="font-bold">Receipt:</span> INV-83921</p>
           <p><span class="font-bold">Date:</span> 22 Apr 2026</p>
        </div>
        <div class="text-right">
           <p><span class="font-bold">Cashier:</span> Dr. Ahmed</p>
           <p><span class="font-bold">Patient:</span> Walk-in</p>
        </div>
     </div>

     <div class="border-b border-solid border-slate-300 mb-4"></div>

     <!-- Items -->
     <table class="w-full text-sm mb-4">
        <thead>
           <tr class="border-b border-slate-300 text-left">
              <th class="pb-2">Item</th>
              <th class="pb-2 text-center">Qty</th>
              <th class="pb-2 text-right">Total</th>
           </tr>
        </thead>
        <tbody>
           <!-- Sample Item -->
           <tr class="border-b border-slate-100 last:border-0" v-for="i in 2" :key="i">
              <td class="py-2">
                 <div class="font-bold">Panadol Advance 500mg</div>
                 <div v-if="printInstructions" class="text-xs text-slate-600 mt-1 pl-2 border-l-2 border-slate-300">
                    <span class="font-semibold block">Instructions:</span>
                    Take 2 tablets every 6 hours after food.
                 </div>
              </td>
              <td class="py-2 text-center align-top">2</td>
              <td class="py-2 text-right align-top">$9.00</td>
           </tr>
        </tbody>
     </table>

     <div class="border-b border-solid border-slate-300 mb-4"></div>

     <!-- Totals -->
     <div class="flex justify-end mb-6">
        <div class="w-1/2">
           <div class="flex justify-between text-sm mb-1">
              <span>Subtotal:</span>
              <span>$18.00</span>
           </div>
           <div class="flex justify-between text-sm mb-1">
              <span>Tax (5%):</span>
              <span>$0.90</span>
           </div>
           <div class="flex justify-between text-lg font-bold border-t border-slate-300 pt-2 mt-1">
              <span>TOTAL:</span>
              <span>$18.90</span>
           </div>
        </div>
     </div>

     <!-- Footer content -->
     <div class="text-center text-xs text-slate-500 mt-8 space-y-2 relative">
        <p class="font-bold text-slate-800">Thank you for your visit!</p>
        <p>Return policy: Intact medicines can be returned within 3 days.</p>
        
        <div class="flex justify-center mt-4">
           <!-- QR Code Mockup -->
           <svg class="w-16 h-16 text-slate-800" fill="currentColor" viewBox="0 0 24 24"><path d="M4 4h6v6H4V4zm2 2v2h2V6H6zm10-2h6v6h-6V4zm2 2v2h2V6h-2zM4 14h6v6H4v-6zm2 2v2h2v-2H6zm8-2h2v2h-2v-2zm-2 2h2v2h-2v-2zm4 0h2v2h-2v-2zm2 2h2v2h-2v-2zm-4 2h2v2h-2v-2zm0-6h2v2h-2v-2zm-2 0h2v2h-2v-2z"></path></svg>
        </div>
     </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
    format: {
        type: String,
        default: 'thermal' // 'thermal', 'a6', 'a5', 'a4'
    },
    printInstructions: {
        type: Boolean,
        default: true
    }
});

const printClasses = computed(() => {
    switch (props.format) {
        case 'a4': return 'w-[210mm] min-h-[297mm] text-base';
        case 'a5': return 'w-[148mm] min-h-[210mm]';
        case 'a6': return 'w-[105mm] min-h-[148mm] text-xs';
        case 'thermal': 
        default:
            return 'w-[80mm] text-xs'; 
    }
});
</script>

<style>
@media print {
    body {
        margin: 0;
        padding: 0;
        background: white;
    }
    @page { 
        margin: 0; 
    }
}
</style>
