<script>
// Search and sharing tags for public pages, from the server's "seo" prop (App\Support\Seo).
// The same tags are rendered on the server in resources/views/app.blade.php; this keeps them
// current when visitors move between pages without a full reload.
// Written as a render function: Inertia's <Head> skips tags produced by v-for fragments.
import { Head, usePage } from '@inertiajs/vue3';
import { computed, h } from 'vue';

const json = (data) => JSON.stringify(data).replace(/</g, '\\u003c');

export default {
    name: 'SeoHead',
    setup() {
        const page = usePage();
        const seo = computed(() => page.props.seo || {});

        return () => {
            const s = seo.value;
            // Private pages (orders, tickets, tracking) keep their own titles; the server already
            // marks them noindex in the HTML and the X-Robots-Tag header.
            if (!s.full_title || (s.robots || '').includes('noindex')) return null;

            const meta = (attr, key, content) =>
                content ? h('meta', { [attr]: key, content, 'head-key': key }) : null;

            const tags = [
                meta('name', 'description', s.description),
                meta('name', 'robots', s.robots),
                s.canonical ? h('link', { rel: 'canonical', href: s.canonical, 'head-key': 'canonical' }) : null,
                meta('property', 'og:site_name', s.site_name),
                meta('property', 'og:type', s.type),
                meta('property', 'og:title', s.full_title),
                meta('property', 'og:description', s.description),
                meta('property', 'og:url', s.canonical),
                meta('property', 'og:image', s.image),
                meta('property', 'og:locale', 'en_ZM'),
                meta('name', 'twitter:card', 'summary_large_image'),
                meta('name', 'twitter:title', s.full_title),
                meta('name', 'twitter:description', s.description),
                meta('name', 'twitter:image', s.image),
                ...(s.json_ld || []).map((data, i) =>
                    h('script', { type: 'application/ld+json', 'head-key': `ld-${i}` }, json(data)),
                ),
            ].filter(Boolean);

            return h(Head, { title: s.full_title }, () => tags);
        };
    },
};
</script>
