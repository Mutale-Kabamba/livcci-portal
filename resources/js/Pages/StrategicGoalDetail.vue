<script setup>
import SiteHeader from '@/Components/Site/SiteHeader.vue';
import SiteFooter from '@/Components/Site/SiteFooter.vue';
import JoinBand from '@/Components/Site/JoinBand.vue';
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

    <div v-else class="site-public min-h-screen bg-site-canvas font-sans text-site-ink antialiased">
        <SiteHeader active="strategic-goals" />

        <section class="relative overflow-hidden bg-site-deep text-white">
            <img v-if="goal.heroImage" :src="goal.heroImage" :alt="goal.title" class="absolute inset-0 h-full w-full object-cover opacity-25">
            <div class="absolute inset-0 bg-gradient-to-r from-site-deep via-site-deep/90 to-site-navy/60"></div>
            <div class="site-container relative py-16 md:py-24">
                <Link :href="route('strategic-goals')" class="text-sm font-semibold text-white/70 hover:text-white">← Strategic Goals</Link>
                <p class="eyebrow mt-6 text-site-gold">{{ goalLabel }}</p>
                <h1 class="mt-3 max-w-4xl font-display text-4xl font-bold leading-tight md:text-5xl">{{ goal.title }}</h1>
                <p v-if="goal.objective" class="mt-4 text-sm font-semibold uppercase tracking-wide text-white/70">Objective: {{ goal.objective }}</p>
                <p v-if="goal.tagline" class="mt-5 max-w-3xl text-lg leading-relaxed text-white/80">{{ goal.tagline }}</p>
            </div>
        </section>

        <!-- OVERVIEW + METRICS -->
        <section class="py-14 md:py-16">
            <div class="site-container grid gap-8 lg:grid-cols-3">
                <div class="lg:col-span-2">
                    <p class="eyebrow text-site-blue">Strategic Overview</p>
                    <p class="mt-4 text-[1.05rem] leading-8">{{ goal.overview }}</p>
                </div>
                <aside v-if="(goal.kpis || []).length" class="rounded-lg bg-site-navy p-6 text-white">
                    <h2 class="font-display text-lg font-semibold">Success Metrics</h2>
                    <dl class="mt-4 divide-y divide-white/10">
                        <div v-for="(kpi, index) in goal.kpis" :key="index" class="py-3">
                            <dt class="text-xs uppercase tracking-wider text-white/60">{{ kpi.label }}</dt>
                            <dd class="mt-1 font-display text-xl font-bold text-site-gold">{{ kpi.target }}</dd>
                        </div>
                    </dl>
                </aside>
            </div>
        </section>

        <!-- OUTCOMES -->
        <section v-if="(goal.outcomes || []).length" class="border-y border-site-line bg-white py-14 md:py-16">
            <div class="site-container">
                <h2 class="font-display text-3xl font-bold tracking-tight">Expected Outcomes</h2>
                <div class="mt-8 grid gap-6 md:grid-cols-3">
                    <div v-for="(outcome, index) in goal.outcomes" :key="index" class="border-t-2 border-site-gold pt-5">
                        <span class="font-display text-sm font-bold text-site-blue">{{ String(index + 1).padStart(2, '0') }}</span>
                        <p class="mt-2 leading-relaxed">{{ outcome }}</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ACTIVITIES -->
        <section v-if="(goal.initiatives || []).length" class="py-14 md:py-16">
            <div class="site-container">
                <h2 class="font-display text-3xl font-bold tracking-tight">Key Activities &amp; Focus Areas</h2>
                <div class="mt-8 grid gap-4 md:grid-cols-2">
                    <div v-for="(initiative, index) in goal.initiatives" :key="index" class="flex gap-4 rounded-lg border border-site-line bg-white p-6 shadow-card">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-site-blue font-bold text-white">{{ index + 1 }}</span>
                        <div>
                            <h3 class="font-display text-lg font-semibold">{{ initiative.title }}</h3>
                            <p class="mt-1 text-sm leading-relaxed text-site-muted">{{ initiative.description }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- OTHER PILLARS -->
        <section v-if="otherGoals.length" class="border-t border-site-line bg-white py-14">
            <div class="site-container">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <h2 class="font-display text-2xl font-bold tracking-tight">Explore Other Pillars</h2>
                    <Link :href="route('strategic-goals')" class="text-sm font-semibold text-site-blue hover:underline">All pillars →</Link>
                </div>
                <div class="mt-6 grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                    <Link v-for="item in otherGoals" :key="item.slug" :href="route('strategic-goals.detail', item.slug)"
                          class="group rounded-lg border border-site-line bg-site-canvas p-5 transition hover:border-site-blue hover:bg-white">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-site-blue">{{ pillarLabel(item) }}</p>
                        <p class="mt-2 text-sm font-semibold leading-snug group-hover:text-site-blue">{{ item.title }}</p>
                    </Link>
                </div>
            </div>
        </section>

        <JoinBand />

        <SiteFooter />
    </div>
    </PortalOrPublicLayout>
</template>
