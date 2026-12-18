<script setup>
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import SiteHeader from '@/Components/Site/SiteHeader.vue';
import SiteFooter from '@/Components/Site/SiteFooter.vue';
import PageHeader from '@/Components/Site/PageHeader.vue';

const props = defineProps({
    documents: { type: Array, default: () => [] },
});

const search = ref('');
const category = ref('All');
const year = ref('All');

const categories = computed(() => {
    const counts = {};
    props.documents.forEach((d) => { counts[d.category] = (counts[d.category] || 0) + 1; });
    return [{ name: 'All', count: props.documents.length }, ...Object.keys(counts).sort().map((name) => ({ name, count: counts[name] }))];
});
const years = computed(() => ['All', ...[...new Set(props.documents.map((d) => d.year).filter(Boolean))].sort().reverse()]);

const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    return props.documents.filter((d) =>
        (category.value === 'All' || d.category === category.value)
        && (year.value === 'All' || d.year === year.value)
        && (!q || `${d.title} ${d.description || ''} ${d.category}`.toLowerCase().includes(q)));
});

const hasFilters = computed(() => search.value || category.value !== 'All' || year.value !== 'All');
const resetFilters = () => { search.value = ''; category.value = 'All'; year.value = 'All'; };
</script>

<template>
    <Head title="Publications - LiVCCI" />

    <div class="site-public flex min-h-screen flex-col bg-site-canvas font-sans text-site-ink antialiased">
        <SiteHeader active="publications" />

        <main class="flex-1">
            <PageHeader
                image="https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?auto=format&fit=crop&w=1920&q=80"
                eyebrow="Resources"
                title="Publications"
                description="The Chamber's governing documents, strategic plans, policies and forms, free to read and download."
            />

            <section class="py-12 md:py-16">
                <div class="site-container grid gap-8 lg:grid-cols-[260px_1fr] lg:gap-12">
                    <!-- Filters -->
                    <aside class="lg:sticky lg:top-36 lg:self-start">
                        <label for="pub-search" class="sr-only">Search publications</label>
                        <div class="relative">
                            <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-site-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
                            <input id="pub-search" v-model="search" type="search" placeholder="Search publications"
                                   class="h-11 w-full rounded-base border-site-line bg-white pl-9 pr-3 text-sm placeholder:text-site-muted focus:border-site-blue focus:ring-site-blue">
                        </div>

                        <p class="eyebrow mt-8 text-site-muted">Category</p>
                        <ul class="mt-3 space-y-1">
                            <li v-for="c in categories" :key="c.name">
                                <button type="button" @click="category = c.name"
                                        :class="['flex w-full items-center justify-between rounded-base px-3 py-2 text-sm transition-colors',
                                                 category === c.name ? 'bg-site-navy font-semibold text-white' : 'text-site-ink hover:bg-white']">
                                    <span>{{ c.name === 'All' ? 'All publications' : c.name }}</span>
                                    <span :class="['text-xs', category === c.name ? 'text-white/70' : 'text-site-muted']">{{ c.count }}</span>
                                </button>
                            </li>
                        </ul>

                        <template v-if="years.length > 2">
                            <p class="eyebrow mt-8 text-site-muted">Year</p>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <button v-for="y in years" :key="y" type="button" @click="year = y"
                                        :class="['rounded-full border px-3 py-1 text-xs font-medium transition-colors',
                                                 year === y ? 'border-site-blue bg-site-blue text-white' : 'border-site-line bg-white text-site-ink hover:border-site-ink']">
                                    {{ y }}
                                </button>
                            </div>
                        </template>
                    </aside>

                    <!-- Documents -->
                    <div>
                        <div class="mb-5 flex items-center justify-between gap-4 text-sm text-site-muted">
                            <p>{{ filtered.length }} {{ filtered.length === 1 ? 'publication' : 'publications' }}</p>
                            <button v-if="hasFilters" type="button" class="font-semibold text-site-blue hover:text-site-navy" @click="resetFilters">Clear filters</button>
                        </div>

                        <div v-if="filtered.length" class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                            <article v-for="doc in filtered" :key="doc.id"
                                     class="group flex flex-col overflow-hidden rounded-lg border border-site-line bg-white shadow-card transition-shadow duration-200 hover:shadow-md">
                                <!-- Cover -->
                                <div class="relative flex aspect-[4/3] flex-col justify-between overflow-hidden bg-gradient-to-br from-site-navy to-site-deep p-5 text-white">
                                    <img src="/images/logo-white.png" alt="" class="absolute -bottom-6 -right-6 h-32 w-auto opacity-10">
                                    <span class="w-fit rounded bg-site-gold px-2 py-0.5 text-[11px] font-bold tracking-wider text-site-ink">{{ doc.type }}</span>
                                    <p class="line-clamp-3 font-display text-lg font-bold leading-snug">{{ doc.title }}</p>
                                </div>

                                <div class="flex flex-1 flex-col p-5">
                                    <p class="text-xs font-semibold uppercase tracking-wider text-site-blue">
                                        {{ doc.category }}<span v-if="doc.date" class="text-site-muted"> · {{ doc.date }}</span>
                                    </p>
                                    <h2 class="mt-2 font-display text-base font-semibold leading-snug">{{ doc.title }}</h2>
                                    <p v-if="doc.description" class="mt-2 line-clamp-3 text-sm leading-relaxed text-site-muted">{{ doc.description }}</p>

                                    <div class="mt-auto flex items-center gap-2 pt-5">
                                        <a :href="doc.url" download class="inline-flex h-9 items-center gap-1.5 rounded-base bg-site-blue px-3 text-sm font-semibold text-white transition-colors hover:bg-site-blue-dark">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                                            Download
                                        </a>
                                        <a :href="doc.url" target="_blank" rel="noopener noreferrer" class="inline-flex h-9 items-center rounded-base border border-site-line px-3 text-sm font-medium transition-colors hover:border-site-ink">Open</a>
                                        <span v-if="doc.size" class="ml-auto text-xs text-site-muted">{{ doc.size }}</span>
                                    </div>
                                </div>
                            </article>
                        </div>

                        <div v-else class="rounded-lg border border-dashed border-site-line bg-white px-6 py-16 text-center">
                            <p class="font-display text-lg font-semibold">{{ documents.length ? 'No publications match your search' : 'No publications yet' }}</p>
                            <p class="mt-1 text-sm text-site-muted">{{ documents.length ? 'Try another word or clear the filters.' : 'Check back soon.' }}</p>
                            <button v-if="hasFilters" type="button" class="site-btn-outline mt-5 !h-10" @click="resetFilters">Clear filters</button>
                        </div>

                        <div class="mt-10 flex flex-col items-start justify-between gap-3 rounded-lg border border-site-line bg-white p-6 sm:flex-row sm:items-center">
                            <div>
                                <p class="font-semibold">Looking for something else?</p>
                                <p class="text-sm text-site-muted">Members find invoices, receipts, minutes and forms in the member portal.</p>
                            </div>
                            <a href="mailto:livcci2019@gmail.com" class="text-sm font-semibold text-site-blue hover:text-site-navy">Ask the Secretariat →</a>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <SiteFooter />
    </div>
</template>
