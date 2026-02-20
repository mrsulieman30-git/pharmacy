<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import {
    MagnifyingGlassIcon,
    PlusIcon,
    FunnelIcon,
    TrashIcon,
    PencilSquareIcon,
    UserIcon
} from '@heroicons/vue/24/solid';
import debounce from 'lodash/debounce';

const props = defineProps({
    users: Object,
    filters: Object
});

const search = ref(props.filters.q || '');
const roleFilter = ref(props.filters.role || '');

watch([search, roleFilter], debounce(() => {
    router.get(route('users.index'), {
        q: search.value,
        role: roleFilter.value
    }, {
        preserveState: true,
        replace: true
    });
}, 300));

const getRoleStyle = (role) => {
    const styles = {
        admin: 'bg-slate-800 text-white shadow-slate-500/30',
        doctor: 'bg-indigo-100 text-indigo-700 border border-indigo-200',
        nurse: 'bg-emerald-100 text-emerald-700 border border-emerald-200',
        pharmacy: 'bg-orange-100 text-orange-700 border border-orange-200',
        lab: 'bg-purple-100 text-purple-700 border border-purple-200',
        radiology: 'bg-cyan-100 text-cyan-700 border border-cyan-200',
        clerk: 'bg-gray-100 text-gray-700 border border-gray-200',
        ot_manager: 'bg-rose-100 text-rose-700 border border-rose-200'
    };
    return styles[role] || 'bg-gray-50 text-gray-600 border border-gray-200';
};

const deleteUser = (user) => {
    if(confirm(`Are you sure you want to delete ${user.name}? This action cannot be undone.`)) {
        router.delete(route('users.destroy', user.id));
    }
};

// Navigation Handler
const openProfile = (userId) => {
    router.visit(route('users.show', userId));
};
</script>

<template>
    <Head title="Staff Directory" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-[#F8FAFC] p-6 lg:p-10 font-sans">

            <div class="flex flex-col md:flex-row justify-between items-center mb-8 gap-4">
                <div>
                    <h1 class="text-3xl font-black text-slate-800 tracking-tight">Staff Directory</h1>
                    <p class="text-slate-500 mt-1 text-lg">Manage system access and personnel roles.</p>
                </div>

                <Link :href="route('users.create')"
                      class="px-6 py-3 bg-blue-600 hover:bg-blue-500 text-white rounded-xl font-bold shadow-lg shadow-blue-500/30 flex items-center transition-all transform hover:-translate-y-1">
                    <PlusIcon class="w-5 h-5 mr-2"/> Add Employee
                </Link>
            </div>

            <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200 mb-8 flex flex-col md:flex-row gap-4 items-center">

                <div class="relative flex-1 w-full">
                    <MagnifyingGlassIcon class="w-5 h-5 text-slate-400 absolute left-3 top-3"/>
                    <input v-model="search" type="text" placeholder="Search by name, email or speciality..."
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl border-slate-200 focus:border-blue-500 focus:ring-blue-500 transition shadow-sm bg-slate-50 focus:bg-white text-sm font-medium">
                </div>

                <div class="flex items-center gap-2 w-full md:w-auto">
                    <FunnelIcon class="w-5 h-5 text-slate-400"/>
                    <select v-model="roleFilter" class="w-full md:w-56 py-2.5 rounded-xl border-slate-200 focus:border-blue-500 focus:ring-blue-500 bg-slate-50 text-slate-600 font-bold text-sm">
                        <option value="">All Roles</option>
                        <option value="doctor">Doctors</option>
                        <option value="nurse">Nurses</option>
                        <option value="admin">Administrators</option>
                        <option value="lab">Lab Technicians</option>
                        <option value="pharmacy">Pharmacists</option>
                        <option value="radiology">Radiology</option>
                        <option value="clerk">Front Desk</option>
                        <option value="ot_manager">OT Managers</option>
                    </select>
                </div>
            </div>

            <div v-if="users.data.length === 0" class="text-center py-20 bg-white rounded-3xl border border-dashed border-slate-300">
                <UserIcon class="w-16 h-16 mx-auto text-slate-300 mb-4"/>
                <h3 class="text-lg font-bold text-slate-700">No users found</h3>
                <p class="text-slate-500">Try adjusting your search filters.</p>
            </div>

            <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">

                <div v-for="user in users.data" :key="user.id"
                     @click="openProfile(user.id)"
                     class="group bg-white rounded-3xl p-6 shadow-[0_10px_30px_-10px_rgba(0,0,0,0.05)] border border-slate-100 hover:shadow-[0_20px_40px_-10px_rgba(0,0,0,0.1)] hover:border-blue-200 transition-all duration-300 relative overflow-hidden flex flex-col justify-between cursor-pointer">

                    <div class="absolute top-4 right-4 opacity-0 group-hover:opacity-100 transition-opacity flex gap-2 z-20" @click.stop>
                        <Link :href="route('users.edit', user.id)" class="p-2 bg-blue-50 text-blue-600 rounded-lg hover:bg-blue-100 shadow-sm border border-blue-100 transition">
                            <PencilSquareIcon class="w-4 h-4"/>
                        </Link>
                        <button @click="deleteUser(user)" class="p-2 bg-red-50 text-red-600 rounded-lg hover:bg-red-100 shadow-sm border border-red-100 transition">
                            <TrashIcon class="w-4 h-4"/>
                        </button>
                    </div>

                    <div class="flex flex-col items-center text-center mt-2">
                        <div class="relative">
                            <img :src="user.photo_url" class="w-24 h-24 rounded-full object-cover shadow-lg mb-4 border-4 border-white ring-1 ring-slate-100 group-hover:scale-105 transition-transform duration-300" />
                            <div class="absolute bottom-4 right-0 w-5 h-5 bg-green-500 border-2 border-white rounded-full"></div>
                        </div>

                        <h3 class="text-lg font-bold text-slate-800 leading-tight mb-1 group-hover:text-blue-600 transition-colors">{{ user.name }}</h3>
                        <p class="text-xs font-medium text-slate-400 break-all">{{ user.email }}</p>

                        <div class="flex flex-wrap justify-center gap-2 mt-4">
                            <span :class="getRoleStyle(user.role)" class="px-3 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider shadow-sm">
                                {{ user.role }}
                            </span>
                            <span v-if="user.speciality" class="px-3 py-1 bg-slate-100 text-slate-600 border border-slate-200 rounded-lg text-[10px] font-bold">
                                {{ user.speciality }}
                            </span>
                        </div>
                    </div>

                    <div class="border-t border-slate-100 pt-4 mt-6">
                        <div class="flex justify-between items-center text-xs font-semibold text-slate-400 uppercase tracking-wide">
                            <span>Joined</span>
                            <span>{{ new Date(user.created_at).toLocaleDateString() }}</span>
                        </div>
                    </div>
                </div>

            </div>

            <div class="mt-8 flex justify-center">
                <Pagination :links="users.links" />
            </div>

        </div>
    </AuthenticatedLayout>
</template>
