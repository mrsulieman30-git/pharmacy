<script setup>
import PatientPortalLayout from '@/Layouts/PatientPortalLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { Head } from '@inertiajs/vue3';
import {
    BanknotesIcon,
    CalendarIcon,
    TicketIcon,
    CheckBadgeIcon,
    ExclamationCircleIcon,
    ArrowDownTrayIcon
} from '@heroicons/vue/24/outline';

const props = defineProps({
    bills: Object,
});

const currency = (val) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(val);
const formatDate = (val) => new Date(val).toLocaleDateString(undefined, { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' });

const printInvoice = (bill) => {
    const printWindow = window.open('', '_blank');
    const isRtl = document.documentElement.dir === 'rtl';
    
    const content = `
        <html>
            <head>
                <title>Invoice #${String(bill.id).padStart(6, '0')}</title>
                <style>
                    body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; padding: 40px; color: #1e293b; line-height: 1.5; direction: ${isRtl ? 'rtl' : 'ltr'}; }
                    .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #f1f5f9; padding-bottom: 20px; margin-bottom: 30px; }
                    .logo { font-size: 24px; font-weight: 900; color: #4f46e5; }
                    .disclaimer { background: #fff7ed; border: 1px solid #ffedd5; padding: 15px; border-radius: 12px; color: #9a3412; font-size: 13px; font-weight: bold; text-align: center; margin-bottom: 30px; }
                    .bill-to { margin-bottom: 30px; }
                    .details-table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
                    .details-table th { background: #f8fafc; text-align: ${isRtl ? 'right' : 'left'}; padding: 12px; font-size: 12px; text-transform: uppercase; color: #64748b; }
                    .details-table td { padding: 12px; border-bottom: 1px solid #f1f5f9; }
                    .totals { text-align: ${isRtl ? 'left' : 'right'}; font-size: 18px; }
                    .footer { margin-top: 50px; font-size: 10px; color: #94a3b8; text-align: center; }
                    @media print { .no-print { display: none; } }
                </style>
            </head>
            <body>
                <div class="disclaimer">
                    ⚠️ SELF-DOWNLOADED / UNOFFICIAL COPY - NOT FOR OFFICIAL REIMBURSEMENT
                </div>
                <div class="header">
                    <div class="logo">HMS PORTAL</div>
                    <div style="text-align: ${isRtl ? 'left' : 'right'}">
                        <h1 style="margin:0; font-size: 20px;">INVOICE</h1>
                        <p style="margin:0; color: #64748b;">#${String(bill.id).padStart(6, '0')}</p>
                    </div>
                </div>
                <div class="bill-to">
                    <p style="margin:0; font-weight: bold;">Date: ${formatDate(bill.created_at)}</p>
                    <p style="margin:0; font-weight: bold;">Status: ${bill.status}</p>
                </div>
                <table class="details-table">
                    <thead>
                        <tr>
                            <th>Description</th>
                            <th style="text-align:${isRtl ? 'left' : 'right'}">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Hospital Services & Consultation</td>
                            <td style="text-align:${isRtl ? 'left' : 'right'}">${currency(bill.total_amount)}</td>
                        </tr>
                    </tbody>
                </table>
                <div class="totals">
                    <p>Total: <strong>${currency(bill.total_amount)}</strong></p>
                    <p style="color: ${bill.balance_due > 0 ? '#e11d48' : '#059669'}">Balance Due: <strong>${currency(bill.balance_due)}</strong></p>
                </div>
                <div class="footer">
                    This document was generated automatically by the patient portal on ${new Date().toLocaleString()}.
                </div>
                <script>setTimeout(() => { window.print(); window.close(); }, 500);<\/script>
            </body>
        </html>
    `;
    
    printWindow.document.write(content);
    printWindow.document.close();
};
</script>

<template>
    <Head :title="$t('My Bills')" />

    <PatientPortalLayout>
        <template #header>
            <h2 class="font-black text-3xl text-slate-800 tracking-tight">{{ $t('My Bills') }}</h2>
        </template>

        <div class="py-6">
            <div v-if="bills.data.length === 0" class="bg-white rounded-3xl p-16 text-center border-2 border-dashed border-slate-100">
                <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-6">
                    <BanknotesIcon class="w-10 h-10 text-slate-300" />
                </div>
                <h3 class="text-xl font-bold text-slate-700">{{ $t('No billing history found.') }}</h3>
                <p class="text-slate-500 mt-2 max-w-xs mx-auto">{{ $t('Your financial records will appear here once services are rendered and invoiced.') }}</p>
            </div>

            <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div v-for="bill in bills.data" :key="bill.id" class="bg-white rounded-3xl border border-slate-100 shadow-sm hover:shadow-xl transition-all duration-300 flex flex-col group">
                    
                    <!-- Bill Header -->
                    <div class="p-6 border-b border-slate-50/50 flex justify-between items-start">
                        <div class="flex items-center gap-3">
                            <div class="bg-indigo-50 p-3 rounded-2xl text-indigo-600">
                                <TicketIcon class="w-6 h-6" />
                            </div>
                            <div>
                                <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ $t('Invoice #') }}</span>
                                <p class="text-sm font-black text-slate-800">#{{ String(bill.id).padStart(6, '0') }}</p>
                            </div>
                        </div>
                        <span class="px-3 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-tighter border"
                            :class="bill.status === 'Paid' ? 'bg-emerald-50 text-emerald-700 border-emerald-100' : 'bg-rose-50 text-rose-700 border-rose-100'">
                            {{ $t(bill.status) }}
                        </span>
                    </div>

                    <!-- Bill Body -->
                    <div class="p-6 flex-1">
                        <div class="flex items-center gap-2 mb-6">
                            <CalendarIcon class="w-4 h-4 text-slate-400 font-bold" />
                            <span class="text-xs text-slate-500 font-bold">{{ formatDate(bill.created_at) }}</span>
                        </div>

                        <div class="space-y-4 pt-4 border-t border-slate-50">
                            <div class="flex justify-between items-center text-sm">
                                <span class="text-slate-400 font-bold">{{ $t('Total Amount') }}</span>
                                <span class="text-slate-800 font-black">{{ currency(bill.total_amount) }}</span>
                            </div>
                            <div class="flex justify-between items-center text-base">
                                <span class="text-slate-400 font-bold">{{ $t('Balance Due') }}</span>
                                <span :class="bill.balance_due > 0 ? 'text-rose-600' : 'text-emerald-600'" class="font-black">
                                    {{ currency(bill.balance_due) }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Bill Footer -->
                    <div class="bg-slate-50/30 px-6 py-4 rounded-b-3xl mt-auto flex items-center justify-between border-t border-slate-50">
                         <div v-if="bill.status === 'Paid'" class="flex items-center gap-2 text-emerald-600">
                            <CheckBadgeIcon class="w-5 h-5" />
                            <span class="text-xs font-black uppercase tracking-widest">Settled</span>
                        </div>
                        <div v-else class="flex items-center gap-2 text-rose-500">
                            <ExclamationCircleIcon class="w-5 h-5" />
                            <span class="text-xs font-black uppercase tracking-widest">Outstanding</span>
                        </div>

                        <button @click="printInvoice(bill)" class="p-2 hover:bg-white rounded-xl transition text-slate-400 hover:text-indigo-600 hover:shadow-sm">
                            <ArrowDownTrayIcon class="w-5 h-5" />
                        </button>
                    </div>
                </div>
            </div>

            <div v-if="bills.links && bills.links.length > 3" class="mt-12 flex justify-center">
                <Pagination :links="bills.links" />
            </div>
        </div>
    </PatientPortalLayout>
</template>
