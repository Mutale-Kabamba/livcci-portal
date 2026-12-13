<script setup>
import SiteHeader from '@/Components/Site/SiteHeader.vue';
import SiteFooter from '@/Components/Site/SiteFooter.vue';
import JoinBand from '@/Components/Site/JoinBand.vue';
import PageHeader from '@/Components/Site/PageHeader.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed, onMounted, onUnmounted } from 'vue';
import PortalOrPublicLayout from '@/Layouts/PortalOrPublicLayout.vue';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import { faLinkedinIn, faFacebookF, faInstagram, faXTwitter, faWhatsapp } from '@fortawesome/free-brands-svg-icons';

const props = defineProps({
    profiles: Array
});

// Scroll animation state
const scrollY = ref(0);
const dropdownOpen = ref(false);

const handleScroll = () => {
    scrollY.value = window.scrollY;
};

// Search and Filter Logic
const searchQuery = ref('');
const selectedCategories = ref([]);
const selectedSectors = ref([]);

const sectors = [
    'Tourism & Hospitality',
    'Trade & Commerce',
    'Financial Services',
    'Construction & Engineering',
    'Agriculture & Manufacturing',
    'Cooperatives & Social Enterprise',
    'IT & Creative Media'
];

// The portal saves the type in member_type; older records used membership_type.
const typeOf = (profile) => profile.member_type || profile.membership_type || '';

const filteredProfiles = computed(() => {
    return props.profiles.filter(profile => {
        const matchesSearch = profile.company_name.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
                              typeOf(profile).toLowerCase().includes(searchQuery.value.toLowerCase()) ||
                              (profile.short_description || '').toLowerCase().includes(searchQuery.value.toLowerCase());

        const matchesCategory = selectedCategories.value.length === 0 || selectedCategories.value.includes(typeOf(profile));
        const matchesSector = selectedSectors.value.length === 0 || selectedSectors.value.includes(profile.industry_sector);

        return matchesSearch && matchesCategory && matchesSector;
    });
});

// Get unique membership types sorted alphabetically
const categories = computed(() => {
    return [...new Set(props.profiles.map(typeOf).filter(Boolean))].sort();
});

// Toggle category selection
const toggleCategory = (category) => {
    const index = selectedCategories.value.indexOf(category);
    if (index > -1) {
        selectedCategories.value.splice(index, 1);
    } else {
        selectedCategories.value.push(category);
    }
};

const toggleSector = (sector) => {
    const index = selectedSectors.value.indexOf(sector);
    if (index > -1) {
        selectedSectors.value.splice(index, 1);
    } else {
        selectedSectors.value.push(sector);
    }
};

const onLogoError = (event) => {
    const fallbackSrc = '/images/member.png';
    if (event?.target && event.target.src !== fallbackSrc) {
        event.target.onerror = null;
        event.target.src = fallbackSrc;
    }
};

// Get company logo or placeholder
const getCompanyLogo = (profile) => {
    return profile.logo_url || '/images/logo.png';
};

// Get company description
const getCompanyDescription = (profile) => {
    return profile.short_description || 'Professional ' + (typeOf(profile) || 'Business') + ' services';
};

const socialConfig = {
    linkedin: {
        icon: faLinkedinIn,
        label: 'LinkedIn',
        hoverClass: 'hover:bg-[#0A66C2] hover:text-white hover:border-[#0A66C2]',
    },
    facebook: {
        icon: faFacebookF,
        label: 'Facebook',
        hoverClass: 'hover:bg-[#1877F2] hover:text-white hover:border-[#1877F2]',
    },
    x: {
        icon: faXTwitter,
        label: 'X/Twitter',
        hoverClass: 'hover:bg-black hover:text-white hover:border-black',
    },
    instagram: {
        icon: faInstagram,
        label: 'Instagram',
        hoverClass: 'hover:bg-gradient-to-br hover:from-[#F58529] hover:via-[#DD2A7B] hover:to-[#8134AF] hover:text-white hover:border-transparent',
    },
    whatsapp: {
        icon: faWhatsapp,
        label: 'WhatsApp',
        hoverClass: 'hover:bg-[#25D366] hover:text-white hover:border-[#25D366]',
    },
};

const getSocialLinks = (profile) => {
    const links = profile?.social_links;
    if (!links || typeof links !== 'object' || Array.isArray(links)) return [];

    return Object.entries(links)
        .filter(([platform, url]) => socialConfig[platform] && typeof url === 'string' && url.trim() !== '')
        .map(([platform, url]) => ({
            platform,
            url,
            ...socialConfig[platform],
        }));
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
    <Head title="Member Directory - LiVCCI" />

    <PortalOrPublicLayout title="Member Directory" v-slot="{ isPortal }">
    <div v-if="isPortal" class="py-6 sm:py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <!-- Filament Page Header & Search -->
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-gray-950">Member Directory</h1>
                    <p class="mt-1 text-sm text-gray-500">Connect with {{ profiles.length }} approved LiVCCI member businesses.</p>
                </div>
                <div class="w-full md:w-80">
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Search company, tier, or keyword..."
                        class="w-full rounded-lg border-0 bg-white text-gray-900 placeholder-gray-400 px-3.5 py-2 text-sm shadow-sm ring-1 ring-inset ring-gray-950/10 focus:ring-2 focus:ring-[#1876C3]"
                    />
                </div>
            </div>

            <!-- Filters -->
            <div class="bg-white rounded-xl ring-1 ring-gray-950/5 shadow-sm p-4 space-y-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-bold uppercase tracking-wide text-gray-500 mr-1">Sectors:</span>
                    <button
                        v-for="sector in sectors"
                        :key="sector"
                        type="button"
                        @click="toggleSector(sector)"
                        :class="[
                            'px-3 py-1 rounded-full text-xs font-semibold transition',
                            selectedSectors.includes(sector)
                                ? 'bg-[#1D2A68] text-white'
                                : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
                        ]"
                    >
                        {{ sector }}
                    </button>
                </div>
                <div v-if="categories.length > 0" class="flex flex-wrap items-center gap-2 pt-2 border-t border-gray-100">
                    <span class="text-xs font-bold uppercase tracking-wide text-gray-500 mr-1">Tiers:</span>
                    <button
                        v-for="category in categories"
                        :key="category"
                        type="button"
                        @click="toggleCategory(category)"
                        :class="[
                            'px-3 py-1 rounded-full text-xs font-semibold transition',
                            selectedCategories.includes(category)
                                ? 'bg-[#1876C3] text-white'
                                : 'bg-blue-50 text-blue-800 hover:bg-blue-100'
                        ]"
                    >
                        {{ category }}
                    </button>
                    <button
                        v-if="searchQuery || selectedSectors.length || selectedCategories.length"
                        type="button"
                        @click="searchQuery = ''; selectedSectors = []; selectedCategories = [];"
                        class="ml-auto text-xs font-semibold text-red-600 hover:underline"
                    >
                        Clear Filters
                    </button>
                </div>
            </div>

            <!-- Member Cards Grid -->
            <div v-if="filteredProfiles.length === 0" class="bg-white rounded-xl border border-gray-200 shadow-sm p-10 text-center">
                <p class="text-sm font-semibold text-gray-700">No businesses match your current filters.</p>
                <button
                    type="button"
                    @click="searchQuery = ''; selectedSectors = []; selectedCategories = [];"
                    class="mt-3 text-xs font-semibold text-[#1876C3] hover:underline"
                >
                    Reset search &amp; filters
                </button>
            </div>

            <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                <div
                    v-for="profile in filteredProfiles"
                    :key="profile.id"
                    class="bg-white rounded-xl border border-gray-200 shadow-sm hover:shadow-md transition p-5 flex flex-col justify-between"
                >
                    <div>
                        <div class="flex items-start gap-3">
                            <img
                                :src="getCompanyLogo(profile)"
                                :alt="profile.company_name"
                                @error="onLogoError"
                                class="h-12 w-12 rounded-lg object-cover border border-gray-200 flex-shrink-0 bg-gray-50"
                            />
                            <div class="min-w-0">
                                <h3 class="text-base font-bold text-gray-900 truncate">{{ profile.company_name }}</h3>
                                <p v-if="profile.industry_sector" class="text-xs font-semibold text-[#1876C3] mt-0.5">{{ profile.industry_sector }}</p>
                                <span v-if="typeOf(profile)" class="inline-block mt-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 text-[#1D2A68]">
                                    {{ typeOf(profile) }}
                                </span>
                            </div>
                        </div>

                        <p class="mt-3 text-xs text-gray-600 line-clamp-3 leading-relaxed">
                            {{ getCompanyDescription(profile) }}
                        </p>

                        <div v-if="getSocialLinks(profile).length" class="mt-3 flex items-center gap-2">
                            <a
                                v-for="social in getSocialLinks(profile)"
                                :key="social.platform"
                                :href="social.url"
                                target="_blank"
                                rel="noopener noreferrer"
                                :title="social.label"
                                class="h-7 w-7 rounded-full border border-gray-200 flex items-center justify-center text-gray-500 transition text-xs"
                                :class="social.hoverClass"
                            >
                                <FontAwesomeIcon :icon="social.icon" />
                            </a>
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-t border-gray-100 flex items-center gap-2">
                        <Link
                            :href="route('directory.show', profile.slug || profile.id)"
                            class="flex-1 text-center px-3 py-1.5 rounded-lg bg-[#1D2A68] hover:bg-[#15204f] text-white text-xs font-semibold transition"
                        >
                            View Profile
                        </Link>
                        <a
                            v-if="profile.contact_email"
                            :href="`mailto:${profile.contact_email}`"
                            class="px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-[#1876C3] text-xs font-semibold transition"
                        >
                            Contact
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div v-else class="site-public min-h-screen bg-site-canvas font-sans text-site-ink antialiased">
        <SiteHeader active="directory" />

        <PageHeader image="https://images.unsplash.com/photo-1444653614773-995cb1ef9efa?auto=format&fit=crop&w=1920&q=80" eyebrow="Connect & Collaborate" title="Member Directory"
                    description="Browse and connect with our chamber members across various sectors. Find the businesses and services you need to grow.">
            <div class="mt-8 flex max-w-2xl items-center gap-3 rounded-lg border border-white/20 bg-white px-4 shadow-lg focus-within:border-site-blue">
                <svg class="h-5 w-5 shrink-0 text-site-muted" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/></svg>
                <input v-model="searchQuery" type="search" placeholder="Search by company name or keyword..."
                       class="h-12 w-full border-0 bg-transparent p-0 text-site-ink placeholder:text-site-muted focus:ring-0">
            </div>
        </PageHeader>

        <section class="py-10 md:py-14">
            <div class="site-container grid gap-8 lg:grid-cols-[15rem_1fr]">
                <!-- FILTERS -->
                <aside class="lg:sticky lg:top-24 lg:self-start">
                    <div class="rounded-lg border border-site-line bg-white p-5">
                        <div class="flex items-center justify-between">
                            <h2 class="font-display text-base font-semibold">Filter members</h2>
                            <button v-if="selectedCategories.length || selectedSectors.length" type="button"
                                    class="text-xs font-semibold text-site-blue hover:underline"
                                    @click="selectedCategories = []; selectedSectors = []">Clear</button>
                        </div>

                        <div v-if="categories.length" class="mt-5">
                            <p class="eyebrow text-site-muted">Membership type</p>
                            <div class="mt-3 space-y-2">
                                <label v-for="category in categories" :key="category" class="flex cursor-pointer items-center gap-2.5 text-sm">
                                    <input type="checkbox" :checked="selectedCategories.includes(category)" @change="toggleCategory(category)"
                                           class="h-4 w-4 rounded border-site-line text-site-blue focus:ring-site-blue">
                                    {{ category }}
                                </label>
                            </div>
                        </div>

                        <div class="mt-6 border-t border-site-line pt-5">
                            <p class="eyebrow text-site-muted">Sector</p>
                            <div class="mt-3 space-y-2">
                                <label v-for="sector in sectors" :key="sector" class="flex cursor-pointer items-center gap-2.5 text-sm">
                                    <input type="checkbox" :checked="selectedSectors.includes(sector)" @change="toggleSector(sector)"
                                           class="h-4 w-4 rounded border-site-line text-site-blue focus:ring-site-blue">
                                    {{ sector }}
                                </label>
                            </div>
                        </div>
                    </div>
                </aside>

                <!-- RESULTS -->
                <div>
                    <p class="text-sm text-site-muted">
                        Showing <span class="font-semibold text-site-ink">{{ filteredProfiles.length }}</span>
                        of {{ profiles.length }} {{ profiles.length === 1 ? 'member' : 'members' }}
                    </p>

                    <div v-if="filteredProfiles.length === 0" class="mt-6 rounded-lg border border-dashed border-site-line bg-white px-6 py-16 text-center">
                        <p class="font-display text-lg font-semibold">No matching businesses found.</p>
                        <p class="mt-2 text-sm text-site-muted">Try adjusting your filters or search terms.</p>
                    </div>

                    <div v-else class="mt-6 grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                        <article v-for="profile in filteredProfiles" :key="profile.id"
                                 class="group flex flex-col overflow-hidden rounded-lg border border-site-line bg-white shadow-card transition-shadow hover:shadow-md">
                            <Link :href="route('directory.show', profile.slug || profile.id)" class="flex h-36 items-center justify-center border-b border-site-line bg-site-canvas">
                                <img :src="getCompanyLogo(profile)" :alt="profile.company_name" @error="onLogoError"
                                     class="h-full w-full object-contain p-5 transition-transform duration-300 group-hover:scale-105">
                            </Link>
                            <div class="flex flex-1 flex-col p-5">
                                <div class="flex flex-wrap gap-2">
                                    <span v-if="typeOf(profile)" class="rounded-base bg-site-cream px-2 py-0.5 text-[11px] font-bold uppercase tracking-wider text-site-navy">{{ typeOf(profile) }}</span>
                                    <span v-if="profile.industry_sector" class="rounded-base bg-site-canvas px-2 py-0.5 text-[11px] font-semibold text-site-muted">{{ profile.industry_sector }}</span>
                                </div>
                                <h3 class="mt-3 font-display text-lg font-semibold leading-snug">
                                    <Link :href="route('directory.show', profile.slug || profile.id)" class="hover:text-site-blue">{{ profile.company_name }}</Link>
                                </h3>
                                <p class="mt-2 line-clamp-3 flex-1 text-sm leading-relaxed text-site-muted">{{ getCompanyDescription(profile) }}</p>

                                <div v-if="getSocialLinks(profile).length" class="mt-4 flex items-center gap-2">
                                    <a v-for="social in getSocialLinks(profile)" :key="social.platform" :href="social.url"
                                       target="_blank" rel="noopener noreferrer" :title="social.label"
                                       class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-site-line text-site-navy transition-all duration-300"
                                       :class="social.hoverClass">
                                        <FontAwesomeIcon :icon="social.icon" class="h-3.5 w-3.5" />
                                    </a>
                                </div>

                                <div class="mt-5 flex gap-2 border-t border-site-line pt-4">
                                    <Link :href="route('directory.show', profile.slug || profile.id)" class="site-btn-primary !h-10 flex-1 normal-case tracking-normal">View profile</Link>
                                    <a v-if="profile.contact_email" :href="'mailto:' + profile.contact_email" class="site-btn-outline !h-10 normal-case tracking-normal">Contact</a>
                                </div>
                            </div>
                        </article>
                    </div>
                </div>
            </div>
        </section>

        <JoinBand title="Grow your business with the Chamber" text="Join LiVCCI to be listed in the directory and connect with businesses across Livingstone." cta="Join the Chamber" />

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