<script setup>
/** Short page header used on inner public pages: eyebrow, title, optional description. */
defineProps({
    eyebrow: { type: String, default: '' },
    title: { type: String, required: true },
    description: { type: String, default: '' },
});
</script>

<template>
    <section class="border-b border-site-line bg-white py-12 md:py-16">
        <div class="site-container">
            <!-- Optional sub-navigation shown above the title, e.g. SectionNav. -->
            <div v-if="$slots.top" class="mb-8"><slot name="top" /></div>
            <p v-if="eyebrow" class="eyebrow text-site-blue">{{ eyebrow }}</p>
            <h1 class="mt-2 font-display text-3xl font-bold tracking-tight md:text-4xl">{{ title }}</h1>
            <p v-if="description" class="mt-3 max-w-3xl text-base leading-relaxed text-site-muted md:text-lg">{{ description }}</p>
            <slot />
        </div>
    </section>
</template>
