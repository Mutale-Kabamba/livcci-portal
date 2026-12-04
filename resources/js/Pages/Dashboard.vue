<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FinancialHealth from '@/Components/FinancialHealth.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import {
    Building2,
    CheckCircle2,
    Clock,
    CreditCard,
    Calendar,
    Plus,
    Pencil,
    Eye,
    FileText,
    Award,
    AlertTriangle,
    ChevronRight,
    Users,
    Newspaper,
    Target,
    Briefcase,
    UserCheck,
    Info,
    ExternalLink,
} from 'lucide-vue-next';

const page = usePage();

const props = defineProps({
    businessProfiles: { type: Array, default: () => [] },
    totalOutstandingDues: { type: Number, default: 0 },
    unpaidProfileIds: { type: Array, default: () => [] },
    upcomingEvents: { type: Array, default: () => [] },
});

const flash = computed(() => page.props?.flash || {});
const userName = computed(() => page.props?.auth?.user?.name || 'Member');

const payAllForm = useForm({});
const payAllDues = () => payAllForm.post(route('dashboard.pay-all'), { preserveScroll: true });
const hasUnpaidInvoice = (profileId) => props.unpaidProfileIds.includes(profileId);

const normalizeActivities = (value) => {
    if (Array.isArray(value)) return value.filter(Boolean);
    if (typeof value === 'string' && value.trim()) {
        try {
            const p = JSON.parse(value);
            if (Array.isArray(p)) return p.filter(Boolean);
        } catch {}
        return value.split(',').map((i) => i.trim()).filter(Boolean);
    }
    return [];
};

const getActivities = (p) => normalizeActivities(p.business_activities);

const getCardStatus = (p) => {
    if (p.status === 'approved' && p.subscription_expiry && new Date(p.subscription_expiry) < new Date(new Date().toDateString())) {
        return 'expired';
    }
    return p.status || 'pending';
};

const getStatusBadgeClass = (s) => {
    const st = String(s).toLowerCase();
    if (st === 'approved') return 'bg-emerald-50 text-emerald-700 ring-emerald-600/20';
    if (st === 'pending') return 'bg-amber-50 text-amber-700 ring-amber-600/20';
    if (st === 'expired') return 'bg-red-50 text-red-700 ring-red-600/20';
    if (st === 'suspended') return 'bg-orange-50 text-orange-700 ring-orange-600/20';
    if (st === 'deactivated') return 'bg-gray-100 text-gray-700 ring-gray-500/20';
    return 'bg-blue-50 text-blue-700 ring-blue-600/20';
};

const formatStatus = (s) => {
    const st = String(s || 'pending').toLowerCase();
    return st.charAt(0).toUpperCase() + st.slice(1);
};

const getCompletionScore = (p) => {
    const acts = getActivities(p);
    const checks = [
        !!p.company_name,
        !!p.member_type,
        !!p.industry_sector,
        !!p.short_description,
        !!p.tpin,
        !!p.contact_email,
        !!p.phone,
        !!p.address,
        !!p.website_url,
        !!p.logo_url,
        acts.length > 0,
    ];
    return Math.round((checks.filter(Boolean).length / checks.length) * 100);
};

const getCompletionBarClass = (sc) => (sc >= 80 ? 'bg-emerald-500' : sc >= 60 ? 'bg-[#1876C3]' : 'bg-amber-500');

const approvedCount = computed(() => props.businessProfiles.filter((p) => p.status === 'approved').length);
const pendingCount = computed(() => props.businessProfiles.filter((p) => p.status === 'pending').length);

const formattedDues = computed(() =>
    Number(props.totalOutstandingDues || 0).toLocaleString(undefined, {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    })
);

const resourceLinks = [
    { label: 'Member Directory', desc: 'Browse approved LiVCCI businesses', href: route('directory.index', { portal: 1 }), icon: Users },
    { label: 'Membership Tiers & Benefits', desc: 'Annual dues & included benefits', href: route('membership', { portal: 1 }), icon: Award },
    { label: 'News & Events', desc: 'Workshops, expos & announcements', href: route('news', { portal: 1 }), icon: Newspaper },
    { label: 'Strategic Goals', desc: '2026–2030 Chamber roadmap', href: route('strategic-goals', { portal: 1 }), icon: Target },
    { label: 'Business Sectors', desc: 'Key economic sectors & BDS', href: route('sectors', { portal: 1 }), icon: Briefcase },
    { label: 'Chamber Leadership', desc: 'Board of Directors directory', href: route('leadership', { portal: 1 }), icon: UserCheck },
    { label: 'About LiVCCI', desc: 'Mission, vision & secretariat', href: route('about', { portal: 1 }), icon: Info },
];
</script>

<template>
    <Head title="Member Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-sm font-semibold text-gray-950">Dashboard</h2>
        </template>

        <div class="py-6 sm:py-8">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">
                <!-- Filament Page Header with Actions -->
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h1 class="text-2xl font-bold tracking-tight text-gray-950">
                            Welcome back, {{ userName }}
                        </h1>
                        <p class="mt-1 text-sm text-gray-500">
                            Manage your LiVCCI business profiles, invoices, certificates, and chamber resources.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <button
                            v-if="Number(totalOutstandingDues || 0) > 0"
                            type="button"
                            @click="payAllDues"
                            :disabled="payAllForm.processing"
                            class="inline-flex items-center gap-2 rounded-lg bg-white px-3.5 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-950/10 hover:bg-gray-50 disabled:opacity-50 transition"
                        >
                            <CreditCard class="h-4 w-4 text-[#1876C3]" />
                            {{ payAllForm.processing ? 'Processing…' : 'Pay All Dues' }}
                        </button>
                        <Link
                            v-if="businessProfiles.length < 4"
                            :href="route('profile.business.create')"
                            class="inline-flex items-center gap-2 rounded-lg bg-[#1D2A68] px-3.5 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#15204f] transition"
                        >
                            <Plus class="h-4 w-4" />
                            Add Business
                        </Link>
                    </div>
                </div>

                <!-- Flash Notifications -->
                <div
                    v-if="flash.success || flash.message"
                    class="flex items-center gap-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 ring-1 ring-inset ring-emerald-600/20"
                >
                    <CheckCircle2 class="h-5 w-5 flex-shrink-0 text-emerald-600" />
                    <span>{{ flash.success || flash.message }}</span>
                </div>
                <div
                    v-if="flash.error"
                    class="flex items-center gap-3 rounded-xl bg-red-50 px-4 py-3 text-sm font-medium text-red-800 ring-1 ring-inset ring-red-600/20"
                >
                    <AlertTriangle class="h-5 w-5 flex-shrink-0 text-red-600" />
                    <span>{{ flash.error }}</span>
                </div>

                <!-- Filament Stats Overview Widget (4 KPI Cards) -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <!-- Stat 1: Registered Businesses -->
                    <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-medium text-gray-500">Registered Businesses</span>
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#1D2A68]/10 text-[#1D2A68]">
                                <Building2 class="h-4 w-4" />
                            </span>
                        </div>
                        <p class="mt-3 text-3xl font-semibold tracking-tight text-gray-950 tabular-nums">
                            {{ businessProfiles.length }}
                        </p>
                        <p class="mt-2 flex items-center gap-1.5 text-xs font-medium text-gray-500">
                            <span>{{ 4 - businessProfiles.length }} of 4 profile slots available</span>
                        </p>
                    </div>

                    <!-- Stat 2: Approved Profiles -->
                    <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-medium text-gray-500">Approved Profiles</span>
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                                <CheckCircle2 class="h-4 w-4" />
                            </span>
                        </div>
                        <p class="mt-3 text-3xl font-semibold tracking-tight text-gray-950 tabular-nums">
                            {{ approvedCount }}
                        </p>
                        <p class="mt-2 flex items-center gap-1.5 text-xs font-medium" :class="pendingCount > 0 ? 'text-amber-600' : 'text-emerald-600'">
                            <Clock v-if="pendingCount > 0" class="h-3.5 w-3.5" />
                            <CheckCircle2 v-else class="h-3.5 w-3.5" />
                            <span>{{ pendingCount > 0 ? `${pendingCount} pending review` : 'All profiles verified' }}</span>
                        </p>
                    </div>

                    <!-- Stat 3: Outstanding Dues -->
                    <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-medium text-gray-500">Outstanding Dues</span>
                            <span
                                class="flex h-8 w-8 items-center justify-center rounded-lg"
                                :class="Number(totalOutstandingDues || 0) > 0 ? 'bg-amber-50 text-amber-600' : 'bg-emerald-50 text-emerald-600'"
                            >
                                <CreditCard class="h-4 w-4" />
                            </span>
                        </div>
                        <p class="mt-3 text-2xl sm:text-3xl font-semibold tracking-tight text-gray-950 tabular-nums">
                            ZMW {{ formattedDues }}
                        </p>
                        <p
                            class="mt-2 flex items-center gap-1.5 text-xs font-medium"
                            :class="Number(totalOutstandingDues || 0) > 0 ? 'text-amber-600' : 'text-emerald-600'"
                        >
                            <span>{{ Number(totalOutstandingDues || 0) > 0 ? `${unpaidProfileIds.length} unpaid invoice(s)` : 'All dues are settled' }}</span>
                        </p>
                    </div>

                    <!-- Stat 4: Upcoming Events -->
                    <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-medium text-gray-500">Upcoming Events</span>
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-[#1876C3]">
                                <Calendar class="h-4 w-4" />
                            </span>
                        </div>
                        <p class="mt-3 text-3xl font-semibold tracking-tight text-gray-950 tabular-nums">
                            {{ upcomingEvents.length }}
                        </p>
                        <Link
                            :href="route('news', { portal: 1 })"
                            class="mt-2 inline-flex items-center gap-1 text-xs font-medium text-[#1876C3] hover:text-[#1D2A68]"
                        >
                            View chamber calendar
                            <ChevronRight class="h-3.5 w-3.5" />
                        </Link>
                    </div>
                </div>

                <!-- Filament Section Widget: My Business Profiles -->
                <section class="rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 overflow-hidden">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-gray-950/5 px-6 py-4">
                        <div class="flex items-center gap-2.5">
                            <h2 class="text-base font-semibold text-gray-950">My Business Profiles</h2>
                            <span class="inline-flex items-center rounded-md bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600 ring-1 ring-inset ring-gray-500/10">
                                {{ businessProfiles.length }}
                            </span>
                        </div>
                        <Link
                            v-if="businessProfiles.length < 4"
                            :href="route('profile.business.create')"
                            class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#1876C3] hover:text-[#1D2A68]"
                        >
                            <Plus class="h-3.5 w-3.5" />
                            Register Business ({{ businessProfiles.length }}/4)
                        </Link>
                    </div>

                    <div v-if="businessProfiles.length === 0" class="px-6 py-12 text-center">
                        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-gray-100 text-gray-400">
                            <Building2 class="h-6 w-6" />
                        </div>
                        <h3 class="mt-3 text-sm font-semibold text-gray-950">No business profiles yet</h3>
                        <p class="mt-1 text-xs text-gray-500">Register your business to appear in the LiVCCI member directory and receive your membership certificate.</p>
                        <Link
                            :href="route('profile.business.create')"
                            class="mt-4 inline-flex items-center gap-1.5 rounded-lg bg-[#1D2A68] px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-[#15204f] transition"
                        >
                            <Plus class="h-3.5 w-3.5" />
                            Create Business Profile
                        </Link>
                    </div>

                    <div v-else class="divide-y divide-gray-950/5">
                        <div
                            v-for="profile in businessProfiles"
                            :key="profile.id"
                            class="p-6 hover:bg-gray-50/50 transition-colors"
                        >
                            <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
                                <!-- Left Identity & Details -->
                                <div class="flex items-start gap-4 min-w-0 flex-1">
                                    <img
                                        v-if="profile.logo_url"
                                        :src="profile.logo_url"
                                        :alt="profile.company_name"
                                        class="h-12 w-12 rounded-xl object-cover ring-1 ring-gray-950/10 flex-shrink-0 bg-white"
                                    />
                                    <div
                                        v-else
                                        class="flex h-12 w-12 items-center justify-center rounded-xl bg-[#1D2A68]/10 text-sm font-bold text-[#1D2A68] flex-shrink-0"
                                    >
                                        {{ (profile.company_name || '?')[0].toUpperCase() }}
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h3 class="text-base font-semibold text-gray-950 truncate">
                                                {{ profile.company_name }}
                                            </h3>
                                            <span
                                                class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset"
                                                :class="getStatusBadgeClass(getCardStatus(profile))"
                                            >
                                                {{ formatStatus(getCardStatus(profile)) }}
                                            </span>
                                            <span
                                                v-if="profile.member_type"
                                                class="inline-flex items-center rounded-md bg-blue-50 px-2 py-0.5 text-xs font-medium text-[#1876C3] ring-1 ring-inset ring-blue-600/20"
                                            >
                                                {{ profile.member_type }}
                                            </span>
                                        </div>

                                        <p class="mt-1.5 text-sm text-gray-600 line-clamp-2">
                                            {{ profile.short_description || 'No description provided.' }}
                                        </p>

                                        <!-- Metadata Chips -->
                                        <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-1.5 text-xs text-gray-500">
                                            <span v-if="profile.industry_sector">
                                                <strong class="font-medium text-gray-700">Sector:</strong> {{ profile.industry_sector }}
                                            </span>
                                            <span v-if="profile.tpin">
                                                <strong class="font-medium text-gray-700">TPIN:</strong> {{ profile.tpin }}
                                            </span>
                                            <span v-if="profile.contact_email">
                                                <strong class="font-medium text-gray-700">Email:</strong> {{ profile.contact_email }}
                                            </span>
                                            <span v-if="profile.phone">
                                                <strong class="font-medium text-gray-700">Phone:</strong> {{ profile.phone }}
                                            </span>
                                            <span v-if="profile.subscription_expiry">
                                                <strong class="font-medium text-gray-700">Expires:</strong> {{ profile.subscription_expiry }}
                                            </span>
                                        </div>

                                        <!-- Activities -->
                                        <div v-if="getActivities(profile).length" class="mt-3 flex flex-wrap gap-1.5">
                                            <span
                                                v-for="act in getActivities(profile)"
                                                :key="act"
                                                class="inline-flex items-center rounded-md bg-gray-100 px-2 py-0.5 text-[11px] font-medium text-gray-700"
                                            >
                                                {{ act }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Right Actions -->
                                <div class="flex flex-wrap items-center gap-2 lg:flex-shrink-0">
                                    <Link
                                        :href="route('profile.business.edit')"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 shadow-sm ring-1 ring-inset ring-gray-950/10 hover:bg-gray-50 transition"
                                    >
                                        <Pencil class="h-3.5 w-3.5 text-gray-500" />
                                        Edit
                                    </Link>
                                    <Link
                                        :href="route('directory.show', profile.slug || profile.id)"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 shadow-sm ring-1 ring-inset ring-gray-950/10 hover:bg-gray-50 transition"
                                    >
                                        <Eye class="h-3.5 w-3.5 text-gray-500" />
                                        View
                                    </Link>
                                    <a
                                        v-if="profile.invoice_pdf_path"
                                        :href="route('profile.business.invoice.download', profile.id)"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-blue-50 px-3 py-1.5 text-xs font-semibold text-[#1876C3] ring-1 ring-inset ring-blue-600/20 hover:bg-blue-100 transition"
                                    >
                                        <FileText class="h-3.5 w-3.5" />
                                        Invoice
                                    </a>
                                    <a
                                        v-if="String(getCardStatus(profile)).toLowerCase() === 'approved'"
                                        :href="route('profile.business.certificate.download', profile.id)"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20 hover:bg-emerald-100 transition"
                                    >
                                        <Award class="h-3.5 w-3.5" />
                                        Certificate
                                    </a>
                                </div>
                            </div>

                            <!-- Completion Bar + Financial Health + Unpaid Alert -->
                            <div class="mt-4 pt-4 border-t border-gray-100 grid grid-cols-1 lg:grid-cols-2 gap-4 items-start">
                                <div>
                                    <div class="flex items-center justify-between text-xs mb-1.5">
                                        <span class="font-medium text-gray-500">Profile Completion</span>
                                        <span class="font-semibold text-gray-900 tabular-nums">{{ getCompletionScore(profile) }}%</span>
                                    </div>
                                    <div class="h-1.5 w-full rounded-full bg-gray-100 overflow-hidden">
                                        <div
                                            class="h-full rounded-full transition-all"
                                            :class="getCompletionBarClass(getCompletionScore(profile))"
                                            :style="{ width: getCompletionScore(profile) + '%' }"
                                        />
                                    </div>

                                    <div
                                        v-if="hasUnpaidInvoice(profile.id)"
                                        class="mt-3 inline-flex items-center gap-2 rounded-lg bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-800 ring-1 ring-inset ring-amber-600/20"
                                    >
                                        <AlertTriangle class="h-3.5 w-3.5 text-amber-600 flex-shrink-0" />
                                        <span>Action Required: Annual dues unpaid.</span>
                                    </div>
                                </div>

                                <FinancialHealth :profile="profile" />
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Bottom 2-Column Filament Widgets -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Upcoming Events Widget -->
                    <section class="lg:col-span-2 rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 overflow-hidden">
                        <div class="flex items-center justify-between border-b border-gray-950/5 px-6 py-4">
                            <h2 class="text-base font-semibold text-gray-950">Upcoming Chamber Events</h2>
                            <Link
                                :href="route('news', { portal: 1 })"
                                class="inline-flex items-center gap-1 text-xs font-semibold text-[#1876C3] hover:text-[#1D2A68]"
                            >
                                View all
                                <ChevronRight class="h-3.5 w-3.5" />
                            </Link>
                        </div>

                        <div v-if="upcomingEvents.length === 0" class="px-6 py-10 text-center text-sm text-gray-500">
                            No upcoming events scheduled right now.
                        </div>

                        <div v-else class="divide-y divide-gray-950/5">
                            <div
                                v-for="event in upcomingEvents"
                                :key="event.id"
                                class="flex items-start gap-4 px-6 py-4 hover:bg-gray-50/50 transition"
                            >
                                <div class="flex-shrink-0 w-12 rounded-lg bg-[#1D2A68] text-white text-center py-1.5 px-1">
                                    <p class="text-base font-bold leading-none tabular-nums">{{ new Date(event.event_date).getDate() }}</p>
                                    <p class="text-[10px] font-semibold uppercase tracking-wide text-blue-200 mt-0.5">
                                        {{ new Date(event.event_date).toLocaleString('default', { month: 'short' }) }}
                                    </p>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-sm font-semibold text-gray-950">{{ event.title }}</p>
                                        <span class="inline-flex items-center rounded-md bg-blue-50 px-2 py-0.5 text-[11px] font-medium text-[#1876C3] ring-1 ring-inset ring-blue-600/20">
                                            {{ event.type }}
                                        </span>
                                    </div>
                                    <p v-if="event.description" class="mt-1 text-xs text-gray-500 line-clamp-2">
                                        {{ event.description }}
                                    </p>
                                    <a
                                        v-if="event.external_link"
                                        :href="event.external_link"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-[#1876C3] hover:underline"
                                    >
                                        Event Details
                                        <ExternalLink class="h-3 w-3" />
                                    </a>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Member Resources Widget -->
                    <section class="rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 overflow-hidden">
                        <div class="border-b border-gray-950/5 px-6 py-4">
                            <h2 class="text-base font-semibold text-gray-950">Chamber Resources</h2>
                        </div>
                        <div class="divide-y divide-gray-950/5">
                            <Link
                                v-for="res in resourceLinks"
                                :key="res.label"
                                :href="res.href"
                                class="flex items-center justify-between gap-3 px-5 py-3 hover:bg-gray-50 transition group"
                            >
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-gray-100 text-gray-600 group-hover:bg-[#1D2A68]/10 group-hover:text-[#1D2A68] transition flex-shrink-0">
                                        <component :is="res.icon" class="h-4 w-4" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold text-gray-900 truncate">{{ res.label }}</p>
                                        <p class="text-[11px] text-gray-500 truncate">{{ res.desc }}</p>
                                    </div>
                                </div>
                                <ChevronRight class="h-4 w-4 text-gray-400 group-hover:text-gray-700 flex-shrink-0" />
                            </Link>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
