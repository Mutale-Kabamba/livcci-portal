<script setup>
import SiteHeader from '@/Components/Site/SiteHeader.vue';
import SiteFooter from '@/Components/Site/SiteFooter.vue';
import JoinBand from '@/Components/Site/JoinBand.vue';
import PageHeader from '@/Components/Site/PageHeader.vue';
import EventCalendar from '@/Components/Site/EventCalendar.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ref, computed, onMounted, onUnmounted } from 'vue';
import PortalOrPublicLayout from '@/Layouts/PortalOrPublicLayout.vue';
import { mediaUrl } from '@/utils/media';

const props = defineProps({
    events: Array
});

const selectedCategory = ref('All Updates');
const selectedDay = ref(null);

const categoryOptions = [
    'All Updates',
    'Meeting',
    'Workshop',
    'Expo',
    'News',
];

const analyticalCategories = ['Advocacy', 'Member Spotlights', 'Market Reports', 'Event Summaries'];

const isFutureEvent = (event) => {
    if (!event?.event_date) return false;
    const eventDate = new Date(event.event_date);
    const now = new Date();
    eventDate.setHours(23, 59, 59, 999);
    return eventDate >= now;
};

const inferCategory = (event) => {
    const explicitCategory = event?.category;
    if (explicitCategory && analyticalCategories.includes(explicitCategory)) {
        return explicitCategory;
    }

    const text = `${event?.title || ''} ${event?.description || ''}`.toLowerCase();

    if (text.includes('policy') || text.includes('advocacy') || text.includes('concession') || text.includes('regulation')) {
        return 'Advocacy';
    }

    if (text.includes('spotlight') || text.includes('member profile') || text.includes('member of the week')) {
        return 'Member Spotlights';
    }

    if (text.includes('market') || text.includes('report') || text.includes('data') || text.includes('insight')) {
        return 'Market Reports';
    }

    return 'Event Summaries';
};

const normalizedEvents = computed(() => {
    const rows = Array.isArray(props.events) ? props.events : [];
    return rows.map((event) => ({
        ...event,
        isUpcoming: isFutureEvent(event),
        contentType: isFutureEvent(event) ? 'Event' : 'News',
        category: inferCategory(event),
    }));
});

const getEventTags = (event) => {
    const raw = event?.tags ?? event?.tag ?? [];

    if (Array.isArray(raw)) {
        return raw.map((tag) => String(tag).trim().toLowerCase()).filter(Boolean);
    }

    if (typeof raw === 'string') {
        return raw
            .split(',')
            .map((tag) => tag.trim().toLowerCase())
            .filter(Boolean);
    }

    return [];
};

const hasUpdateTag = (event) => {
    return getEventTags(event).includes('update');
};

const isSidebarEligibleEvent = (event) => {
    const eventType = String(event?.type || '').toLowerCase();
    if (eventType === 'meeting' || eventType === 'workshop' || eventType === 'expo') {
        return true;
    }

    const text = `${event?.title || ''} ${event?.description || ''}`.toLowerCase();
    return /\b(meeting|workshop|expo)\b/.test(text);
};

const filteredEvents = computed(() => {
    if (selectedCategory.value === 'All Updates') {
        return normalizedEvents.value;
    }

    return normalizedEvents.value.filter((event) => {
        return String(event?.type || '').toLowerCase() === selectedCategory.value.toLowerCase();
    });
});

const upcomingEvents = computed(() => {
    return normalizedEvents.value
        .filter((event) => {
            if (!event.isUpcoming || !isSidebarEligibleEvent(event)) {
                return false;
            }

            const tags = getEventTags(event);
            // The current publication portal schema has no tags column,
            // so default to upcoming meetings/workshops/expos when tags are absent.
            return tags.length === 0 || tags.includes('update');
        })
        .sort((a, b) => new Date(a.event_date) - new Date(b.event_date))
        .slice(0, 6);
});

const formatSidebarDate = (date) => {
    if (!date) return { day: '--', month: '---' };
    const d = new Date(date);
    return {
        day: d.toLocaleDateString('en-US', { day: '2-digit' }),
        month: d.toLocaleDateString('en-US', { month: 'short' }).toUpperCase(),
    };
};

const mediaMentions = [
    { name: 'Lusaka Times', link: 'https://www.lusakatimes.com/' },
    { name: 'ZNBC', link: 'https://znbc.co.zm/' },
    { name: 'Times of Zambia', link: 'https://www.times.co.zm/' },
    { name: 'Daily Mail Zambia', link: 'https://www.daily-mail.co.zm/' },
];

const parseTradeValue = (text) => {
    if (!text) return 0;
    const normalized = String(text).replace(/\s+/g, ' ').toUpperCase();

    let total = 0;

    // Matches values like K2.5M, ZMW 2500000, 2.5 million
    const matches = normalized.matchAll(/(?:K|ZMW|KWACHA)?\s*([0-9]+(?:[.,][0-9]+)?)\s*(M|MILLION)?/g);
    for (const match of matches) {
        const numeric = Number.parseFloat(String(match[1]).replace(',', '.'));
        if (Number.isNaN(numeric) || numeric <= 0) continue;

        const isMillion = Boolean(match[2]);
        total += isMillion ? numeric * 1_000_000 : numeric;
    }

    return total;
};

const formatKwacha = (amount) => {
    if (amount >= 1_000_000) {
        const millions = (amount / 1_000_000).toFixed(1).replace('.0', '');
        return `K${millions}M+`;
    }

    if (amount >= 1_000) {
        const thousands = Math.round(amount / 1_000);
        return `K${thousands}K+`;
    }

    return amount > 0 ? `K${Math.round(amount)}+` : 'K0';
};

const advocacyStats = computed(() => {
    const now = new Date();
    const currentYear = now.getFullYear();

    const advocacyEvents = normalizedEvents.value.filter((event) => event.category === 'Advocacy');

    const policyWins = advocacyEvents.filter((event) => {
        const text = `${event?.title || ''} ${event?.description || ''}`.toLowerCase();
        return /(win|won|approved|adopted|concession|policy change|milestone|secured)/.test(text);
    }).length || advocacyEvents.length;

    const tradeValue = advocacyEvents.reduce((sum, event) => {
        const text = `${event?.title || ''} ${event?.description || ''}`;
        return sum + parseTradeValue(text);
    }, 0);

    const stakeholderMeetings = normalizedEvents.value.filter((event) => {
        if (!event?.event_date) return false;
        const d = new Date(event.event_date);
        const isSameMonth = d.getFullYear() === now.getFullYear() && d.getMonth() === now.getMonth();
        if (!isSameMonth) return false;

        const text = `${event?.title || ''} ${event?.description || ''}`.toLowerCase();
        return String(event?.type || '').toLowerCase() === 'meeting' || /(stakeholder|roundtable|consultation|dialogue|engagement)/.test(text);
    }).length;

    return [
        { label: `Policy Wins in ${currentYear}`, value: String(policyWins) },
        { label: 'Trade Value Impacted', value: formatKwacha(tradeValue) },
        { label: 'Stakeholder Meetings this month', value: String(stakeholderMeetings) },
    ];
});

// Public grid: category pills plus the day picked on the calendar.
const visibleEvents = computed(() => selectedDay.value
    ? filteredEvents.value.filter((event) => String(event.event_date || '').slice(0, 10) === selectedDay.value)
    : filteredEvents.value);

// Newest item is featured; the rest fill the grid.
const featuredEvent = computed(() => filteredEvents.value[0] || null);
const otherEvents = computed(() => filteredEvents.value.slice(1));

const page = usePage();
const isLoggedIn = computed(() => Boolean(page.props?.auth?.user));
const isAdminUser = computed(() => { const p = page.props?.auth?.permissions || {}; return Boolean(p.is_super_admin||p.can_manage_finance||p.can_manage_content||p.can_manage_members||p.can_view_reports||p.can_manage_accounts); });

// Scroll animation state
const scrollY = ref(0);

// Handle scroll events
const handleScroll = () => {
    scrollY.value = window.scrollY;
};

// Format date for display
const formatDate = (date) => {
    if (!date) return '';
    return new Date(date).toLocaleDateString('en-GB', {
        year: 'numeric', 
        month: 'long', 
        day: 'numeric' 
    });
};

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

const getEventCardClass = (type) => {
    const styles = {
        Meeting: 'border-blue-200 hover:border-blue-400 hover:shadow-blue-100/60',
        Workshop: 'border-purple-200 hover:border-purple-400 hover:shadow-purple-100/60',
        Expo: 'border-green-200 hover:border-green-400 hover:shadow-green-100/60',
        News: 'border-orange-200 hover:border-orange-400 hover:shadow-orange-100/60',
    };
    return styles[type] || 'border-gray-200 hover:border-gray-300';
};

const getEventDateBarClass = (type) => {
    const styles = {
        Meeting: 'bg-blue-600 text-white',
        Workshop: 'bg-purple-600 text-white',
        Expo: 'bg-green-600 text-white',
        News: 'bg-orange-500 text-white',
    };
    return styles[type] || 'bg-[#F4B223] text-[#1D2A68]';
};

const getFilterPillClass = (category) => {
    const selected = selectedCategory.value === category;

    if (category === 'All Updates') {
        return selected
            ? 'bg-[#1D2A68] text-white border-[#1D2A68]'
            : 'bg-white text-[#1D2A68] border-gray-300 hover:border-[#1D2A68]';
    }

    const selectedMap = {
        Meeting: 'bg-blue-600 text-white border-blue-600',
        Workshop: 'bg-purple-600 text-white border-purple-600',
        Expo: 'bg-green-600 text-white border-green-600',
        News: 'bg-orange-500 text-white border-orange-500',
    };

    const unselectedMap = {
        Meeting: 'bg-blue-50 text-blue-700 border-blue-200 hover:border-blue-400',
        Workshop: 'bg-purple-50 text-purple-700 border-purple-200 hover:border-purple-400',
        Expo: 'bg-green-50 text-green-700 border-green-200 hover:border-green-400',
        News: 'bg-orange-50 text-orange-700 border-orange-200 hover:border-orange-400',
    };

    return selected ? selectedMap[category] : unselectedMap[category];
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
    <Head title="News & Events - LiVCCI" />

    <PortalOrPublicLayout title="News & Events" v-slot="{ isPortal }">
    <div v-if="isPortal" class="py-6 sm:py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <!-- Filament Page Header -->
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-gray-950">News &amp; Events</h1>
                <p class="mt-1 text-sm text-gray-500">Stay informed on upcoming chamber meetings, workshops, expos, and announcements.</p>
            </div>

            <!-- Category Filter Bar -->
            <div class="bg-white rounded-xl ring-1 ring-gray-950/5 shadow-sm p-2.5 flex flex-wrap gap-1.5">
                <button
                    v-for="cat in categoryOptions"
                    :key="cat"
                    type="button"
                    @click="selectedCategory = cat"
                    :class="[
                        'px-3.5 py-1.5 rounded-lg text-xs font-semibold transition',
                        selectedCategory === cat
                            ? 'bg-[#1D2A68] text-white'
                            : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
                    ]"
                >
                    {{ cat }}
                </button>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Updates Feed -->
                <div class="lg:col-span-2 space-y-4">
                    <div v-if="filteredEvents.length === 0" class="bg-white rounded-xl border border-gray-200 shadow-sm p-8 text-center text-sm text-gray-500">
                        No updates found in this category.
                    </div>
                    <div
                        v-for="item in filteredEvents"
                        :key="item.id"
                        class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden hover:shadow-md transition"
                    >
                        <div class="p-5">
                            <div class="flex flex-wrap items-center gap-2 mb-2">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-[#1876C3]">
                                    {{ item.type || item.contentType }}
                                </span>
                                <span v-if="item.event_date" class="text-xs text-gray-500 font-medium">
                                    {{ new Date(item.event_date).toLocaleDateString('en-ZM', { day: 'numeric', month: 'short', year: 'numeric' }) }}
                                </span>
                            </div>
                            <h3 class="text-base font-bold text-gray-900">{{ item.title }}</h3>
                            <p v-if="item.description" class="mt-2 text-sm text-gray-600 leading-relaxed">{{ item.description }}</p>
                            <div class="mt-3 flex flex-wrap items-center gap-4 text-xs text-gray-500">
                                <span v-if="item.location"><strong>Location:</strong> {{ item.location }}</span>
                                <a
                                    v-if="item.external_link"
                                    :href="item.external_link"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="text-[#1876C3] font-semibold hover:underline"
                                >
                                    Learn More →
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Upcoming Events Sidebar -->
                <div class="space-y-4">
                    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                        <h2 class="text-xs font-bold uppercase tracking-wide text-gray-500 mb-4">Upcoming Schedule</h2>
                        <div v-if="upcomingEvents.length === 0" class="text-xs text-gray-500">
                            No upcoming events scheduled at the moment.
                        </div>
                        <div v-else class="space-y-3">
                            <div v-for="ev in upcomingEvents" :key="ev.id" class="flex items-start gap-3 pb-3 border-b border-gray-100 last:border-0 last:pb-0">
                                <div class="w-11 text-center bg-[#1D2A68] text-white rounded-lg py-1 px-1.5 flex-shrink-0">
                                    <p class="text-sm font-extrabold leading-none">{{ formatSidebarDate(ev.event_date).day }}</p>
                                    <p class="text-[10px] uppercase font-semibold">{{ formatSidebarDate(ev.event_date).month }}</p>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-gray-900 leading-snug">{{ ev.title }}</p>
                                    <p class="text-[11px] text-[#1876C3] font-semibold mt-0.5">{{ ev.type }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div v-else class="site-public min-h-screen bg-site-canvas font-sans text-site-ink antialiased flex flex-col">

        <SiteHeader active="news" />

        <PageHeader image="https://images.unsplash.com/photo-1504711434969-e33886168f5c?auto=format&fit=crop&w=1920&q=80" eyebrow="Publications & News" title="News"
                    description="Updates from the chamber, its members and the Livingstone business community." />

        <section class="py-12 md:py-16">
            <div class="site-container grid gap-8 lg:grid-cols-[1fr_320px]">
              <div>
                <div class="flex flex-wrap gap-2">
                    <button v-for="category in categoryOptions" :key="category" type="button" @click="selectedCategory = category"
                            :class="['rounded-full border px-4 py-1.5 text-sm font-semibold transition-colors',
                                     selectedCategory === category ? 'border-site-navy bg-site-navy text-white' : 'border-site-line bg-white text-site-muted hover:border-site-navy hover:text-site-ink']">
                        {{ category === 'All Updates' ? 'All' : category }}
                    </button>
                </div>

                <div v-if="selectedDay" class="mt-6 flex items-center justify-between gap-3 rounded-lg border border-site-line bg-white px-4 py-3 text-sm">
                    <span>Showing items on <strong>{{ formatDate(selectedDay) }}</strong></span>
                    <button type="button" class="font-semibold text-site-blue hover:underline" @click="selectedDay = null">Show all</button>
                </div>

                <div v-if="visibleEvents.length" class="mt-8 grid gap-6 sm:grid-cols-2">
                    <Link v-for="event in visibleEvents" :key="event.id" :href="route('news.show', event.slug)"
                          class="group flex flex-col overflow-hidden rounded-lg border border-site-line bg-white shadow-card transition-shadow hover:shadow-md">
                        <div class="aspect-[16/9] overflow-hidden bg-site-line">
                            <img v-if="event.image_url" :src="mediaUrl(event.image_url)" :alt="event.title" loading="lazy"
                                 class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                            <div v-else class="flex h-full w-full items-center justify-center bg-gradient-to-br from-site-navy to-site-blue">
                                <img src="/images/logo-white.png" alt="" class="h-14 w-auto opacity-40">
                            </div>
                        </div>
                        <div class="flex flex-1 flex-col p-5">
                            <p class="flex flex-wrap items-center gap-x-2 text-sm text-site-muted">
                                {{ formatDate(event.event_date) }}
                                <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-site-blue">{{ event.type || 'News' }}</span>
                                <span v-if="event.isUpcoming" class="text-[11px] font-bold uppercase tracking-[0.14em] text-site-gold-dark">Upcoming</span>
                            </p>
                            <h2 class="mt-2 line-clamp-2 font-display text-lg font-semibold leading-snug transition-colors group-hover:text-site-blue">{{ event.title }}</h2>
                            <p class="mt-2 line-clamp-3 flex-1 text-sm leading-relaxed text-site-muted">{{ event.description }}</p>
                            <span class="mt-4 text-sm font-semibold text-site-blue">Read more <span class="inline-block transition-transform group-hover:translate-x-1">→</span></span>
                        </div>
                    </Link>
                </div>

                <div v-else class="mt-8 rounded-lg border border-dashed border-site-line bg-white px-6 py-16 text-center">
                    <p class="font-display text-lg font-semibold">No news here yet</p>
                    <p class="mt-1 text-sm text-site-muted">Try another filter or check back soon.</p>
                </div>
              </div>

                <aside class="lg:sticky lg:top-36 lg:self-start">
                    <EventCalendar :events="normalizedEvents" :selected="selectedDay" @select="(day) => { selectedDay = day; if (day) selectedCategory = 'All Updates'; }" />
                </aside>
            </div>
        </section>

        <JoinBand />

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