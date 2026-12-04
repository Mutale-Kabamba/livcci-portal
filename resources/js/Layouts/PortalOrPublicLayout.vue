<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    title: { type: String, default: '' },
    backHref: { type: String, default: '' },
    backLabel: { type: String, default: '← Back to Dashboard' },
});

const page = usePage();

const isPortal = computed(() => {
    if (!page.props?.auth?.user) return false;
    const url = page.url || '';
    const query = url.includes('?') ? url.split('?')[1] : '';
    return new URLSearchParams(query).get('portal') === '1';
});

const resolvedBackHref = computed(() => props.backHref || route('dashboard'));
</script>

<template>
    <AuthenticatedLayout v-if="isPortal">
        <template v-if="title" #header>
            <div class="flex items-center justify-between gap-4">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ title }}</h2>
                <Link :href="resolvedBackHref" class="text-sm font-semibold text-[#1876C3] hover:text-[#1D2A68] transition">
                    {{ backLabel }}
                </Link>
            </div>
        </template>
        <slot :isPortal="true" />
    </AuthenticatedLayout>
    <slot v-else :isPortal="false" />
</template>
