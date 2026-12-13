<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed, onMounted, onUnmounted } from 'vue';
import SiteHeader from '@/Components/Site/SiteHeader.vue';
import SiteFooter from '@/Components/Site/SiteFooter.vue';
import { mediaUrl } from '@/utils/media';

const props = defineProps({
    canLogin: {
        type: Boolean,
    },
    canRegister: {
        type: Boolean,
    },
    events: Array,
    approvedMembers: Array,
    content: {
        type: Object,
        default: () => ({})
    }
});

let heroIntervalId = null;
let observerInstance = null;

// Hero Carousel
const currentHeroIndex = ref(0);
const heroImages = [
    'https://images.unsplash.com/photo-1552664730-d307ca884978?ixlib=rb-1.2.1&auto=format&fit=crop&w=1920&q=80',
    'https://images.unsplash.com/photo-1540553016722-983e48a2cd10?ixlib=rb-1.2.1&auto=format&fit=crop&w=1920&q=80',
    'https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?ixlib=rb-1.2.1&auto=format&fit=crop&w=1920&q=80',
    'https://images.unsplash.com/photo-1444653614773-995cb1ef9efa?ixlib=rb-1.2.1&auto=format&fit=crop&w=1920&q=80',
];

const heroStats = computed(() => [
    {
        label: 'Approved Members',
        value: props.approvedMembers?.length || 0,
    },
    {
        label: 'Upcoming Events',
        value: props.events?.length || 0,
    },
    {
        label: 'Core Sectors',
        value: homeSectors.value?.length || 0,
    },
]);

const defaultHeroContent = {
    badge: 'Together we make a difference for better business',
    title: "Driving Economic Growth in Zambia's Tourist Capital",
    description: "We are dedicated to fostering a thriving business environment. Partner with us for invaluable resources, cross-border networking, and powerful advocacy in Livingstone."
};

const defaultChairperson = {
    title: 'Welcome! from the Chairperson',
    greeting: 'Dear Members and Partners,',
    paragraph_one: 'It is with great pleasure that I welcome you to the Livingstone Chamber of Commerce and Industry. As the economic heartbeat of southern Zambia, our organization serves as a vital bridge between government, business, and communities.',
    paragraph_two: "Together, we champion policy reforms, facilitate trade missions, and empower entrepreneurs to achieve their dreams. Whether you're a startup, SME, or established corporation, we're here to support your growth journey.",
    signature: '- Chairperson, LivCCI'
};

const defaultCoreValues = [
    {
        title: 'Policy Advocacy',
        description: 'We monitor the regulatory environment and lobby stakeholders to ensure a favorable climate for Livingstone businesses.'
    },
    {
        title: 'B2B Networking',
        description: 'Gain access to exclusive business breakfasts, annual awards, and high-level trade missions across the region.'
    },
    {
        title: 'Capacity Building',
        description: 'We partner with local and international experts to deliver mentorship and digital skills training for growing MSMEs.'
    }
];

const defaultHomeSectors = [
    { title: 'Tourism & Hospitality' },
    { title: 'Transport & Logistics' },
    { title: 'Agriculture & Export' },
    { title: 'Tech & Digital Media' },
];

const sectorVisualCatalog = [
    {
        title: 'Tourism & Hospitality',
        subtitle: 'Hotels, travel services, and destination experiences',
        image: 'https://images.unsplash.com/photo-1439130490301-25e322d88054?auto=format&fit=crop&w=1200&q=80',
    },
    {
        title: 'Transport & Logistics',
        subtitle: 'Freight mobility, supply chains, and distribution',
        image: 'https://images.unsplash.com/photo-1586528116311-ad8dd3c8310d?auto=format&fit=crop&w=1200&q=80',
    },
    {
        title: 'Agriculture & Export',
        subtitle: 'Agri-value chains, processing, and market access',
        image: 'https://images.unsplash.com/photo-1523741543316-beb7fc7023d8?auto=format&fit=crop&w=1200&q=80',
    },
    {
        title: 'Tech & Digital Media',
        subtitle: 'Digital services, innovation, and creative tech',
        image: 'https://images.unsplash.com/photo-1518770660439-4636190af475?auto=format&fit=crop&w=1200&q=80',
    },
];

const heroContent = computed(() => props.content.hero || defaultHeroContent);
const chairperson = computed(() => props.content.chairperson || defaultChairperson);
const coreValues = computed(() => props.content.core_values || defaultCoreValues);
const homeSectors = computed(() => props.content.home_sectors || defaultHomeSectors);
const homeSectorCards = computed(() => {
    const sectors = Array.isArray(homeSectors.value) ? homeSectors.value : [];

    return sectors.map((sector, index) => {
        const fallback = sectorVisualCatalog[index % sectorVisualCatalog.length];

        return {
            title: sector?.title || fallback.title,
            subtitle: sector?.subtitle || fallback.subtitle,
            image: sector?.image || fallback.image,
        };
    });
});
const spotlightContent = computed(() => props.content.member_spotlight || {});

const spotlightProfile = computed(() => {
    const profileId = Number(spotlightContent.value?.profile_id || 0);
    const members = Array.isArray(props.approvedMembers) ? props.approvedMembers : [];
    if (profileId > 0) {
        return members.find((member) => Number(member.id) === profileId) || members[0] || null;
    }
    return members[0] || null;
});

const spotlightTitle = computed(() => spotlightContent.value?.title || 'Member (Business Profile) Spotlight');
const spotlightSubtitle = computed(() => spotlightContent.value?.subtitle || 'Featured chamber member of the week');
const spotlightBlurb = computed(() => spotlightContent.value?.blurb || 'Discover outstanding member businesses and connect with trusted companies in our network.');
const spotlightCta = computed(() => spotlightContent.value?.cta_text || 'View Full Profile');

const startHeroTimer = () => {
    if (heroIntervalId) clearInterval(heroIntervalId);
    heroIntervalId = setInterval(() => {
        currentHeroIndex.value = (currentHeroIndex.value + 1) % heroImages.length;
    }, 6000);
};
const goToHero = (index) => {
    currentHeroIndex.value = (index + heroImages.length) % heroImages.length;
    startHeroTimer();
};

// Quick actions, shown as numbered steps.
const involvementSteps = [
    { eyebrow: 'New Member', title: 'Start Membership Application', text: 'Apply online and join the chamber network.', cta: 'Apply Now', route: 'application.create' },
    { eyebrow: 'Find Partners', title: 'Browse Member Directory', text: 'Discover verified local businesses by sector.', cta: 'View Directory', route: 'directory.index' },
    { eyebrow: 'Stay Current', title: 'See News & Events', text: 'Track chamber updates, workshops, and expos.', cta: 'Read Updates', route: 'news' },
];

// Fade sections in as they scroll into view.
onMounted(() => {
    startHeroTimer();

    observerInstance = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observerInstance.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });

    document.querySelectorAll('[data-reveal]').forEach((el) => observerInstance.observe(el));
});

onUnmounted(() => {
    if (heroIntervalId) {
        clearInterval(heroIntervalId);
    }
    if (observerInstance) {
        observerInstance.disconnect();
    }
});

const marqueeMembers = computed(() => {
    const members = Array.isArray(props.approvedMembers) ? props.approvedMembers : [];
    return members.length > 1 ? [...members, ...members] : members;
});

// Get event type color
const getTypeColor = (type) => {
    const colors = {
        'Meeting': 'bg-blue-100 text-blue-700',
        'Workshop': 'bg-purple-100 text-purple-700',
        'Expo': 'bg-green-100 text-green-700',
        'News': 'bg-orange-100 text-orange-700'
    };
    return colors[type] || 'bg-gray-100 text-gray-700';
};

const formatDate = (date) => {
    if (!date) return '';
    return new Date(date).toLocaleDateString('en-US', { 
        year: 'numeric', 
        month: 'short', 
        day: 'numeric' 
    });
};

const onMemberLogoError = (event) => {
    const fallbackSrc = '/images/member.png';
    if (event?.target && event.target.src !== fallbackSrc) {
        event.target.onerror = null;
        event.target.src = fallbackSrc;
    }
};
</script>

<template>
    <Head title="Home - Livingstone Chamber of Commerce & Industry" />

    <div class="site-public min-h-screen bg-site-canvas font-sans text-site-ink antialiased">
        <SiteHeader active="home" />

        <!-- HERO -->
        <section class="relative isolate overflow-hidden bg-site-deep text-white min-h-[560px] md:min-h-[660px]">
            <img
                v-for="(image, index) in heroImages"
                :key="image"
                :src="image"
                alt=""
                :class="['absolute inset-0 -z-20 h-full w-full object-cover transition-opacity duration-1000', currentHeroIndex === index ? 'opacity-100' : 'opacity-0']"
            >
            <div class="absolute inset-0 -z-10 bg-gradient-to-r from-site-deep via-site-deep/85 to-site-deep/40"></div>

            <div class="site-container flex min-h-[560px] md:min-h-[660px] flex-col justify-center py-20">
                <div class="max-w-3xl">
                    <p class="eyebrow text-site-gold">{{ heroContent.badge }}</p>
                    <h1 class="mt-4 font-display text-4xl font-bold leading-[1.1] tracking-tight md:text-6xl">{{ heroContent.title }}</h1>
                    <p class="mt-6 max-w-2xl text-lg leading-relaxed text-white/80">{{ heroContent.description }}</p>
                    <div class="mt-9 flex flex-wrap gap-3">
                        <Link :href="route('application.create')" class="site-btn-gold">Join the Chamber</Link>
                        <Link :href="route('directory.index')" class="site-btn-outline-light">Explore Directory</Link>
                    </div>
                </div>

                <dl class="mt-14 grid max-w-2xl grid-cols-3 divide-x divide-white/15 border-t border-white/15 pt-6">
                    <div v-for="item in heroStats" :key="item.label" class="px-4 first:pl-0">
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-white/60">{{ item.label }}</dt>
                        <dd class="mt-1 font-display text-3xl font-bold">{{ item.value }}</dd>
                    </div>
                </dl>
            </div>

            <button type="button" aria-label="Previous slide" @click="goToHero(currentHeroIndex - 1)"
                    class="absolute left-3 top-1/2 hidden h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/15 text-white backdrop-blur-sm transition-colors hover:bg-white/30 md:flex">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            </button>
            <button type="button" aria-label="Next slide" @click="goToHero(currentHeroIndex + 1)"
                    class="absolute right-3 top-1/2 hidden h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/15 text-white backdrop-blur-sm transition-colors hover:bg-white/30 md:flex">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </button>
            <div class="absolute bottom-6 left-1/2 flex -translate-x-1/2 gap-2">
                <button v-for="(_, index) in heroImages" :key="index" type="button" :aria-label="`Slide ${index + 1}`" @click="goToHero(index)"
                        :class="['h-1.5 rounded-full transition-all', currentHeroIndex === index ? 'w-8 bg-site-gold' : 'w-3 bg-white/50']"></button>
            </div>
        </section>

        <!-- CHAIRPERSON MESSAGE (about band) -->
        <section class="bg-white py-16 md:py-24">
            <div class="site-container grid items-center gap-12 lg:grid-cols-12" data-reveal>
                <div class="lg:col-span-5">
                    <div class="overflow-hidden rounded-lg border border-site-line bg-site-canvas">
                        <img src="/images/leader/man2.png" alt="Chairperson, LiVCCI" class="mx-auto max-h-[480px] w-full object-contain">
                    </div>
                </div>
                <div class="lg:col-span-7">
                    <p class="eyebrow text-site-blue">Leadership Message</p>
                    <h2 class="mt-3 font-display text-3xl font-bold leading-snug tracking-tight md:text-4xl">{{ chairperson.title }}</h2>
                    <p class="mt-6 text-lg font-medium text-site-ink">{{ chairperson.greeting }}</p>
                    <p class="mt-4 leading-8 text-site-muted">{{ chairperson.paragraph_one }}</p>
                    <p class="mt-4 leading-8 text-site-muted">{{ chairperson.paragraph_two }}</p>
                    <div class="mt-8 flex flex-wrap items-center justify-between gap-4 border-t border-site-line pt-6">
                        <p class="font-display text-lg font-bold">{{ chairperson.signature }}</p>
                        <Link :href="route('about')" class="site-btn-primary">About us</Link>
                    </div>
                </div>
            </div>
        </section>

        <!-- CORE VALUES (why become a member) -->
        <section class="relative isolate overflow-hidden bg-site-deep text-white">
            <img src="https://images.unsplash.com/photo-1540553016722-983e48a2cd10?ixlib=rb-1.2.1&auto=format&fit=crop&w=1920&q=80" alt=""
                 class="absolute inset-0 -z-20 h-full w-full object-cover opacity-30">
            <div class="absolute inset-0 -z-10 bg-gradient-to-r from-site-deep via-site-deep/90 to-site-navy/70"></div>
            <div class="site-container grid gap-12 py-20 md:py-28 lg:grid-cols-2 lg:items-center" data-reveal>
                <div>
                    <p class="eyebrow text-white/80">Why become a member?</p>
                    <h2 class="mt-3 font-display text-3xl font-bold leading-tight tracking-tight md:text-4xl">Our Core Values</h2>
                    <p class="mt-4 max-w-md text-white/75">The principles that guide everything we do.</p>
                    <Link :href="route('application.create')" class="site-btn-gold mt-8 !rounded-none">Join the Chamber</Link>
                </div>
                <ol class="space-y-4">
                    <li v-for="(value, index) in coreValues" :key="index" class="flex gap-5 rounded-lg border border-white/10 bg-white/5 p-6 backdrop-blur-sm">
                        <span class="font-display text-2xl font-extrabold text-site-gold">{{ String(index + 1).padStart(2, '0') }}</span>
                        <div>
                            <h3 class="font-display text-lg font-semibold">{{ value.title }}</h3>
                            <p class="mt-1.5 text-sm leading-relaxed text-white/75">{{ value.description }}</p>
                        </div>
                    </li>
                </ol>
            </div>
        </section>

        <!-- NEWS & EVENTS -->
        <section class="bg-site-canvas py-16 md:py-24">
            <div class="site-container" data-reveal>
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="eyebrow text-site-blue">News &amp; Events</p>
                        <h2 class="mt-2 font-display text-3xl font-bold tracking-tight md:text-4xl">Latest News &amp; Upcoming Events</h2>
                        <p class="mt-2 text-site-muted">Stay informed about what's happening in the chamber</p>
                    </div>
                    <Link :href="route('news')" class="text-sm font-semibold uppercase tracking-wider text-site-blue hover:text-site-navy">All news →</Link>
                </div>

                <div v-if="events && events.length > 0" class="mt-10 grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                    <article v-for="event in events" :key="event.id" class="group">
                        <div class="relative aspect-[16/10] overflow-hidden rounded-lg bg-site-line">
                            <img v-if="event.image_url" :src="mediaUrl(event.image_url)" :alt="event.title"
                                 class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                            <div v-else class="flex h-full w-full items-center justify-center bg-gradient-to-br from-site-navy to-site-blue">
                                <img src="/images/logo-white.png" alt="" class="h-14 w-auto opacity-40">
                            </div>
                            <span v-if="event.type" :class="['absolute left-3 top-3 rounded px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide', getTypeColor(event.type)]">{{ event.type }}</span>
                        </div>
                        <p class="mt-4 text-xs font-semibold uppercase tracking-wider text-site-muted">{{ formatDate(event.event_date) }}</p>
                        <h3 class="mt-2 line-clamp-2 font-display text-base font-semibold uppercase leading-snug tracking-tight transition-colors group-hover:text-site-blue">{{ event.title }}</h3>
                        <p class="mt-2 line-clamp-2 text-sm text-site-muted">{{ event.description }}</p>
                        <a v-if="event.external_link" :href="event.external_link" target="_blank" rel="noopener noreferrer"
                           class="mt-3 inline-block text-sm font-semibold text-site-blue hover:text-site-navy">Read more →</a>
                    </article>
                </div>
                <div v-else class="mt-10 rounded-lg border border-site-line bg-white py-12 text-center">
                    <p class="text-site-muted">No events published yet. Check back soon!</p>
                </div>
            </div>
        </section>

        <!-- MEMBER LOGOS -->
        <section class="border-y border-site-line bg-white py-12 md:py-16">
            <div class="site-container">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="eyebrow text-site-blue">Our Members</p>
                        <p class="mt-2 text-site-muted">Proud to represent Livingstone's leading businesses</p>
                    </div>
                    <Link :href="route('directory.index')" class="text-sm font-semibold uppercase tracking-wider text-site-blue hover:text-site-navy">View all members →</Link>
                </div>
                <div v-if="approvedMembers && approvedMembers.length > 0" class="relative mt-8 overflow-hidden">
                    <div class="pointer-events-none absolute inset-y-0 left-0 z-10 w-16 bg-gradient-to-r from-white to-transparent"></div>
                    <div class="pointer-events-none absolute inset-y-0 right-0 z-10 w-16 bg-gradient-to-l from-white to-transparent"></div>
                    <div class="member-marquee-track">
                        <Link v-for="(member, index) in marqueeMembers" :key="`${member.id}-${index}`"
                              :href="route('directory.show', member.slug || member.id)"
                              :aria-hidden="index >= approvedMembers.length" :tabindex="index >= approvedMembers.length ? -1 : 0"
                              class="mx-3 flex h-24 w-44 flex-shrink-0 items-center justify-center rounded-lg border border-site-line bg-white grayscale transition hover:grayscale-0">
                            <img :src="member.logo_url || '/images/member.png'" :alt="member.company_name" @error="onMemberLogoError" class="h-full w-full object-contain p-4">
                        </Link>
                    </div>
                </div>
                <p v-else class="mt-8 text-site-muted">No approved members yet.</p>
            </div>
        </section>

        <!-- KEY SECTORS -->
        <section class="bg-white py-20">
            <div class="site-container" data-reveal>
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="eyebrow text-site-blue">Sector Intelligence</p>
                        <h2 class="mt-2 font-display text-3xl font-extrabold uppercase tracking-tight sm:text-4xl">Key Economic <span class="text-site-blue">Sectors</span></h2>
                        <p class="mt-3 max-w-2xl text-site-muted">Connecting industries for sustainable regional development through stronger partnerships, visibility, and investment readiness.</p>
                    </div>
                    <Link :href="route('sectors')" class="text-sm font-semibold uppercase tracking-wider text-site-blue hover:text-site-navy">Explore more →</Link>
                </div>
                <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    <Link v-for="(sector, index) in homeSectorCards" :key="index" :href="route('sectors')"
                          class="group relative min-h-[300px] overflow-hidden rounded-lg">
                        <img :src="sector.image" :alt="sector.title" class="absolute inset-0 h-full w-full object-cover transition-transform duration-700 group-hover:scale-105">
                        <div class="absolute inset-0 bg-gradient-to-t from-site-deep/95 via-site-deep/50 to-transparent"></div>
                        <div class="relative flex h-full flex-col justify-end p-6">
                            <h3 class="font-display text-lg font-bold leading-tight text-white">{{ sector.title }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-white/75">{{ sector.subtitle }}</p>
                            <span class="mt-4 text-xs font-bold uppercase tracking-wider text-site-gold">View sector →</span>
                        </div>
                    </Link>
                </div>
            </div>
        </section>

        <!-- HOW TO GET INVOLVED (quick actions as steps) -->
        <section class="bg-site-canvas py-20">
            <div class="site-container" data-reveal>
                <p class="eyebrow text-site-blue">Get Started</p>
                <h2 class="mt-2 font-display text-3xl font-extrabold uppercase tracking-tight sm:text-4xl">How to Get <span class="text-site-blue">Involved</span></h2>
                <div class="mt-10 grid gap-6 md:grid-cols-3">
                    <Link v-for="(step, index) in involvementSteps" :key="step.route" :href="route(step.route)"
                          class="group flex h-full flex-col rounded-lg border border-site-line bg-white p-6 shadow-card transition-shadow duration-200 hover:shadow-md">
                        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-site-navy font-display text-sm font-bold text-white">{{ index + 1 }}</span>
                        <p class="eyebrow mt-5 text-site-blue">{{ step.eyebrow }}</p>
                        <h3 class="mt-2 text-lg font-bold">{{ step.title }}</h3>
                        <p class="mt-1.5 text-sm text-site-muted">{{ step.text }}</p>
                        <span class="mt-auto pt-5 text-sm font-semibold text-site-blue">{{ step.cta }} <span class="inline-block transition-transform group-hover:translate-x-1">→</span></span>
                    </Link>
                </div>
            </div>
        </section>

        <!-- MEMBER SPOTLIGHT -->
        <section v-if="spotlightProfile" class="bg-white py-16 md:py-24">
            <div class="site-container" data-reveal>
                <div class="grid items-stretch overflow-hidden rounded-lg border border-site-line shadow-card lg:grid-cols-2">
                    <div class="flex min-h-[280px] items-center justify-center bg-site-canvas p-10">
                        <img :src="spotlightProfile.logo_url || '/images/member.png'" :alt="spotlightProfile.company_name" @error="onMemberLogoError" class="max-h-56 w-auto object-contain">
                    </div>
                    <div class="bg-site-navy p-8 text-white md:p-12">
                        <p class="eyebrow text-site-gold">{{ spotlightTitle }}</p>
                        <p class="mt-1 text-sm text-white/70">{{ spotlightSubtitle }}</p>
                        <h2 class="mt-5 font-display text-3xl font-bold tracking-tight">{{ spotlightProfile.company_name }}</h2>
                        <p class="mt-1 text-sm text-white/70">{{ spotlightProfile.industry_sector || 'Industry not specified' }}</p>
                        <p class="mt-5 leading-relaxed text-white/85">{{ spotlightBlurb }}</p>
                        <p v-if="spotlightProfile.short_description" class="mt-3 leading-relaxed text-white/75">{{ spotlightProfile.short_description }}</p>
                        <div class="mt-8 flex flex-wrap gap-3">
                            <Link :href="route('directory.show', spotlightProfile.slug || spotlightProfile.id)" class="site-btn-gold">{{ spotlightCta }}</Link>
                            <a v-if="spotlightProfile.website_url" :href="spotlightProfile.website_url" target="_blank" rel="noopener noreferrer" class="site-btn-outline-light">Visit Website</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- JOIN CTA -->
        <section class="relative overflow-hidden bg-site-navy text-white">
            <div class="site-container flex flex-col items-start justify-between gap-8 py-16 md:flex-row md:items-center md:py-20">
                <div class="max-w-2xl">
                    <h2 class="font-display text-3xl font-bold tracking-tight md:text-4xl lg:text-[40px]">Ready to Join?</h2>
                    <p class="mt-4 text-lg text-white/80">Become part of Livingstone's most dynamic business community. Access exclusive resources, networking opportunities, and business growth support.</p>
                </div>
                <Link :href="route('application.create')" class="site-btn-outline-light shrink-0 !rounded-none px-8">Start Your Membership</Link>
            </div>
        </section>

        <SiteFooter />
    </div>
</template>

<style scoped>
[data-reveal] {
    opacity: 0;
    transform: translateY(16px);
    transition: opacity .6s ease-out, transform .6s ease-out;
}
[data-reveal].is-visible {
    opacity: 1;
    transform: none;
}
@media (prefers-reduced-motion: reduce) {
    [data-reveal] { opacity: 1; transform: none; transition: none; }
}

@keyframes membersMarquee {
    0% { transform: translateX(0); }
    100% { transform: translateX(-50%); }
}
.member-marquee-track {
    display: flex;
    width: max-content;
    animation: membersMarquee 28s linear infinite;
    will-change: transform;
}
.member-marquee-track:hover {
    animation-play-state: paused;
}
</style>
