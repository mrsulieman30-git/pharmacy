<script setup>
import { ref, onMounted, watch, computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import NotificationBell from '@/Components/NotificationBell.vue';
import {
    HomeIcon,
    UsersIcon,
    CalendarIcon,
    BuildingOfficeIcon,
    ClipboardDocumentListIcon,
    BeakerIcon,
    FilmIcon,
    DocumentTextIcon,
    CogIcon,
    ChartBarIcon,
    DocumentDuplicateIcon,
    CircleStackIcon,
    ArchiveBoxIcon,
    CreditCardIcon,
    ShieldCheckIcon,
    ExclamationTriangleIcon,
    Bars3Icon,
    XMarkIcon,
    ChevronRightIcon,
    BanknotesIcon,
    BuildingStorefrontIcon
} from '@heroicons/vue/24/outline';
import AiAssistantWidget from '@/Components/AiAssistantWidget.vue';

const page = usePage();
const isSidebarCollapsed = ref(true);

// --- SAFE USER DATA ---
const user = computed(() => page.props.auth?.user || {});
const userRole = computed(() => user.value.role || 'Guest');

// --- ROBUST ROLE CHECKER ---
// This replaces the external composable to guarantee it works with your new Middleware
const checkRole = (allowedRoles) => {
    // 1. Admin sees everything
    if (userRole.value === 'Admin') return true;

    // 2. Check specific roles
    if (Array.isArray(allowedRoles)) {
        return allowedRoles.includes(userRole.value);
    }
    return userRole.value === allowedRoles;
};

// Specific helper for External Labs (Partner Portal)
const isExternalLab = computed(() => userRole.value === 'external_lab');

// Specific helper for Patient Portal
const isPatient = computed(() => userRole.value.toLowerCase() === 'patient');

onMounted(() => {
    document.documentElement.dir = document.documentElement.lang === 'ar' ? 'rtl' : 'ltr';
});

const switchLanguage = (lang) => {
    router.get(`/language/${lang}`, {}, {
        onSuccess: () => window.location.reload(),
    });
};

// --- FLASH MESSAGES ---
const showFlash = ref(false);
const flashMessage = ref('');
const flashType = ref('success');

watch(
    () => [page.props.flash?.success, page.props.flash?.error, page.props.flash?.warning],
    ([success, error, warning]) => {
        if (success) {
            flashMessage.value = success;
            flashType.value = 'success';
            showFlash.value = true;
        } else if (error) {
            flashMessage.value = error;
            flashType.value = 'error';
            showFlash.value = true;
        } else if (warning) {
            flashMessage.value = warning;
            flashType.value = 'warning';
            showFlash.value = true;
        } else {
            showFlash.value = false;
        }

        if (showFlash.value) {
            setTimeout(() => showFlash.value = false, 5000);
        }
    },
    { deep: true }
);

const isActive = (routeName) => {
    return route().current(routeName + '*');
};
</script>

<template>
    <div class="flex h-screen bg-slate-50 overflow-hidden font-sans antialiased text-gray-900">

        <aside
            class="flex-shrink-0 z-30 flex flex-col transition-all duration-500 cubic-bezier"
            :class="[
                isSidebarCollapsed ? 'w-[80px]' : 'w-[280px]',
                'bg-white/80 backdrop-blur-xl border-r border-white/50 shadow-[4px_0_24px_rgba(0,0,0,0.02)]'
            ]"
            @mouseenter="isSidebarCollapsed = false"
            @mouseleave="isSidebarCollapsed = true"
        >
            <div class="h-20 flex items-center justify-center relative z-10">
                <Link :href="route('dashboard')" class="flex items-center gap-3 overflow-hidden whitespace-nowrap transition-all duration-300">
                    <div class="h-10 w-10 bg-gradient-to-br from-indigo-600 to-blue-500 rounded-xl shadow-lg flex items-center justify-center text-white font-black text-xl transform transition-transform duration-300" :class="{'rotate-0': !isSidebarCollapsed, 'rotate-12': isSidebarCollapsed}">
                        H
                    </div>
                    <span class="text-2xl font-bold bg-clip-text text-transparent bg-gradient-to-r from-indigo-600 to-blue-600 transition-opacity duration-300"
                          :class="isSidebarCollapsed ? 'opacity-0 w-0' : 'opacity-100 w-auto'">
                        HMS
                    </span>
                </Link>
            </div>

            <nav class="flex-1 overflow-y-auto py-4 space-y-1 scrollbar-hide">

                <template v-if="isExternalLab">
                    <div class="px-4 mb-2 mt-2">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider transition-opacity duration-300" :class="isSidebarCollapsed ? 'opacity-0 text-center' : 'opacity-100 px-2'">
                            Partner Menu
                        </p>
                    </div>
                    <Link :href="route('lab-partner.portal')" class="nav-item group" :class="{ 'active': isActive('lab-partner.portal') }">
                        <HomeIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">My Dashboard</span>
                    </Link>
                    <Link :href="route('lab-partner.createOrder')" class="nav-item group" :class="{ 'active': isActive('lab-partner.createOrder') }">
                        <BeakerIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">New Request</span>
                    </Link>
                </template>

                <template v-else-if="isPatient">
                    <div class="px-4 mb-2 mt-2">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider transition-opacity duration-300" :class="isSidebarCollapsed ? 'opacity-0 text-center' : 'opacity-100 px-2'">
                            Patient Portal
                        </p>
                    </div>
                    <Link :href="route('portal.dashboard')" class="nav-item group" :class="{ 'active': isActive('portal.dashboard') }">
                        <HomeIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">My Dashboard</span>
                    </Link>
                    <Link :href="route('portal.appointments')" class="nav-item group" :class="{ 'active': isActive('portal.appointments') }">
                        <CalendarIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">My Appointments</span>
                    </Link>
                    <Link :href="route('portal.lab-results')" class="nav-item group" :class="{ 'active': isActive('portal.lab-results') }">
                        <BeakerIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">My Lab Results</span>
                    </Link>
                    <Link :href="route('portal.prescriptions')" class="nav-item group" :class="{ 'active': isActive('portal.prescriptions') }">
                        <ClipboardDocumentListIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">My Prescriptions</span>
                    </Link>
                    <Link :href="route('portal.bills')" class="nav-item group" :class="{ 'active': isActive('portal.bills') }">
                        <CreditCardIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">My Bills</span>
                    </Link>
                </template>

                <template v-else>
                    <div class="px-4 mb-2 mt-2">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider transition-opacity duration-300" :class="isSidebarCollapsed ? 'opacity-0 text-center' : 'opacity-100 px-2'">
                            {{ $t('Main') }}
                        </p>
                    </div>

                    <Link :href="route('dashboard')" class="nav-item group" :class="{ 'active': isActive('dashboard') }">
                        <HomeIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Dashboard') }}</span>
                    </Link>

                    <template v-if="checkRole(['clerk', 'reception'])">
                        <Link :href="route('patients.index')" class="nav-item group" :class="{ 'active': isActive('patients') }">
                            <UsersIcon class="icon" />
                            <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Patient Registration') }}</span>
                        </Link>
                    </template>
                    <template v-if="checkRole(['clerk', 'reception', 'Doctor'])">
                        <Link :href="route('appointments.index')" class="nav-item group" :class="{ 'active': isActive('appointments') }">
                            <CalendarIcon class="icon" />
                            <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Appointments') }}</span>
                        </Link>
                    </template>

                    <Link v-if="checkRole(['clerk', 'reception', 'Doctor', 'doctor', 'Admin'])" :href="route('clinics.index')" class="nav-item group" :class="{ 'active': isActive('clinics') }">
                        <BuildingOfficeIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Clinics') }}</span>
                    </Link>

                    <div class="px-4 mb-2 mt-6" v-if="checkRole(['Doctor', 'doctor', 'Nurse', 'Emergency'])">
                        <div class="h-px w-full bg-gray-100 mb-2" v-if="isSidebarCollapsed"></div>
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider transition-opacity duration-300" :class="isSidebarCollapsed ? 'opacity-0' : 'opacity-100 px-2'">
                            {{ $t('Clinical') }}
                        </p>
                    </div>

                    <Link v-if="checkRole(['Doctor', 'doctor', 'Nurse'])" :href="route('ipd.index')" class="nav-item group" :class="{ 'active': isActive('ipd.index') }">
                        <BuildingOfficeIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Inpatient (IPD)') }}</span>
                    </Link>

                    <Link v-if="checkRole(['Nurse'])" :href="route('ipd.nursing.index')" class="nav-item group" :class="{ 'active': isActive('ipd.nursing') }">
                        <ClipboardDocumentListIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Nursing Station') }}</span>
                    </Link>

                    <Link v-if="checkRole(['Doctor', 'doctor', 'Nurse', 'Emergency'])" :href="route('emergency.index')" class="nav-item group" :class="{ 'active': isActive('emergency') }">
                        <ExclamationTriangleIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Emergency') }}</span>
                    </Link>

                    <div class="px-4 mb-2 mt-6" v-if="checkRole(['Lab', 'Pharmacy', 'Radiology'])">
                        <div class="h-px w-full bg-gray-100 mb-2" v-if="isSidebarCollapsed"></div>
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider transition-opacity duration-300" :class="isSidebarCollapsed ? 'opacity-0' : 'opacity-100 px-2'">
                            {{ $t('Departments') }}
                        </p>
                    </div>

                    <div v-if="checkRole(['Lab', 'Technician'])" class="space-y-1">
                        <Link :href="route('lab.index')" class="nav-item group" :class="{ 'active': isActive('lab') && !isActive('blood-bank') && !isActive('lab-inventory') }">
                            <BeakerIcon class="icon" />
                            <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Laboratory') }}</span>
                        </Link>

                        <!-- Lab Sub-menu (Only show if sidebar expanded or handle thoughtfully) -->
                        <div class="pl-10 space-y-1 mt-1 transition-all" v-show="!isSidebarCollapsed">
                            <Link v-if="checkRole(['Lab', 'Technician', 'Doctor', 'Nurse'])" :href="route('blood-bank.index')" class="flex items-center px-2 py-1.5 text-sm font-medium rounded-lg text-gray-500 hover:text-blue-600 hover:bg-blue-50 transition" :class="{ 'text-blue-700 bg-blue-50 font-bold': isActive('blood-bank') }">
                                <span class="w-1.5 h-1.5 rounded-full mr-2" :class="isActive('blood-bank') ? 'bg-blue-600' : 'bg-gray-300'"></span> {{ $t('Blood Bank') }}
                            </Link>
                            <Link v-if="checkRole(['Lab', 'Technician', 'Admin'])" :href="route('lab-inventory.index')" class="flex items-center px-2 py-1.5 text-sm font-medium rounded-lg text-gray-500 hover:text-blue-600 hover:bg-blue-50 transition" :class="{ 'text-blue-700 bg-blue-50 font-bold': isActive('lab-inventory') }">
                                <span class="w-1.5 h-1.5 rounded-full mr-2" :class="isActive('lab-inventory') ? 'bg-blue-600' : 'bg-gray-300'"></span> {{ $t('Lab Inventory') }}
                            </Link>
                        </div>
                    </div>

                    <Link v-if="checkRole(['Pharmacy', 'Pharmacist'])" :href="route('pharmacy.index')" class="nav-item group" :class="{ 'active': isActive('pharmacy') }">
                        <ArchiveBoxIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Pharmacy') }}</span>
                    </Link>

                    <Link v-if="checkRole(['Radiology', 'Technician'])" :href="route('radiology.index')" class="nav-item group" :class="{ 'active': isActive('radiology') }">
                        <FilmIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Radiology') }}</span>
                    </Link>

                    <Link v-if="checkRole(['Clerk', 'Accountant'])" :href="route('billing.index')" class="nav-item group" :class="{ 'active': isActive('billing') }">
                        <CreditCardIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Billing') }}</span>
                    </Link>

                    <div class="px-4 mb-2 mt-6" v-if="checkRole('Admin')">
                        <div class="h-px w-full bg-gray-100 mb-2" v-if="isSidebarCollapsed"></div>
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider transition-opacity duration-300" :class="isSidebarCollapsed ? 'opacity-0' : 'opacity-100 px-2'">
                            {{ $t('Administration') }}
                        </p>
                    </div>

                    <Link v-if="checkRole('Admin')" :href="route('finance.index')" class="nav-item group" :class="{ 'active': isActive('finance') }">
                        <BanknotesIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Finance') }}</span>
                    </Link>

                    <Link v-if="checkRole('Admin')" :href="route('users.index')" class="nav-item group" :class="{ 'active': isActive('users') }">
                        <UsersIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('User Management') }}</span>
                    </Link>

                                    <Link v-if="checkRole(['Doctor'])" :href="route('clinics.index')" class="nav-item group" :class="{ 'active': isActive('clinics') }">
                                        <BuildingStorefrontIcon class="icon" />
                                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Clinics') }}</span>
                                    </Link>

                    <Link v-if="checkRole('Admin')" :href="route('services.index')" class="nav-item group" :class="{ 'active': isActive('services') }">
                        <CircleStackIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Services') }}</span>
                    </Link>

                    <Link v-if="checkRole('Admin')" :href="route('test-catalogue.index')" class="nav-item group" :class="{ 'active': isActive('test-catalogue') }">
                        <BeakerIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Lab Catalogue') }}</span>
                    </Link>

                    <Link v-if="checkRole('Admin')" :href="route('admin.settings.index')" class="nav-item group" :class="{ 'active': isActive('admin.settings.index') }">
                        <CogIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('System Settings') }}</span>
                    </Link>

                    <Link v-if="checkRole('Admin')" :href="route('analytics.index')" class="nav-item group" :class="{ 'active': isActive('analytics') }">
                        <ChartBarIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Analytics') }}</span>
                    </Link>

                    <Link v-if="checkRole('Admin')" :href="route('audit.index')" class="nav-item group" :class="{ 'active': isActive('audit') }">
                        <DocumentDuplicateIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Audit Trail') }}</span>
                    </Link>

                </template>

            </nav>
        </aside>

        <div class="flex-1 flex flex-col overflow-hidden bg-slate-50 relative">

            <div class="absolute top-0 left-0 w-full h-64 bg-gradient-to-b from-indigo-50/50 to-transparent pointer-events-none z-0"></div>

            <header class="h-16 z-20 flex items-center justify-between px-6 sticky top-0 transition-all duration-300 bg-white/70 backdrop-blur-lg border-b border-white/20 shadow-sm">

                <div class="flex items-center gap-4">
                    <h2 v-if="$slots.header" class="font-bold text-lg text-gray-800 leading-tight tracking-tight">
                        <slot name="header" />
                    </h2>
                </div>

                <div class="flex items-center space-x-4 rtl:space-x-reverse">

                    <span class="hidden md:inline-block px-3 py-1 bg-indigo-50 text-indigo-700 text-[10px] font-bold rounded-full border border-indigo-100 uppercase tracking-wider">
                        {{ userRole }}
                    </span>

                    <div class="relative">
                        <select @change="switchLanguage($event.target.value)"
                                class="appearance-none bg-white/50 border border-gray-200 text-gray-700 text-xs font-bold py-1.5 pl-3 pr-8 rounded-full hover:bg-white hover:border-indigo-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-all cursor-pointer">
                            <option value="en" :selected="$page.props?.locale === 'en'">🇺🇸 EN</option>
                            <option value="ar" :selected="$page.props?.locale === 'ar'">🇸🇦 AR</option>
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-500">
                            <svg class="h-3 w-3 fill-current" viewBox="0 0 20 20"><path d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"/></svg>
                        </div>
                    </div>

                    <NotificationBell />

                    <div class="flex items-center gap-3 pl-4 border-l border-gray-200">
                        <div class="text-right hidden md:block">
                            <div class="text-sm font-bold text-gray-800">{{ user.name }}</div>
                            <div class="text-[10px] text-gray-500 uppercase tracking-wide font-bold">{{ user.department || 'General' }}</div>
                        </div>
                        <Link :href="route('logout')" method="post" as="button" class="group relative h-9 w-9 rounded-full bg-gray-100 flex items-center justify-center hover:bg-red-50 transition-colors" title="Logout">
                             <span class="font-bold text-gray-600 group-hover:text-red-600">
                                {{ user.name?.charAt(0) || 'U' }}
                             </span>
                        </Link>
                    </div>
                </div>
            </header>

            <main class="flex-1 overflow-x-hidden overflow-y-auto relative z-10 scroll-smooth">

                <transition
                    enter-active-class="transform ease-out duration-300 transition"
                    enter-from-class="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-2"
                    enter-to-class="translate-y-0 opacity-100 sm:translate-x-0"
                    leave-active-class="transition ease-in duration-100"
                    leave-from-class="opacity-100"
                    leave-to-class="opacity-0"
                >
                    <div v-if="showFlash" class="fixed top-20 right-6 z-50 max-w-sm w-full">
                        <div class="rounded-2xl shadow-2xl p-4 border border-white/50 backdrop-blur-md flex items-start gap-3"
                             :class="{
                                 'bg-emerald-50/90 text-emerald-800': flashType === 'success',
                                 'bg-red-50/90 text-red-800': flashType === 'error',
                                 'bg-yellow-50/90 text-yellow-800': flashType === 'warning'
                             }">
                            <div class="flex-shrink-0">
                                <ShieldCheckIcon v-if="flashType === 'success'" class="h-6 w-6 text-emerald-500" />
                                <ExclamationTriangleIcon v-else-if="flashType === 'warning'" class="h-6 w-6 text-yellow-500" />
                                <XMarkIcon v-else class="h-6 w-6 text-red-500" />
                            </div>
                            <div class="flex-1 pt-0.5">
                                <p class="text-sm font-bold capitalize">{{ flashType }}</p>
                                <p class="text-sm mt-1 opacity-90">{{ flashMessage }}</p>
                            </div>
                            <button @click="showFlash = false" class="text-gray-400 hover:text-gray-600 transition">
                                <XMarkIcon class="h-5 w-5" />
                            </button>
                        </div>
                    </div>
                </transition>

                <Transition name="page" mode="out-in" appear>
                    <div :key="$page.url" class="min-h-full p-6">
                        <slot />
                    </div>
                </Transition>

                <!-- Floating AI Widget -->
                <AiAssistantWidget />
            </main>
        </div>
    </div>
</template>

<style scoped>
.cubic-bezier { transition-timing-function: cubic-bezier(0.25, 0.8, 0.25, 1); }
.nav-item { @apply flex items-center px-4 py-3 my-1 mx-3 rounded-xl text-gray-500 hover:bg-gray-50 hover:text-gray-900 transition-all duration-200 relative overflow-hidden; }
.nav-item.active { @apply bg-indigo-50 text-indigo-600 font-semibold shadow-sm ring-1 ring-indigo-100; }
.nav-item .icon { @apply h-6 w-6 flex-shrink-0 transition-colors duration-200; }
.nav-item.active .icon { @apply text-indigo-600; }
.nav-item .label { @apply ml-3 whitespace-nowrap text-sm transition-all duration-300; }
.page-enter-active, .page-leave-active { transition: opacity 0.2s ease, transform 0.2s ease; }
.page-enter-from { opacity: 0; transform: translateY(10px); }
.page-leave-to { opacity: 0; transform: translateY(-10px); }
.scrollbar-hide::-webkit-scrollbar { display: none; }
.scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }
</style>
