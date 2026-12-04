<script setup>
import { computed, ref } from 'vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    LayoutDashboard,
    Building2,
    PlusCircle,
    Users,
    Newspaper,
    Award,
    Info,
    Target,
    Briefcase,
    UserCheck,
    Settings,
    ShieldCheck,
    FileBarChart2,
    UserCog,
    PanelLeftClose,
    PanelLeftOpen,
    Menu,
    X,
    ChevronDown,
    LogOut,
    ArrowLeftRight,
} from 'lucide-vue-next';

const props = defineProps({
    pageTitle: { type: String, default: '' },
});

const mobileSidebarOpen = ref(false);
const sidebarCollapsed = ref(false);
const page = usePage();

const portalMode = computed(() => page.props?.auth?.portal_mode || 'ordinary');
const canSwitchPortalMode = computed(() => Boolean(page.props?.auth?.can_switch_portal_mode));
const permissions = computed(() => page.props?.auth?.permissions || {});

const isAdminPortalUser = computed(() => {
    const p = permissions.value;
    return Boolean(
        p.is_super_admin
            || p.can_manage_finance
            || p.can_manage_content
            || p.can_manage_members
            || p.can_view_reports
            || p.can_manage_accounts
            || page.props?.auth?.user?.is_admin
    );
});

const dashboardRoute = computed(() => (isAdminPortalUser.value ? route('admin.dashboard') : route('dashboard')));
const userName = computed(() => page.props?.auth?.user?.name || 'Member');
const userEmail = computed(() => page.props?.auth?.user?.email || '');
const userInitials = computed(() =>
    userName.value
        .split(' ')
        .map((n) => n[0])
        .join('')
        .slice(0, 2)
        .toUpperCase() || 'M'
);

const switchModeTarget = computed(() => (portalMode.value === 'admin' ? 'ordinary' : 'admin'));
const switchModeLabel = computed(() => (portalMode.value === 'admin' ? 'Switch to Member Portal' : 'Switch to Admin Portal'));

const isCurrent = (name) => {
    try {
        return route().current(name);
    } catch {
        return false;
    }
};

const navGroups = computed(() => {
    if (isAdminPortalUser.value) {
        const adminItems = [
            { label: 'Admin Dashboard', href: route('admin.dashboard'), active: isCurrent('admin.dashboard'), icon: LayoutDashboard },
        ];
        if (permissions.value.can_view_reports || permissions.value.is_super_admin) {
            adminItems.push({ label: 'Reports Center', href: route('admin.reports.index'), active: isCurrent('admin.reports.*'), icon: FileBarChart2 });
        }
        if (permissions.value.can_manage_accounts || permissions.value.is_super_admin) {
            adminItems.push({ label: 'Accounts & Roles', href: route('admin.accounts.index'), active: isCurrent('admin.accounts.*'), icon: UserCog });
        }
        return [
            { heading: 'Administration', items: adminItems },
            {
                heading: 'Portal Directory',
                items: [
                    { label: 'Member Directory', href: route('directory.index', { portal: 1 }), active: isCurrent('directory.*'), icon: Users },
                    { label: 'News & Events', href: route('news', { portal: 1 }), active: isCurrent('news'), icon: Newspaper },
                ],
            },
            {
                heading: 'Account',
                items: [
                    { label: 'Account Settings', href: route('profile.edit'), active: isCurrent('profile.edit'), icon: Settings },
                ],
            },
        ];
    }

    return [
        {
            heading: 'Overview',
            items: [
                { label: 'Dashboard', href: route('dashboard'), active: isCurrent('dashboard'), icon: LayoutDashboard },
                { label: 'Add Business', href: route('profile.business.create'), active: isCurrent('profile.business.create'), icon: PlusCircle },
                { label: 'Member Directory', href: route('directory.index', { portal: 1 }), active: isCurrent('directory.*'), icon: Users },
            ],
        },
        {
            heading: 'Chamber Resources',
            items: [
                { label: 'News & Events', href: route('news', { portal: 1 }), active: isCurrent('news'), icon: Newspaper },
                { label: 'Membership Tiers', href: route('membership', { portal: 1 }), active: isCurrent('membership'), icon: Award },
                { label: 'Business Sectors', href: route('sectors', { portal: 1 }), active: isCurrent('sectors'), icon: Briefcase },
                { label: 'Strategic Goals', href: route('strategic-goals', { portal: 1 }), active: isCurrent('strategic-goals*'), icon: Target },
                { label: 'Leadership', href: route('leadership', { portal: 1 }), active: isCurrent('leadership'), icon: UserCheck },
                { label: 'About LiVCCI', href: route('about', { portal: 1 }), active: isCurrent('about'), icon: Info },
            ],
        },
        {
            heading: 'Account',
            items: [
                { label: 'Account Settings', href: route('profile.edit'), active: isCurrent('profile.edit'), icon: Settings },
            ],
        },
    ];
});
</script>

<template>
    <div class="min-h-screen bg-gray-50 text-gray-950 flex">
        <!-- Mobile Sidebar Backdrop -->
        <div
            v-if="mobileSidebarOpen"
            class="fixed inset-0 z-40 bg-gray-950/50 backdrop-blur-[1px] lg:hidden"
            @click="mobileSidebarOpen = false"
        />

        <!-- Filament-style Sidebar -->
        <aside
            :class="[
                'fixed inset-y-0 left-0 z-50 flex flex-col bg-white border-r border-gray-950/5 transition-all duration-200 ease-in-out lg:static lg:translate-x-0',
                sidebarCollapsed ? 'lg:w-[4.5rem]' : 'lg:w-64',
                mobileSidebarOpen ? 'translate-x-0 w-64 shadow-xl' : '-translate-x-full w-64',
            ]"
        >
            <!-- Brand Header -->
            <div class="flex h-16 items-center justify-between px-4 border-b border-gray-950/5 flex-shrink-0">
                <Link :href="dashboardRoute" class="flex items-center gap-2.5 min-w-0">
                    <img src="/images/logo.png" alt="LiVCCI Logo" class="h-8 w-8 object-contain flex-shrink-0" />
                    <div v-if="!sidebarCollapsed" class="min-w-0">
                        <p class="text-sm font-bold tracking-tight text-gray-950 truncate">LiVCCI Portal</p>
                        <p class="text-[11px] font-medium text-gray-500 truncate">
                            {{ isAdminPortalUser ? 'Admin Panel' : 'Member Workspace' }}
                        </p>
                    </div>
                </Link>

                <button
                    type="button"
                    class="lg:hidden rounded-lg p-1.5 text-gray-500 hover:bg-gray-100 hover:text-gray-700"
                    @click="mobileSidebarOpen = false"
                >
                    <X class="h-5 w-5" />
                </button>
            </div>

            <!-- Grouped Navigation -->
            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-6">
                <div v-for="group in navGroups" :key="group.heading" class="space-y-1">
                    <p
                        v-if="!sidebarCollapsed"
                        class="px-2.5 pb-1 text-[11px] font-semibold uppercase tracking-wider text-gray-400"
                    >
                        {{ group.heading }}
                    </p>
                    <Link
                        v-for="item in group.items"
                        :key="item.label"
                        :href="item.href"
                        :title="sidebarCollapsed ? item.label : undefined"
                        @click="mobileSidebarOpen = false"
                        :class="[
                            'group flex items-center gap-3 rounded-lg px-2.5 py-2 text-sm font-medium transition-colors',
                            item.active
                                ? 'bg-[#1D2A68]/[0.08] text-[#1D2A68] font-semibold'
                                : 'text-gray-700 hover:bg-gray-100/80 hover:text-gray-950',
                            sidebarCollapsed ? 'lg:justify-center lg:px-2' : '',
                        ]"
                    >
                        <component
                            :is="item.icon"
                            :class="[
                                'h-4 w-4 flex-shrink-0 transition-colors',
                                item.active ? 'text-[#1876C3]' : 'text-gray-400 group-hover:text-gray-600',
                            ]"
                        />
                        <span v-if="!sidebarCollapsed" class="truncate">{{ item.label }}</span>
                    </Link>
                </div>
            </nav>

            <!-- Sidebar Footer -->
            <div class="border-t border-gray-950/5 p-3 flex-shrink-0">
                <button
                    type="button"
                    @click="sidebarCollapsed = !sidebarCollapsed"
                    class="hidden lg:flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-xs font-medium text-gray-500 hover:bg-gray-100 hover:text-gray-900 transition"
                    :class="sidebarCollapsed ? 'justify-center' : ''"
                >
                    <PanelLeftOpen v-if="sidebarCollapsed" class="h-4 w-4" />
                    <PanelLeftClose v-else class="h-4 w-4" />
                    <span v-if="!sidebarCollapsed">Collapse sidebar</span>
                </button>
            </div>
        </aside>

        <!-- Main Column -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Filament-style Topbar -->
            <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-4 bg-white/95 backdrop-blur border-b border-gray-950/5 px-4 sm:px-6 lg:px-8">
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        type="button"
                        class="lg:hidden rounded-lg p-2 text-gray-500 hover:bg-gray-100 hover:text-gray-700"
                        @click="mobileSidebarOpen = true"
                    >
                        <Menu class="h-5 w-5" />
                    </button>

                    <!-- Page Heading / Breadcrumb Slot -->
                    <div v-if="$slots.header" class="min-w-0 flex-1">
                        <slot name="header" />
                    </div>
                    <h2 v-else-if="pageTitle" class="text-base font-semibold text-gray-950 truncate">
                        {{ pageTitle }}
                    </h2>
                </div>

                <!-- Right Controls -->
                <div class="flex items-center gap-3 flex-shrink-0">
                    <span
                        v-if="isAdminPortalUser"
                        class="hidden sm:inline-flex items-center gap-1 rounded-md bg-amber-50 px-2 py-1 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-600/20"
                    >
                        <ShieldCheck class="h-3.5 w-3.5" />
                        Admin
                    </span>

                    <!-- User Avatar Dropdown -->
                    <Dropdown align="right" width="56">
                        <template #trigger>
                            <button
                                type="button"
                                class="flex items-center gap-2.5 rounded-full bg-white p-1 pr-2.5 text-sm font-medium text-gray-700 ring-1 ring-gray-950/10 hover:bg-gray-50 transition focus:outline-none"
                            >
                                <span class="flex h-7 w-7 items-center justify-center rounded-full bg-[#1D2A68] text-xs font-bold text-white">
                                    {{ userInitials }}
                                </span>
                                <span class="hidden sm:block max-w-[140px] truncate text-xs font-semibold text-gray-800">
                                    {{ userName }}
                                </span>
                                <ChevronDown class="h-3.5 w-3.5 text-gray-400" />
                            </button>
                        </template>

                        <template #content>
                            <div class="px-4 py-2.5 border-b border-gray-100">
                                <p class="text-xs font-semibold text-gray-900 truncate">{{ userName }}</p>
                                <p class="text-[11px] text-gray-500 truncate">{{ userEmail }}</p>
                            </div>
                            <DropdownLink
                                v-if="canSwitchPortalMode"
                                :href="route('portal.mode.set')"
                                method="post"
                                as="button"
                                :data="{ mode: switchModeTarget }"
                            >
                                <span class="inline-flex items-center gap-2">
                                    <ArrowLeftRight class="h-3.5 w-3.5 text-gray-400" />
                                    {{ switchModeLabel }}
                                </span>
                            </DropdownLink>
                            <DropdownLink :href="route('profile.edit')">
                                <span class="inline-flex items-center gap-2">
                                    <Settings class="h-3.5 w-3.5 text-gray-400" />
                                    Account Settings
                                </span>
                            </DropdownLink>
                            <DropdownLink
                                :href="route('logout')"
                                method="post"
                                as="button"
                            >
                                <span class="inline-flex items-center gap-2 text-red-600">
                                    <LogOut class="h-3.5 w-3.5" />
                                    Sign Out
                                </span>
                            </DropdownLink>
                        </template>
                    </Dropdown>
                </div>
            </header>

            <!-- Page Content -->
            <main class="flex-1">
                <slot />
            </main>
        </div>
    </div>
</template>
