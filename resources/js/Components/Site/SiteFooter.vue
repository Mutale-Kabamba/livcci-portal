<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const user = computed(() => page.props?.auth?.user || null);

// The big footer heading changes with the page: [first line, highlighted line].
const taglines = {
    home: ['Doing business', 'together'],
    about: ['Your business,', 'our mission'],
    leadership: ['Led by', 'business'],
    sectors: ['Every sector,', 'one voice'],
    'strategic-goals': ['Building', "tomorrow's economy"],
    'strategic-goals.detail': ['Plans into', 'action'],
    membership: ['Grow with', 'the Chamber'],
    news: ['Stay in', 'the loop'],
    'news.show': ['Making news', 'together'],
    publications: ['Knowledge', 'that works'],
    'opportunities.index': ['Open doors,', 'new futures'],
    'opportunities.show': ['Your next', 'big step'],
    'opportunities.track': ['Every step,', 'in view'],
    'directory.index': ['Find local,', 'buy local'],
    'directory.show': ['Connect', 'and trade'],
    contact: ['Get in', 'touch'],
};
const tagline = computed(() => {
    const name = Object.keys(taglines).find((key) => route().current(key));
    return taglines[name] ?? ["Let's talk", 'business'];
});

const quickLinks = [
    { label: 'About Us', route: 'about' },
    { label: 'Leadership', route: 'leadership' },
    { label: 'Sectors', route: 'sectors' },
    { label: 'Strategic Plan', route: 'strategic-goals' },
    { label: 'News & Events', route: 'news' },
    { label: 'Member Directory', route: 'directory.index' },
    { label: 'Membership', route: 'membership' },
    { label: 'Publications', route: 'publications' },
    { label: 'Events', route: 'events.index' },
    { label: 'Opportunities', route: 'opportunities.index' },
    { label: 'Contact Us', route: 'contact' },
    { label: 'Join the Chamber', route: 'application.create' },
];
const usefulLinks = [
    { label: 'PACRA', href: 'https://www.pacra.org.zm/' },
    { label: 'ZRA', href: 'https://www.zra.org.zm/' },
    { label: 'CEEC', href: 'https://www.ceec.org.zm/' },
    { label: 'ZACCI', href: 'https://zambiachamber.org/' },
    { label: 'BOZ', href: 'https://www.boz.zm/' },
];
</script>

<template>
    <footer class="border-t border-site-line bg-white text-site-ink">
        <!-- Mobile-optimized footer (< 640px) -->
        <div class="site-container py-7 text-center sm:hidden">
            <!-- Centered brand identity -->
            <div class="flex flex-col items-center">
                <Link :href="route('home')" class="shrink-0" aria-label="Livingstone Chamber of Commerce & Industry home">
                    <img src="/images/logo.png" alt="LivCCI" class="h-12 w-12 object-contain">
                </Link>
                <p class="mt-2 font-display text-base font-extrabold leading-tight tracking-tight text-site-navy">
                    LivCCI
                </p>
                <p class="mt-0.5 text-xs leading-snug text-site-muted">
                    Livingstone Chamber of Commerce &amp; Industry
                </p>
            </div>

            <!-- Primary mobile action pills -->
            <div class="mt-5 grid grid-cols-2 gap-2.5">
                <a v-if="user" :href="user.is_admin ? '/admin' : '/dashboard'"
                   class="inline-flex items-center justify-center rounded-full bg-site-navy px-4 py-2.5 text-xs font-semibold text-white transition-colors hover:bg-site-blue">
                    My Portal →
                </a>
                <Link v-else :href="route('login')"
                      class="inline-flex items-center justify-center rounded-full bg-site-navy px-4 py-2.5 text-xs font-semibold text-white transition-colors hover:bg-site-blue">
                    Portal Sign In →
                </Link>
                <Link :href="route('application.create')"
                      class="inline-flex items-center justify-center rounded-full border border-site-line bg-white px-4 py-2.5 text-xs font-semibold text-site-navy transition-colors hover:bg-site-canvas">
                    Join Chamber
                </Link>
            </div>

            <!-- Compact centered contact card -->
            <div class="mt-4 rounded-2xl border border-site-line/80 bg-site-canvas/60 px-4 py-3 text-xs text-site-muted">
                <div class="flex items-center justify-center gap-2 py-1">
                    <svg class="h-3.5 w-3.5 shrink-0 text-site-blue" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75"/></svg>
                    <a href="mailto:livcci2019@gmail.com" class="font-medium text-site-ink hover:text-site-blue">livcci2019@gmail.com</a>
                </div>
                <div class="flex items-center justify-center gap-2 py-1">
                    <svg class="h-3.5 w-3.5 shrink-0 text-site-blue" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z"/></svg>
                    <span>
                        <a href="tel:+260977105068" class="font-medium text-site-ink hover:text-site-blue">+260 977 105068</a>
                        <span class="mx-1.5 text-site-line">|</span>
                        <a href="tel:+260977885959" class="font-medium text-site-ink hover:text-site-blue">+260 977 885959</a>
                    </span>
                </div>
                <div class="flex items-center justify-center gap-2 py-1">
                    <svg class="h-3.5 w-3.5 shrink-0 text-site-blue" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z"/></svg>
                    <span>PO Box 4037, Livingstone</span>
                </div>
            </div>

            <!-- Collapsible link drawers -->
            <div class="mt-4 divide-y divide-site-line border-y border-site-line">
                <details class="group py-3">
                    <summary class="flex cursor-pointer list-none items-center justify-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-site-ink">
                        <span>Quick links</span>
                        <svg class="h-4 w-4 text-site-muted transition-transform duration-200 group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                    </summary>
                    <ul class="mt-3 grid grid-cols-2 gap-x-4 gap-y-2 text-center text-xs text-site-muted">
                        <li v-for="l in quickLinks" :key="l.route"><Link :href="route(l.route)" class="hover:text-site-blue transition-colors">{{ l.label }}</Link></li>
                    </ul>
                </details>

                <details class="group py-3">
                    <summary class="flex cursor-pointer list-none items-center justify-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-site-ink">
                        <span>Useful links</span>
                        <svg class="h-4 w-4 text-site-muted transition-transform duration-200 group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                    </summary>
                    <ul class="mt-3 flex flex-wrap justify-center gap-2 text-xs">
                        <li v-for="l in usefulLinks" :key="l.href">
                            <a :href="l.href" target="_blank" rel="noopener noreferrer"
                               class="inline-block rounded-full border border-site-line bg-site-canvas/50 px-3 py-1 font-medium text-site-muted transition-colors hover:border-site-blue hover:text-site-blue">
                                {{ l.label }}
                            </a>
                        </li>
                    </ul>
                </details>
            </div>

            <!-- Centered social row -->
            <div class="mt-4 flex items-center justify-center gap-2.5">
                <a href="https://www.facebook.com/livcciportal" target="_blank" rel="noopener noreferrer" aria-label="LivCCI on Facebook"
                   class="flex h-8 w-8 items-center justify-center rounded-full border border-site-line text-site-muted transition-colors hover:bg-site-canvas hover:text-site-navy">
                    <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                </a>
                <a href="https://www.linkedin.com/company/livcciportal" target="_blank" rel="noopener noreferrer" aria-label="LivCCI on LinkedIn"
                   class="flex h-8 w-8 items-center justify-center rounded-full border border-site-line text-site-muted transition-colors hover:bg-site-canvas hover:text-site-navy">
                    <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.475-2.236-1.986-2.236-1.081 0-1.722.722-2.004 1.418-.103.249-.129.597-.129.946v5.441h-3.554s.047-8.733 0-9.652h3.554v1.366c.43-.664 1.199-1.61 2.920-1.61 2.135 0 3.733 1.39 3.733 4.38v5.516zM5.337 8.855c-1.144 0-1.915-.762-1.915-1.715 0-.953.77-1.715 1.958-1.715 1.188 0 1.915.762 1.915 1.715 0 .953-.726 1.715-1.958 1.715zm1.608 11.597H3.73V9.097h3.215v11.355zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.225 0z"/></svg>
                </a>
            </div>
        </div>

        <!-- Desktop & tablet footer (>= 640px) -->
        <div class="site-container hidden py-16 sm:block md:py-20">
            <div class="grid gap-12 lg:grid-cols-12">
                <!-- Contact block -->
                <div class="lg:col-span-5">
                    <p class="font-display text-5xl font-extrabold uppercase leading-[0.95] tracking-tight md:text-6xl">
                        {{ tagline[0] }}<br><span class="text-site-blue">{{ tagline[1] }}</span>
                    </p>
                    <ul class="mt-8 space-y-2 text-[15px] text-site-muted">
                        <li><span class="font-semibold text-site-ink">Address:</span> PO Box 4037, Livingstone</li>
                        <li><span class="font-semibold text-site-ink">Email:</span> <a href="mailto:livcci2019@gmail.com" class="hover:text-site-blue">livcci2019@gmail.com</a></li>
                        <li><span class="font-semibold text-site-ink">Tel:</span> <a href="tel:+260977105068" class="hover:text-site-blue">+260 977 105068</a> | <a href="tel:+260977885959" class="hover:text-site-blue">+260 977 885959</a></li>
                    </ul>
                    <div class="mt-6 flex gap-2">
                        <a href="https://www.facebook.com/livcciportal" target="_blank" rel="noopener noreferrer" aria-label="LivCCI on Facebook"
                           class="flex h-9 w-9 items-center justify-center rounded-full border border-site-line text-site-muted transition-colors hover:bg-site-canvas hover:text-site-ink">
                            <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                        </a>
                        <a href="https://www.linkedin.com/company/livcciportal" target="_blank" rel="noopener noreferrer" aria-label="LivCCI on LinkedIn"
                           class="flex h-9 w-9 items-center justify-center rounded-full border border-site-line text-site-muted transition-colors hover:bg-site-canvas hover:text-site-ink">
                            <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.475-2.236-1.986-2.236-1.081 0-1.722.722-2.004 1.418-.103.249-.129.597-.129.946v5.441h-3.554s.047-8.733 0-9.652h3.554v1.366c.43-.664 1.199-1.61 2.920-1.61 2.135 0 3.733 1.39 3.733 4.38v5.516zM5.337 8.855c-1.144 0-1.915-.762-1.915-1.715 0-.953.77-1.715 1.958-1.715 1.188 0 1.915.762 1.915 1.715 0 .953-.726 1.715-1.958 1.715zm1.608 11.597H3.73V9.097h3.215v11.355zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.225 0z"/></svg>
                        </a>
                    </div>
                </div>

                <!-- Link columns -->
                <div class="grid gap-10 sm:grid-cols-3 lg:col-span-7">
                    <div>
                        <h3 class="text-sm font-semibold uppercase tracking-wide">Quick links</h3>
                        <ul class="mt-4 space-y-2.5 text-[15px] text-site-muted">
                            <li v-for="l in quickLinks" :key="l.route"><Link :href="route(l.route)" class="hover:text-site-blue transition-colors">{{ l.label }}</Link></li>
                        </ul>
                    </div>
                    <div>
                        <h3 class="text-sm font-semibold uppercase tracking-wide">Useful links</h3>
                        <ul class="mt-4 space-y-2.5 text-[15px] text-site-muted">
                            <li v-for="l in usefulLinks" :key="l.href"><a :href="l.href" target="_blank" rel="noopener noreferrer" class="hover:text-site-blue transition-colors">{{ l.label }}</a></li>
                        </ul>
                    </div>
                    <div>
                        <Link :href="route('home')" class="inline-block" aria-label="Livingstone Chamber of Commerce & Industry home">
                            <img src="/images/logo.png" alt="Livingstone Chamber of Commerce & Industry" class="h-20 w-auto object-contain">
                        </Link>
                        <h3 class="mt-5 text-sm font-semibold uppercase tracking-wide">The Chamber</h3>
                        <p class="mt-4 text-[15px] leading-relaxed text-site-muted">The Livingstone Chamber of Commerce and Industry is committed to promoting an enabling multi-sectoral business environment.</p>
                        <a v-if="user" :href="user.is_admin ? '/admin' : '/dashboard'" class="mt-4 inline-block text-sm font-semibold text-site-blue hover:text-site-navy">My Portal →</a>
                        <Link v-else :href="route('login')" class="mt-4 inline-block text-sm font-semibold text-site-blue hover:text-site-navy">Member &amp; Admin Sign In →</Link>
                    </div>
                </div>
            </div>
        </div>

        <div class="border-t border-site-line">
            <div class="site-container flex flex-col items-center justify-between gap-1 py-4 text-center text-xs text-site-muted sm:gap-3 sm:py-6 sm:text-sm md:flex-row md:text-left">
                <p>&copy; {{ new Date().getFullYear() }} <span class="sm:hidden">LivCCI</span><span class="hidden sm:inline">Livingstone Chamber of Commerce &amp; Industry. All rights reserved.</span></p>
                <p>
                    <span class="sm:hidden">Powered by</span><span class="hidden sm:inline">Designed &amp; Developed by</span>
                    <a href="https://www.oristudiozm.com" target="_blank" rel="noopener noreferrer" class="font-semibold text-site-ink hover:text-site-blue"> Ori Studio Limited</a>
                </p>
            </div>
        </div>
    </footer>
</template>
