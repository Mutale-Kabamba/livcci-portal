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
    },
    pillars: {
        type: Array,
        default: () => []
    },
    period: {
        type: String,
        default: '2027–2030'
    },
    documents: {
        type: Array,
        default: () => []
    }
});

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

// 2027–2030 Strategic Plan: four pillars plus the cross-cutting financial sustainability objective.
const strategicGoals = (props.pillars || []).map((pillar) => ({
    number: pillar.number,
    label: pillar.is_cross_cutting ? 'Cross-cutting objective' : `Pillar ${pillar.number}`,
    title: pillar.title,
    objective: pillar.objective,
    description: pillar.tagline || pillar.objective,
    image: pillar.heroImage,
    progress: pillar.progress,
    is_cross_cutting: pillar.is_cross_cutting,
    slug: pillar.slug,
    detail_link: `/strategic-goals/${pillar.slug}`,
}));
const displayedGoals = computed(() => strategicGoals);
const hasMoreGoals = computed(() => false);
const showMoreGoals = () => {};

const goalsHero = props.content.hero || {
    badge: props.period,
    title: 'Strategic Plan',
    description: 'Our roadmap for a self-sustaining, growth-oriented Chamber.'
};

const successFactors = [
    { title: 'Member-Centric Approach', text: 'Ensuring member needs and feedback drive our strategic direction and service improvements.' },
    { title: 'Strategic Partnerships', text: 'Building and maintaining strong relationships with government, development partners, and private sector.' },
    { title: 'Innovation & Adaptability', text: 'Embracing new technologies and business models to stay relevant in a dynamic business environment.' },
    { title: 'Sustainability', text: 'Building a financially sustainable organization with diversified revenue streams and efficient operations.' },
];

const overallObjective = props.content.overall_objective || null;
const implementationItems = props.content.implementation?.items || [];
</script>

<template>
    <Head title="Strategic Goals - LivCCI" />

    <PortalOrPublicLayout title="Strategic Goals" v-slot="{ isPortal }">
    <div v-if="isPortal" class="py-6 sm:py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <!-- Filament Page Header -->
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-gray-950">{{ goalsHero.title }}</h1>
                <p class="mt-1 text-sm text-gray-500 max-w-3xl">{{ goalsHero.description }}</p>
            </div>

            <!-- Strategic Goals Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div
                    v-for="goal in strategicGoals"
                    :key="goal.slug"
                    :class="['bg-white rounded-xl border border-gray-200 border-t-4 shadow-sm p-6 flex flex-col justify-between hover:shadow-md transition', goal.is_cross_cutting ? 'border-t-[#F4B223] md:col-span-2' : 'border-t-[#1D2A68]']"
                >
                    <div>
                        <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-[#1876C3]">
                            {{ goal.label }}
                        </span>
                        <h2 class="mt-2 text-base font-bold text-[#1D2A68]">{{ goal.title }}</h2>
                        <p class="mt-1 text-xs font-semibold text-gray-500">Objective: {{ goal.objective }}</p>
                        <p class="mt-2 text-sm text-gray-600 leading-relaxed">{{ goal.description }}</p>
                        <div class="mt-3">
                            <div class="flex justify-between text-[11px] font-semibold text-gray-500"><span>Progress</span><span>{{ goal.progress }}%</span></div>
                            <div class="mt-1 h-1.5 rounded-full bg-gray-100"><div class="h-1.5 rounded-full bg-[#1876C3]" :style="{ width: `${goal.progress}%` }"></div></div>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100">
                        <Link
                            :href="route('strategic-goals.detail', { slug: goal.slug, portal: 1 })"
                            class="inline-flex items-center text-xs font-bold text-[#1876C3] hover:text-[#1D2A68]"
                        >
                            View Focus Areas &amp; Indicators →
                        </Link>
                    </div>
                </div>
            </div>

            <div v-if="documents.length" class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                <h2 class="text-sm font-bold text-gray-500 uppercase tracking-wide mb-3">Governance Documents</h2>
                <ul class="space-y-2 text-sm">
                    <li v-for="doc in documents" :key="doc.url">
                        <a :href="doc.url" target="_blank" class="font-semibold text-[#1876C3] hover:text-[#1D2A68]">{{ doc.title }} (PDF)</a>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <div v-else class="site-public min-h-screen bg-site-canvas font-sans text-site-ink antialiased">
        <SiteHeader active="strategic-goals" />

        <PageHeader :eyebrow="goalsHero.badge" :title="goalsHero.title" :description="goalsHero.description">
            <template #top><SectionNav active="strategic-goals" /></template>
            <div v-if="overallObjective" class="mt-8 max-w-3xl rounded-lg border-l-4 border-site-gold bg-site-canvas p-5">
                <p class="eyebrow text-site-blue">{{ overallObjective.title }}</p>
                <p class="mt-2 text-lg leading-relaxed">{{ overallObjective.text }}</p>
            </div>
        </PageHeader>

        <!-- PILLARS -->
        <section class="py-12 md:py-16">
            <div class="site-container">
                <p class="eyebrow text-site-blue">{{ period }} Roadmap</p>
                <h2 class="mt-2 font-display text-3xl font-bold tracking-tight">Four Pillars For a <span class="text-site-blue">Self-Sustaining Chamber</span></h2>
                <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <Link v-for="goal in displayedGoals" :key="goal.slug" :href="route('strategic-goals.detail', goal.slug)"
                          :class="['group flex flex-col overflow-hidden rounded-lg border bg-white shadow-card transition-shadow hover:shadow-md',
                                   goal.is_cross_cutting ? 'border-site-gold' : 'border-site-line']">
                        <div class="relative aspect-[16/9] overflow-hidden bg-site-line">
                            <img v-if="goal.image" :src="goal.image" :alt="goal.title" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                            <span class="absolute left-4 top-4 rounded-base bg-white/90 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-site-navy">{{ goal.label }}</span>
                        </div>
                        <div class="flex flex-1 flex-col p-6">
                            <h3 class="font-display text-lg font-semibold leading-snug group-hover:text-site-blue">{{ goal.title }}</h3>
                            <p class="mt-2 flex-1 text-sm leading-relaxed text-site-muted">{{ goal.description }}</p>
                            <span class="mt-5 text-sm font-semibold text-site-blue">View details <span class="inline-block transition-transform group-hover:translate-x-1">→</span></span>
                        </div>
                    </Link>
                </div>
            </div>
        </section>

        <!-- IMPLEMENTATION -->
        <section v-if="implementationItems.length" id="implementation" class="border-y border-site-line bg-white py-16 md:py-20">
            <div class="site-container grid gap-10 lg:grid-cols-[1fr_2fr]">
                <div>
                    <p class="eyebrow text-site-blue">Delivery</p>
                    <h2 class="mt-2 font-display text-3xl font-bold tracking-tight">Implementation</h2>
                    <div v-if="documents.length" class="mt-6 flex flex-col items-start gap-3">
                        <a v-for="(doc, index) in documents" :key="doc.url" :href="doc.url" target="_blank" rel="noopener noreferrer"
                           :class="index === 0 ? 'site-btn-primary !h-11 normal-case tracking-normal' : 'site-btn-outline !h-11 normal-case tracking-normal'">
                            Download {{ doc.title }}
                        </a>
                    </div>
                </div>
                <ol class="space-y-4">
                    <li v-for="(item, i) in implementationItems" :key="i" class="flex gap-4 rounded-lg border border-site-line bg-site-canvas p-5">
                        <span class="font-display text-lg font-bold text-site-gold">{{ String(i + 1).padStart(2, '0') }}</span>
                        <p class="leading-relaxed">{{ item }}</p>
                    </li>
                </ol>
            </div>
        </section>

        <!-- SUCCESS FACTORS -->
        <section class="py-16 md:py-20">
            <div class="site-container">
                <p class="eyebrow text-site-blue">Strategic Enablers</p>
                <h2 class="mt-2 font-display text-3xl font-bold tracking-tight">Key Success Factors</h2>
                <p class="mt-3 max-w-2xl text-site-muted">The core institutional capabilities that will determine how effectively LivCCI delivers its 2027–2030 roadmap.</p>
                <div class="mt-10 grid gap-5 md:grid-cols-2">
                    <div v-for="factor in successFactors" :key="factor.title" class="flex gap-4 rounded-lg border border-site-line bg-white p-6 shadow-card">
                        <svg class="mt-0.5 h-6 w-6 shrink-0 text-site-blue" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                        <div>
                            <h3 class="font-display text-lg font-semibold">{{ factor.title }}</h3>
                            <p class="mt-1 text-sm leading-relaxed text-site-muted">{{ factor.text }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <JoinBand
            title="Join Us in Shaping the Future"
            text="These strategic pillars are ambitious, but with your support and participation, we believe we can achieve them and create a thriving business ecosystem in Livingstone."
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

.perspective {
    perspective: 1000px;
}

/* Flip card 3D effect */
.group:hover [style*="preserve-3d"] {
    transform: rotateY(180deg);
}</style>
