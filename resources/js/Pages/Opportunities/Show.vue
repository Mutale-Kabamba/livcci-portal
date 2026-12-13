<script setup>
import SiteHeader from '@/Components/Site/SiteHeader.vue';
import SiteFooter from '@/Components/Site/SiteFooter.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    opportunity: { type: Object, required: true },
});

const paragraphs = computed(() =>
    String(props.opportunity.description || '').split(/\n\s*\n/).map((p) => p.trim()).filter(Boolean));
</script>

<template>
    <Head :title="opportunity.title" />
    <div class="site-public min-h-screen bg-site-canvas font-sans text-site-ink antialiased">
        <SiteHeader active="opportunities" />

        <section class="border-b border-site-line bg-white py-10 md:py-14">
            <div class="site-container">
                <nav class="flex items-center gap-2 text-sm text-site-muted" aria-label="Breadcrumb">
                    <Link :href="route('opportunities.index')" class="hover:text-site-blue">Opportunities</Link>
                    <span aria-hidden="true">›</span>
                    <span>{{ opportunity.type_label }}</span>
                </nav>
                <h1 class="mt-4 max-w-4xl font-display text-3xl font-bold leading-tight tracking-tight md:text-4xl">{{ opportunity.title }}</h1>
                <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-site-muted">
                    <span class="font-semibold text-site-ink">
                        <Link v-if="opportunity.business" :href="route('directory.show', opportunity.business.slug)" class="hover:text-site-blue">{{ opportunity.organisation }}</Link>
                        <template v-else>{{ opportunity.organisation }}</template>
                    </span>
                    <span v-if="opportunity.location">{{ opportunity.location }}</span>
                    <span>{{ opportunity.deadline_label ? `Closes ${opportunity.deadline_label}` : 'Open until filled' }}</span>
                    <span v-if="opportunity.closing_soon" class="rounded-base bg-red-50 px-2 py-0.5 text-[11px] font-bold uppercase tracking-wider text-red-700">Closing soon</span>
                </div>
            </div>
        </section>

        <section class="py-10 md:py-14">
            <div class="site-container grid gap-8 lg:grid-cols-[1fr_320px]">
                <article class="rounded-lg border border-site-line bg-white p-6 shadow-card md:p-8">
                    <img v-if="opportunity.image_url" :src="opportunity.image_url" :alt="opportunity.title" class="mb-6 max-h-80 w-full rounded-lg object-cover">
                    <div class="space-y-4 text-[15px] leading-relaxed">
                        <p v-for="(para, i) in paragraphs" :key="i" class="whitespace-pre-line">{{ para }}</p>
                    </div>
                </article>

                <aside class="space-y-5 lg:sticky lg:top-36 lg:self-start">
                    <div class="rounded-lg border border-site-line bg-white p-6 shadow-card">
                        <dl class="space-y-3 text-sm">
                            <div class="flex justify-between gap-4"><dt class="text-site-muted">Type</dt><dd class="font-semibold">{{ opportunity.type_label }}</dd></div>
                            <div v-if="opportunity.location" class="flex justify-between gap-4"><dt class="text-site-muted">Location</dt><dd class="text-right font-semibold">{{ opportunity.location }}</dd></div>
                            <div class="flex justify-between gap-4"><dt class="text-site-muted">Closing date</dt><dd class="font-semibold">{{ opportunity.deadline_label || 'Open' }}</dd></div>
                            <div v-if="opportunity.posted" class="flex justify-between gap-4"><dt class="text-site-muted">Posted</dt><dd class="font-semibold">{{ opportunity.posted }}</dd></div>
                        </dl>
                        <a v-if="opportunity.apply_href" :href="opportunity.apply_href" target="_blank" rel="noopener noreferrer"
                           class="site-btn-primary mt-6 w-full">{{ opportunity.apply_is_email ? 'Apply by email' : 'Apply now' }}</a>
                        <p class="mt-3 text-xs leading-relaxed text-site-muted">Applications go directly to {{ opportunity.organisation }}. LiVCCI does not handle applications.</p>
                    </div>

                    <div v-if="opportunity.business" class="flex items-center gap-4 rounded-lg border border-site-line bg-white p-5">
                        <img :src="opportunity.business.logo_url || '/images/member.png'" :alt="opportunity.business.name" class="h-12 w-12 shrink-0 rounded-base border border-site-line object-contain p-1">
                        <div class="min-w-0">
                            <p class="text-xs uppercase tracking-wider text-site-muted">Posted by</p>
                            <Link :href="route('directory.show', opportunity.business.slug)" class="block truncate font-semibold hover:text-site-blue">{{ opportunity.business.name }}</Link>
                        </div>
                    </div>

                    <Link :href="route('opportunities.index')" class="block text-sm font-semibold text-site-blue hover:underline">← All opportunities</Link>
                </aside>
            </div>
        </section>

        <SiteFooter />
    </div>
</template>
