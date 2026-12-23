<script setup>
import SiteHeader from '@/Components/Site/SiteHeader.vue';
import SiteFooter from '@/Components/Site/SiteFooter.vue';
import JoinBand from '@/Components/Site/JoinBand.vue';
import PageHeader from '@/Components/Site/PageHeader.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ref, computed, onMounted, onUnmounted } from 'vue';
import PortalOrPublicLayout from '@/Layouts/PortalOrPublicLayout.vue';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import { faLinkedinIn, faFacebookF, faXTwitter, faInstagram, faTiktok, faYoutube, faWhatsapp } from '@fortawesome/free-brands-svg-icons';
import { faEnvelope, faPhone, faGlobe } from '@fortawesome/free-solid-svg-icons';

const props = defineProps({
    content: {
        type: Object,
        default: () => ({})
    },
    boardGroups: {
        type: Array,
        default: () => []
    },
    committees: {
        type: Array,
        default: () => []
    }
});

const governanceItems = computed(() => props.content.governance?.items || []);
const termItems = computed(() => props.content.terms?.items || []);
const positionLabel = (member) => (member.portfolio ? `${member.position} · ${member.portfolio}` : member.position);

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

// Board grouped per Constitution 8.1 / 10.1 (Office Bearers, Members at Large, Trustees, Secretariat).
const groups = props.boardGroups.length
    ? props.boardGroups
    : [{ title: 'Board', members: Array.isArray(props.content.board_members) ? props.content.board_members : [] }];
const boardMembers = groups.flatMap((g) => g.members);
const defaultContactLinks = {
    phone: '+260977105068',
    whatsapp: '260977105068',
    facebook: 'https://www.facebook.com/livcci',
    linkedin: 'https://www.linkedin.com/company/livcci'
};

const getContactLink = (member, type) => {
    const memberContact = member?.contact || {};
    const value = memberContact[type] || defaultContactLinks[type];

    if (!value) {
        return '#';
    }

    if (type === 'phone') {
        const phone = String(value).replace(/\s+/g, '');
        return phone.startsWith('tel:') ? phone : `tel:${phone}`;
    }

    if (type === 'whatsapp') {
        const phone = String(value).replace(/[^\d]/g, '');
        return String(value).includes('wa.me/') ? String(value) : `https://wa.me/${phone}`;
    }

    return value;
};

const leadershipHero = props.content.hero || {
    badge: 'Board of Directors',
    title: 'Chamber Leadership',
    description: 'Meet the elected board of directors guiding LivCCI (Elected November 2024)'
};
// Board cards: photo, role, bio excerpt; "Read more" opens the full biography.
const activeMember = ref(null);
const openBio = (member) => { if (member?.bio) activeMember.value = member; };
const onKey = (e) => { if (e.key === 'Escape') activeMember.value = null; };
onMounted(() => window.addEventListener('keydown', onKey));
onUnmounted(() => window.removeEventListener('keydown', onKey));
const photoOf = (member) => member.photo_url || member.image_url || `/images/leader/${member.gender === 'male' ? 'man.png' : 'woman.png'}`;
const bioParagraphs = (member) => String(member?.bio || '').split(/\n\s*\n/).map((p) => p.trim()).filter(Boolean);

// Platforms match App\Support\SocialPlatforms; only the member's own links are shown.
const PLATFORMS = [
    { key: 'linkedin', label: 'LinkedIn', icon: faLinkedinIn, brand: '#0A66C2' },
    { key: 'facebook', label: 'Facebook', icon: faFacebookF, brand: '#1877F2' },
    { key: 'x', label: 'X', icon: faXTwitter, brand: '#000000' },
    { key: 'instagram', label: 'Instagram', icon: faInstagram, brand: '#E1306C' },
    { key: 'tiktok', label: 'TikTok', icon: faTiktok, brand: '#000000' },
    { key: 'youtube', label: 'YouTube', icon: faYoutube, brand: '#FF0000' },
    { key: 'whatsapp', label: 'WhatsApp', icon: faWhatsapp, brand: '#25D366' },
    { key: 'email', label: 'Email', icon: faEnvelope, brand: '#1D2A68' },
    { key: 'phone', label: 'Call', icon: faPhone, brand: '#1D2A68' },
    { key: 'website', label: 'Website', icon: faGlobe, brand: '#1876C3' },
];
const hrefFor = (key, raw) => {
    const value = String(raw).trim();
    if (key === 'email') return `mailto:${value.replace(/^mailto:/i, '')}`;
    if (key === 'phone') return `tel:${value.replace(/[^\d+]/g, '')}`;
    if (key === 'whatsapp') return value.includes('wa.me/') ? value : `https://wa.me/${value.replace(/[^\d]/g, '')}`;
    return /^https?:\/\//i.test(value) ? value : `https://${value}`;
};
const memberLinks = (member) => {
    const contact = member?.contact || {};
    return PLATFORMS.filter((p) => contact[p.key]).map((p) => ({
        ...p,
        type: p.key,
        href: hrefFor(p.key, contact[p.key]),
        external: !['email', 'phone'].includes(p.key),
    }));
};
</script>

<template>
    <Head title="Leadership - LivCCI" />

    <PortalOrPublicLayout title="Chamber Leadership" v-slot="{ isPortal }">
    <div v-if="isPortal" class="py-6 sm:py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <!-- Filament Page Header -->
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-gray-950">{{ leadershipHero.title }}</h1>
                <p class="mt-1 text-sm text-gray-500">{{ leadershipHero.description }}</p>
            </div>

            <!-- Board Members Grid -->
            <div v-for="group in groups" :key="group.title" class="space-y-3">
            <h2 class="text-sm font-bold text-gray-500 uppercase tracking-wide">{{ group.title }}</h2>
            <div v-if="!group.members.length" class="bg-white rounded-xl border border-dashed border-gray-300 p-5 text-sm text-gray-500 italic">
                {{ group.empty_message || 'Awaiting appointment' }}
            </div>
            <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <div
                    v-for="(member, index) in group.members"
                    :key="member.id || index"
                    class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 flex items-center justify-between gap-4 hover:shadow-md transition"
                >
                    <div class="flex items-center gap-3.5 min-w-0">
                        <div class="h-12 w-12 rounded-full bg-[#1D2A68] text-white flex items-center justify-center font-extrabold text-sm flex-shrink-0">
                            {{ (member.name || '?').split(' ').map(n => n[0]).join('').slice(0, 2).toUpperCase() }}
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-gray-900 truncate">{{ member.name }}</p>
                            <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 text-[#1876C3]">
                                {{ positionLabel(member) }}
                            </span>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 flex-shrink-0">
                        <a :href="getContactLink(member, 'phone')" title="Call" class="h-8 w-8 rounded-lg bg-gray-100 hover:bg-[#1D2A68] hover:text-white text-gray-600 flex items-center justify-center text-xs transition">
                            ☎
                        </a>
                        <a :href="getContactLink(member, 'whatsapp')" target="_blank" rel="noopener noreferrer" title="WhatsApp" class="h-8 w-8 rounded-lg bg-green-50 hover:bg-green-600 hover:text-white text-green-700 flex items-center justify-center text-xs font-bold transition">
                            WA
                        </a>
                    </div>
                </div>
            </div>
            </div>

            <!-- Governance & terms -->
            <div v-if="governanceItems.length" class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                <h2 class="text-base font-bold text-[#1D2A68] mb-4">{{ content.governance?.title || 'How the Chamber is Governed' }}</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div v-for="item in governanceItems" :key="item.title" class="p-4 rounded-lg bg-gray-50 border border-gray-100">
                        <h3 class="text-sm font-bold text-[#1D2A68]">{{ item.title }}</h3>
                        <p class="mt-1 text-sm text-gray-600">{{ item.text }}</p>
                    </div>
                </div>
                <ul v-if="termItems.length" class="mt-4 list-disc pl-5 space-y-1 text-sm text-gray-600">
                    <li v-for="(term, i) in termItems" :key="i">{{ term }}</li>
                </ul>
            </div>

            <!-- Committees -->
            <div v-if="committees.length" class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                <h2 class="text-base font-bold text-[#1D2A68] mb-4">Board Sub-Committees</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div v-for="committee in committees" :key="committee.slug" class="p-4 rounded-lg border border-gray-100">
                        <h3 class="text-sm font-bold text-[#1D2A68]">{{ committee.name }}</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Chairperson: {{ committee.chairperson || 'To be appointed' }}</p>
                        <p class="mt-2 text-sm text-gray-600">{{ committee.terms_of_reference }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div v-else class="site-public min-h-screen bg-site-canvas font-sans text-site-ink antialiased">
        <SiteHeader active="leadership" />

        <PageHeader image="https://images.unsplash.com/photo-1517048676732-d65bc937f952?auto=format&fit=crop&w=1920&q=80" :eyebrow="leadershipHero.badge" :title="leadershipHero.title" :description="leadershipHero.description" />

        <!-- BOARD -->
        <section class="py-12 md:py-16">
            <div class="site-container space-y-14">
                <div v-for="group in groups" :key="group.title">
                    <div v-if="groups.length > 1" class="flex items-center gap-4">
                        <h2 class="font-display text-xl font-bold tracking-tight md:text-2xl">{{ group.title }}</h2>
                        <span class="h-px flex-1 bg-site-line"></span>
                    </div>
                    <div v-if="!group.members.length" class="mt-6 rounded-xl border border-dashed border-site-line bg-white/60 px-6 py-8 text-center text-sm italic text-site-muted">
                        {{ group.empty_message || 'Awaiting appointment' }}
                    </div>
                    <div v-else class="mt-6 grid gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-4">
                        <article v-for="(member, index) in group.members" :key="member.id || index" class="flex flex-col rounded-xl border border-site-ink/10 bg-transparent p-3 pb-5 text-center transition-colors hover:border-site-ink/25">
                            <button type="button" class="group block overflow-hidden rounded-lg bg-site-line" :disabled="!member.bio"
                                    :class="member.bio ? 'cursor-pointer' : 'cursor-default'" @click="openBio(member)">
                                <img :src="photoOf(member)" :alt="member.name"
                                     class="aspect-square w-full object-cover transition-transform duration-500 group-hover:scale-[1.03]">
                            </button>
                            <h3 class="mt-4 px-2 font-display text-lg font-semibold">{{ member.name }}</h3>
                            <p class="px-2 text-sm text-site-muted">{{ positionLabel(member) }}</p>
                            <p v-if="member.bio" class="mt-3 line-clamp-4 px-2 text-sm leading-relaxed">{{ member.bio }}</p>
                            <button v-if="member.bio" type="button" class="mt-1 self-center text-sm font-semibold text-site-blue hover:text-site-navy" @click="openBio(member)">Read more</button>
                            <div v-if="memberLinks(member).length" class="mt-auto flex justify-center gap-1.5 pt-4">
                                <a v-for="link in memberLinks(member)" :key="link.type" :href="link.href" :title="link.label" :aria-label="`${member.name} – ${link.label}`"
                                   :target="link.external ? '_blank' : undefined" rel="noopener noreferrer"
                                   :style="{ '--brand': link.brand }"
                                   class="flex h-9 w-9 items-center justify-center rounded-full border border-site-line bg-white text-site-ink transition-all duration-200 hover:-translate-y-0.5 hover:border-[var(--brand)] hover:bg-[var(--brand)] hover:text-white">
                                    <FontAwesomeIcon :icon="link.icon" class="h-3.5 w-3.5" />
                                </a>
                            </div>
                        </article>
                    </div>
                </div>
            </div>
        </section>

        <!-- BIO POP-UP -->
        <div v-if="activeMember" class="fixed inset-0 z-[80] flex items-center justify-center bg-site-deep/60 p-4 backdrop-blur-sm" @click.self="activeMember = null">
            <div role="dialog" aria-modal="true" :aria-label="activeMember.name" class="relative max-h-[85vh] w-full max-w-xl overflow-y-auto rounded-xl bg-white p-6 shadow-2xl md:p-8">
                <button type="button" class="absolute right-4 top-4 flex h-8 w-8 items-center justify-center rounded-full text-site-muted hover:bg-site-canvas hover:text-site-ink" aria-label="Close" @click="activeMember = null">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
                <div class="flex items-center gap-4 pr-8">
                    <img :src="photoOf(activeMember)" :alt="activeMember.name" class="h-20 w-20 shrink-0 rounded-lg object-cover">
                    <div>
                        <h2 class="font-display text-xl font-semibold">{{ activeMember.name }}</h2>
                        <p class="text-sm text-site-muted">{{ positionLabel(activeMember) }}</p>
                    </div>
                </div>
                <div class="mt-5 space-y-4 text-[15px] leading-relaxed">
                    <p v-for="(para, i) in bioParagraphs(activeMember)" :key="i">{{ para }}</p>
                </div>
                <div v-if="memberLinks(activeMember).length" class="mt-6 flex flex-wrap gap-2">
                    <a v-for="link in memberLinks(activeMember)" :key="link.type" :href="link.href"
                       :target="link.external ? '_blank' : undefined" rel="noopener noreferrer"
                       class="inline-flex items-center gap-2 rounded-full border border-site-line px-3.5 py-1.5 text-sm font-medium hover:border-site-navy">
                        <FontAwesomeIcon :icon="link.icon" class="h-3.5 w-3.5" :style="{ color: link.brand }" />{{ link.label }}
                    </a>
                </div>
            </div>
        </div>

        <!-- GOVERNANCE -->
        <section v-if="governanceItems.length" class="border-y border-site-line bg-white py-16 md:py-20">
            <div class="site-container grid gap-10 lg:grid-cols-[2fr_1fr]">
                <div>
                    <p class="eyebrow text-site-blue">Constitution</p>
                    <h2 class="mt-2 font-display text-3xl font-bold tracking-tight">{{ content.governance?.title || 'How the Chamber is Governed' }}</h2>
                    <ol class="mt-8 grid gap-6 sm:grid-cols-2">
                        <li v-for="(item, i) in governanceItems" :key="item.title" class="flex gap-4">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-site-navy font-display text-sm font-bold text-white">{{ i + 1 }}</span>
                            <div>
                                <h3 class="font-semibold">{{ item.title }}</h3>
                                <p class="mt-1 text-sm leading-relaxed text-site-muted">{{ item.text }}</p>
                            </div>
                        </li>
                    </ol>
                </div>
                <aside v-if="termItems.length" class="h-fit rounded-lg border-l-4 border-site-gold bg-site-canvas p-6">
                    <h3 class="font-display text-lg font-semibold">{{ content.terms?.title || 'Terms of Office' }}</h3>
                    <ul class="mt-4 space-y-3 text-sm text-site-muted">
                        <li v-for="(term, i) in termItems" :key="i" class="flex gap-2"><span class="text-site-gold">•</span><span>{{ term }}</span></li>
                    </ul>
                </aside>
            </div>
        </section>

        <!-- COMMITTEES -->
        <section v-if="committees.length" class="py-16 md:py-20">
            <div class="site-container">
                <p class="eyebrow text-site-blue">Working groups</p>
                <h2 class="mt-2 font-display text-3xl font-bold tracking-tight">Board Sub-Committees</h2>
                <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    <div v-for="committee in committees" :key="committee.slug" class="flex flex-col rounded-lg border border-site-line bg-white p-6 shadow-card">
                        <h3 class="font-display text-lg font-semibold">{{ committee.name }}</h3>
                        <p class="mt-3 flex-1 text-sm leading-relaxed text-site-muted">{{ committee.terms_of_reference }}</p>
                        <p class="mt-5 border-t border-site-line pt-4 text-xs text-site-muted">
                            <span class="font-semibold uppercase tracking-wider text-site-ink">Chair</span> · {{ committee.chairperson || 'To be appointed' }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <JoinBand
            title="Join the Chamber Community"
            text="Work alongside our dedicated leadership and connect with Livingstone's most influential business community."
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
