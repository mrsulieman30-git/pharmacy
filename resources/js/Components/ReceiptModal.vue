<script setup>
import { ref } from 'vue';
import { Dialog, DialogPanel, DialogTitle, TransitionChild, TransitionRoot } from '@headlessui/vue';
import { PrinterIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
    show: Boolean,
    saleData: Object, // { id, customer, items: [], total, cashier, date }
    hospitalName: String
});

const emit = defineEmits(['close']);

const printReceipt = () => {
    window.print();
};
</script>

<template>
    <TransitionRoot as="template" :show="show">
        <Dialog as="div" class="relative z-50" @close="$emit('close')">
            <TransitionChild as="template" enter="ease-out duration-300" enter-from="opacity-0" enter-to="opacity-100" leave="ease-in duration-200" leave-from="opacity-100" leave-to="opacity-0">
                <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity print:hidden" />
            </TransitionChild>

            <div class="fixed inset-0 z-10 overflow-y-auto">
                <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
                    <TransitionChild as="template" enter="ease-out duration-300" enter-from="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" enter-to="opacity-100 translate-y-0 sm:scale-100" leave="ease-in duration-200" leave-from="opacity-100 translate-y-0 sm:scale-100" leave-to="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">
                        <DialogPanel class="relative transform overflow-hidden rounded-lg bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg print:shadow-none print:w-full print:max-w-none print:my-0">

                            <!-- Receipt Content -->
                            <div class="bg-white px-4 pb-4 pt-5 sm:p-6 sm:pb-4 print:p-0" id="receipt-area">
                                <div class="text-center mb-4">
                                    <h3 class="text-lg font-bold text-gray-900 uppercase tracking-widest">{{ hospitalName }}</h3>
                                    <p class="text-xs text-gray-500">Pharmacy Receipt</p>
                                    <p class="text-[10px] text-gray-400 mt-1">{{ saleData?.date }}</p>
                                </div>

                                <div class="border-b border-dashed border-gray-300 my-2"></div>

                                <div class="text-xs space-y-1 mb-2">
                                    <div class="flex justify-between"><span>Receipt #:</span> <span class="font-mono font-bold">{{ saleData?.id }}</span></div>
                                    <div class="flex justify-between"><span>Customer:</span> <span>{{ saleData?.customer }}</span></div>
                                    <div class="flex justify-between"><span>Cashier:</span> <span>{{ saleData?.cashier }}</span></div>
                                </div>

                                <div class="border-b border-dashed border-gray-300 my-2"></div>

                                <table class="w-full text-xs text-left mb-2">
                                    <thead>
                                        <tr>
                                            <th class="py-1">Item</th>
                                            <th class="py-1 text-center">Qty</th>
                                            <th class="py-1 text-right">Price</th>
                                        </tr>
                                    </thead>
                                    <tbody class="font-mono">
                                        <tr v-for="item in saleData?.items" :key="item.id">
                                            <td class="py-1">
                                                <div class="font-bold">{{ item.name }}</div>
                                                <div class="text-[9px] text-gray-500 italic">{{ item.dosage }}</div>
                                                <div v-if="item.instructions" class="text-[9px] text-gray-500">{{ item.instructions }}</div>
                                            </td>
                                            <td class="py-1 text-center align-top">{{ item.quantity }}</td>
                                            <td class="py-1 text-right align-top">{{ item.total }}</td>
                                        </tr>
                                    </tbody>
                                </table>

                                <div class="border-b border-dashed border-gray-300 my-2"></div>

                                <div class="flex justify-between text-sm font-bold">
                                    <span>TOTAL</span>
                                    <span>{{ saleData?.total }}</span>
                                </div>

                                <div class="mt-6 text-center text-[10px] text-gray-400">
                                    <p>Thank you for your visit!</p>
                                    <p>Get well soon.</p>
                                </div>
                            </div>

                            <div class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6 print:hidden">
                                <button type="button" class="inline-flex w-full justify-center rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 sm:ml-3 sm:w-auto" @click="printReceipt">
                                    <PrinterIcon class="h-5 w-5 mr-2" /> Print
                                </button>
                                <button type="button" class="mt-3 inline-flex w-full justify-center rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 sm:mt-0 sm:w-auto" @click="$emit('close')">
                                    Close
                                </button>
                            </div>
                        </DialogPanel>
                    </TransitionChild>
                </div>
            </div>
        </Dialog>
    </TransitionRoot>
</template>

<style scoped>
@media print {
    @page { margin: 0; size: 80mm auto; }
    body * { visibility: hidden; }
    #receipt-area, #receipt-area * { visibility: visible; }
    #receipt-area { position: absolute; left: 0; top: 0; width: 100%; padding: 5mm; }
    .print\:hidden { display: none !important; }
}
</style>
