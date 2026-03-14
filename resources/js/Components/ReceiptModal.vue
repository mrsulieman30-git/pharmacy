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
                            <div class="bg-white px-8 pb-8 pt-8 sm:p-10 sm:pb-8 print:p-4 print:shadow-none shadow-2xl rounded-2xl" id="receipt-area">
                                <!-- Logo and Header -->
                                <div class="text-center mb-6">
                                    <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-blue-50 mb-4 text-blue-600">
                                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                                    </div>
                                    <h3 class="text-2xl font-black text-gray-900 uppercase tracking-widest">{{ hospitalName }}</h3>
                                    <p class="text-sm font-semibold text-gray-500 mt-1">Pharmacy Department Receipt</p>
                                </div>

                                <div class="flex justify-between items-center mb-6 text-sm text-gray-600 bg-gray-50 p-4 rounded-xl border border-gray-100">
                                    <div class="space-y-1.5">
                                        <div class="flex items-center"><span class="w-20 font-bold text-gray-400 uppercase text-xs">Receipt:</span> <span class="font-mono font-bold text-gray-900">{{ saleData?.id }}</span></div>
                                        <div class="flex items-center"><span class="w-20 font-bold text-gray-400 uppercase text-xs">Date:</span> <span class="font-medium text-gray-800">{{ saleData?.date }}</span></div>
                                    </div>
                                    <div class="space-y-1.5 text-right">
                                        <div class="flex items-center justify-end"><span class="w-20 font-bold text-gray-400 uppercase text-xs text-left">Cashier:</span> <span class="font-medium text-gray-800">{{ saleData?.cashier }}</span></div>
                                        <div class="flex items-center justify-end"><span class="w-20 font-bold text-gray-400 uppercase text-xs text-left">Patient:</span> <span class="font-bold text-blue-600">{{ saleData?.customer }}</span></div>
                                    </div>
                                </div>

                                <table class="w-full text-sm text-left mb-6">
                                    <thead>
                                        <tr class="border-b-2 border-gray-800 text-gray-900">
                                            <th class="py-3 font-black uppercase text-xs tracking-wider">Item Description</th>
                                            <th class="py-3 text-center font-black uppercase text-xs tracking-wider w-16">Qty</th>
                                            <th class="py-3 text-right font-black uppercase text-xs tracking-wider w-24">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        <tr v-for="item in saleData?.items" :key="item.id" class="group hover:bg-gray-50 transition-colors">
                                            <td class="py-4">
                                                <div class="font-bold text-gray-900">{{ item.name }}</div>
                                                <div class="text-xs text-gray-500 mt-1 flex flex-col gap-0.5" v-if="item.dosage || item.instructions">
                                                    <span v-if="item.dosage" class="inline-flex items-center text-blue-700 bg-blue-50 px-2 py-0.5 rounded-full w-fit font-medium">
                                                        <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                                        {{ item.dosage }}
                                                    </span>
                                                    <span v-if="item.instructions" class="italic text-gray-400 mt-1">"{{ item.instructions }}"</span>
                                                </div>
                                            </td>
                                            <td class="py-4 text-center font-black text-gray-900 bg-gray-50/50">{{ item.quantity }}</td>
                                            <td class="py-4 text-right tabular-nums font-mono text-gray-700">{{ $page.props.settings?.currency_symbol || '$' }}{{ item.total }}</td>
                                        </tr>
                                    </tbody>
                                </table>

                                <div class="bg-gray-50 rounded-xl p-5 mb-6 border border-gray-100">
                                    <div class="space-y-2 mb-4">
                                        <div class="flex justify-between text-sm text-gray-500">
                                            <span>Subtotal</span>
                                            <span class="tabular-nums">{{ $page.props.settings?.currency_symbol || '$' }}{{ saleData?.subtotal || saleData?.total }}</span>
                                        </div>
                                        <div v-if="saleData?.discount > 0" class="flex justify-between text-sm text-emerald-600 font-medium">
                                            <span>Discount Applied</span>
                                            <span class="tabular-nums">-{{ $page.props.settings?.currency_symbol || '$' }}{{ saleData?.discount }}</span>
                                        </div>
                                    </div>
                                    <div class="border-t border-gray-200 pt-4 flex justify-between items-center">
                                        <span class="text-lg font-black text-gray-900 uppercase tracking-widest">Total Paid</span>
                                        <span class="text-2xl font-black text-blue-600 tabular-nums">{{ $page.props.settings?.currency_symbol || '$' }}{{ saleData?.total }}</span>
                                    </div>
                                    <div v-if="saleData?.loyalty_earned > 0" class="mt-4 flex items-center justify-center text-sm font-medium text-emerald-700 bg-emerald-50 py-2 rounded-lg border border-emerald-100 shadow-sm">
                                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"></path></svg>
                                        You earned {{ saleData?.loyalty_earned }} Loyalty Points!
                                    </div>
                                </div>

                                <div class="text-center">
                                    <div class="inline-block p-2 bg-white border border-gray-100 shadow-sm rounded-lg mb-4 opacity-75">
                                        <!-- Mock Barcode for aesthetics -->
                                        <svg xmlns="http://www.w3.org/2000/svg" width="180" height="40" viewBox="0 0 100 50" preserveAspectRatio="none"><path d="M0,0H2V50H0z M4,0H5V50H4z M8,0H9V50H8z M11,0H13V50H11z M15,0H18V50H15z M21,0H22V50H21z M24,0H26V50H24z M28,0H29V50H28z M31,0H34V50H31z M36,0H37V50H36z M40,0H41V50H40z M43,0H45V50H43z M47,0H49V50H47z M52,0H54V50H52z M56,0H58V50H56z M61,0H62V50H61z M65,0H68V50H65z M71,0H72V50H71z M75,0H77V50H75z M80,0H81V50H80z M84,0H86V50H84z M89,0H90V50H89z M93,0H95V50H93z M98,0H100V50H98z" fill="#000"/></svg>
                                    </div>
                                    <p class="text-[10px] text-gray-400 uppercase tracking-widest leading-relaxed">
                                        Thank you for choosing {{ hospitalName }}<br/>
                                        Prescription valid for 30 days. Returns require receipt.
                                    </p>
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
