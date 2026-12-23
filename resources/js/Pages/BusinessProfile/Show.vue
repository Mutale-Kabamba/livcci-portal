<script setup>
import SiteHeader from '@/Components/Site/SiteHeader.vue';
import SiteFooter from '@/Components/Site/SiteFooter.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref } from 'vue';

const props = defineProps({
    businessProfile: Object,
});

const page = usePage();
const isSignedIn = computed(() => !!page.props?.auth?.user);

const profile = computed(() => props.businessProfile);
const activities = computed(() => profile.value?.business_activities || []);
const socialLinks = computed(() => Object.entries(profile.value?.social_links || {}));
const websiteLabel = computed(() => (profile.value?.website_url || '').replace(/^https?:\/\//i, '').replace(/\/$/, ''));
const initials = computed(() => (profile.value?.company_name || '?')
    .split(/\s+/).filter(Boolean).slice(0, 2).map((w) => w[0]).join('').toUpperCase());

const logoFailed = ref(false);

const scrollY = ref(0);
const handleScroll = () => { scrollY.value = window.scrollY; };
onMounted(() => window.addEventListener('scroll', handleScroll, { passive: true }));
onUnmounted(() => window.removeEventListener('scroll', handleScroll));
</script>

<template>
    <Head :title="`${profile.company_name} - Member Directory - LivCCI`" />

    <div class="site-public min-h-screen flex flex-col bg-site-canvas font-sans text-site-ink antialiased">
        <SiteHeader active="directory" />

        <main class="flex-1">
            <!-- Header band -->
            <div class="bg-[#1D2A68]">
                <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-24">
                    <Link :href="route('directory.index')" class="inline-flex items-center gap-1.5 text-sm text-blue-200 hover:text-white transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                        Member Directory
                    </Link>
                </div>
            </div>

            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 -mt-16 pb-16">
                <!-- Owner/admin preview notice -->
                <div v-if="!profile.is_listed" class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    This business is not listed in the public directory yet. Only the owner and Chamber admins can see this page.
                </div>

                <!-- Identity card -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 sm:p-8">
                    <div class="flex flex-col sm:flex-row gap-6 sm:items-center">
                        <div class="w-28 h-28 flex-shrink-0 rounded-xl border border-gray-100 bg-white flex items-center justify-center overflow-hidden">
                            <img v-if="profile.logo_url && !logoFailed" :src="profile.logo_url" :alt="profile.company_name" class="w-full h-full object-contain p-2" @error="logoFailed = true">
                            <span v-else class="text-3xl font-bold text-[#1D2A68]">{{ initials }}</span>
                        </div>

                        <div class="min-w-0">
                            <p v-if="profile.industry_sector" class="text-xs font-semibold uppercase tracking-wider text-[#1876C3]">{{ profile.industry_sector }}</p>
                            <h1 class="mt-1 text-2xl sm:text-3xl font-extrabold text-[#1D2A68] leading-tight">{{ profile.company_name }}</h1>
                            <p class="mt-2 text-sm text-gray-500">
                                <span v-if="profile.member_since">Chamber member since {{ profile.member_since }}</span>
                            </p>
                        </div>
                    </div>

                    <p v-if="profile.short_description" class="mt-6 text-gray-700 leading-relaxed">{{ profile.short_description }}</p>

                    <div v-if="activities.length" class="mt-5 flex flex-wrap gap-2">
                        <span v-for="activity in activities" :key="activity" class="px-3 py-1 rounded-full text-xs font-medium bg-blue-50 text-[#1876C3]">
                            {{ activity }}
                        </span>
                    </div>
                </div>

                <div class="mt-6 grid gap-6 lg:grid-cols-3">
                    <!-- About -->
                    <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 p-6 sm:p-8">
                        <h2 class="text-lg font-bold text-[#1D2A68]">About</h2>
                        <p v-if="profile.description" class="mt-3 text-gray-700 leading-relaxed whitespace-pre-line">{{ profile.description }}</p>
                        <p v-else-if="profile.short_description" class="mt-3 text-gray-700 leading-relaxed">{{ profile.short_description }}</p>
                        <p v-else class="mt-3 text-gray-500">No description provided yet.</p>

                        <dl class="mt-6 grid gap-4 sm:grid-cols-2 border-t border-gray-100 pt-6 text-sm">
                            <div v-if="profile.industry_sector">
                                <dt class="text-gray-500">Sector</dt>
                                <dd class="mt-0.5 font-medium text-gray-900">{{ profile.industry_sector }}</dd>
                            </div>
                            <div v-if="profile.member_type">
                                <dt class="text-gray-500">Member type</dt>
                                <dd class="mt-0.5 font-medium text-gray-900">{{ profile.member_type }}</dd>
                            </div>
                            <div v-if="profile.member_category">
                                <dt class="text-gray-500">Category</dt>
                                <dd class="mt-0.5 font-medium text-gray-900">{{ profile.member_category }}</dd>
                            </div>
                            <div v-if="profile.pacra_reg_no">
                                <dt class="text-gray-500">PACRA registration</dt>
                                <dd class="mt-0.5 font-medium text-gray-900 font-mono">{{ profile.pacra_reg_no }}</dd>
                            </div>
                        </dl>
                    </div>

                    <!-- Contact -->
                    <aside class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 sm:p-8 h-fit">
                        <h2 class="text-lg font-bold text-[#1D2A68]">Contact</h2>
                        <ul class="mt-4 space-y-4 text-sm">
                            <li v-if="profile.contact_email">
                                <p class="text-gray-500">Email</p>
                                <a :href="`mailto:${profile.contact_email}`" class="font-medium text-[#1876C3] hover:underline break-all">{{ profile.contact_email }}</a>
                            </li>
                            <li v-if="profile.phone">
                                <p class="text-gray-500">Phone</p>
                                <a :href="`tel:${profile.phone}`" class="font-medium text-[#1876C3] hover:underline">{{ profile.phone }}</a>
                            </li>
                            <li v-if="profile.website_url">
                                <p class="text-gray-500">Website</p>
                                <a :href="profile.website_url" target="_blank" rel="noopener noreferrer" class="font-medium text-[#1876C3] hover:underline break-all">{{ websiteLabel }}</a>
                            </li>
                            <li v-if="profile.address">
                                <p class="text-gray-500">Address</p>
                                <p class="font-medium text-gray-900">{{ profile.address }}</p>
                            </li>
                            <li v-if="socialLinks.length">
                                <p class="text-gray-500">Social</p>
                                <div class="mt-1 flex flex-wrap gap-x-3 gap-y-1">
                                    <a v-for="[network, url] in socialLinks" :key="network" :href="url" target="_blank" rel="noopener noreferrer" class="font-medium text-[#1876C3] hover:underline capitalize">{{ network }}</a>
                                </div>
                            </li>
                        </ul>

                        <a v-if="profile.contact_email" :href="`mailto:${profile.contact_email}`" class="mt-6 block text-center bg-[#1876C3] text-white text-sm font-bold py-2.5 rounded-md hover:bg-[#1460A0] transition-colors">
                            Contact this business
                        </a>
                    </aside>
                </div>
            </div>
        </main>

        <SiteFooter />
    </div>
</template>
