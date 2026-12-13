<script setup>
import SiteHeader from '@/Components/Site/SiteHeader.vue';
import SiteFooter from '@/Components/Site/SiteFooter.vue';
import PageHeader from '@/Components/Site/PageHeader.vue';
import JoinBand from '@/Components/Site/JoinBand.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    opportunities: { type: Array, default: () => [] },
    types: { type: Object, default: () => ({}) },
});

const selectedType = ref('all');
const search = ref('');

// Only show filter pills for types that have posts.
const typeOptions = computed(() => {
    const present = new Set(props.opportunities.map((o) => o.type));
    return Object.entries(props.types).filter(([key]) => present.has(key));
});
const countOf = (type) => props.opportunities.filter((o) => o.type === type).length;

const visible = computed(() => {
    const q = search.value.trim().toLowerCase();
    return props.opportunities.filter((o) =>
        (selectedType.value === 'all' || o.type === selectedType.value)
        && (!q || `${o.title} ${o.organisation} ${o.location || ''} ${o.excerpt}`.toLowerCase().includes(q)));
});

// Over a photo the badge is white; keep only the type's text colour.
const typeText = (type) => (typeTone[type] || typeTone.other).split(' ').find((c) => c.startsWith('text-'));

const typeTone = {
    job: 'bg-site-blue/10 text-site-blue',
    internship: 'bg-emerald-50 text-emerald-700',
    scholarship: 'bg-site-cream text-site-navy',
    training: 'bg-violet-50 text-violet-700',
    tender: 'bg-orange-50 text-orange-700',
    graduate_program: 'bg-emerald-50 text-emerald-700',
    fellowship: 'bg-site-cream text-site-navy',
    grant: 'bg-amber-50 text-amber-800',
    event: 'bg-pink-50 text-pink-700',
    consultancy: 'bg-sky-50 text-sky-800',
    other: 'bg-site-canvas text-site-muted',
};
</script>

<template>
    <Head title="Opportunities" />
    <div class="site-public min-h-screen bg-site-canvas font-sans text-site-ink antialiased">
        <SiteHeader active="opportunities" />

        <PageHeader image="https://images.unsplash.com/photo-1521737604893-d14cc237f11d?auto=format&fit=crop&w=1920&q=80" eyebrow="Publications" title="Opportunities"
                    description="Jobs, internships, scholarships, training and tenders from the Chamber and its member businesses.">
            <div class="mt-8 flex max-w-2xl items-center gap-3 rounded-lg border border-white/20 bg-white px-4 shadow-lg focus-within:border-site-blue">
                <svg class="h-5 w-5 shrink-0 text-site-muted" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/></svg>
                <input v-model="search" type="search" placeholder="Search by role, organisation or place..."
                       class="h-12 w-full border-0 bg-transparent p-0 text-site-ink placeholder:text-site-muted focus:ring-0">
            </div>
        </PageHeader>

        <section class="py-10 md:py-14">
            <div class="site-container">
                <p class="mb-6 text-sm text-site-muted">
                    Already applied? <Link :href="route('opportunities.track')" class="font-semibold text-site-blue hover:underline">Track your application</Link>
                </p>
                <div v-if="typeOptions.length > 1" class="flex flex-wrap gap-2">
                    <button type="button" @click="selectedType = 'all'"
                            :class="['rounded-full border px-4 py-1.5 text-sm font-semibold transition-colors',
                                     selectedType === 'all' ? 'border-site-navy bg-site-navy text-white' : 'border-site-line bg-white text-site-muted hover:border-site-navy hover:text-site-ink']">
                        All <span class="opacity-60">{{ opportunities.length }}</span>
                    </button>
                    <button v-for="[key, label] in typeOptions" :key="key" type="button" @click="selectedType = key"
                            :class="['rounded-full border px-4 py-1.5 text-sm font-semibold transition-colors',
                                     selectedType === key ? 'border-site-navy bg-site-navy text-white' : 'border-site-line bg-white text-site-muted hover:border-site-navy hover:text-site-ink']">
                        {{ label }} <span class="opacity-60">{{ countOf(key) }}</span>
                    </button>
                </div>

                <div v-if="visible.length" class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                    <Link v-for="o in visible" :key="o.slug" :href="route('opportunities.show', o.slug)"
                          class="group flex flex-col overflow-hidden rounded-lg border border-site-line bg-white shadow-card transition-shadow hover:shadow-md">
                        <div class="relative aspect-[16/9] overflow-hidden bg-site-canvas">
                            <img :src="o.image_url" :alt="''" loading="lazy" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                            <div class="absolute inset-x-0 top-0 flex items-start justify-between gap-3 p-4">
                                <span :class="['rounded-base bg-white/95 px-2 py-0.5 text-[11px] font-bold uppercase tracking-wider shadow-sm', typeText(o.type)]">{{ o.type_label }}</span>
                                <span v-if="o.closing_soon" class="rounded-base bg-red-600 px-2 py-0.5 text-[11px] font-bold uppercase tracking-wider text-white shadow-sm">Closing soon</span>
                            </div>
                            <img v-if="o.business?.logo_url" :src="o.business.logo_url" :alt="o.business.name"
                                 class="absolute bottom-0 left-6 h-12 w-12 translate-y-1/2 rounded-base border border-site-line bg-white object-contain p-1 shadow-sm">
                        </div>
                        <div class="flex flex-1 flex-col p-6" :class="o.business?.logo_url ? 'pt-9' : ''">
                        <h2 class="font-display text-lg font-semibold leading-snug transition-colors group-hover:text-site-blue">{{ o.title }}</h2>
                        <p class="mt-1 text-sm font-medium text-site-ink/80">{{ o.organisation }}</p>
                        <p class="mt-3 line-clamp-3 flex-1 text-sm leading-relaxed text-site-muted">{{ o.excerpt }}</p>
                        <div class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-site-line pt-4 text-xs text-site-muted">
                            <span v-if="o.location" class="inline-flex items-center gap-1">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-7-6.2-7-11.5a7 7 0 1114 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
                                {{ o.location }}
                            </span>
                            <span class="inline-flex items-center gap-1">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path stroke-linecap="round" d="M16 3v4M8 3v4M3 10h18"/></svg>
                                {{ o.deadline_label ? `Closes ${o.deadline_label}` : 'Open until filled' }}
                            </span>
                            <span class="ml-auto font-semibold text-site-blue">View details →</span>
                        </div>
                        </div>
                    </Link>
                </div>

                <div v-else class="mt-8 rounded-lg border border-dashed border-site-line bg-white px-6 py-16 text-center">
                    <p class="font-display text-lg font-semibold">{{ opportunities.length ? 'No matching opportunities' : 'No open opportunities right now' }}</p>
                    <p class="mt-1 text-sm text-site-muted">{{ opportunities.length ? 'Try another filter or search term.' : 'New jobs, internships and scholarships are posted here. Check back soon.' }}</p>
                </div>
            </div>
        </section>

        <JoinBand title="Have an opening to share?"
                  text="Chamber members can post jobs, internships and scholarships from the member portal. The Secretariat reviews each post before it goes live."
                  cta="Post an opportunity" href="/dashboard/job-listings/create" />

        <SiteFooter />
    </div>
</template>
