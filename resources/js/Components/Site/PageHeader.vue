<script setup>
/**
 * Full-width photo banner used at the top of public pages (the About page style):
 * background photo with a slow zoom, navy gradient, gold eyebrow, large white title.
 * Anything in the default slot (search box, quote…) sits under the description.
 */
defineProps({
    eyebrow: { type: String, default: '' },
    title: { type: String, required: true },
    description: { type: String, default: '' },
    image: {
        type: String,
        default: 'https://images.unsplash.com/photo-1516026672322-bc52d61a55d5?auto=format&fit=crop&w=1920&q=80',
    },
});
</script>

<template>
    <section class="relative isolate flex min-h-[460px] items-end overflow-hidden bg-site-deep text-white md:min-h-[540px]">
        <img v-if="image" :src="image" alt="" class="page-hero-zoom absolute inset-0 -z-20 h-full w-full object-cover">
        <div class="absolute inset-0 -z-10 bg-gradient-to-t from-site-deep via-site-deep/70 to-site-deep/20"></div>
        <div class="site-container w-full pb-14 pt-24 text-center sm:text-left md:pb-20">
            <p v-if="eyebrow" class="eyebrow text-site-gold">{{ eyebrow }}</p>
            <h1 class="mx-auto mt-3 max-w-4xl font-display text-4xl font-bold leading-[1.1] tracking-tight sm:mx-0 sm:text-6xl">{{ title }}</h1>
            <p v-if="description" class="mx-auto mt-5 max-w-2xl text-lg text-white/80 sm:mx-0">{{ description }}</p>
            <div class="text-site-ink">
                <slot />
            </div>
        </div>
    </section>
</template>

<style scoped>
@keyframes pageHeroZoom {
    from { transform: scale(1.08); }
    to { transform: scale(1); }
}
.page-hero-zoom {
    animation: pageHeroZoom 20s ease-out forwards;
}
@media (prefers-reduced-motion: reduce) {
    .page-hero-zoom { animation: none; }
}
</style>
