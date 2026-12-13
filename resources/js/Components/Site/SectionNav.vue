<script setup>
import { Link } from '@inertiajs/vue3';

// Sub-navigation for the "About" family, which shares one link in the main header.
defineProps({
    /** about | leadership | sectors | strategic-goals */
    active: { type: String, default: '' },
});

const items = [
    { key: 'about', label: 'About us', route: 'about' },
    { key: 'leadership', label: 'Leadership', route: 'leadership' },
    { key: 'sectors', label: 'Sectors', route: 'sectors' },
    { key: 'strategic-goals', label: 'Strategic Plan', route: 'strategic-goals' },
];
</script>

<template>
    <nav aria-label="About the Chamber" class="flex flex-wrap gap-2">
        <Link v-for="item in items" :key="item.key" :href="route(item.route)"
              :aria-current="active === item.key ? 'page' : undefined"
              :class="['rounded-full border px-4 py-1.5 text-sm font-semibold transition-colors',
                       active === item.key ? 'border-site-navy bg-site-navy text-white' : 'border-site-line bg-white text-site-muted hover:border-site-navy hover:text-site-ink']">
            {{ item.label }}
        </Link>
    </nav>
</template>
