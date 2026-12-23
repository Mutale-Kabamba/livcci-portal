// Server-side rendering entry: `php artisan inertia:start-ssr` (Laravel Cloud: enable Inertia SSR).
// Renders public pages to HTML on the server so search engines and link previews see the content.
import { createInertiaApp } from '@inertiajs/vue3';
import createServer from '@inertiajs/vue3/server';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { renderToString } from 'vue/server-renderer';
import { createSSRApp, h } from 'vue';
import { route as ziggyRoute, ZiggyVue } from '../../vendor/tightenco/ziggy';

const appName = 'LiVCCI';

createServer((page) =>
    createInertiaApp({
        page,
        render: renderToString,
        title: (title) => (!title ? 'Livingstone Chamber of Commerce & Industry (LiVCCI)' : title.includes(appName) ? title : `${title} | ${appName}`),
        resolve: (name) =>
            resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
        setup({ App, props, plugin }) {
            const ziggy = { ...page.props.ziggy, location: new URL(page.props.ziggy.location) };
            // Components also call route() from <script setup>, which in the browser comes from @routes.
            globalThis.route = (name, params, absolute, config = ziggy) => ziggyRoute(name, params, absolute, config);

            return createSSRApp({ render: () => h(App, props) })
                .use(plugin)
                .use(ZiggyVue, ziggy);
        },
    }),
);
