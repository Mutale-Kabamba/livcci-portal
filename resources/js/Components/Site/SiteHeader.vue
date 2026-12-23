<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import SeoHead from '@/Components/Site/SeoHead.vue';

const props = defineProps({
    /** Key of the current page: home, about, leadership, sectors, strategic-goals, membership, news, publications, opportunities, directory. */
    active: { type: String, default: '' },
});

const page = usePage();
const user = computed(() => page.props?.auth?.user || null);
const isAdmin = computed(() => {
    const p = page.props?.auth?.permissions || {};
    return Boolean(user.value?.is_admin || p.is_super_admin || p.can_manage_finance || p.can_manage_content || p.can_manage_members || p.can_view_reports || p.can_manage_accounts);
});
const portalHref = computed(() => (isAdmin.value ? '/admin' : '/dashboard'));

// Main bar. Items with `children` open a small dropdown; the parent label still links to its own page.
const nav = [
    { key: 'home', label: 'Home', route: 'home' },
    {
        key: 'about', label: 'About', route: 'about',
        children: [
            { key: 'about', label: 'About us', route: 'about' },
            { key: 'leadership', label: 'Leadership', route: 'leadership' },
            { key: 'sectors', label: 'Sectors', route: 'sectors' },
            { key: 'strategic-goals', label: 'Strategic Plan', route: 'strategic-goals' },
        ],
    },
    { key: 'membership', label: 'Membership', route: 'membership' },
    {
        key: 'news', label: 'News & Events', route: 'news',
        children: [
            { key: 'news', label: 'News', route: 'news', hint: 'Updates and the calendar' },
            { key: 'events', label: 'Events & tickets', route: 'events.index', hint: 'Register for chamber events' },
        ],
    },
    {
        key: 'publications', label: 'Publications', route: 'publications',
        children: [
            { key: 'publications', label: 'Documents', route: 'publications', hint: 'Reports, policies and forms' },
            { key: 'opportunities', label: 'Opportunities', route: 'opportunities.index', hint: 'Jobs, internships, scholarships' },
        ],
    },
    { key: 'contact', label: 'Contact', route: 'contact' },
];
// Which top-level item a page belongs to (for the underline).
const sectionOf = { leadership: 'about', sectors: 'about', 'strategic-goals': 'about', opportunities: 'publications', events: 'news' };
const current = computed(() => sectionOf[props.active] ?? props.active);

const scrolled = ref(false);
const mobileOpen = ref(false);
const onScroll = () => { scrolled.value = window.scrollY > 10; };
onMounted(() => { onScroll(); window.addEventListener('scroll', onScroll, { passive: true }); });
onUnmounted(() => window.removeEventListener('scroll', onScroll));

const linkClass = (key) => [
    'inline-flex h-16 items-center gap-1 border-b-2 px-3 text-[15px] font-medium whitespace-nowrap transition-colors duration-150',
    current.value === key ? 'border-site-blue text-site-blue' : 'border-transparent text-site-ink hover:text-site-blue',
];
</script>

<template>
    <SeoHead />
    <header class="sticky top-0 z-50">
        <!-- Top strip: socials, contacts | Member Directory -->
        <div class="bg-site-deep text-white">
            <div class="site-container flex h-10 items-center justify-between gap-4">
                <div class="flex min-w-0 items-center gap-3">
                    <a href="https://www.facebook.com/livcciportal" target="_blank" rel="noopener noreferrer" class="text-white/70 transition-colors hover:text-site-gold" aria-label="LivCCI on Facebook">
                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                    </a>
                    <a href="https://www.linkedin.com/company/livcciportal" target="_blank" rel="noopener noreferrer" class="text-white/70 transition-colors hover:text-site-gold" aria-label="LivCCI on LinkedIn">
                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.475-2.236-1.986-2.236-1.081 0-1.722.722-2.004 1.418-.103.249-.129.597-.129.946v5.441h-3.554s.047-8.733 0-9.652h3.554v1.366c.43-.664 1.199-1.61 2.920-1.61 2.135 0 3.733 1.39 3.733 4.38v5.516zM5.337 8.855c-1.144 0-1.915-.762-1.915-1.715 0-.953.77-1.715 1.958-1.715 1.188 0 1.915.762 1.915 1.715 0 .953-.726 1.715-1.958 1.715zm1.608 11.597H3.73V9.097h3.215v11.355zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.225 0z"/></svg>
                    </a>
                    <span class="mx-1 hidden h-4 w-px bg-white/20 sm:block"></span>
                    <a href="tel:+260977105068" class="hidden text-xs text-white/70 transition-colors hover:text-white sm:inline">+260 977 105068</a>
                    <a href="mailto:livcci2019@gmail.com" class="hidden text-xs text-white/70 transition-colors hover:text-white md:inline">livcci2019@gmail.com</a>
                </div>
                <Link :href="route('directory.index')"
                      :class="['inline-flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide transition-colors', active === 'directory' ? 'text-site-gold' : 'text-white/85 hover:text-site-gold']">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l7-4 7 4v14M9 9h1m-1 4h1m4-4h1m-1 4h1M10 21v-4h4v4"/></svg>
                    Member Directory
                </Link>
            </div>
        </div>

        <!-- Main bar -->
        <div :class="['border-b border-site-line bg-white transition-shadow duration-300', scrolled ? 'shadow-md' : '']">
            <div class="site-container flex h-16 items-center justify-between gap-6">
                <Link :href="route('home')" class="flex-shrink-0" aria-label="LivCCI home">
                    <img src="/images/logo.png" alt="Livingstone Chamber of Commerce & Industry" class="h-12 w-auto object-contain">
                </Link>

                <nav class="hidden lg:flex items-center" aria-label="Main">
                    <template v-for="item in nav" :key="item.key">
                        <Link v-if="!item.children" :href="route(item.route)" :class="linkClass(item.key)"
                              :aria-current="current === item.key ? 'page' : undefined">{{ item.label }}</Link>

                        <div v-else class="group relative">
                            <Link :href="route(item.route)" :class="linkClass(item.key)" aria-haspopup="true">
                                {{ item.label }}
                                <svg class="h-3.5 w-3.5 transition-transform duration-150 group-hover:rotate-180 group-focus-within:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
                            </Link>
                            <div class="invisible absolute left-0 top-full z-50 w-60 -translate-y-1 rounded-lg border border-site-line bg-white p-1.5 opacity-0 shadow-lg transition-all duration-150 group-hover:visible group-hover:translate-y-0 group-hover:opacity-100 group-focus-within:visible group-focus-within:translate-y-0 group-focus-within:opacity-100">
                                <Link v-for="child in item.children" :key="child.key" :href="route(child.route)"
                                      :class="['block rounded-base px-3 py-2 transition-colors', active === child.key ? 'bg-site-canvas text-site-blue' : 'text-site-ink hover:bg-site-canvas hover:text-site-blue']">
                                    <span class="block text-sm font-semibold">{{ child.label }}</span>
                                    <span v-if="child.hint" class="block text-xs text-site-muted">{{ child.hint }}</span>
                                </Link>
                            </div>
                        </div>
                    </template>
                </nav>

                <div class="flex items-center gap-4">
                    <a v-if="user" :href="portalHref" class="hidden sm:inline text-[15px] font-medium text-site-ink transition-colors hover:text-site-blue">My portal</a>
                    <Link v-else :href="route('login')" class="hidden sm:inline text-[15px] font-medium text-site-ink transition-colors hover:text-site-blue">Sign in</Link>
                    <Link :href="route('application.create')" class="site-btn-primary hidden sm:inline-flex !h-10">Join the Chamber</Link>
                    <button type="button" class="lg:hidden inline-flex h-10 w-10 items-center justify-center rounded-base border border-site-line text-site-ink"
                            :aria-expanded="mobileOpen" aria-label="Open menu" @click="mobileOpen = !mobileOpen">
                        <svg v-if="!mobileOpen" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                        <svg v-else class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="2" d="M6 6l12 12M18 6L6 18"/></svg>
                    </button>
                </div>
            </div>

            <!-- Mobile menu -->
            <div v-if="mobileOpen" class="lg:hidden max-h-[75vh] overflow-y-auto border-t border-site-line bg-white">
                <nav class="site-container flex flex-col py-3" aria-label="Main">
                    <template v-for="item in nav" :key="item.key">
                        <Link :href="route(item.route)"
                              :class="['rounded-base px-3 py-2.5 text-[15px] font-medium', current === item.key && !item.children ? 'bg-site-canvas text-site-blue' : 'text-site-ink']">
                            {{ item.label }}
                        </Link>
                        <Link v-for="child in item.children || []" :key="`${item.key}-${child.key}`" :href="route(child.route)"
                              :class="['ml-3 rounded-base border-l border-site-line px-4 py-2 text-sm', active === child.key ? 'text-site-blue font-semibold' : 'text-site-muted']">
                            {{ child.label }}
                        </Link>
                    </template>
                    <Link :href="route('directory.index')" class="rounded-base px-3 py-2.5 text-[15px] font-medium text-site-ink">Member Directory</Link>
                    <a v-if="user" :href="portalHref" class="rounded-base px-3 py-2.5 text-[15px] font-medium text-site-ink">My portal</a>
                    <Link v-else :href="route('login')" class="rounded-base px-3 py-2.5 text-[15px] font-medium text-site-ink">Sign in</Link>
                    <Link :href="route('application.create')" class="site-btn-primary mt-3">Join the Chamber</Link>
                </nav>
            </div>
        </div>
    </header>
</template>
