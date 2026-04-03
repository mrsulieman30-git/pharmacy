<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref, onMounted } from 'vue';
import { 
    CalendarIcon, 
    BeakerIcon, 
    ClipboardDocumentListIcon, 
    UserGroupIcon, 
    ShieldCheckIcon,
    Bars3Icon,
    XMarkIcon,
    ChevronRightIcon,
    LockClosedIcon
} from '@heroicons/vue/24/outline';

const page = usePage();
const currentLocale = computed(() => page.props.locale || 'en');
const hospitalName = computed(() => page.props.hospital_name || 'CareFlow HMS');

const isMenuOpen = ref(false);

const switchLanguage = (lang) => {
    router.get(route('language.switch', lang));
};

onMounted(() => {
    // Scroll animation support
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('opacity-100', 'translate-y-0');
                entry.target.classList.remove('opacity-0', 'translate-y-10');
            }
        });
    }, { threshold: 0.1 });

    document.querySelectorAll('.animate-on-scroll').forEach((el) => observer.observe(el));
});
</script>

<template>
    <div class="min-h-screen bg-slate-950 font-sans text-slate-100 selection:bg-indigo-500 selection:text-white overflow-hidden" :dir="currentLocale === 'ar' ? 'rtl' : 'ltr'">
        <Head :title="$t('Welcome to') + ' ' + hospitalName" />

        <!-- Background Decorations -->
        <div class="fixed inset-0 pointer-events-none z-0">
            <div class="absolute -top-[10%] -right-[10%] w-[600px] h-[600px] bg-indigo-600/20 rounded-full blur-[120px] animate-pulse"></div>
            <div class="absolute -bottom-[10%] -left-[10%] w-[600px] h-[600px] bg-blue-600/20 rounded-full blur-[120px] animate-pulse" style="animation-delay: 2s"></div>
            <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full h-full bg-[url('https://www.transparenttextures.com/patterns/cubes.png')] opacity-[0.03]"></div>
        </div>

        <!-- Sticky Header -->
        <header class="sticky top-0 z-50 bg-slate-950/80 backdrop-blur-xl border-b border-slate-800/50 transition-all duration-300">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between items-center h-20">
                    <!-- Logo & Brand -->
                    <Link href="/" class="flex items-center gap-3 group">
                        <div class="h-12 w-12 bg-gradient-to-br from-indigo-600 to-blue-600 rounded-2xl flex items-center justify-center text-white text-2xl font-black shadow-lg shadow-indigo-500/20 transition-transform group-hover:scale-105">
                            H
                        </div>
                        <span class="text-xl font-black tracking-tighter bg-clip-text text-transparent bg-gradient-to-r from-white to-slate-400 group-hover:to-white transition-all">
                            {{ hospitalName }}
                        </span>
                    </Link>

                    <!-- Desktop Navigation -->
                    <nav class="hidden md:flex items-center gap-8">
                        <a href="#services" class="text-sm font-bold text-slate-400 hover:text-white transition-colors uppercase tracking-widest">{{ $t('Services') }}</a>
                        <Link :href="route('portal.dashboard')" class="text-sm font-bold text-slate-400 hover:text-white transition-colors uppercase tracking-widest">{{ $t('Patient Portal') }}</Link>
                        
                        <div class="h-6 w-px bg-slate-800"></div>

                        <!-- Language Selector -->
                        <div class="flex items-center gap-2">
                             <button @click="switchLanguage('en')" :class="currentLocale === 'en' ? 'text-indigo-400 font-black scale-110' : 'text-slate-500 hover:text-slate-300'" class="text-xs transition-all">EN</button>
                             <span class="text-slate-800">/</span>
                             <button @click="switchLanguage('ar')" :class="currentLocale === 'ar' ? 'text-indigo-400 font-black scale-110' : 'text-slate-500 hover:text-slate-300'" class="text-xs transition-all">عربي</button>
                        </div>

                        <Link :href="route('login')" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-black rounded-xl shadow-lg shadow-indigo-500/25 transition-all transform hover:-translate-y-0.5">
                            {{ $t('Staff Login') }}
                        </Link>
                    </nav>

                    <!-- Mobile Menu Button -->
                    <button @click="isMenuOpen = !isMenuOpen" class="md:hidden p-2 text-slate-400 hover:text-white">
                        <component :is="isMenuOpen ? XMarkIcon : Bars3Icon" class="h-7 w-7" />
                    </button>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="relative z-10 pt-10 pb-20">
            <!-- Hero Section -->
            <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col items-center text-center">
                <div class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-500/10 border border-indigo-500/20 rounded-full text-indigo-400 text-xs font-black tracking-[0.2em] uppercase mb-8 animate-on-scroll opacity-0 translate-y-10 transition-all duration-700">
                    <ShieldCheckIcon class="h-4 w-4" />
                    {{ $t('Excellence in Healthcare') }}
                </div>
                
                <h1 class="text-5xl md:text-7xl font-black mb-6 tracking-tighter leading-[1.1] animate-on-scroll opacity-0 translate-y-10 transition-all duration-700 delay-100">
                    {{ $t('Healthcare') }} <br/>
                    <span class="bg-clip-text text-transparent bg-gradient-to-r from-indigo-400 via-blue-400 to-emerald-400 uppercase italic">
                        {{ $t('Redefined') }}
                    </span>
                </h1>
                
                <p class="max-w-2xl text-slate-400 text-lg md:text-xl font-medium leading-relaxed mb-10 animate-on-scroll opacity-0 translate-y-10 transition-all duration-700 delay-200">
                    {{ $t('Experience the next generation of medical management. Access your results, book appointments, and stay connected with your healthcare providers through our advanced patient portal.') }}
                </p>

                <div class="flex flex-col sm:flex-row gap-4 animate-on-scroll opacity-0 translate-y-10 transition-all duration-700 delay-300 w-full sm:w-auto">
                    <Link :href="route('portal.dashboard')" class="px-10 py-4 bg-white text-slate-900 font-black rounded-2xl shadow-xl hover:bg-indigo-50 transition-all transform hover:scale-105 active:scale-95 flex items-center justify-center gap-2">
                        {{ $t('Patient Portal') }}
                        <ChevronRightIcon class="h-5 w-5 rtl:rotate-180" />
                    </Link>
                    <Link :href="route('login')" class="px-10 py-4 bg-slate-900/50 backdrop-blur-md border border-slate-800 text-white font-black rounded-2xl hover:bg-slate-800/80 transition-all flex items-center justify-center gap-2">
                        {{ $t('Member Login') }}
                    </Link>
                </div>

                <!-- Stats / Trust Indicators -->
                <div class="mt-20 grid grid-cols-2 md:grid-cols-4 gap-8 w-full border-t border-slate-800/50 pt-12 animate-on-scroll opacity-0 translate-y-10 transition-all duration-700 delay-400">
                    <div v-for="(stat, i) in [
                        { val: '24/7', label: 'Emergency Care' },
                        { val: '50+', label: 'Specialists' },
                        { val: '10k+', label: 'Happy Patients' },
                        { val: '99%', label: 'Satisfaction' }
                    ]" :key="i" class="flex flex-col items-center">
                        <span class="text-3xl font-black text-white mb-1">{{ stat.val }}</span>
                        <span class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">{{ $t(stat.label) }}</span>
                    </div>
                </div>
            </section>

            <!-- Services Section -->
            <section id="services" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-32">
                <div class="text-center mb-16">
                    <h2 class="text-3xl md:text-4xl font-black mb-4 tracking-tighter">{{ $t('Our Advanced Services') }}</h2>
                    <p class="text-slate-500 font-medium max-w-xl mx-auto">{{ $t('Comprehensive digital infrastructure designed to provide the best care possible.') }}</p>
                </div>

                <div class="grid md:grid-cols-3 gap-8">
                    <div v-for="(service, i) in [
                        { 
                            title: 'Real-time Lab Results', 
                            desc: 'Access your laboratory tests and diagnostics results instantly from our secure patient portal.',
                            icon: BeakerIcon,
                            color: 'bg-emerald-500/10 text-emerald-400'
                        },
                        { 
                            title: 'Smart Appointments', 
                            desc: 'Choose your doctor and book your slot in seconds. Get instant reminders and countdowns.',
                            icon: CalendarIcon,
                            color: 'bg-indigo-500/10 text-indigo-400'
                        },
                        { 
                            title: 'E-Prescriptions', 
                            desc: 'Review your medication history and dosage details directly from your mobile device.',
                            icon: ClipboardDocumentListIcon,
                            color: 'bg-blue-500/10 text-blue-400'
                        }
                    ]" :key="i" class="p-8 bg-slate-900/40 border border-slate-800/50 rounded-3xl hover:border-indigo-500/50 transition-all group animate-on-scroll opacity-0 translate-y-10 transition-all duration-700" :style="{ transitionDelay: (i * 100) + 'ms' }">
                        <div class="h-14 w-14 rounded-2xl flex items-center justify-center mb-6 transition-transform group-hover:scale-110" :class="service.color">
                            <component :is="service.icon" class="h-7 w-7" />
                        </div>
                        <h3 class="text-xl font-black mb-3 text-white">{{ $t(service.title) }}</h3>
                        <p class="text-slate-500 text-sm leading-relaxed">{{ $t(service.desc) }}</p>
                    </div>
                </div>
            </section>
        </main>

        <!-- Footer -->
        <footer class="relative z-10 bg-slate-950 border-t border-slate-900 py-12">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row justify-between items-center gap-8 text-center md:text-left">
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 bg-indigo-600 rounded-xl flex items-center justify-center text-white text-xl font-black">
                        H
                    </div>
                    <span class="text-lg font-black tracking-tighter text-white">
                        {{ hospitalName }}
                    </span>
                </div>
                
                <p class="text-slate-500 text-sm font-medium">
                    &copy; {{ new Date().getFullYear() }} {{ hospitalName }}. {{ $t('All rights reserved.') }}
                </p>

                <div class="flex items-center gap-6">
                    <a href="#" class="text-slate-500 hover:text-white transition-colors text-xs font-bold uppercase tracking-widest">{{ $t('Privacy') }}</a>
                    <a href="#" class="text-slate-500 hover:text-white transition-colors text-xs font-bold uppercase tracking-widest">{{ $t('Terms') }}</a>
                    <a href="#" class="text-slate-500 hover:text-white transition-colors text-xs font-bold uppercase tracking-widest">{{ $t('Support') }}</a>
                </div>
            </div>
        </footer>

        <!-- Mobile Menu Overlay -->
        <transition
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="opacity-0 scale-95"
            enter-to-class="opacity-100 scale-100"
            leave-active-class="transition duration-200 ease-in"
            leave-from-class="opacity-100 scale-100"
            leave-to-class="opacity-0 scale-95"
        >
            <div v-if="isMenuOpen" class="fixed inset-0 z-[60] bg-slate-950 p-6 flex flex-col items-center justify-center gap-8">
                <button @click="isMenuOpen = false" class="absolute top-6 right-6 p-2 text-slate-400">
                    <XMarkIcon class="h-8 w-8" />
                </button>
                <Link href="/" class="text-2xl font-black uppercase text-white">{{ hospitalName }}</Link>
                <nav class="flex flex-col items-center gap-6 text-xl font-bold">
                    <a href="#services" @click="isMenuOpen = false" class="text-slate-400">{{ $t('Services') }}</a>
                    <Link :href="route('portal.dashboard')" @click="isMenuOpen = false" class="text-slate-400">{{ $t('Patient Portal') }}</Link>
                    <Link :href="route('login')" @click="isMenuOpen = false" class="px-8 py-3 bg-indigo-600 rounded-xl text-white">{{ $t('Staff Login') }}</Link>
                </nav>
            </div>
        </transition>
    </div>
</template>

<style scoped>
.italic { font-style: italic; }

.animate-on-scroll {
    transition-property: all;
    transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
}
</style>
