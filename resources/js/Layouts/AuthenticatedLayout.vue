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
    ChevronLeftIcon,
    ArrowPathIcon,
    BanknotesIcon,
    BuildingStorefrontIcon,
    SunIcon,
    MoonIcon,
    ClipboardDocumentCheckIcon,
    CalendarDaysIcon,
    ScissorsIcon,
    CurrencyDollarIcon,
    InboxStackIcon,
    WrenchScrewdriverIcon,
    ClockIcon,
    ScaleIcon,
    BriefcaseIcon,
    QueueListIcon,
    BuildingOffice2Icon,
    PlusCircleIcon,
    CalculatorIcon
} from '@heroicons/vue/24/outline';
import AiAssistantWidget from '@/Components/AiAssistantWidget.vue';
import PwaInstallBanner from '@/Components/PwaInstallBanner.vue';
import SepsisAlert from '@/Components/SepsisAlert.vue';
import Dropdown from '@/Components/Dropdown.vue';
import ChatWidget from '@/Components/ChatWidget.vue';
import SmartTimer from '@/Components/SmartTimer.vue';
import SmartCalculator from '@/Components/SmartCalculator.vue';
import { ChatBubbleLeftRightIcon } from '@heroicons/vue/24/outline';
import GlobalTemplateManager from '@/Components/GlobalTemplateManager.vue';

const page = usePage();
const isSidebarCollapsed = ref(true);
const isMobileMenuOpen = ref(false);

const showTimer = ref(localStorage.getItem('showTimer') === 'true');
const showCalculator = ref(localStorage.getItem('showCalculator') === 'true');

watch(showTimer, (newVal) => localStorage.setItem('showTimer', newVal));
watch(showCalculator, (newVal) => localStorage.setItem('showCalculator', newVal));

// --- SAFE USER DATA ---
const user = computed(() => page.props.auth?.user || {});
const userRole = computed(() => user.value.role || 'Guest');

// --- ROBUST ROLE CHECKER ---
const checkRole = (allowedRoles) => {
    if (userRole.value.toLowerCase() === 'admin' || userRole.value.toLowerCase() === 'super admin') return true;
    const currentRole = userRole.value.toLowerCase();
    if (Array.isArray(allowedRoles)) {
        return allowedRoles.some(r => currentRole.includes(r.toLowerCase()));
    }
    const targetRole = typeof allowedRoles === 'string' ? allowedRoles.toLowerCase() : String(allowedRoles).toLowerCase();
    return currentRole.includes(targetRole);
};

const isExternalLab = computed(() => userRole.value === 'external_lab');
const isPatient = computed(() => userRole.value.toLowerCase() === 'patient');

const isDark = ref(localStorage.getItem('theme') === 'dark');

const toggleDarkMode = () => {
    isDark.value = !isDark.value;
    if (isDark.value) {
        document.documentElement.classList.add('dark');
        localStorage.setItem('theme', 'dark');
    } else {
        document.documentElement.classList.remove('dark');
        localStorage.setItem('theme', 'light');
    }
};

onMounted(() => {
    document.documentElement.dir = document.documentElement.lang === 'ar' ? 'rtl' : 'ltr';
    if (isDark.value) {
        document.documentElement.classList.add('dark');
    }
});

const switchLanguage = (lang) => {
    router.get(`/language/${lang}`, {}, {
        onSuccess: () => window.location.reload(),
    });
};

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

const goBack = () => window.history.back();
const goForward = () => window.history.forward();
const refreshPage = () => window.location.reload();
</script>

<template>
    <div class="flex h-screen bg-slate-50 overflow-hidden font-sans antialiased text-gray-900">
        <aside
            class="flex-shrink-0 z-30 flex flex-col transition-all duration-500 cubic-bezier max-md:fixed max-md:top-0 max-md:left-0 max-md:h-screen max-md:z-50"
            :class="[
                isSidebarCollapsed ? 'w-[80px]' : 'w-[280px]',
                'bg-white/80 backdrop-blur-xl border-r border-white/50 shadow-[4px_0_24px_rgba(0,0,0,0.02)]',
                isMobileMenuOpen ? 'max-md:translate-x-0' : 'max-md:-translate-x-full',
                'max-md:w-[280px]'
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
                    <div class="transition-all duration-300 ease-in-out overflow-hidden flex flex-col justify-end whitespace-nowrap" :class="isSidebarCollapsed ? 'max-h-0 opacity-0 mb-0 mt-0 px-0' : 'max-h-12 opacity-100 mb-2 mt-4 px-4'">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider px-2">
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
                    <div class="transition-all duration-300 ease-in-out overflow-hidden flex flex-col justify-end whitespace-nowrap" :class="isSidebarCollapsed ? 'max-h-0 opacity-0 mb-0 mt-0 px-0' : 'max-h-12 opacity-100 mb-2 mt-4 px-4'">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider px-2">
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
                    <div class="transition-all duration-300 ease-in-out overflow-hidden flex flex-col justify-end whitespace-nowrap" :class="isSidebarCollapsed ? 'max-h-0 opacity-0 mb-0 mt-0 px-0' : 'max-h-12 opacity-100 mb-2 mt-4 px-4'">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider px-2">
                            {{ $t('Main') }}
                        </p>
                    </div>
                    <Link :href="route('dashboard')" class="nav-item group" :class="{ 'active': isActive('dashboard') }">
                        <HomeIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Dashboard') }}</span>
                    </Link>
                    <div class="transition-all duration-300 ease-in-out overflow-hidden flex flex-col justify-end whitespace-nowrap" :class="isSidebarCollapsed ? 'max-h-0 opacity-0 mb-0 mt-0 px-0' : 'max-h-12 opacity-100 mb-2 mt-6 px-4'" v-if="checkRole(['clerk', 'reception', 'admin'])">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider px-2">
                            {{ $t('Reception & Registration') }}
                        </p>
                    </div>
                    <Link v-if="checkRole(['clerk', 'reception', 'admin'])" :href="route('patients.index')" class="nav-item group" :class="{ 'active': isActive('patients') }">
                        <UsersIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Patients') }}</span>
                    </Link>
                    <Link v-if="checkRole(['clerk', 'reception', 'Doctor', 'admin'])" :href="route('appointments.index')" class="nav-item group" :class="{ 'active': isActive('appointments') }">
                        <CalendarIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Appointments') }}</span>
                    </Link>
                    <Link v-if="checkRole(['reception', 'clerk', 'admin'])" :href="route('appointment-requests.index')" class="nav-item group" :class="{ 'active': isActive('appointment-requests') }">
                        <CalendarDaysIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Appt. Requests') }}</span>
                    </Link>
                    <Link v-if="checkRole(['reception', 'clerk', 'admin'])" :href="route('service-request.index')" class="nav-item group" :class="{ 'active': isActive('service-request') }">
                        <ClipboardDocumentCheckIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Service Requests') }}</span>
                    </Link>
                    <Link v-if="checkRole(['reception', 'clerk', 'admin', 'Doctor', 'Nurse', 'Emergency'])" :href="route('emergency.triage.index')" class="nav-item group" :class="{ 'active': isActive('emergency.triage') }">
                        <ExclamationTriangleIcon class="icon text-amber-500" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Emergency Triage') }}</span>
                    </Link>
                    <div class="transition-all duration-300 ease-in-out overflow-hidden flex flex-col justify-end whitespace-nowrap" :class="isSidebarCollapsed ? 'max-h-0 opacity-0 mb-0 mt-0 px-0' : 'max-h-12 opacity-100 mb-2 mt-6 px-4'" v-if="checkRole(['Doctor', 'doctor', 'Nurse', 'Emergency', 'admin'])">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider px-2">
                            {{ $t('Inpatient & Specialist') }}
                        </p>
                    </div>
                    <Link v-if="checkRole(['Doctor', 'doctor', 'Nurse', 'admin'])" :href="route('ipd.index')" class="nav-item group" :class="{ 'active': isActive('ipd.index') }">
                        <BuildingOfficeIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Inpatient (IPD)') }}</span>
                    </Link>
                    <Link v-if="checkRole(['Nurse', 'admin'])" :href="route('ipd.nursing.index')" class="nav-item group" :class="{ 'active': isActive('ipd.nursing') }">
                        <ClipboardDocumentListIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Nursing Station') }}</span>
                    </Link>
                    <Link v-if="checkRole(['Doctor', 'doctor', 'Nurse', 'Emergency', 'admin'])" :href="route('emergency.index')" class="nav-item group" :class="{ 'active': isActive('emergency.index') || isActive('emergency.show') }">
                        <ExclamationTriangleIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Emergency Whiteboard') }}</span>
                    </Link>
                    <Link v-if="checkRole(['Doctor', 'doctor', 'admin'])" :href="route('ot.index')" class="nav-item group" :class="{ 'active': isActive('ot') }">
                        <ScissorsIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Operating Theater') }}</span>
                    </Link>
                    <Link v-if="checkRole(['Doctor', 'doctor'])" :href="route('clinics.index')" class="nav-item group" :class="{ 'active': isActive('clinics') }">
                        <BuildingStorefrontIcon class="icon text-teal-500" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('My Clinics') }}</span>
                    </Link>
                    <div class="transition-all duration-300 ease-in-out overflow-hidden flex flex-col justify-end whitespace-nowrap" :class="isSidebarCollapsed ? 'max-h-0 opacity-0 mb-0 mt-0 px-0' : 'max-h-12 opacity-100 mb-2 mt-6 px-4'" v-if="checkRole(['Lab', 'Pharmacy', 'Radiology', 'admin'])">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider px-2">
                            {{ $t('Medical Departments') }}
                        </p>
                    </div>
                    <Link v-if="checkRole(['Lab', 'Technician', 'admin'])" :href="route('lab.index')" class="nav-item group" :class="{ 'active': isActive('lab') && !isActive('blood-bank') && !isActive('lab-inventory') && !isActive('lab.reports') }">
                        <BeakerIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Laboratory') }}</span>
                    </Link>
                    <Link v-if="checkRole(['Radiology', 'Technician', 'admin'])" :href="route('radiology.index')" class="nav-item group" :class="{ 'active': isActive('radiology') }">
                        <FilmIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Radiology') }}</span>
                    </Link>
                    <Link v-if="checkRole(['Pharmacy', 'Pharmacist', 'admin'])" :href="route('pharmacy.index')" class="nav-item group" :class="{ 'active': isActive('pharmacy') }">
                        <ArchiveBoxIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Pharmacy') }}</span>
                    </Link>
                    <Link v-if="checkRole(['Lab', 'Technician', 'Doctor', 'Nurse', 'admin'])" :href="route('blood-bank.index')" class="nav-item group" :class="{ 'active': isActive('blood-bank') }">
                        <PlusCircleIcon class="icon text-red-500" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Blood Bank') }}</span>
                    </Link>
                    <div class="transition-all duration-300 ease-in-out overflow-hidden flex flex-col justify-end whitespace-nowrap" :class="isSidebarCollapsed ? 'max-h-0 opacity-0 mb-0 mt-0 px-0' : 'max-h-12 opacity-100 mb-2 mt-6 px-4'" v-if="checkRole(['Pharmacy', 'Pharmacist', 'Lab', 'Technician', 'admin'])">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider px-2">
                            {{ $t('Logistics & Inventory') }}
                        </p>
                    </div>
                    <Link v-if="checkRole(['Pharmacy', 'Pharmacist', 'admin'])" :href="route('inventory.index')" class="nav-item group" :class="{ 'active': isActive('inventory') }">
                        <InboxStackIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Pharmacy Inventory') }}</span>
                    </Link>
                    <Link v-if="checkRole(['Lab', 'Technician', 'admin'])" :href="route('lab-inventory.index')" class="nav-item group" :class="{ 'active': isActive('lab-inventory') }">
                        <InboxStackIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Lab Inventory') }}</span>
                    </Link>
                    <Link v-if="checkRole(['Pharmacy', 'Pharmacist', 'admin'])" :href="route('formulary.index')" class="nav-item group" :class="{ 'active': isActive('formulary') }">
                        <ClipboardDocumentListIcon class="icon text-gray-400" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Formulary') }}</span>
                    </Link>
                    <div class="transition-all duration-300 ease-in-out overflow-hidden flex flex-col justify-end whitespace-nowrap" :class="isSidebarCollapsed ? 'max-h-0 opacity-0 mb-0 mt-0 px-0' : 'max-h-12 opacity-100 mb-2 mt-6 px-4'" v-if="checkRole(['Clerk', 'Accountant', 'reception', 'Receptionist', 'admin'])">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider px-2">
                            {{ $t('Financial Management') }}
                        </p>
                    </div>
                    <Link v-if="checkRole(['Clerk', 'Accountant', 'reception', 'Receptionist', 'admin'])" :href="route('billing.index')" class="nav-item group" :class="{ 'active': isActive('billing') }">
                        <CreditCardIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Invoicing & Billing') }}</span>
                    </Link>
                    <Link v-if="checkRole('admin')" :href="route('finance.index')" class="nav-item group" :class="{ 'active': isActive('finance') }">
                        <BanknotesIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Finance & Revenue') }}</span>
                    </Link>
                    <Link v-if="checkRole('admin')" :href="route('insurance-providers.index')" class="nav-item group" :class="{ 'active': isActive('insurance') }">
                        <BriefcaseIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Insurance Providers') }}</span>
                    </Link>
                    <Link v-if="checkRole('admin')" :href="route('payroll.index')" class="nav-item group" :class="{ 'active': isActive('payroll') }">
                        <ScaleIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Payroll & Commissions') }}</span>
                    </Link>
                    <div class="transition-all duration-300 ease-in-out overflow-hidden flex flex-col justify-end whitespace-nowrap" :class="isSidebarCollapsed ? 'max-h-0 opacity-0 mb-0 mt-0 px-0' : 'max-h-12 opacity-100 mb-2 mt-6 px-4'" v-if="checkRole('admin')">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider px-2">
                            {{ $t('Master Configuration') }}
                        </p>
                    </div>
                    <Link v-if="checkRole('admin')" :href="route('users.index')" class="nav-item group" :class="{ 'active': isActive('users') }">
                        <UsersIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Staff Management') }}</span>
                    </Link>
                    <Link v-if="checkRole('admin')" :href="route('services.index')" class="nav-item group" :class="{ 'active': isActive('services') }">
                        <CircleStackIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Services & Pricing') }}</span>
                    </Link>
                    <Link v-if="checkRole('admin')" :href="route('test-catalogue.index')" class="nav-item group" :class="{ 'active': isActive('test-catalogue') }">
                        <BeakerIcon class="icon text-indigo-500" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Lab Catalogue') }}</span>
                    </Link>
                    <Link v-if="checkRole('admin')" :href="route('order-sets.index')" class="nav-item group" :class="{ 'active': isActive('order-sets') }">
                        <QueueListIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('CPOE Order Sets') }}</span>
                    </Link>
                    <Link v-if="checkRole('admin')" :href="route('admin.beds.index')" class="nav-item group" :class="{ 'active': isActive('admin.beds') }">
                        <BuildingOffice2Icon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Ward & Bed Setup') }}</span>
                    </Link>
                    <Link v-if="checkRole('admin')" :href="route('system-templates.index')" class="nav-item group" :class="{ 'active': isActive('system-templates') }">
                        <DocumentTextIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Templates Center') }}</span>
                    </Link>
                    <Link v-if="checkRole('admin')" :href="route('admin.settings.index')" class="nav-item group" :class="{ 'active': isActive('admin.settings.index') }">
                        <WrenchScrewdriverIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Core Settings') }}</span>
                    </Link>
                    <div class="transition-all duration-300 ease-in-out overflow-hidden flex flex-col justify-end whitespace-nowrap" :class="isSidebarCollapsed ? 'max-h-0 opacity-0 mb-0 mt-0 px-0' : 'max-h-12 opacity-100 mb-2 mt-6 px-4'" v-if="checkRole('admin')">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider px-2">
                            {{ $t('System Reports') }}
                        </p>
                    </div>
                    <Link v-if="checkRole('admin')" :href="route('analytics.index')" class="nav-item group" :class="{ 'active': isActive('analytics') }">
                        <ChartBarIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Analytics Dashboard') }}</span>
                    </Link>
                    <Link v-if="checkRole('admin')" :href="route('audit.index')" class="nav-item group" :class="{ 'active': isActive('audit') }">
                        <ClockIcon class="icon" />
                        <span class="label" :class="isSidebarCollapsed ? 'opacity-0 translate-x-4' : 'opacity-100 translate-x-0'">{{ $t('Audit Trail') }}</span>
                    </Link>
                </template>
            </nav>
        </aside>

        <div class="flex-1 flex flex-col overflow-hidden bg-slate-50 relative">
            <div class="absolute top-0 left-0 w-full h-64 bg-gradient-to-b from-indigo-50/50 to-transparent pointer-events-none z-0"></div>
            <header class="h-16 z-20 flex items-center justify-between px-6 sticky top-0 transition-all duration-300 bg-white/70 backdrop-blur-lg border-b border-white/20 shadow-sm">
                <div class="flex items-center gap-4">
                    <!-- Global PWA Navigation Controls -->
                    <div class="max-md:hidden flex items-center gap-1 bg-white/50 border border-gray-200 backdrop-blur-sm rounded-lg p-1 mr-2 shadow-sm">
                        <button @click="goBack" class="p-1 rounded-md text-gray-500 hover:text-gray-900 hover:bg-gray-100 transition-colors" title="Go Back">
                            <ChevronLeftIcon class="h-5 w-5" />
                        </button>
                        <button @click="goForward" class="p-1 rounded-md text-gray-500 hover:text-gray-900 hover:bg-gray-100 transition-colors" title="Go Forward">
                            <ChevronRightIcon class="h-5 w-5" />
                        </button>
                        <div class="w-px h-4 bg-gray-200 mx-1"></div>
                        <button @click="refreshPage" class="p-1 rounded-md text-gray-500 hover:text-gray-900 hover:bg-gray-100 transition-colors" title="Refresh Page">
                            <ArrowPathIcon class="h-5 w-5" />
                        </button>
                    </div>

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
                    
                    <!-- Productivity Tools Dropdown -->
                    <Dropdown v-if="checkRole(['Lab', 'Technician', 'Pharmacy', 'Pharmacist', 'Clerk', 'Accountant', 'reception', 'Receptionist', 'admin'])" align="right" width="48">
                        <template #trigger>
                            <button class="flex items-center gap-1 p-2 rounded-lg bg-slate-50 hover:bg-slate-100 text-slate-600 font-bold text-xs transition duration-150 ease-in-out border border-slate-200">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 text-indigo-500">
                                  <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25 2.25l-3.276-3.277a4.5 4.5 0 00-6.336 4.486c.047.58.024 1.193-.14 1.743m-5.074 5.074A2.548 2.548 0 111.42 18.78l6.837-5.63c.489-.403 1.054-.672 1.666-.8" />
                                </svg>
                                Tools
                            </button>
                        </template>

                        <template #content>
                            <button v-if="checkRole(['Lab', 'Technician', 'admin'])" @click="showTimer = true" class="w-full text-left flex items-center px-4 py-2 text-sm leading-5 font-bold text-gray-700 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 transition duration-150 ease-in-out">
                                <ClockIcon class="w-4 h-4 mr-2 text-indigo-500" />
                                Lab Timer
                            </button>
                            <button v-if="checkRole(['Pharmacy', 'Pharmacist', 'Lab', 'Technician', 'Clerk', 'Accountant', 'reception', 'Receptionist', 'admin'])" @click="showCalculator = true" class="w-full text-left flex items-center px-4 py-2 text-sm leading-5 font-bold text-gray-700 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 transition duration-150 ease-in-out">
                                <CalculatorIcon class="w-4 h-4 mr-2 text-emerald-500" />
                                Calculator
                            </button>
                        </template>
                    </Dropdown>
                    
                    <NotificationBell />
                    <ChatWidget />
                    <button @click="toggleDarkMode" class="p-1.5 rounded-full bg-gray-50 hover:bg-gray-100 text-gray-500 hover:text-gray-700 border border-gray-100 transition-all duration-200" title="Toggle Dark Mode">
                        <SunIcon v-if="isDark" class="h-5 w-5 text-amber-500" />
                        <MoonIcon v-else class="h-5 w-5 text-indigo-500" />
                    </button>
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

                <AiAssistantWidget />
                <PwaInstallBanner />
                <SepsisAlert />
                <GlobalTemplateManager />
                <SmartTimer :isOpen="showTimer" @close="showTimer = false" />
                <SmartCalculator :isOpen="showCalculator" @close="showCalculator = false" />
            </main>

            <nav class="md:hidden fixed bottom-0 left-0 right-0 bg-white/90 backdrop-blur-lg border-t border-slate-200/50 z-40 px-6 py-2 pb-safe flex items-center justify-between shadow-[0_-4px_24px_rgba(0,0,0,0.04)]">
                <Link :href="route('dashboard')" class="flex flex-col items-center gap-1 text-slate-400 font-bold" :class="isActive('dashboard') ? 'text-indigo-600' : ''">
                    <HomeIcon class="h-5 w-5" />
                    <span class="text-[10px] mt-0.5">{{ $t('Home') }}</span>
                </Link>
                <template v-if="checkRole(['clerk', 'reception'])">
                    <Link :href="route('patients.index')" class="flex flex-col items-center gap-1 text-slate-400 font-bold" :class="isActive('patients') ? 'text-indigo-600' : ''">
                        <UsersIcon class="h-5 w-5" />
                        <span class="text-[10px] mt-0.5">{{ $t('Patients') }}</span>
                    </Link>
                </template>
                <template v-if="checkRole(['Doctor', 'doctor', 'Nurse'])">
                    <Link :href="route('ipd.index')" class="flex flex-col items-center gap-1 text-slate-400 font-bold" :class="isActive('ipd') ? 'text-indigo-600' : ''">
                        <BuildingOfficeIcon class="h-5 w-5" />
                        <span class="text-[10px] mt-0.5">{{ $t('IPD') }}</span>
                    </Link>
                </template>
                <NotificationBell />
                <button @click="isMobileMenuOpen = !isMobileMenuOpen" class="flex flex-col items-center gap-1 text-slate-400 font-bold">
                    <Bars3Icon class="h-5 w-5" />
                    <span class="text-[10px] mt-0.5">{{ $t('More') }}</span>
                </button>
            </nav>
            
            <!-- Mobile Sidebar Overlay -->
            <transition name="fade">
                <div v-if="isMobileMenuOpen" @click="isMobileMenuOpen = false" class="md:hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-40 transition-opacity"></div>
            </transition>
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
