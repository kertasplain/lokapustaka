
import '../css/app.css';

import { createApp, h } from 'vue';
import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import { initTheme } from './composables/useTheme';

initTheme();

const syncFavicon = (url) => {
    if (typeof document === 'undefined') {
        return;
    }

    const href = url && url !== '' ? url : '/favicon.ico';
    ['app-favicon', 'app-apple-icon'].forEach((id) => {
        const el = document.getElementById(id);
        if (el) {
            el.setAttribute('href', href);
        }
    });
};

router.on('navigate', (event) => {
    syncFavicon(event.detail?.page?.props?.siteSettings?.site_favicon_url);
});

router.on('success', (event) => {
    syncFavicon(event.detail?.page?.props?.siteSettings?.site_favicon_url);
});

router.on('invalid', (event) => {
    const response = event.detail?.response;
    const status = response?.status;

    if (status === 419) {
        event.preventDefault();
        window.location.reload();
        return;
    }

    if (status >= 200 && status < 400) {
        const targetUrl = response?.request?.responseURL || response?.config?.url;
        if (targetUrl) {
            event.preventDefault();
            window.location.href = targetUrl;
        }
    }
});

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);
    },
    progress: {
        color: '#4B5563',
    },
});
