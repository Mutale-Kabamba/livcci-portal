<script setup>
import SiteHeader from '@/Components/Site/SiteHeader.vue';
import SiteFooter from '@/Components/Site/SiteFooter.vue';
import JoinBand from '@/Components/Site/JoinBand.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { mediaUrl } from '@/utils/media';

const props = defineProps({
    event: { type: Object, required: true },
    related: { type: Array, default: () => [] },
});

const formatDate = (value, opts = { day: 'numeric', month: 'long', year: 'numeric' }) =>
    value ? new Date(`${value}T00:00:00`).toLocaleDateString('en-GB', opts) : '';

const dateLabel = computed(() => {
    const { event_date: start, event_end_date: end } = props.event;
    if (!start) return '';
    if (!end || end === start) return formatDate(start, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    return `${formatDate(start)} – ${formatDate(end)}`;
});

const paragraphs = computed(() =>
    String(props.event.description || '').split(/\n\s*\n/).map((p) => p.trim()).filter(Boolean));

const isEvent = computed(() => props.event.type !== 'News');

const copied = ref(false);
const shareUrl = computed(() => (typeof window !== 'undefined' ? window.location.href : ''));
const share = async () => {
    try {
        if (navigator.share) {
            await navigator.share({ title: props.event.title, url: shareUrl.value });
            return;
        }
        await navigator.clipboard.writeText(shareUrl.value);
        copied.value = true;
        setTimeout(() => (copied.value = false), 2000);
    } catch {
        /* user cancelled */
    }
};
const whatsappHref = computed(() => `https://wa.me/?text=${encodeURIComponent(`${props.event.title} ${shareUrl.value}`)}`);
const facebookHref = computed(() => `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(shareUrl.value)}`);
const linkedinHref = computed(() => `https://www.linkedin.com/sharing/share-offsite/?url=${encodeURIComponent(shareUrl.value)}`);
</script>

<template>
    <Head :title="event.title" />
    <div class="site-public min-h-screen bg-site-canvas font-sans text-site-ink antialiased">
        <SiteHeader active="news" />

        <section class="border-b border-site-line bg-white py-10 md:py-14">
            <div class="site-container">
                <nav class="flex items-center gap-2 text-sm text-site-muted" aria-label="Breadcrumb">
                    <Link :href="route('news')" class="hover:text-site-blue">News &amp; Events</Link>
                    <span aria-hidden="true">›</span>
                    <span>{{ event.type }}</span>
                </nav>
                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <span class="rounded-base bg-site-blue/10 px-2.5 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-site-blue">{{ event.type }}</span>
                    <span v-if="event.is_upcoming" class="rounded-base bg-site-gold/15 px-2.5 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-site-gold-dark">Upcoming</span>
                </div>
                <h1 class="mt-3 max-w-4xl font-display text-3xl font-bold leading-tight tracking-tight md:text-4xl">{{ event.title }}</h1>
                <p v-if="dateLabel" class="mt-3 text-site-muted">{{ dateLabel }}</p>
            </div>
        </section>

        <section class="py-10 md:py-14">
            <div class="site-container grid gap-10 lg:grid-cols-[1fr_320px]">
                <article>
                    <div v-if="event.image_url" class="overflow-hidden rounded-xl border border-site-line bg-site-line">
                        <img :src="mediaUrl(event.image_url)" :alt="event.title" class="max-h-[560px] w-full object-cover">
                    </div>
                    <div class="mt-8 max-w-3xl space-y-5 text-[17px] leading-relaxed">
                        <p v-for="(p, i) in paragraphs" :key="i" class="whitespace-pre-line">{{ p }}</p>
                    </div>
                    <div class="mt-10 border-t border-site-line pt-6">
                        <Link :href="route('news')" class="text-sm font-semibold text-site-blue hover:underline">← Back to News &amp; Events</Link>
                    </div>
                </article>

                <aside class="flex flex-col gap-4 lg:sticky lg:top-36 lg:self-start">
                    <div class="rounded-xl border border-site-line bg-white p-6 shadow-card">
                        <p class="eyebrow text-site-blue">{{ isEvent ? 'Event details' : 'Details' }}</p>
                        <dl class="mt-4 space-y-4 text-sm">
                            <div v-if="event.event_date">
                                <dt class="text-xs font-semibold uppercase tracking-wider text-site-muted">{{ isEvent ? 'When' : 'Published' }}</dt>
                                <dd class="mt-1 font-semibold">{{ dateLabel }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wider text-site-muted">Category</dt>
                                <dd class="mt-1 font-semibold">{{ event.type }}</dd>
                            </div>
                        </dl>
                        <a v-if="event.external_link" :href="event.external_link" target="_blank" rel="noopener noreferrer"
                           class="site-btn-primary mt-6 !h-11 w-full justify-center">
                            {{ isEvent && event.is_upcoming ? 'Register / more info' : 'More information' }}
                        </a>
                    </div>

                    <div class="rounded-xl border border-site-line bg-white p-6">
                        <p class="text-xs font-bold uppercase tracking-wider text-site-muted">Share</p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <a :href="whatsappHref" target="_blank" rel="noopener noreferrer" class="rounded-base border border-site-line px-3 py-1.5 text-sm font-semibold hover:border-site-blue hover:text-site-blue">WhatsApp</a>
                            <a :href="facebookHref" target="_blank" rel="noopener noreferrer" class="rounded-base border border-site-line px-3 py-1.5 text-sm font-semibold hover:border-site-blue hover:text-site-blue">Facebook</a>
                            <a :href="linkedinHref" target="_blank" rel="noopener noreferrer" class="rounded-base border border-site-line px-3 py-1.5 text-sm font-semibold hover:border-site-blue hover:text-site-blue">LinkedIn</a>
                            <button type="button" class="rounded-base border border-site-line px-3 py-1.5 text-sm font-semibold hover:border-site-blue hover:text-site-blue" @click="share">
                                {{ copied ? 'Link copied' : 'Copy link' }}
                            </button>
                        </div>
                    </div>
                </aside>
            </div>
        </section>

        <section v-if="related.length" class="border-t border-site-line bg-white py-14">
            <div class="site-container">
                <p class="eyebrow text-site-blue">Keep reading</p>
                <h2 class="mt-2 font-display text-2xl font-bold tracking-tight">More news &amp; events</h2>
                <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <Link v-for="item in related" :key="item.id" :href="route('news.show', item.slug)"
                          class="group flex flex-col overflow-hidden rounded-lg border border-site-line bg-white shadow-card transition-shadow hover:shadow-md">
                        <div class="aspect-[16/9] overflow-hidden bg-site-line">
                            <img v-if="item.image_url" :src="mediaUrl(item.image_url)" :alt="item.title" loading="lazy"
                                 class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                            <div v-else class="flex h-full w-full items-center justify-center bg-gradient-to-br from-site-navy to-site-blue">
                                <img src="/images/logo-white.png" alt="" class="h-12 w-auto opacity-40">
                            </div>
                        </div>
                        <div class="p-5">
                            <p class="flex flex-wrap items-center gap-x-2 text-sm text-site-muted">
                                {{ formatDate(item.event_date) }}
                                <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-site-blue">{{ item.type }}</span>
                            </p>
                            <h3 class="mt-2 line-clamp-2 font-display text-lg font-semibold leading-snug group-hover:text-site-blue">{{ item.title }}</h3>
                        </div>
                    </Link>
                </div>
            </div>
        </section>

        <JoinBand />
        <SiteFooter />
    </div>
</template>
