<script setup>
import SiteHeader from '@/Components/Site/SiteHeader.vue';
import SiteFooter from '@/Components/Site/SiteFooter.vue';
import PageHeader from '@/Components/Site/PageHeader.vue';
import JoinBand from '@/Components/Site/JoinBand.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { mediaUrl } from '@/utils/media';

const props = defineProps({
    upcoming: { type: Array, default: () => [] },
    past: { type: Array, default: () => [] },
});

const tab = ref('all');
const tabs = computed(() => [
    { key: 'all', label: 'All events', count: props.upcoming.length },
    { key: 'chamber', label: 'Chamber events', count: props.upcoming.filter((e) => e.kind === 'chamber').length },
    { key: 'partner', label: 'Partner events', count: props.upcoming.filter((e) => e.kind === 'partner').length },
]);
const visible = computed(() => props.upcoming.filter((e) => tab.value === 'all' || e.kind === tab.value));

const fallback = 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=900&q=70';
const day = (d) => (d ? new Date(`${d}T00:00:00`) : null);
const audienceTone = { members: 'bg-site-navy text-white', selected: 'bg-site-gold text-site-navy' };
</script>

<template>
    <Head title="Events" />
    <div class="site-public min-h-screen bg-site-canvas font-sans text-site-ink antialiased">
        <SiteHeader active="events" />

        <PageHeader image="https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=1920&q=80"
                    eyebrow="News &amp; Events" title="Events"
                    description="Business forums, trainings, networking and expos by the Chamber and its partners. Register online and get your ticket by email." />

        <section class="py-10 md:py-14">
            <div class="site-container">
                <div class="flex flex-wrap items-center gap-2">
                    <button v-for="t in tabs" :key="t.key" type="button" @click="tab = t.key"
                            :class="['rounded-full border px-4 py-1.5 text-sm font-semibold transition-colors',
                                     tab === t.key ? 'border-site-navy bg-site-navy text-white' : 'border-site-line bg-white text-site-muted hover:border-site-navy hover:text-site-ink']">
                        {{ t.label }} <span class="opacity-60">{{ t.count }}</span>
                    </button>
                    <Link :href="route('news')" class="ml-auto text-sm font-semibold text-site-blue hover:underline">News &amp; calendar →</Link>
                </div>

                <div v-if="visible.length" class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                    <Link v-for="e in visible" :key="e.slug" :href="route('events.show', e.slug)"
                          class="group flex flex-col overflow-hidden rounded-lg border border-site-line bg-white shadow-card transition-shadow hover:shadow-md">
                        <div class="relative aspect-[16/9] overflow-hidden bg-site-canvas">
                            <img :src="mediaUrl(e.image_url) || fallback" alt="" loading="lazy" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                            <div class="absolute inset-x-0 top-0 flex items-start justify-between gap-2 p-4">
                                <span class="rounded-base bg-white/95 px-2 py-0.5 text-[11px] font-bold uppercase tracking-wider text-site-blue shadow-sm">
                                    {{ e.kind === 'partner' ? 'Partner event' : (e.type || 'Chamber event') }}
                                </span>
                                <span v-if="audienceTone[e.audience]" :class="['rounded-base px-2 py-0.5 text-[11px] font-bold uppercase tracking-wider shadow-sm', audienceTone[e.audience]]">
                                    {{ e.audience === 'members' ? 'Members only' : 'By invitation' }}
                                </span>
                            </div>
                            <div v-if="day(e.date)" class="absolute bottom-3 left-4 rounded-base bg-white px-3 py-1.5 text-center shadow">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-red-600">{{ day(e.date).toLocaleDateString('en-GB', { month: 'short' }) }}</p>
                                <p class="font-display text-xl font-bold leading-none">{{ day(e.date).getDate() }}</p>
                            </div>
                        </div>
                        <div class="flex flex-1 flex-col p-6">
                            <h2 class="font-display text-lg font-semibold leading-snug transition-colors group-hover:text-site-blue">{{ e.title }}</h2>
                            <p class="mt-1 text-sm font-medium text-site-ink/80">{{ e.organiser }}</p>
                            <p class="mt-3 line-clamp-3 flex-1 text-sm leading-relaxed text-site-muted">{{ e.excerpt }}</p>
                            <div class="mt-5 space-y-1.5 border-t border-site-line pt-4 text-xs text-site-muted">
                                <p class="flex items-center gap-1.5">
                                    <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path stroke-linecap="round" d="M16 3v4M8 3v4M3 10h18"/></svg>
                                    {{ e.when }}
                                </p>
                                <p v-if="e.venue" class="flex items-center gap-1.5">
                                    <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-7-6.2-7-11.5a7 7 0 1114 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
                                    {{ e.venue }}
                                </p>
                                <div class="flex items-center pt-2">
                                    <span v-if="e.price_label" class="rounded-base bg-site-canvas px-2 py-0.5 font-bold text-site-ink">{{ e.price_label }}</span>
                                    <span class="ml-auto font-semibold text-site-blue">
                                        {{ e.kind === 'partner' ? 'Details & registration →' : (e.rsvp_open ? 'Get tickets →' : 'View event →') }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </Link>
                </div>

                <div v-else class="mt-8 rounded-lg border border-dashed border-site-line bg-white px-6 py-16 text-center">
                    <p class="font-display text-xl font-semibold">No upcoming events right now</p>
                    <p class="mt-2 text-site-muted">New events are announced here and in the <Link :href="route('news')" class="font-semibold text-site-blue hover:underline">news</Link>.</p>
                </div>

                <div v-if="past.length" class="mt-16">
                    <p class="eyebrow text-site-blue">Recent events</p>
                    <div class="mt-4 divide-y divide-site-line rounded-lg border border-site-line bg-white">
                        <Link v-for="e in past" :key="e.slug" :href="route('events.show', e.slug)"
                              class="flex flex-wrap items-center gap-x-4 gap-y-1 px-5 py-4 transition-colors hover:bg-site-canvas">
                            <span class="w-32 shrink-0 text-sm text-site-muted">{{ day(e.date)?.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }) }}</span>
                            <span class="font-semibold">{{ e.title }}</span>
                            <span class="ml-auto text-xs text-site-muted">{{ e.organiser }}</span>
                        </Link>
                    </div>
                </div>
            </div>
        </section>

        <JoinBand />
        <SiteFooter />
    </div>
</template>
