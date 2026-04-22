import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import { VitePWA } from 'vite-plugin-pwa';

export default defineConfig({
    plugins: [
        laravel({
            input: 'resources/js/app.js',
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
        VitePWA({
            registerType: 'autoUpdate',
            injectRegister: 'auto',
            manifest: {
                name: 'Hospital Management System',
                short_name: 'HMS',
                description: 'Advanced Hospital Management System',
                theme_color: '#4f46e5',
                background_color: '#ffffff',
                display: 'standalone',
                start_url: '/',
                icons: [
                    {
                        src: '/icons/icon-192x192.png',
                        sizes: '192x192',
                        type: 'image/png'
                    },
                    {
                        src: '/icons/icon-512x512.png',
                        sizes: '512x512',
                        type: 'image/png'
                    }
                ]
            },
            workbox: {
                maximumFileSizeToCacheInBytes: 5000000, // 5MB
                // Ensure everything needed is cached
                globPatterns: ['**/*.{js,css,html,ico,png,svg}'],
                // Skip cross-origin assets for general caching
                runtimeCaching: [
                    {
                        urlPattern: /^https:\/\/fonts\.googleapis\.com\/.*/i,
                        handler: 'CacheFirst',
                        options: {
                            cacheName: 'google-fonts',
                            expiration: { maxEntries: 10, maxAgeSeconds: 60 * 60 * 24 * 365 }
                        }
                    },
                    {
                        urlPattern: /.*\/api\/.*/i,
                        handler: 'NetworkOnly',
                        options: {
                            backgroundSync: {
                                name: 'api-sync-queue',
                                options: {
                                    maxRetentionTime: 24 * 60 // Retry for max of 24 Hours (specified in minutes)
                                }
                            }
                        }
                    },
                    {
                        urlPattern: ({ request }) => request.mode === 'navigate' || request.headers.get('x-inertia'),
                        handler: 'NetworkFirst',
                        options: {
                            cacheName: 'inertia-pages',
                            expiration: { maxEntries: 50, maxAgeSeconds: 60 * 60 * 24 * 7 }, // Cache for 1 week
                            cacheableResponse: {
                                statuses: [0, 200]
                            }
                        }
                    }
                ]
            }
        })
    ],
});
