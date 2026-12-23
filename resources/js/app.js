import '../css/app.css';
import './bootstrap';

import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createSSRApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';

const appName = 'LiVCCI';

// A link that lands on a non-Inertia page (e.g. the Filament portal after a redirect) would
// otherwise open inside a modal. Load that page normally instead.
router.on('invalid', (event) => {
    const url = event.detail.response?.request?.responseURL;
    if (url) {
        event.preventDefault();
        window.location.href = url;
    }
});

createInertiaApp({
    // Public pages get full titles from the server (App\Support\Seo); others get the brand added.
    title: (title) => (!title ? 'Livingstone Chamber of Commerce & Industry (LiVCCI)' : title.includes(appName) ? title : `${title} | ${appName}`),
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        // createSSRApp hydrates the server-rendered HTML when SSR is on, and mounts normally when it isn't.
        return createSSRApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);
    },
    progress: {
        color: '#4B5563',
    },
});
