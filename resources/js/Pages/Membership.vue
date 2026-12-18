<script setup>
import SiteHeader from '@/Components/Site/SiteHeader.vue';
import SiteFooter from '@/Components/Site/SiteFooter.vue';
import JoinBand from '@/Components/Site/JoinBand.vue';
import PageHeader from '@/Components/Site/PageHeader.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ref, computed, onMounted, onUnmounted } from 'vue';
import PortalOrPublicLayout from '@/Layouts/PortalOrPublicLayout.vue';

const props = defineProps({
    content: {
        type: Object,
        default: () => ({})
    },
    tiers: {
        type: Array,
        default: () => []
    },
    registrationFee: {
        type: Number,
        default: 0
    },
    documents: {
        type: Array,
        default: () => []
    }
});

const membershipClasses = computed(() => props.content.classes?.items || []);
const membershipRules = computed(() => props.content.rules?.items || []);
const formatAmount = (value) => Number(value || 0).toLocaleString(undefined, { maximumFractionDigits: 0 });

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

const defaultMembershipBenefits = [
    {
        image: 'https://images.unsplash.com/photo-1552664730-d307ca884978?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60',
        title: 'Networking',
        description: 'Connect with business leaders and entrepreneurs in Livingstone'
    },
    {
        image: 'https://images.unsplash.com/photo-1552664730-d307ca884978?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60',
        title: 'Advocacy',
        description: 'Have your voice heard in policy discussions and business matters'
    },
    {
        image: 'https://images.unsplash.com/photo-1552664730-d307ca884978?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60',
        title: 'Training & Development',
        description: 'Access workshops, seminars, and capacity building programs'
    },
    {
        image: 'https://images.unsplash.com/photo-1552664730-d307ca884978?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60',
        title: 'Market Intelligence',
        description: 'Receive business reports and market analysis'
    },
    {
        image: 'https://images.unsplash.com/photo-1552664730-d307ca884978?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60',
        title: 'Business Directory',
        description: 'Get listed in our regional business directory'
    },
    {
        image: 'https://images.unsplash.com/photo-1552664730-d307ca884978?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60',
        title: 'Growth Support',
        description: 'Access resources and mentorship for business growth'
    },
];

const tierThemes = {
    'tier-0': {
        card: 'bg-slate-50/90 border-slate-200 border-t-[#475569]',
        badge: 'bg-slate-200/80 text-slate-700',
        title: 'text-slate-800',
        price: 'text-slate-800',
        check: 'text-slate-600',
        divider: 'border-slate-200/80',
        button: 'bg-slate-700 hover:bg-slate-800 text-white',
    },
    'tier-1': {
        card: 'bg-teal-50/75 border-teal-200 border-t-[#0F766E]',
        badge: 'bg-teal-100 text-teal-800',
        title: 'text-teal-900',
        price: 'text-teal-800',
        check: 'text-teal-600',
        divider: 'border-teal-200/70',
        button: 'bg-teal-700 hover:bg-teal-800 text-white',
    },
    'tier-2': {
        card: 'bg-sky-50/80 border-sky-200 border-t-[#1876C3]',
        badge: 'bg-sky-100 text-[#1876C3]',
        title: 'text-[#1D2A68]',
        price: 'text-[#1876C3]',
        check: 'text-[#1876C3]',
        divider: 'border-sky-200/80',
        button: 'bg-[#1876C3] hover:bg-[#1360a0] text-white',
    },
    'tier-3': {
        card: 'bg-amber-50/75 border-amber-300 border-t-[#1D2A68]',
        badge: 'bg-[#1D2A68] text-[#F4B223]',
        title: 'text-[#1D2A68]',
        price: 'text-[#1D2A68]',
        check: 'text-amber-600',
        divider: 'border-amber-200/80',
        button: 'bg-[#1D2A68] hover:bg-[#141e4c] text-white',
    },
    'tier-4': {
        card: 'bg-violet-50/75 border-violet-200 border-t-[#5B21B6]',
        badge: 'bg-violet-100 text-violet-800',
        title: 'text-violet-950',
        price: 'text-violet-800',
        check: 'text-violet-600',
        divider: 'border-violet-200/70',
        button: 'bg-violet-700 hover:bg-violet-800 text-white',
    },
};
const fallbackThemeKeys = ['tier-0', 'tier-1', 'tier-2', 'tier-3', 'tier-4'];

// Value-based tiers from the admin-managed membership_tiers table (Honorary is conferred, not purchased).
const membershipTiers = props.tiers
    .filter((tier) => tier.class !== 'honorary')
    .map((tier, i) => ({
        code: tier.code,
        category: tier.name,
        classLabel: tier.class_label,
        description: tier.employee_band ? `${tier.class_label} · ${tier.employee_band}` : tier.class_label,
        amount: Number(tier.annual_fee),
        currency: 'ZMW',
        features: tier.benefits || [],
        theme: tierThemes[tier.code] || tierThemes[fallbackThemeKeys[i % fallbackThemeKeys.length]],
    }));
const membershipBenefits = props.content.benefits || defaultMembershipBenefits;
const membershipHero = props.content.hero || {
    badge: 'Join LiVCCI',
    title: 'Membership at LiVCCI',
    description: 'Choose the membership category that best fits your business needs and unlock unprecedented opportunities.'
};
const registrationFee = props.content.registration_fee || {
    label: 'One-Time Fee',
    amount: `${formatAmount(props.registrationFee)} ZMW`,
    subtitle: 'Registration Fee for All New Members',
    description: 'A one-time registration fee applies to all new members upon joining LiVCCI. This fee is separate from your annual membership subscription.'
};

const defaultRegistrationImage = 'https://images.unsplash.com/photo-1521791136064-7986c2920216?ixlib=rb-1.2.1&auto=format&fit=crop&w=1400&q=80';
const registrationImageErrored = ref(false);

const getRegistrationImage = () => {
    return props.content?.registration_fee?.image || defaultRegistrationImage;
};

const onRegistrationImageError = () => {
    registrationImageErrored.value = true;
};
</script>

<template>
    <Head title="Membership - LiVCCI" />

    <PortalOrPublicLayout title="Membership Tiers & Benefits" v-slot="{ isPortal }">
    <div v-if="isPortal" class="py-6 sm:py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <!-- Filament Page Header -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-gray-950">{{ membershipHero.title }}</h1>
                    <p class="mt-1 text-sm text-gray-500 max-w-2xl">{{ membershipHero.description }}</p>
                </div>
                <Link :href="route('profile.business.create')" class="inline-flex items-center justify-center rounded-lg bg-[#1D2A68] hover:bg-[#15204f] text-white font-semibold text-sm px-3.5 py-2 shadow-sm flex-shrink-0 transition">
                    + Register Another Business
                </Link>
            </div>

            <!-- Membership Tiers -->
            <div>
                <h2 class="text-sm font-bold text-gray-500 uppercase tracking-wide mb-3">Annual Subscription Tiers</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    <div
                        v-for="(tier, index) in membershipTiers"
                        :key="tier.code || index"
                        class="rounded-xl border border-t-4 shadow-sm p-6 flex flex-col justify-between transition hover:shadow-md"
                        :class="tier.theme.card"
                    >
                        <div>
                            <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wide" :class="tier.theme.badge">
                                {{ tier.classLabel }}
                            </span>
                            <h3 class="mt-2.5 text-lg font-bold" :class="tier.theme.title">{{ tier.category }}</h3>
                            <p class="text-xs text-gray-600 mt-1">{{ tier.description }}</p>
                            <p class="mt-4 text-2xl font-extrabold" :class="tier.theme.price">
                                {{ tier.currency }} {{ Number(tier.amount).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
                                <span class="text-xs font-medium text-gray-500">/ year</span>
                            </p>
                            <ul class="mt-4 space-y-2 border-t pt-4" :class="tier.theme.divider">
                                <li v-for="(feature, fIndex) in tier.features" :key="fIndex" class="flex items-start gap-2 text-xs text-gray-700">
                                    <span class="font-bold" :class="tier.theme.check">✓</span>
                                    <span>{{ feature }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Classes & Rules (Constitution 7, 16) -->
            <div v-if="membershipClasses.length" class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                <h2 class="text-base font-bold text-[#1D2A68] mb-4">{{ content.classes?.title || 'Classes of Membership' }}</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div v-for="item in membershipClasses" :key="item.title" class="p-4 rounded-lg bg-gray-50 border border-gray-100">
                        <h3 class="text-sm font-bold text-[#1D2A68]">{{ item.title }}</h3>
                        <p class="mt-1 text-xs text-gray-600 leading-relaxed">{{ item.text }}</p>
                    </div>
                </div>
            </div>

            <div v-if="membershipRules.length" class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                <h2 class="text-base font-bold text-[#1D2A68] mb-4">{{ content.rules?.title || 'Subscriptions & Good Standing' }}</h2>
                <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div v-for="rule in membershipRules" :key="rule.title">
                        <dt class="text-xs font-bold uppercase tracking-wide text-[#1876C3]">{{ rule.title }}</dt>
                        <dd class="mt-1 text-sm text-gray-600">{{ rule.text }}</dd>
                    </div>
                </dl>
                <p v-if="documents.length" class="mt-4 text-xs text-gray-500">
                    Full rules: <a v-for="doc in documents.slice(0, 1)" :key="doc.url" :href="doc.url" target="_blank" class="font-semibold text-[#1876C3]">{{ doc.title }}</a>
                </p>
            </div>

            <!-- Registration Fee Note -->
            <div class="bg-blue-50 border border-blue-200 rounded-xl p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wide text-[#1876C3]">{{ registrationFee.label }}</p>
                    <p class="text-sm font-bold text-[#1D2A68] mt-0.5">{{ registrationFee.subtitle }} — {{ registrationFee.amount }}</p>
                    <p class="text-xs text-gray-600 mt-1">{{ registrationFee.description }}</p>
                </div>
            </div>

            <!-- Benefits Grid -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                <h2 class="text-sm font-bold text-gray-500 uppercase tracking-wide mb-4">Included Member Benefits</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div v-for="(benefit, index) in membershipBenefits" :key="index" class="p-4 rounded-lg bg-gray-50 border border-gray-100">
                        <h3 class="text-sm font-bold text-[#1D2A68]">{{ benefit.title }}</h3>
                        <p class="text-xs text-gray-600 mt-1 leading-relaxed">{{ benefit.description }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div v-else class="site-public min-h-screen bg-site-canvas font-sans text-site-ink antialiased">
        <SiteHeader active="membership" />

        <PageHeader image="https://images.unsplash.com/photo-1521791136064-7986c2920216?auto=format&fit=crop&w=1920&q=80" :eyebrow="membershipHero.badge" :title="membershipHero.title" :description="membershipHero.description" />

        <!-- PRICING -->
        <section class="py-12 md:py-16">
            <div class="site-container">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="eyebrow text-site-blue">Annual subscription</p>
                        <h2 class="mt-2 font-display text-3xl font-bold tracking-tight">Membership Categories & Pricing</h2>
                    </div>
                    <p class="text-sm text-site-muted">All prices in ZMW per year · plus a one-time {{ registrationFee.amount }} registration fee</p>
                </div>

                <div class="mt-10 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    <article v-for="(tier, index) in membershipTiers" :key="tier.code || index"
                             class="flex flex-col rounded-xl border border-t-4 p-6 shadow-card transition-all hover:-translate-y-0.5 hover:shadow-md md:p-8"
                             :class="tier.theme.card">
                        <span class="w-fit rounded-full px-3 py-1 text-[11px] font-bold uppercase tracking-wide" :class="tier.theme.badge">
                            {{ tier.classLabel }}
                        </span>
                        <h3 class="mt-3 font-display text-xl font-bold" :class="tier.theme.title">{{ tier.category }}</h3>
                        <p class="mt-1 text-sm text-site-muted">{{ tier.description }}</p>
                        <p class="mt-6 flex items-baseline gap-2">
                            <span class="font-display text-4xl font-extrabold tracking-tight" :class="tier.theme.price">{{ formatAmount(tier.amount) }}</span>
                            <span class="text-sm text-site-muted">{{ tier.currency }} / year</span>
                        </p>
                        <ul v-if="tier.features.length" class="mt-6 flex-1 space-y-2.5 border-t pt-6 text-sm" :class="tier.theme.divider">
                            <li v-for="(feature, fIndex) in tier.features" :key="fIndex" class="flex gap-2.5">
                                <svg class="mt-0.5 h-4 w-4 shrink-0" :class="tier.theme.check" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                <span class="text-gray-700">{{ feature }}</span>
                            </li>
                        </ul>
                        <div v-else class="flex-1"></div>
                        <Link :href="route('application.create')" class="mt-8 inline-flex h-11 w-full items-center justify-center rounded-lg px-5 text-sm font-semibold tracking-wide transition" :class="tier.theme.button">Join Now</Link>
                    </article>
                </div>
            </div>
        </section>

        <!-- REGISTRATION FEE -->
        <section class="pb-12 md:pb-16">
            <div class="site-container">
                <div class="grid items-center gap-6 rounded-lg bg-site-navy p-8 text-white md:grid-cols-[auto_1fr_auto] md:gap-10 md:p-10">
                    <div>
                        <p class="eyebrow text-site-gold">{{ registrationFee.label }}</p>
                        <p class="mt-2 font-display text-4xl font-extrabold tracking-tight">{{ registrationFee.amount }}</p>
                    </div>
                    <div>
                        <p class="font-semibold">{{ registrationFee.subtitle }}</p>
                        <p class="mt-1 text-sm text-white/75">{{ registrationFee.description }}</p>
                    </div>
                    <Link :href="route('application.create')" class="site-btn-gold shrink-0">Start Registration</Link>
                </div>
            </div>
        </section>

        <!-- CLASSES -->
        <section v-if="membershipClasses.length" class="border-t border-site-line bg-white py-16 md:py-20">
            <div class="site-container">
                <p class="eyebrow text-site-blue">Constitution</p>
                <h2 class="mt-2 font-display text-3xl font-bold tracking-tight">{{ content.classes?.title || 'Classes of Membership' }}</h2>
                <div class="mt-8 grid gap-5 md:grid-cols-3">
                    <div v-for="item in membershipClasses" :key="item.title" class="rounded-lg border border-site-line bg-site-canvas p-6">
                        <h3 class="font-display text-lg font-semibold">{{ item.title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-site-muted">{{ item.text }}</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- RULES -->
        <section v-if="membershipRules.length" class="border-t border-site-line py-16 md:py-20">
            <div class="site-container grid gap-10 lg:grid-cols-[1fr_2fr]">
                <div>
                    <p class="eyebrow text-site-blue">Good standing</p>
                    <h2 class="mt-2 font-display text-3xl font-bold tracking-tight">{{ content.rules?.title || 'Subscriptions & Good Standing' }}</h2>
                    <a v-for="doc in documents.slice(0, 1)" :key="doc.url" :href="doc.url" target="_blank" rel="noopener noreferrer"
                       class="site-btn-outline mt-6 !h-11 normal-case tracking-normal">Read the {{ doc.title }}</a>
                </div>
                <dl class="grid gap-x-10 gap-y-6 sm:grid-cols-2">
                    <div v-for="rule in membershipRules" :key="rule.title" class="border-t-2 border-site-blue pt-4">
                        <dt class="font-semibold">{{ rule.title }}</dt>
                        <dd class="mt-1 text-sm leading-relaxed text-site-muted">{{ rule.text }}</dd>
                    </div>
                </dl>
            </div>
        </section>

        <!-- BENEFITS -->
        <section class="border-t border-site-line bg-white py-16 md:py-20">
            <div class="site-container">
                <p class="eyebrow text-site-blue">Benefits</p>
                <h2 class="mt-2 font-display text-3xl font-bold tracking-tight">Why Choose LiVCCI?</h2>
                <div class="mt-10 grid gap-x-10 gap-y-8 sm:grid-cols-2 lg:grid-cols-3">
                    <div v-for="(benefit, index) in membershipBenefits" :key="index" class="flex gap-4">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-base bg-site-canvas font-display text-sm font-bold text-site-blue ring-1 ring-site-line">
                            {{ String(index + 1).padStart(2, '0') }}
                        </span>
                        <div>
                            <h3 class="font-display text-lg font-semibold">{{ benefit.title }}</h3>
                            <p class="mt-1 text-sm leading-relaxed text-site-muted">{{ benefit.description }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <JoinBand
            title="Ready to Join?"
            text="Start your membership today and become part of Livingstone's most dynamic and influential business community."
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
