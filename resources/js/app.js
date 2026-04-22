    import './bootstrap';
    import '../css/app.css';
    import '../css/ui-buttons.css';
    import { registerSW } from 'virtual:pwa-register';
    import { useOfflineSync } from './offline-sync';

    import { createApp, h } from 'vue';
    import { createInertiaApp } from '@inertiajs/vue3';
    import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
    import { ZiggyVue } from '../../vendor/tightenco/ziggy';

    // Import i18n packages
    import { i18nVue } from 'laravel-vue-i18n';

    const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

    // Register PWA Service Worker for offline mode
    if ('serviceWorker' in navigator) {
        registerSW({ immediate: true });
    }

    // Initialize Offline Detection early
    useOfflineSync();

    createInertiaApp({
        title: (title) => `${title} - ${appName}`,
        resolve: (name) => resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
        setup({ el, App, props, plugin }) {
            return createApp({ render: () => h(App, props) })
                .use(plugin)
                .use(ZiggyVue)
                // Use i18n plugin
                .use(i18nVue, {
                    resolve: async lang => {
                        const langs = import.meta.glob('../../lang/*.json');
                        return await langs[`../../lang/${lang}.json`]();
                    }
                })
                .mount(el);
        },
        progress: {
            color: '#4B5563',
        },
    });
