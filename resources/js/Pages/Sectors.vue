<script setup>
import SiteHeader from '@/Components/Site/SiteHeader.vue';
import SiteFooter from '@/Components/Site/SiteFooter.vue';
import JoinBand from '@/Components/Site/JoinBand.vue';
import PageHeader from '@/Components/Site/PageHeader.vue';
import SectionNav from '@/Components/Site/SectionNav.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ref, computed, onMounted, onUnmounted } from 'vue';
import PortalOrPublicLayout from '@/Layouts/PortalOrPublicLayout.vue';

const props = defineProps({
    content: {
        type: Object,
        default: () => ({})
    }
});

const sectorsHero = computed(() => props.content.hero || {
    badge: 'Economic Hub of the South',
    title: 'Key Economic Sectors',
    description: "Livingstone is strategically positioned as Zambia's premier tourist destination and a vital cross-border trade corridor. Explore the industries driving our regional growth."
});

const sectorList = [
    {
        title: 'Tourism & Hospitality',
        image: 'https://images.unsplash.com/photo-1540553016722-983e48a2cd10?auto=format&fit=crop&w=1200&q=80',
        text: "As the home of the mighty Victoria Falls, Livingstone's tourism and hospitality sector is the heartbeat of the local economy. We support hotels, lodges, tour operators, and cultural heritage enterprises in maintaining world-class service standards and advocating for favorable tourism policies.",
        cta: 'View Tourism Members',
    },
    {
        title: 'Transport & Logistics',
        image: 'https://images.unsplash.com/photo-1586528116311-ad8ed7c1590a?auto=format&fit=crop&w=1200&q=80',
        text: 'With strategic access to the Kazungula Bridge and international borders, Livingstone is a critical logistics node. We champion the interests of freight forwarders, transport fleets, and supply chain operators to streamline cross-border trade and improve regional connectivity.',
        cta: 'View Logistics Members',
    },
    {
        title: 'Agriculture & Export',
        image: 'https://images.unsplash.com/photo-1592982537447-6f2a6a0c6c1b?auto=format&fit=crop&w=1200&q=80',
        text: 'Southern Province is an agricultural powerhouse. From commercial farming to non-traditional exports and agro-processing, we assist local agribusinesses in expanding their market reach, navigating export regulations, and adopting sustainable farming technologies.',
        cta: 'View Agriculture Members',
    },
    {
        title: 'Tech & Creative Services',
        image: 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?auto=format&fit=crop&w=1200&q=80',
        text: "Innovation drives modern business. We support Livingstone's growing ecosystem of IT specialists, digital marketers, software developers, and brand designers who are providing the essential digital infrastructure and creative services that local enterprises need to scale globally.",
        cta: 'View Tech Members',
    },
];

const programmes = [
    {
        title: 'Business Development Services',
        paragraphs: [
            'LiVCCI delivers comprehensive Business Development Services (BDS) to enhance enterprise competitiveness. We provide mentorship, training, consultancy, market linkage facilitation, and access to digital tools. Our services support businesses at every stage—from startups to established enterprises—helping them improve operational efficiency, access markets, and achieve financial sustainability.',
            "Through strategic partnerships with sector associations, government agencies, and private providers, we connect entrepreneurs with financial institutions, technology providers, and international markets to accelerate growth and position Livingstone's business community as a hub of innovation and enterprise excellence.",
        ],
        focusLabel: 'Key Focus Areas:',
        focus: ['Mentorship & coaching programs', 'Market access and linkage strategies', 'Operational efficiency and process improvement', 'Sustainable production and marketing practices'],
    },
    {
        title: 'Business Incubation Program',
        paragraphs: [
            'LiVCCI is establishing a comprehensive Business Incubation Center to support MSMEs and startups during their critical early stages. We provide shared infrastructure, specialized business services, mentorship, financing access, and a supportive ecosystem where entrepreneurs can develop viable businesses and scale successfully.',
            "Our incubation model focuses on three core pillars: business services (accounting, legal, administrative support), finance access and investor linkage, and networking between entrepreneurs, service providers, government agencies, and investors. This integrated approach strengthens Livingstone's economic base, creates employment, and attracts investment to the region.",
        ],
        focusLabel: 'Strategic Focus:',
        focus: ['Business infrastructure and workspace access', 'Finance access and investor linkage', 'People and business connectivity networks'],
    },
];

const page = usePage();
const isLoggedIn = computed(() => Boolean(page.props?.auth?.user));
const isAdminUser = computed(() => { const p = page.props?.auth?.permissions || {}; return Boolean(p.is_super_admin||p.can_manage_finance||p.can_manage_content||p.can_manage_members||p.can_view_reports||p.can_manage_accounts); });

const scrollY = ref(0);
const dropdownOpen = ref(false);

const handleScroll = () => {
    scrollY.value = window.scrollY;
};

onMounted(() => {
    window.addEventListener('scroll', handleScroll);
    
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animate-in');
            }
        });
    }, observerOptions);
    
    document.querySelectorAll('[data-scroll]').forEach(el => {
        observer.observe(el);
    });
    
    return () => {
        window.removeEventListener('scroll', handleScroll);
        observer.disconnect();
    };
});

onUnmounted(() => {
    window.removeEventListener('scroll', handleScroll);
});
</script>

<template>
    <Head title="Economic Sectors - LivCCI" />

    <PortalOrPublicLayout title="Business Sectors" v-slot="{ isPortal }">
    <div v-if="isPortal" class="py-6 sm:py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <!-- Filament Page Header -->
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-gray-950">{{ sectorsHero.title }}</h1>
                <p class="mt-1 text-sm text-gray-500 max-w-3xl">{{ sectorsHero.description }}</p>
            </div>

            <!-- Sectors Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="bg-white rounded-xl border border-gray-200 border-t-4 border-t-[#1876C3] shadow-sm p-6 flex flex-col justify-between">
                    <div>
                        <h2 class="text-base font-bold text-[#1D2A68]">Tourism &amp; Hospitality</h2>
                        <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                            As the home of Victoria Falls, Livingstone's tourism and hospitality sector supports hotels, lodges, tour operators, and cultural heritage enterprises with service standards and policy advocacy.
                        </p>
                    </div>
                    <Link :href="route('directory.index', { portal: 1 })" class="mt-4 inline-flex items-center text-xs font-bold text-[#1876C3] hover:text-[#1D2A68]">
                        Browse Members in Directory →
                    </Link>
                </div>

                <div class="bg-white rounded-xl border border-gray-200 border-t-4 border-t-[#1D2A68] shadow-sm p-6 flex flex-col justify-between">
                    <div>
                        <h2 class="text-base font-bold text-[#1D2A68]">Transport &amp; Logistics</h2>
                        <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                            With strategic access to the Kazungula Bridge and regional borders, LiVCCI supports freight forwarders, transport fleets, and supply chain operators to streamline cross-border trade.
                        </p>
                    </div>
                    <Link :href="route('directory.index', { portal: 1 })" class="mt-4 inline-flex items-center text-xs font-bold text-[#1876C3] hover:text-[#1D2A68]">
                        Browse Members in Directory →
                    </Link>
                </div>

                <div class="bg-white rounded-xl border border-gray-200 border-t-4 border-t-green-600 shadow-sm p-6 flex flex-col justify-between">
                    <div>
                        <h2 class="text-base font-bold text-[#1D2A68]">Agriculture &amp; Export</h2>
                        <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                            Supporting commercial farmers, non-traditional exporters, and agro-processors in expanding market reach, navigating export regulations, and adopting sustainable practices.
                        </p>
                    </div>
                    <Link :href="route('directory.index', { portal: 1 })" class="mt-4 inline-flex items-center text-xs font-bold text-[#1876C3] hover:text-[#1D2A68]">
                        Browse Members in Directory →
                    </Link>
                </div>

                <div class="bg-white rounded-xl border border-gray-200 border-t-4 border-t-[#F4B223] shadow-sm p-6 flex flex-col justify-between">
                    <div>
                        <h2 class="text-base font-bold text-[#1D2A68]">Tech &amp; Creative Services</h2>
                        <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                            Backing Livingstone's IT specialists, digital marketers, software developers, and creative studios delivering modern digital infrastructure for local enterprises.
                        </p>
                    </div>
                    <Link :href="route('directory.index', { portal: 1 })" class="mt-4 inline-flex items-center text-xs font-bold text-[#1876C3] hover:text-[#1D2A68]">
                        Browse Members in Directory →
                    </Link>
                </div>
            </div>

            <!-- Chamber Support Services -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                    <h3 class="text-sm font-bold uppercase tracking-wide text-[#1D2A68]">Business Development Services</h3>
                    <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                        Mentorship, training, consultancy, market linkage facilitation, and digital tools to help member enterprises scale and improve operational efficiency.
                    </p>
                </div>
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                    <h3 class="text-sm font-bold uppercase tracking-wide text-[#1D2A68]">Business Incubation Program</h3>
                    <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                        Shared infrastructure, specialized advisory, mentorship, and financing linkages supporting MSMEs and startups through their early growth stages.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div v-else class="site-public min-h-screen bg-site-canvas font-sans text-site-ink antialiased flex flex-col">
        
        <SiteHeader active="sectors" />

        <PageHeader :eyebrow="sectorsHero.badge" :title="sectorsHero.title" :description="sectorsHero.description">
            <template #top><SectionNav active="sectors" /></template>
        </PageHeader>

        <!-- SECTORS -->
        <section class="py-12 md:py-20">
            <div class="site-container space-y-12 md:space-y-16">
                <article v-for="(sector, index) in sectorList" :key="sector.title"
                         class="grid items-center gap-8 md:grid-cols-2 md:gap-12">
                    <div :class="['relative aspect-[3/2] overflow-hidden rounded-lg bg-site-line', index % 2 ? 'md:order-2' : '']">
                        <img :src="sector.image" :alt="sector.title" class="h-full w-full object-cover">
                        <span class="absolute left-4 top-4 rounded-base bg-white/90 px-2.5 py-1 font-display text-sm font-bold text-site-navy">{{ String(index + 1).padStart(2, '0') }}</span>
                    </div>
                    <div>
                        <p class="eyebrow text-site-blue">Economic sector</p>
                        <h2 class="mt-2 font-display text-2xl font-bold tracking-tight md:text-3xl">{{ sector.title }}</h2>
                        <p class="mt-4 leading-relaxed text-site-muted">{{ sector.text }}</p>
                        <Link :href="route('directory.index')" class="mt-6 inline-flex items-center gap-2 text-sm font-semibold uppercase tracking-wider text-site-blue hover:text-site-navy">
                            {{ sector.cta }} <span aria-hidden="true">→</span>
                        </Link>
                    </div>
                </article>
            </div>
        </section>

        <!-- PROGRAMMES -->
        <section class="border-t border-site-line bg-white py-16 md:py-20">
            <div class="site-container">
                <p class="eyebrow text-site-blue">Programmes</p>
                <h2 class="mt-2 font-display text-3xl font-bold tracking-tight">How we help businesses grow</h2>
                <div class="mt-10 grid gap-6 lg:grid-cols-2">
                    <div v-for="programme in programmes" :key="programme.title" class="flex flex-col rounded-lg border border-site-line bg-site-canvas p-6 md:p-8">
                        <h3 class="font-display text-xl font-bold uppercase tracking-tight text-site-navy">{{ programme.title }}</h3>
                        <p v-for="(para, i) in programme.paragraphs" :key="i" class="mt-4 leading-relaxed text-site-muted">{{ para }}</p>
                        <div class="mt-6 border-t border-site-line pt-5">
                            <p class="text-sm font-semibold">{{ programme.focusLabel }}</p>
                            <ul class="mt-3 grid gap-2 text-sm text-site-muted sm:grid-cols-2">
                                <li v-for="item in programme.focus" :key="item" class="flex gap-2"><span class="text-site-gold">●</span><span>{{ item }}</span></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <JoinBand
            title="Don't see your industry listed?"
            text="The Chamber represents a diverse, multi-sectoral business environment. We welcome businesses of all sizes from every sector."
            cta="Become a Member Today"
        />

        <SiteFooter v-if="!isPortal" />

    </div>
    </PortalOrPublicLayout>
</template>

<style scoped>
@keyframes slideInUp {
    from {
        opacity: 0;
        transform: translateY(40px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.animate-in {
    animation: slideInUp 0.6s ease-out forwards;
}
</style>