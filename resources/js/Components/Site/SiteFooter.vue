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
        <div class="site-container py-16 md:py-20">
            <div class="grid gap-12 lg:grid-cols-12">
                <!-- Contact block -->
                <div class="lg:col-span-5">
                    <p class="font-display text-5xl font-extrabold uppercase leading-[0.95] tracking-tight md:text-6xl">
                        {{ tagline[0] }}<br><span class="text-site-blue">{{ tagline[1] }}</span>
                    </p>
                    <ul class="mt-8 space-y-2 text-[15px] text-site-muted">
                        <li><span class="font-semibold text-site-ink">Address:</span> PO Box 4037, Livingstone</li>
                        <li><span class="font-semibold text-site-ink">Email:</span> <a href="mailto:livcci2019@gmail.com" class="hover:text-site-blue">livcci2019@gmail.com</a></li>
                        <li><span class="font-semibold text-site-ink">Tel:</span> <a href="tel:+260977105068" class="hover:text-site-blue">+260 977 105068</a> · <a href="tel:+260977885959" class="hover:text-site-blue">+260 977 885959</a></li>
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
            <div class="site-container flex flex-col items-center justify-between gap-3 py-6 text-sm text-site-muted md:flex-row">
                <p>&copy; {{ new Date().getFullYear() }} Livingstone Chamber of Commerce &amp; Industry. All rights reserved.</p>
                <p>
                    Designed &amp; Developed by
                    <a href="https://oristudiozm.com/" target="_blank" rel="noopener noreferrer" class="font-semibold text-site-ink hover:text-site-blue">Ori Studio Limited</a>
                </p>
            </div>
        </div>
    </footer>
</template>
