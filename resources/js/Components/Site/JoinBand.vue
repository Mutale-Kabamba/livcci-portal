<script setup>
import { Link } from '@inertiajs/vue3';

/** Closing call-to-action band for public pages. */
defineProps({
    title: { type: String, default: "Join Livingstone's business community" },
    text: { type: String, default: 'Become part of the chamber and unlock opportunities for growth, networking and advocacy.' },
    cta: { type: String, default: 'Become a member' },
    href: { type: String, default: '' },
});
</script>

<template>
    <section class="py-16 md:py-24">
        <div class="site-container">
            <div class="flex flex-col items-center justify-between gap-6 rounded-lg bg-site-navy px-8 py-10 text-center text-white md:flex-row md:items-center md:px-12 md:text-left">
                <div class="max-w-2xl">
                    <h2 class="font-display text-2xl font-bold tracking-tight md:text-3xl">{{ title }}</h2>
                    <p class="mt-2 text-white/75">{{ text }}</p>
                </div>
                <Link :href="href || route('application.create')"
                      class="inline-flex h-12 shrink-0 items-center gap-2 rounded-base bg-white px-6 text-base font-semibold text-site-ink transition-colors hover:bg-site-cream">
                    {{ cta }} <span aria-hidden="true">→</span>
                </Link>
            </div>
        </div>
    </section>
</template>
