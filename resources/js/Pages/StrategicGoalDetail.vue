<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref, onMounted, onUnmounted } from 'vue';
import PortalOrPublicLayout from '@/Layouts/PortalOrPublicLayout.vue';

const props = defineProps({
    goal: {
        type: Object,
        required: true,
    },
    allGoals: {
        type: Array,
        default: () => [],
    },
});

const scrollY = ref(0);

const handleScroll = () => {
    scrollY.value = window.scrollY;
};

onMounted(() => {
    window.addEventListener('scroll', handleScroll);
});

onUnmounted(() => {
    window.removeEventListener('scroll', handleScroll);
});

const pillarLabel = (item) => (item?.is_cross_cutting ? 'Cross-cutting objective' : `Pillar ${item?.number}`);
const goalLabel = computed(() => pillarLabel(props.goal));

const otherGoals = computed(() => {
    return (props.allGoals || []).filter((item) => item.slug !== props.goal.slug);
});
</script>

<template>
    <Head :title="`${goal.title} - LivCCI`" />

    <PortalOrPublicLayout :title="goalLabel" :back-href="route('strategic-goals', { portal: 1 })" back-label="← Back to Strategic Plan" v-slot="{ isPortal }">
    <div v-if="isPortal" class="py-6 sm:py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <!-- Filament Page Header -->
            <div>
                <span class="inline-flex items-center rounded-md bg-blue-50 px-2 py-0.5 text-xs font-medium text-[#1876C3] ring-1 ring-inset ring-blue-600/20">
                    {{ goalLabel }}
                </span>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-gray-950">{{ goal.title }}</h1>
                <p class="mt-1 text-xs font-semibold text-gray-500">Objective: {{ goal.objective }}</p>
                <p class="mt-1 text-sm text-gray-500 max-w-3xl">{{ goal.tagline }}</p>
            </div>

            <!-- Overview & KPIs -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                    <h2 class="text-base font-bold text-[#1D2A68] mb-3">Strategic Overview</h2>
                    <p class="text-sm text-gray-600 leading-relaxed">{{ goal.overview }}</p>
                </div>
                <div class="bg-[#1D2A68] text-white rounded-xl shadow-sm p-6">
                    <h3 class="text-sm font-bold uppercase tracking-wide text-blue-200 mb-3">Success Metrics</h3>
                    <div class="space-y-3">
                        <div v-for="(kpi, index) in goal.kpis || []" :key="index" class="bg-white/10 rounded-lg p-3">
                            <p class="text-[11px] uppercase tracking-wide text-blue-200">{{ kpi.label }}</p>
                            <p class="text-lg font-extrabold mt-0.5">{{ kpi.target }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Expected Outcomes -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                <h2 class="text-sm font-bold text-gray-500 uppercase tracking-wide mb-4">Expected Outcomes</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div v-for="(outcome, index) in goal.outcomes || []" :key="index" class="p-4 rounded-lg bg-gray-50 border border-gray-100">
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-blue-100 text-[#1876C3] font-bold text-xs mb-2">{{ index + 1 }}</span>
                        <p class="text-xs text-gray-700 leading-relaxed">{{ outcome }}</p>
                    </div>
                </div>
            </div>

            <!-- Priority Initiatives -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                <h2 class="text-sm font-bold text-gray-500 uppercase tracking-wide mb-4">Key Activities &amp; Focus Areas</h2>
                <div class="space-y-3">
                    <div v-for="(initiative, index) in goal.initiatives || []" :key="index" class="flex items-start gap-3 p-4 rounded-lg bg-blue-50/50 border border-blue-100">
                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-[#1876C3] text-white font-bold text-xs flex-shrink-0">{{ index + 1 }}</span>
                        <div>
                            <h3 class="text-sm font-bold text-[#1D2A68]">{{ initiative.title }}</h3>
                            <p class="text-xs text-gray-600 mt-1 leading-relaxed">{{ initiative.description }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Other Goals -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                <h2 class="text-sm font-bold text-gray-500 uppercase tracking-wide mb-3">Other Pillars</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <Link
                        v-for="item in otherGoals"
                        :key="item.slug"
                        :href="route('strategic-goals.detail', { slug: item.slug, portal: 1 })"
                        class="p-3 rounded-lg border border-gray-200 hover:border-[#1876C3] hover:bg-blue-50/40 transition"
                    >
                        <p class="text-[11px] uppercase tracking-wide text-[#1876C3] font-bold">{{ pillarLabel(item) }}</p>
                        <p class="text-xs font-bold text-[#1D2A68] mt-1 leading-snug">{{ item.title }}</p>
                    </Link>
                </div>
            </div>
        </div>
    </div>

    <div v-else class="min-h-screen bg-gray-50 font-sans text-gray-900">
        <nav :class="['bg-white border-b border-gray-100 sticky top-0 z-50 transition-all duration-300', scrollY > 10 ? 'shadow-lg' : 'shadow-sm']">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between h-20 items-center">
                    <div class="flex-shrink-0 flex items-center gap-3">
                        <Link href="/">
                            <img src="/images/logo.png" alt="LivCCI Logo" class="h-16 w-auto object-contain">
                        </Link>
                    </div>

                    <div class="hidden md:flex space-x-8 items-center">
                        <Link href="/" class="text-sm font-semibold text-[#1D2A68] hover:text-[#1876C3] transition-colors">Home</Link>
                        <Link :href="route('about')" class="text-sm font-semibold text-[#1D2A68] hover:text-[#1876C3] transition-colors">About Us</Link>
                        <Link :href="route('sectors')" class="text-sm font-semibold text-[#1D2A68] hover:text-[#1876C3] transition-colors">Sectors</Link>
                        <Link :href="route('news')" class="text-sm font-semibold text-[#1D2A68] hover:text-[#1876C3] transition-colors">News & Events</Link>
                        <Link :href="route('directory.index')" class="text-sm font-semibold text-[#1D2A68] hover:text-[#1876C3] transition-colors">Member Directory</Link>
                    </div>

                    <div class="flex items-center space-x-4">
                        <Link :href="route('strategic-goals')" class="text-sm font-semibold text-[#1D2A68] hover:text-[#1876C3]">Back to Strategic Plan</Link>
                        <Link :href="route('application.create')" class="bg-[#1876C3] text-white text-sm font-bold py-2.5 px-5 rounded-md hover:bg-[#1460A0] shadow-md transition-colors">
                            Join Chamber
                        </Link>
                    </div>
                </div>
            </div>
        </nav>

        <section class="relative bg-[#0f1f5a] text-white overflow-hidden">
            <img :src="goal.heroImage" :alt="goal.title" class="absolute inset-0 w-full h-full object-cover opacity-30">
            <div class="absolute inset-0 bg-gradient-to-r from-[#0f1f5a] via-[#173a7a]/90 to-[#1876C3]/70"></div>

            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-24">
                <p class="text-xs uppercase tracking-[0.22em] text-[#F4B223] font-bold">{{ goalLabel }}</p>
                <h1 class="mt-3 text-4xl sm:text-5xl font-black max-w-4xl leading-tight">{{ goal.title }}</h1>
                <p class="mt-3 text-sm uppercase tracking-wide font-bold text-blue-200">Objective: {{ goal.objective }}</p>
                <p class="mt-6 text-lg text-blue-100 max-w-3xl">{{ goal.tagline }}</p>
                <Link :href="isPortal ? route('strategic-goals', { portal: 1 }) : route('strategic-goals')" class="inline-flex mt-8 bg-white/20 hover:bg-white/30 text-white px-5 py-2.5 rounded-md font-bold transition">
                    View the Full Strategic Plan
                </Link>
            </div>
        </section>

        <section class="py-14 bg-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <div class="lg:col-span-2 bg-white rounded-xl border border-gray-200 shadow-sm p-8">
                        <h2 class="text-2xl font-extrabold text-[#1D2A68] mb-4">Strategic Overview</h2>
                        <p class="text-gray-700 leading-8 text-[1.05rem]">{{ goal.overview }}</p>
                    </div>

                    <div class="bg-gradient-to-br from-[#1D2A68] to-[#1876C3] rounded-xl p-6 text-white shadow-lg">
                        <h3 class="text-lg font-bold mb-4">Success Metrics</h3>
                        <div class="space-y-4">
                            <div v-for="(kpi, index) in goal.kpis || []" :key="index" class="bg-white/10 rounded-lg p-3">
                                <p class="text-xs uppercase tracking-wide text-blue-100">{{ kpi.label }}</p>
                                <p class="text-xl font-black mt-1">{{ kpi.target }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="py-14 bg-gray-50 border-y border-gray-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <h2 class="text-2xl sm:text-3xl font-extrabold text-[#1D2A68] mb-8">Expected Outcomes</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div v-for="(outcome, index) in goal.outcomes || []" :key="index" class="bg-white border border-gray-200 rounded-xl p-6 shadow-sm">
                        <div class="w-10 h-10 rounded-full bg-[#e8f1fb] text-[#1876C3] flex items-center justify-center font-black mb-4">{{ index + 1 }}</div>
                        <p class="text-gray-700 leading-7">{{ outcome }}</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="py-14 bg-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <h2 class="text-2xl sm:text-3xl font-extrabold text-[#1D2A68] mb-8">Key Activities &amp; Focus Areas</h2>
                <div class="space-y-4">
                    <div v-for="(initiative, index) in goal.initiatives || []" :key="index" class="bg-[#f8fbff] border border-[#d8e7fb] rounded-xl p-6">
                        <div class="flex items-start gap-4">
                            <div class="w-8 h-8 rounded-full bg-[#1876C3] text-white font-bold flex items-center justify-center flex-shrink-0">{{ index + 1 }}</div>
                            <div>
                                <h3 class="text-lg font-bold text-[#1D2A68]">{{ initiative.title }}</h3>
                                <p class="mt-2 text-gray-700 leading-7">{{ initiative.description }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="py-14 bg-gray-50">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between mb-6 flex-wrap gap-3">
                    <h2 class="text-2xl font-extrabold text-[#1D2A68]">Explore Other Pillars</h2>
                    <Link :href="isPortal ? route('strategic-goals', { portal: 1 }) : route('strategic-goals')" class="text-[#1876C3] font-bold hover:underline">Back to All Pillars</Link>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <Link
                        v-for="item in otherGoals"
                        :key="item.slug"
                        :href="isPortal ? route('strategic-goals.detail', { slug: item.slug, portal: 1 }) : route('strategic-goals.detail', item.slug)"
                        class="bg-white rounded-lg border border-gray-200 p-4 hover:border-[#1876C3] hover:shadow-md transition"
                    >
                        <p class="text-xs uppercase tracking-wide text-[#1876C3] font-bold">{{ pillarLabel(item) }}</p>
                        <p class="text-sm font-bold text-[#1D2A68] mt-2 leading-snug">{{ item.title }}</p>
                    </Link>
                </div>
            </div>
        </section>
    </div>
    </PortalOrPublicLayout>
</template>
