// Frontend entry point (loaded by resources/views/app.blade.php).
// It boots the Inertia app, picks which layout wraps each page,
// restores the light/dark theme and listens for toast messages from Laravel.

import { createInertiaApp } from '@inertiajs/vue3';
import { initializeTheme } from '@/composables/useAppearance';
import PublicLayout from '@/layouts/PublicLayout.vue';
import StreamZoneLayout from '@/layouts/StreamZoneLayout.vue';
import { initializeFlashToast } from '@/lib/flashToast';

// Used in the browser tab title: "MovieNight - StreamZone".
const appName = import.meta.env.VITE_APP_NAME || 'StreamZone';

void createInertiaApp({
    // Every page gets a title like "Page title - StreamZone" via <Head title="..." />.
    title: (title) => (title ? `${title} - ${appName}` : appName),

    // Laravel sends a page name like "movienight/Index". That name tells us
    // which component file to load (resources/js/pages/movienight/Index.vue)
    // and which layout to wrap around it.
    layout: (name) => {
        // Public boundary: landing page + login/register/password screens.
        if (name.startsWith('public/')) {
            return PublicLayout;
        }

        // Everything else is the authenticated user side (StreamZone hub,
        // account settings, MovieNight pages) and shares one navigation bar.
        // The admin panel is separate: it's Filament at /admin (no Vue pages).
        return StreamZoneLayout;
    },

    // The thin emerald bar that appears at the top of the tab while a new
    // page is loading.
    progress: {
        color: '#059669',
    },
});

// Reads the saved theme (or system preference) and toggles the `dark` class.
initializeTheme();

// Listens for `Inertia::flash('toast', ...)` messages from Laravel and shows
// them as popup toasts (vue-sonner).
initializeFlashToast();
