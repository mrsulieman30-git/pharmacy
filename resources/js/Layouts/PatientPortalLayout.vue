<script setup>
import { ref, computed, watch } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import {
    HomeIcon,
    CalendarDaysIcon,
    BanknotesIcon,
    ChatBubbleLeftRightIcon,
    PlusCircleIcon,
    UserIcon,
    ArrowRightOnRectangleIcon,
    Bars3Icon,
    XMarkIcon,
    CheckCircleIcon,
    ExclamationTriangleIcon,
    BellIcon,
    BeakerIcon,
    ClipboardDocumentListIcon
} from '@heroicons/vue/24/outline';
import AiAssistantWidget from '@/Components/AiAssistantWidget.vue';
import GlobalTemplateManager from '@/Components/GlobalTemplateManager.vue';

// State
const isMobileMenuOpen = ref(false);
const page = usePage();
const user = computed(() => page.props.auth.user);
const locale = computed(() => page.props.locale);
const isRtl = computed(() => locale.value === 'ar');

// Flash Messages State
const showFlash = ref(false);
const flashMessage = ref('');
const flashType = ref('success');

// Watch for Flash Messages
watch(
    () => [page.props.flash?.success, page.props.flash?.error],
    ([success, error]) => {
        if (success) {
            flashMessage.value = success;
            flashType.value = 'success';
            showFlash.value = true;
        } else if (error) {
            flashMessage.value = error;
            flashType.value = 'error';
            showFlash.value = true;
        } else {
            showFlash.value = false;
        }

        if (showFlash.value) {
            setTimeout(() => {
                showFlash.value = false;
            }, 5000);
        }
    },
    { deep: true }
);

// Navigation Items
const navItems = [
    { name: 'Dashboard', route: 'portal.dashboard', icon: HomeIcon },
    { name: 'My Appointments', route: 'portal.appointments', icon: CalendarDaysIcon },
    { name: 'My Lab Results', route: 'portal.lab-results', icon: BeakerIcon },
    { name: 'My Prescriptions', route: 'portal.prescriptions', icon: ClipboardDocumentListIcon },
    { name: 'My Bills', route: 'portal.bills', icon: BanknotesIcon },
    { name: 'Messages', route: 'portal.messages.index', icon: ChatBubbleLeftRightIcon },
];

const isActive = (routeName) => route().current(routeName);

const logout = () => {
    router.post(route('logout'));
};
</script>

<template>
    <div class="flex h-screen bg-[#F5F7FA] font-sans text-slate-800 overflow-hidden" :dir="isRtl ? 'rtl' : 'ltr'">

        <!-- BACKGROUND ACCENTS -->
        <div class="fixed top-0 left-0 w-full h-full overflow-hidden -z-10 pointer-events-none">
            <div class="absolute top-[-10%] left-[-10%] w-[40rem] h-[40rem] bg-blue-200/30 rounded-full blur-3xl opacity-50 animate-blob"></div>
            <div class="absolute bottom-[-10%] right-[-10%] w-[40rem] h-[40rem] bg-purple-200/30 rounded-full blur-3xl opacity-50 animate-blob animation-delay-2000"></div>
        </div>

        <!-- SIDEBAR (Desktop) -->
        <aside class="flex w-72 flex-col z-30 m-4 mb-4 rounded-3xl bg-white/80 backdrop-blur-xl border border-white/50 shadow-[8px_0_24px_rgba(149,157,165,0.1)] transition-all duration-500 max-md:!hidden">

            <!-- Logo -->
            <div class="h-24 flex items-center justify-center border-b border-slate-100/50 relative">
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-xl shadow-lg flex items-center justify-center text-white font-black text-lg transform rotate-3 hover:rotate-0 transition-transform duration-500">
                        P
                    </div>
                    <div>
                        <h1 class="text-xl font-black bg-clip-text text-transparent bg-gradient-to-r from-blue-600 to-indigo-600">
                            Patient<span class="font-light text-slate-500">Portal</span>
                        </h1>
                    </div>
                </div>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 overflow-y-auto py-6 px-4 space-y-2">
                <Link v-for="item in navItems" :key="item.name" :href="route(item.route)"
                    class="group relative flex items-center px-4 py-3.5 rounded-2xl transition-all duration-300 ease-out"
                    :class="isActive(item.route)
                        ? 'bg-blue-50 text-blue-700 shadow-sm ring-1 ring-blue-100'
                        : 'text-slate-500 hover:bg-white hover:text-slate-700 hover:shadow-sm'">

                    <!-- Active Indicator -->
                    <div v-if="isActive(item.route)" class="absolute left-0 top-1/2 -translate-y-1/2 w-1 h-8 bg-blue-500 rounded-r-full"></div>

                    <component :is="item.icon"
                        class="mr-3 h-6 w-6 transition-transform duration-300 group-hover:scale-110"
                        :class="isActive(item.route) ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600'"
                    />
                    <span class="font-bold text-sm tracking-wide">{{ $t(item.name) }}</span>
                </Link>

                <!-- CTA Button -->
                <div class="pt-6 mt-2">
                    <!-- FIX: Corrected route name -->
                    <Link :href="route('portal.appointments.create')"
                        class="flex items-center justify-center w-full py-3.5 bg-gradient-to-r from-blue-600 to-indigo-600 text-white rounded-2xl shadow-lg shadow-blue-200 hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300 group">
                        <PlusCircleIcon class="h-5 w-5 mr-2 group-hover:rotate-90 transition-transform duration-300"/>
                        <span class="font-bold text-sm">{{ $t('Book Appointment') }}</span>
                    </Link>
                </div>
            </nav>

            <!-- User Profile (Bottom) -->
            <div class="p-4 border-t border-slate-100/50">
                <div class="flex items-center gap-3 p-3 rounded-2xl bg-gradient-to-br from-slate-50 to-white border border-slate-100 shadow-sm">
                    <div class="h-10 w-10 rounded-full bg-slate-200 flex items-center justify-center text-slate-500 font-bold text-lg border-2 border-white shadow-sm">
                        {{ user?.name?.charAt(0) || 'P' }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-bold text-slate-800 truncate">{{ user?.name || 'Patient' }}</p>
                        <p class="text-xs text-slate-400 truncate">Patient</p>
                    </div>
                    <button @click="logout" class="p-2 text-slate-400 hover:text-red-500 transition-colors rounded-full hover:bg-red-50" title="Logout">
                        <ArrowRightOnRectangleIcon class="h-5 w-5"/>
                    </button>
                </div>
            </div>
        </aside>

        <!-- MOBILE HEADER -->
        <div class="md:hidden fixed top-0 left-0 w-full z-40 bg-white/80 backdrop-blur-md border-b border-slate-100 px-4 h-16 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <div class="h-8 w-8 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-lg flex items-center justify-center text-white font-bold">P</div>
                <span class="font-bold text-lg text-slate-800">Portal</span>
            </div>
            <button @click="isMobileMenuOpen = !isMobileMenuOpen" class="p-2 text-slate-600">
                <Bars3Icon v-if="!isMobileMenuOpen" class="h-6 w-6"/>
                <XMarkIcon v-else class="h-6 w-6"/>
            </button>
        </div>

        <!-- MOBILE MENU OVERLAY -->
        <transition
            enter-active-class="transition ease-out duration-200"
            enter-from-class="opacity-0 -translate-y-2"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition ease-in duration-150"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 -translate-y-2"
        >
            <div v-if="isMobileMenuOpen" class="md:hidden fixed top-16 left-0 w-full h-[calc(100vh-4rem)] bg-white z-30 p-4 overflow-y-auto">
                <nav class="space-y-2">
                    <Link v-for="item in navItems" :key="item.name" :href="route(item.route)"
                        @click="isMobileMenuOpen = false"
                        class="flex items-center px-4 py-3 rounded-xl"
                        :class="isActive(item.route) ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 font-medium hover:bg-slate-50'">
                        <component :is="item.icon" class="mr-3 h-6 w-6"/>
                        {{ $t(item.name) }}
                    </Link>
                    <!-- FIX: Corrected route name -->
                    <Link :href="route('portal.appointments.create')" @click="isMobileMenuOpen = false"
                        class="flex items-center justify-center w-full py-3 mt-4 bg-blue-600 text-white rounded-xl font-bold shadow-md">
                        {{ $t('Book Appointment') }}
                    </Link>
                    <button @click="logout" class="flex items-center w-full px-4 py-3 mt-4 text-red-600 font-bold rounded-xl hover:bg-red-50">
                        <ArrowRightOnRectangleIcon class="mr-3 h-6 w-6"/> Logout
                    </button>
                </nav>
            </div>
        </transition>

        <!-- MAIN CONTENT AREA -->
        <main class="flex-1 relative flex flex-col h-full overflow-hidden md:py-4 md:pr-4">

            <!-- Top Bar (Desktop) -->
            <header class="hidden md:flex items-center justify-between px-8 h-20 mb-2">
                <div>
                    <!-- Dynamic Greeting or Breadcrumbs could go here -->
                    <h2 class="text-2xl font-black text-slate-800 tracking-tight" v-if="$slots.header">
                        <slot name="header" />
                    </h2>
                </div>
                <div class="flex items-center gap-6">
                    <div class="flex items-center bg-white rounded-2xl shadow-sm border border-slate-100 p-1">
                        <Link :href="route('language.switch', 'en')" 
                            class="px-3 py-1.5 rounded-xl text-xs font-black transition-all"
                            :class="locale === 'en' ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-400 hover:text-slate-600'">
                            EN
                        </Link>
                        <Link :href="route('language.switch', 'ar')" 
                            class="px-3 py-1.5 rounded-xl text-xs font-black transition-all"
                            :class="locale === 'ar' ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-400 hover:text-slate-600'">
                            AR
                        </Link>
                    </div>

                    <button class="p-2.5 bg-white rounded-full shadow-sm text-slate-400 hover:text-indigo-600 hover:shadow-md transition-all relative">
                        <BellIcon class="h-6 w-6"/>
                        <span class="absolute top-2 right-2.5 h-2 w-2 bg-red-500 rounded-full border border-white"></span>
                    </button>
                </div>
            </header>

            <!-- Scrollable Content -->
            <div class="flex-1 overflow-y-auto rounded-3xl bg-white/40 backdrop-blur-sm border border-white/60 shadow-[inset_0_0_20px_rgba(255,255,255,0.5)] p-6 md:p-8 scroll-smooth relative">

                <!-- Mobile Header Spacer -->
                <div class="h-16 md:hidden"></div>

                <div v-if="$slots.header && isMobileMenuOpen === false" class="md:hidden mb-6">
                    <h2 class="text-xl font-bold text-slate-800">
                        <slot name="header" />
                    </h2>
                </div>

                <!-- Flash Messages (Toast) -->
                <transition
                    enter-active-class="transform ease-out duration-300 transition"
                    enter-from-class="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-2"
                    enter-to-class="translate-y-0 opacity-100 sm:translate-x-0"
                    leave-active-class="transition ease-in duration-100"
                    leave-from-class="opacity-100"
                    leave-to-class="opacity-0"
                >
                    <div v-if="showFlash" class="absolute top-6 right-6 z-50 max-w-sm w-full pointer-events-auto">
                        <div class="rounded-2xl shadow-xl p-4 border border-white/60 backdrop-blur-xl flex items-start gap-3"
                             :class="flashType === 'success' ? 'bg-green-50/90 text-green-800' : 'bg-red-50/90 text-red-800'">
                            <div class="flex-shrink-0">
                                <CheckCircleIcon v-if="flashType === 'success'" class="h-6 w-6 text-green-500" />
                                <ExclamationTriangleIcon v-else class="h-6 w-6 text-red-500" />
                            </div>
                            <div class="flex-1 pt-0.5">
                                <p class="text-sm font-bold">{{ flashType === 'success' ? 'Success' : 'Attention' }}</p>
                                <p class="text-sm mt-1 opacity-90">{{ flashMessage }}</p>
                            </div>
                            <button @click="showFlash = false" class="text-gray-400 hover:text-gray-600 transition">
                                <XMarkIcon class="h-5 w-5" />
                            </button>
                        </div>
                    </div>
                </transition>

                <!-- Page Content Slot with Transition -->
                <Transition
                    name="page"
                    mode="out-in"
                    appear
                >
                    <div :key="$page.url">
                        <slot />
                    </div>
                </Transition>

                <!-- Floating AI Widget -->
                <AiAssistantWidget />
                <GlobalTemplateManager />

            </div>
        </main>
    </div>
</template>

<style scoped>
/* Animation Utilities */
@keyframes blob {
    0% { transform: translate(0px, 0px) scale(1); }
    33% { transform: translate(30px, -50px) scale(1.1); }
    66% { transform: translate(-20px, 20px) scale(0.9); }
    100% { transform: translate(0px, 0px) scale(1); }
}
.animate-blob {
    animation: blob 7s infinite;
}
.animation-delay-2000 {
    animation-delay: 2s;
}

/* Page Transition */
.page-enter-active,
.page-leave-active {
    transition: opacity 0.3s ease, transform 0.3s ease;
}

.page-enter-from {
    opacity: 0;
    transform: translateY(10px);
}

.page-leave-to {
    opacity: 0;
    transform: translateY(-10px);
}

/* Scrollbar Hiding */
.scrollbar-hide::-webkit-scrollbar {
    display: none;
}
.scrollbar-hide {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
</style>
