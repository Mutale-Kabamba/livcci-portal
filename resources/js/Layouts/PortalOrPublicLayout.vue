<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { ChevronRight } from 'lucide-vue-next';

const props = defineProps({
    title: { type: String, default: '' },
    backHref: { type: String, default: '' },
    backLabel: { type: String, default: 'Dashboard' },
});

const page = usePage();

const isPortal = computed(() => {
    if (!page.props?.auth?.user) return false;
    const url = page.url || '';
    const query = url.includes('?') ? url.split('?')[1] : '';
    return new URLSearchParams(query).get('portal') === '1';
});

const resolvedBackHref = computed(() => props.backHref || route('dashboard'));
const cleanBackLabel = computed(() => props.backLabel.replace(/^←\s*Back to\s*/i, '').replace(/^←\s*/, ''));
</script>

<template>
    <AuthenticatedLayout v-if="isPortal">
        <template v-if="title" #header>
            <nav class="flex items-center gap-1.5 text-sm">
                <Link :href="resolvedBackHref" class="font-medium text-gray-500 hover:text-gray-900 transition">
                    {{ cleanBackLabel }}
                </Link>
                <ChevronRight class="h-4 w-4 text-gray-400 flex-shrink-0" />
                <span class="font-semibold text-gray-950 truncate">{{ title }}</span>
            </nav>
        </template>
        <slot :isPortal="true" />
    </AuthenticatedLayout>
    <slot v-else :isPortal="false" />
</template>
