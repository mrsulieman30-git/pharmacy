<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { UserIcon, MagnifyingGlassIcon } from '@heroicons/vue/24/solid';

const props = defineProps({
    staff:   { type: Array, default: () => [] },
    role:    { type: String, default: 'doctor' },
    filters: { type: Object, default: () => ({}) },
});

const period  = ref(props.filters.period ?? 'month');
const role    = ref(props.role);
const search  = ref('');
const sortKey = ref('');
const sortDir = ref('desc');

const roles = [
    { key: 'doctor',   label: 'Doctors / Clinicians' },
    { key: 'nurse',    label: 'Nurses' },
    { key: 'lab',      label: 'Lab Technicians' },
    { key: 'pharmacy', label: 'Pharmacists' },
];

const periods = [
    { key: 'week', label: '7 Days' }, { key: 'month', label: 'Month' },
    { key: 'quarter', label: 'Quarter' }, { key: 'year', label: 'Year' },
];

const navigate = (r = role.value, p = period.value) => {
    router.get(route('analytics.staff'), { role: r, period: p }, { preserveScroll: true });
};

const columns = computed(() => {
    if (role.value === 'doctor')   return ['name', 'consultations', 'notes', 'revenue'];
    if (role.value === 'nurse')    return ['name', 'vitals', 'nursing_notes'];
    if (role.value === 'lab')      return ['name', 'tests_processed'];
    if (role.value === 'pharmacy') return ['name', 'dispensations'];
    return ['name'];
});

const headers = {
    name:           { label: 'Staff Member' },
    consultations:  { label: 'Consultations' },
    notes:          { label: 'Clinical Notes' },
    revenue:        { label: 'Revenue Generated (SAR)' },
    vitals:         { label: 'Vitals Recorded' },
    nursing_notes:  { label: 'Nursing Notes' },
    tests_processed:{ label: 'Tests Processed' },
    dispensations:  { label: 'Dispensations' },
};

const filteredStaff = computed(() => {
    let list = props.staff.filter(s =>
        s.name.toLowerCase().includes(search.value.toLowerCase())
    );
    if (sortKey.value) {
        list = [...list].sort((a, b) => {
            const av = a[sortKey.value] ?? 0;
            const bv = b[sortKey.value] ?? 0;
            return sortDir.value === 'asc' ? (av > bv ? 1 : -1) : (av < bv ? 1 : -1);
        });
    }
    return list;
});

const sort = (key) => {
    if (sortKey.value === key) {
        sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc';
    } else {
        sortKey.value = key;
        sortDir.value = 'desc';
    }
};

const fmt = (val) => {
    if (val == null) return '—';
    if (typeof val === 'number' && !Number.isInteger(val)) return val.toLocaleString(undefined, { minimumFractionDigits: 2 });
    return val.toLocaleString();
};
</script>

<template>
    <Head title="Staff Performance" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <a :href="route('analytics.index')" class="text-slate-400 hover:text-slate-600 text-sm font-medium">Analytics</a>
                <span class="text-slate-300">/</span>
                <h2 class="font-bold text-lg text-gray-800">👥 Staff Performance</h2>
            </div>
        </template>

        <div class="py-6 max-w-[98%] mx-auto space-y-6">

            <!-- Role + Period tabs -->
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex gap-2 flex-wrap">
                    <button v-for="r in roles" :key="r.key" @click="navigate(r.key)"
                        :class="['px-4 py-1.5 rounded-full text-sm font-bold transition',
                            role === r.key ? 'bg-indigo-600 text-white shadow' : 'bg-white border border-slate-200 text-slate-600 hover:border-indigo-300']">
                        {{ r.label }}
                    </button>
                </div>
                <div class="h-6 w-px bg-slate-200 hidden md:block"></div>
                <div class="flex gap-2">
                    <button v-for="p in periods" :key="p.key" @click="navigate(role, p.key)"
                        :class="['px-3 py-1.5 rounded-full text-xs font-bold transition',
                            period === p.key ? 'bg-slate-800 text-white' : 'bg-white border border-slate-200 text-slate-500']">
                        {{ p.label }}
                    </button>
                </div>
            </div>

            <!-- Search -->
            <div class="relative max-w-sm">
                <MagnifyingGlassIcon class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" />
                <input v-model="search" placeholder="Search staff..." class="pl-9 pr-4 py-2 text-sm rounded-xl border border-slate-200 bg-white focus:border-indigo-400 focus:ring-indigo-200 w-full" />
            </div>

            <!-- Performance Table -->
            <div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-bold text-slate-800">Performance Metrics</h3>
                    <span class="text-xs text-slate-400 font-medium">{{ filteredStaff.length }} staff members</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
                            <tr>
                                <th class="px-6 py-3 text-left">#</th>
                                <th v-for="col in columns" :key="col"
                                    @click="col !== 'name' ? sort(col) : null"
                                    :class="['px-6 py-3 text-right last:text-left', col !== 'name' ? 'cursor-pointer hover:text-indigo-600 select-none' : '']">
                                    {{ headers[col]?.label ?? col }}
                                    <span v-if="sortKey === col" class="ml-1">{{ sortDir === 'desc' ? '↓' : '↑' }}</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(member, i) in filteredStaff" :key="member.id"
                                class="border-t border-slate-50 hover:bg-slate-50 transition">
                                <td class="px-6 py-3 text-slate-400 font-mono">{{ i + 1 }}</td>
                                <td v-for="col in columns" :key="col"
                                    :class="['px-6 py-3', col === 'name' ? 'font-semibold text-slate-800' : 'text-right']">
                                    <template v-if="col === 'name'">
                                        <div class="flex items-center gap-2">
                                            <div class="w-7 h-7 bg-indigo-100 rounded-full flex items-center justify-center flex-shrink-0">
                                                <UserIcon class="w-4 h-4 text-indigo-600"/>
                                            </div>
                                            {{ member.name }}
                                        </div>
                                    </template>
                                    <template v-else>
                                        <span :class="['font-bold', col === 'revenue' ? 'text-emerald-700' : 'text-slate-700']">
                                            {{ fmt(member[col]) }}
                                        </span>
                                    </template>
                                </td>
                            </tr>
                            <tr v-if="!filteredStaff.length">
                                <td :colspan="columns.length + 1" class="px-6 py-12 text-center text-slate-400">
                                    No staff found for this role and period.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
