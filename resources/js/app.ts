import '../css/app.css';

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { createApp, h } from 'vue';
import { ZiggyVue } from 'ziggy-js';
import ContentProtection from './components/ContentProtection.vue';
import LogoGradientDefs from './components/LogoGradientDefs.vue';
import { initializeTheme } from './composables/useAppearance';

import { APP_NAME } from './lib/brand';
import { forgetStaleLocationVisit } from './lib/location-visit';
import { watchRequiredLabels } from './lib/required-labels';

forgetStaleLocationVisit();

createInertiaApp({
    // A title that already names the brand (the public pages' search titles, App\Support\Seo) is used as it is.
    title: (title) => (title.includes(APP_NAME) ? title : `${title} - ${APP_NAME}`),
    resolve: (name) => resolvePageComponent(`./pages/${name}.vue`, import.meta.glob<DefineComponent>('./pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        // ContentProtection sits next to the page, so copy protection and the watermark cover every page.
        createApp({ render: () => [h(LogoGradientDefs), h(App, props), h(ContentProtection)] })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);
        // A red asterisk on the label of every required field (lib/required-labels.ts).
        watchRequiredLabels();
    },
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on page load...
initializeTheme();
