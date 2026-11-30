
import { createInertiaApp } from '@inertiajs/vue3';
import { initializeTheme } from '@/composables/useAppearance';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { initializeFlashToast } from '@/lib/flashToast';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),

    layout: (name) => {
        switch (true) {
            // Halaman publik MENTORA
            // Tidak menggunakan AppLayout / Sidebar
            case name === 'Welcome':
            case name === 'Mentora/PublicLayoutPreview':
            case name === 'Mentora/Home':
            case name === 'Mentora/Scholarships/Index':
            case name === 'Mentora/Scholarships/CardPreview':
            case name === 'Mentora/Scholarships/Show':
            case name === 'Mentora/Features/Index':
            case name === 'Mentora/Events/Index':
            case name === 'Mentora/Events/Show':
            case name === 'Mentora/Events/CardPreview':
            case name === 'Mentora/Articles/Index':
            case name === 'Mentora/Articles/Show':
            case name === 'Mentora/About':
            case name === 'Mentora/Member/Onboarding' || name === 'Mentora/Member/Dashboard':
            case name === 'Mentora/Identity/RoleDashboard' || name === 'Mentora/SuperAdmin/Users':
                


                return null;

            // Halaman autentikasi
            case name.startsWith('auth/'):
                return AuthLayout;

            // Halaman pengaturan pengguna
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];

            // Dashboard dan halaman internal
            default:
                return AppLayout;
        }
    },

    withApp: (app) => {
        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },

    progress: {
        color: '#4B5563',
    },
});

// Initialize application theme
initializeTheme();

// Initialize flash notifications
initializeFlashToast();
