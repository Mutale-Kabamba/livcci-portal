<script setup>
import SiteHeader from '@/Components/Site/SiteHeader.vue';
import SiteFooter from '@/Components/Site/SiteFooter.vue';
import SectionNav from '@/Components/Site/SectionNav.vue';
import JoinBand from '@/Components/Site/JoinBand.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import PortalOrPublicLayout from '@/Layouts/PortalOrPublicLayout.vue';

const props = defineProps({
    content: {
        type: Object,
        default: () => ({})
    },
    pillars: {
        type: Array,
        default: () => []
    },
    documents: {
        type: Array,
        default: () => []
    }
});

const keyInitiatives = computed(() => props.content.key_initiatives?.items || []);
const headquarters = computed(() => props.content.headquarters || {
    address: 'Room 1, Old Civic Centre, Mosi-oa-Tunya Road, Livingstone',
    postal: 'PO Box 4037, Livingstone',
    email: 'livcci@yahoo.com',
    phone: '+260 977 105068 / +260 977 885959',
});

const aboutHero = computed(() => props.content.hero || {
    badge: 'Our Story',
    title: 'About the Chamber',
    description: 'Building a thriving business ecosystem for Livingstone and the Southern Region of Zambia.'
});

const aboutMission = computed(() => props.content.mission || {
    title: 'Our Mission',
    text: 'To facilitate business through lobbying, advocacy and networking for social and economic development in Livingstone.'
});

const aboutVision = computed(() => props.content.vision || {
    title: 'Our Vision',
    text: 'To attain a thriving business community and contribute to the Grow Zambia Agenda.'
});

const aboutWhoWeAre = computed(() => props.content.who_we_are || {
    title: 'Who We Are',
    paragraph_one: 'The Livingstone Chamber of Commerce and Industry (LiVCCI) is a vibrant, member-led organization representing businesses and entrepreneurs across diverse sectors in Livingstone and the Southern Region of Zambia. Established as a beacon of economic collaboration, we unite businesses to harness opportunities, overcome challenges, and drive sustainable growth.',
    paragraph_two: "With Livingstone's strategic position at the epicenter of tourism, cross-border trade, and agricultural commerce, the Chamber serves as a critical bridge between government, business, civil society, and international partners-amplifying the voice of business and building an enabling environment for enterprise success."
});

const coreValues = [
    { title: 'Integrity', text: 'We uphold the highest ethical standards in all our actions and decisions.', icon: 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z' },
    { title: 'Inclusivity', text: 'We represent and support businesses of all sizes and sectors, ensuring every member has a voice.', icon: 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z' },
    { title: 'Innovation', text: 'We embrace new ideas and technologies to better serve our members and the community.', icon: 'M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z' },
    { title: 'Excellence', text: 'We strive for quality in every service, program, and advocacy effort we undertake.', icon: 'M13 10V3L4 14h7v7l9-11h-7z' },
    { title: 'Collaboration', text: 'We believe in the power of partnerships to achieve collective success.', icon: 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4' },
];

const joinBenefits = [
    { title: 'Advocacy & Political Voice', text: 'Your business interests represented at the highest levels of government and civil society' },
    { title: 'Networking Opportunities', text: 'Connect with peers, suppliers, customers, and investors through exclusive events' },
    { title: 'Business Support Services', text: 'Access training, mentorship, and consultancy to improve competitiveness' },
    { title: 'Market Information', text: 'Stay informed with business intelligence, market reports, and regulatory updates' },
    { title: 'Trade & Investment Missions', text: 'Participate in regional and international trade missions to expand your market reach' },
    { title: 'Visibility & Credibility', text: 'Build your brand reputation through chamber membership and participation' },
];
</script>

<template>
    <Head title="About Us - LiVCCI" />

    <PortalOrPublicLayout title="About LiVCCI" v-slot="{ isPortal }">
    <div v-if="isPortal" class="py-6 sm:py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <!-- Filament Page Header -->
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-gray-950">{{ aboutHero.title }}</h1>
                <p class="mt-1 text-sm text-gray-500 max-w-3xl">{{ aboutHero.description }}</p>
            </div>

            <!-- Who We Are -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 space-y-3">
                <h2 class="text-base font-bold text-[#1D2A68]">{{ aboutWhoWeAre.title }}</h2>
                <p class="text-sm text-gray-600 leading-relaxed">{{ aboutWhoWeAre.paragraph_one }}</p>
                <p class="text-sm text-gray-600 leading-relaxed">{{ aboutWhoWeAre.paragraph_two }}</p>
            </div>

            <!-- Mission & Vision -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white rounded-xl border border-gray-200 border-t-4 border-t-[#1D2A68] shadow-sm p-6">
                    <h3 class="text-base font-bold text-[#1D2A68]">{{ aboutMission.title }}</h3>
                    <p class="mt-2 text-sm text-gray-600 leading-relaxed">{{ aboutMission.text }}</p>
                </div>
                <div class="bg-white rounded-xl border border-gray-200 border-t-4 border-t-[#1876C3] shadow-sm p-6">
                    <h3 class="text-base font-bold text-[#1D2A68]">{{ aboutVision.title }}</h3>
                    <p class="mt-2 text-sm text-gray-600 leading-relaxed">{{ aboutVision.text }}</p>
                </div>
            </div>

            <!-- What We Do -->
            <div v-if="keyInitiatives.length" class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                <h2 class="text-base font-bold text-[#1D2A68] mb-4">{{ content.key_initiatives?.title || 'What We Do' }}</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div v-for="item in keyInitiatives" :key="item.title" class="p-4 rounded-lg bg-gray-50 border border-gray-100">
                        <h3 class="text-sm font-bold text-[#1D2A68]">{{ item.title }}</h3>
                        <p class="mt-1 text-sm text-gray-600 leading-relaxed">{{ item.text }}</p>
                    </div>
                </div>
            </div>

            <!-- Strategic Pillars -->
            <div v-if="pillars.length" class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                <h2 class="text-base font-bold text-[#1D2A68] mb-4">Strategic Plan 2027 – 2030</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <Link v-for="pillar in pillars" :key="pillar.slug" :href="route('strategic-goals.detail', { slug: pillar.slug, portal: 1 })" class="p-4 rounded-lg border border-gray-100 hover:border-[#1876C3] transition">
                        <p class="text-[11px] uppercase tracking-wide font-bold text-[#1876C3]">{{ pillar.is_cross_cutting ? 'Cross-cutting' : `Pillar ${pillar.number}` }}</p>
                        <p class="text-sm font-bold text-[#1D2A68]">{{ pillar.title }}</p>
                        <p class="text-xs text-gray-500 mt-1">{{ pillar.objective }}</p>
                    </Link>
                </div>
            </div>

            <!-- Governance documents -->
            <div v-if="documents.length" class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                <h2 class="text-sm font-bold text-gray-500 uppercase tracking-wide mb-3">Governance Documents</h2>
                <ul class="space-y-2 text-sm">
                    <li v-for="doc in documents" :key="doc.url">
                        <a :href="doc.url" target="_blank" class="font-semibold text-[#1876C3] hover:text-[#1D2A68]">{{ doc.title }} (PDF)</a>
                        <span class="text-gray-500">: {{ doc.description }}</span>
                    </li>
                </ul>
            </div>

            <!-- Chamber Secretariat Contact -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                <h2 class="text-sm font-bold text-gray-500 uppercase tracking-wide mb-3">Chamber Secretariat</h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm text-gray-700">
                    <div><span class="font-semibold text-[#1D2A68]">Office:</span> {{ headquarters.address }} ({{ headquarters.postal }})</div>
                    <div><span class="font-semibold text-[#1D2A68]">Email:</span> {{ headquarters.email }}</div>
                    <div><span class="font-semibold text-[#1D2A68]">Phone:</span> {{ headquarters.phone }}</div>
                </div>
            </div>
        </div>
    </div>

    <div v-else class="site-public min-h-screen bg-site-canvas font-sans text-site-ink antialiased">
        <SiteHeader active="about" />

        <div class="border-b border-site-line bg-white py-4">
            <div class="site-container"><SectionNav active="about" /></div>
        </div>

        <!-- HERO -->
        <section class="relative isolate flex min-h-[460px] items-end overflow-hidden bg-site-deep text-white md:min-h-[540px]">
            <img src="https://images.unsplash.com/photo-1552994406-5a2893f3b152?ixlib=rb-1.2.1&auto=format&fit=crop&w=1920&q=80" alt=""
                 class="about-zoom absolute inset-0 -z-20 h-full w-full object-cover">
            <div class="absolute inset-0 -z-10 bg-gradient-to-t from-site-deep via-site-deep/70 to-site-deep/20"></div>
            <div class="site-container w-full pb-14 pt-24 md:pb-20">
                <p class="eyebrow text-site-gold">{{ aboutHero.badge }}</p>
                <h1 class="mt-3 max-w-4xl font-display text-4xl font-bold leading-[1.1] tracking-tight sm:text-6xl">{{ aboutHero.title }}</h1>
                <p class="mt-5 max-w-2xl text-lg text-white/80">{{ aboutHero.description }}</p>
            </div>
        </section>

        <!-- MISSION -->
        <section class="bg-white py-16 md:py-24">
            <div class="site-container">
                <div class="flex flex-col gap-8 md:flex-row md:items-end md:justify-between">
                    <div class="max-w-4xl">
                        <p class="eyebrow text-site-blue">{{ aboutMission.title }}</p>
                        <h2 class="mt-3 font-display text-2xl font-bold leading-snug tracking-tight md:text-4xl">{{ aboutMission.text }}</h2>
                    </div>
                    <Link :href="route('application.create')" class="site-btn-primary shrink-0 self-start md:self-end">Join the chamber</Link>
                </div>

                <div class="mt-14 grid gap-10 md:grid-cols-[1fr_auto_1fr] md:gap-12">
                    <div>
                        <h2 class="inline-block rounded-base bg-site-navy px-4 py-2.5 font-display text-lg font-semibold uppercase tracking-wide text-white">{{ aboutWhoWeAre.title }}</h2>
                        <p class="mt-5 leading-relaxed text-site-muted">{{ aboutWhoWeAre.paragraph_one }}</p>
                        <p class="mt-4 leading-relaxed text-site-muted">{{ aboutWhoWeAre.paragraph_two }}</p>
                    </div>
                    <div class="hidden w-px bg-site-line md:block"></div>
                    <div>
                        <h2 class="inline-block rounded-base bg-site-gold px-4 py-2.5 font-display text-lg font-semibold uppercase tracking-wide text-site-ink">{{ aboutVision.title }}</h2>
                        <p class="mt-5 text-lg leading-relaxed text-site-ink">{{ aboutVision.text }}</p>
                        <img src="https://images.unsplash.com/photo-1552664730-d307ca884978?ixlib=rb-1.2.1&auto=format&fit=crop&w=900&q=80" alt="Chamber members at work"
                             class="mt-8 aspect-[3/2] w-full rounded-lg object-cover">
                    </div>
                </div>
            </div>
        </section>

        <!-- CORE VALUES -->
        <section class="border-t border-site-line bg-site-canvas py-16 md:py-20">
            <div class="site-container">
                <p class="eyebrow text-site-blue">What drives us</p>
                <h2 class="mt-2 font-display text-3xl font-bold tracking-tight">Our Core Values</h2>
                <div class="mt-10 grid gap-x-10 gap-y-8 sm:grid-cols-2 lg:grid-cols-3">
                    <div v-for="value in coreValues" :key="value.title" class="flex gap-4">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-base bg-white text-site-blue shadow-card ring-1 ring-site-line">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" :d="value.icon"/></svg>
                        </span>
                        <div>
                            <h3 class="font-display text-lg font-semibold">{{ value.title }}</h3>
                            <p class="mt-1 text-sm leading-relaxed text-site-muted">{{ value.text }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- WHAT WE DO -->
        <section v-if="keyInitiatives.length" class="border-t border-site-line bg-white py-16 md:py-20">
            <div class="site-container">
                <p class="eyebrow text-site-blue">Our work</p>
                <h2 class="mt-2 font-display text-3xl font-bold tracking-tight">{{ content.key_initiatives?.title || 'What We Do' }}</h2>
                <div class="mt-10 grid gap-5 sm:grid-cols-2">
                    <div v-for="(item, index) in keyInitiatives" :key="item.title" class="rounded-lg border border-site-line bg-site-canvas p-6">
                        <p class="font-display text-sm font-bold text-site-gold">{{ String(index + 1).padStart(2, '0') }}</p>
                        <h3 class="mt-2 font-display text-lg font-semibold">{{ item.title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-site-muted">{{ item.text }}</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- STRATEGIC PILLARS -->
        <section v-if="pillars.length" class="border-t border-site-line bg-site-canvas py-16 md:py-20">
            <div class="site-container">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="eyebrow text-site-blue">Strategic Plan 2027 – 2030</p>
                        <h2 class="mt-2 font-display text-3xl font-bold tracking-tight">Our Strategic Pillars</h2>
                    </div>
                    <Link :href="route('strategic-goals')" class="text-sm font-semibold uppercase tracking-wider text-site-blue hover:text-site-navy">Full strategic plan →</Link>
                </div>
                <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-5">
                    <Link v-for="pillar in pillars" :key="pillar.slug" :href="route('strategic-goals.detail', pillar.slug)"
                          class="group flex h-full flex-col rounded-lg border border-site-line bg-white p-5 shadow-card transition-shadow hover:shadow-md">
                        <p class="text-xs font-bold uppercase tracking-wider text-site-gold">{{ pillar.is_cross_cutting ? 'Cross-cutting' : `Pillar ${pillar.number}` }}</p>
                        <h3 class="mt-2 font-display text-base font-semibold leading-snug group-hover:text-site-blue">{{ pillar.title }}</h3>
                        <p class="mt-2 text-sm text-site-muted">{{ pillar.objective }}</p>
                    </Link>
                </div>
                <div v-if="documents.length" class="mt-8 flex flex-wrap gap-3">
                    <a v-for="(doc, index) in documents" :key="doc.url" :href="doc.url" target="_blank" rel="noopener noreferrer"
                       :class="index === 0 ? 'site-btn-primary !h-11 normal-case tracking-normal' : 'site-btn-outline !h-11 normal-case tracking-normal'">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                        Download {{ doc.title }}
                    </a>
                    <Link :href="route('publications')" class="inline-flex h-11 items-center px-2 text-sm font-semibold text-site-blue hover:text-site-navy">All publications →</Link>
                </div>
            </div>
        </section>

        <!-- WHY JOIN -->
        <section class="bg-site-deep py-16 text-white md:py-20">
            <div class="site-container grid gap-10 lg:grid-cols-[1fr_2fr]">
                <div>
                    <p class="eyebrow text-site-gold">Membership</p>
                    <h2 class="mt-2 font-display text-3xl font-bold tracking-tight">Why Join LiVCCI?</h2>
                    <Link :href="route('membership')" class="site-btn-outline-light mt-8 !h-11">See membership tiers</Link>
                </div>
                <ul class="grid gap-x-10 gap-y-6 sm:grid-cols-2">
                    <li v-for="benefit in joinBenefits" :key="benefit.title" class="flex gap-3">
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-site-gold text-xs font-bold text-site-ink">✓</span>
                        <div>
                            <h3 class="font-semibold">{{ benefit.title }}</h3>
                            <p class="mt-1 text-sm text-white/70">{{ benefit.text }}</p>
                        </div>
                    </li>
                </ul>
            </div>
        </section>

        <JoinBand
            title="Ready to Join the Chamber?"
            text="Become part of Livingstone's most dynamic business community and unlock opportunities for growth, networking, and success."
            cta="Become a Member Today"
        />

        <SiteFooter v-if="!isPortal" />
    </div>
    </PortalOrPublicLayout>
</template>

<style scoped>
@keyframes aboutZoom {
    from { transform: scale(1.08); }
    to { transform: scale(1); }
}
.about-zoom {
    animation: aboutZoom 20s ease-out forwards;
}
@media (prefers-reduced-motion: reduce) {
    .about-zoom { animation: none; }
}
</style>
