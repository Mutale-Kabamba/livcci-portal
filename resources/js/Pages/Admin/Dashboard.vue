<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FinanceTicker from '@/Components/FinanceTicker.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watchEffect } from 'vue';
import { confirmAction, showError, showInfo, showSuccess } from '@/utils/dialogs';
import { mediaUrl } from '@/utils/media';

const props = defineProps({
    profiles: Array,
    events: Array,
    invoices: Array,
    strategicPlan: Object,
    financialHealth: Object,
    sectorStats: Array,
    siteContents: Array,
});

const page = usePage();

const formattedRole = computed(() => {
    const role = String(page.props?.auth?.user?.role || '').trim();
    if (!role) return 'Admin';

    return role
        .replace(/_/g, ' ')
        .split(' ')
        .filter(Boolean)
        .map((part) => part.charAt(0).toUpperCase() + part.slice(1).toLowerCase())
        .join(' ');
});

const permissions = computed(() => page.props?.auth?.permissions || {});
const canManageFinance = computed(() => Boolean(permissions.value.can_manage_finance || permissions.value.is_super_admin));
const canManageContent = computed(() => Boolean(permissions.value.can_manage_content || permissions.value.is_super_admin));
const canManageMembers = computed(() => Boolean(permissions.value.can_manage_members || permissions.value.is_super_admin));
const canViewReports = computed(() => Boolean(permissions.value.can_view_reports || permissions.value.is_super_admin));
const canManageAccounts = computed(() => Boolean(permissions.value.can_manage_accounts || permissions.value.is_super_admin));

const availableTabs = computed(() => {
    const tabs = ['overview'];
    if (canManageMembers.value) tabs.push('member-management');
    if (canManageFinance.value) tabs.push('financials');
    if (canManageMembers.value) tabs.push('strategic-plan');
    if (canManageContent.value) tabs.push('leadership');
    if (canManageContent.value) tabs.push('settings');
    return tabs;
});

const activeTab = ref('overview');

watchEffect(() => {
    if (!availableTabs.value.includes(activeTab.value)) {
        activeTab.value = availableTabs.value[0] || 'member-management';
    }
});

// Member Status Form
const statusForm = useForm({
    status: ''
});

const updateStatus = (profileId, newStatus) => {
    statusForm.status = newStatus;
    statusForm.patch(route('admin.members.status', profileId), {
        preserveScroll: true,
        onSuccess: () => showSuccess('Status successfully updated to ' + newStatus),
        onError: () => showError('Failed to update status.'),
    });
};

const paymentForm = useForm({});

const invoiceStoreForm = useForm({
    profile_id: null,
    membership_type: '',
});

const confirmPayment = (invoiceId) => {
    paymentForm.patch(route('admin.invoices.paid', invoiceId), {
        preserveScroll: true,
        onSuccess: () => showSuccess('Payment confirmed and subscription updated.'),
        onError: () => showError('Failed to confirm payment.'),
    });
};

const generateInvoice = (profile) => {
    invoiceStoreForm.profile_id = profile.id;
    invoiceStoreForm.membership_type = profile.membership_type || '';

    invoiceStoreForm.post(route('admin.invoices.store'), {
        preserveScroll: true,
        onSuccess: () => showSuccess('Invoice generated successfully.'),
        onError: () => showError('Failed to generate invoice. Ensure membership type is set.'),
    });
};

const strategicGoals = [
    { key: 'goal_1', label: 'Strategic Goal 1: Membership Growth' },
    { key: 'goal_2', label: 'Strategic Goal 2: SME Support and Advocacy' },
    { key: 'goal_3', label: 'Strategic Goal 3: Tourism and Trade Expansion' },
    { key: 'goal_4', label: 'Strategic Goal 4: Skills and Innovation' },
    { key: 'goal_5', label: 'Strategic Goal 5: Institutional Strengthening' }
];

const strategicPlanForm = useForm({
    goal_1: props.strategicPlan?.goal_1 ?? 0,
    goal_2: props.strategicPlan?.goal_2 ?? 0,
    goal_3: props.strategicPlan?.goal_3 ?? 0,
    goal_4: props.strategicPlan?.goal_4 ?? 0,
    goal_5: props.strategicPlan?.goal_5 ?? 0,
});

const clampPercentage = (value) => {
    const numericValue = Number.parseInt(value, 10);
    if (Number.isNaN(numericValue)) return 0;
    return Math.max(0, Math.min(100, numericValue));
};

const setGoalValue = (key, value) => {
    strategicPlanForm[key] = clampPercentage(value);
};

const saveStrategicPlan = () => {
    strategicPlanForm.post(route('admin.strategic-plan.save'), {
        preserveScroll: true,
        onSuccess: () => showSuccess('Strategic plan tracker updated.'),
        onError: () => showError('Failed to save strategic plan tracker.'),
    });
};

const collectionPercentage = computed(() => {
    const value = Number(props.financialHealth?.collectionPercentage ?? 0);
    return Math.max(0, Math.min(100, value));
});

const totalExpectedRevenue = computed(() => Number(props.financialHealth?.totalExpectedRevenue ?? 0));
const totalActualRevenue = computed(() => Number(props.financialHealth?.totalActualRevenue ?? 0));

const publishedEventsCount = computed(() => Array.isArray(props.events) ? props.events.length : 0);
const externalLinksCount = computed(() => (Array.isArray(props.events) ? props.events : []).filter((event) => Boolean(event?.external_link)).length);
const publishedNewsCount = computed(() => (Array.isArray(props.events) ? props.events : []).filter((event) => String(event?.type || '').toLowerCase() === 'news').length);

const sectorPalette = ['#1D2A68', '#1876C3', '#3B82F6', '#F4B223', '#14B8A6', '#F97316', '#9333EA'];

const sectorStatsWithPercent = computed(() => {
    const rows = Array.isArray(props.sectorStats) ? props.sectorStats : [];
    const total = rows.reduce((sum, row) => sum + Number(row.count || 0), 0);

    return rows.map((row, index) => {
        const count = Number(row.count || 0);
        return {
            sector: row.sector,
            count,
            percent: total > 0 ? (count / total) * 100 : 0,
            color: sectorPalette[index % sectorPalette.length],
        };
    });
});

const sectorChartStyle = computed(() => {
    if (sectorStatsWithPercent.value.length === 0) {
        return { background: '#e5e7eb' };
    }

    let cursor = 0;
    const slices = sectorStatsWithPercent.value.map((item) => {
        const start = cursor;
        cursor += item.percent;
        return `${item.color} ${start.toFixed(2)}% ${cursor.toFixed(2)}%`;
    });

    return {
        background: `conic-gradient(${slices.join(', ')})`,
    };
});

// Event Posting Form
const showEventModal = ref(false);
const imagePreview = ref(null);
const eventError = ref('');
const editingEventId = ref(null);
const eventForm = useForm({
    title: '',
    type: 'Meeting',
    event_date: '',
    event_end_date: '',
    description: '',
    external_link: '',
    image: null
});

const handleImageUpload = (event) => {
    const file = event.target.files[0];
    if (file) {
        eventForm.image = file;
        const reader = new FileReader();
        reader.onload = (e) => {
            imagePreview.value = e.target.result;
        };
        reader.readAsDataURL(file);
    }
};

const resetEventForm = () => {
    showEventModal.value = false;
    imagePreview.value = null;
    eventError.value = '';
    editingEventId.value = null;
    eventForm.image = null;
    eventForm.clearErrors();
    eventForm.reset();
    // Clear file input
    const fileInput = document.getElementById('imageInput');
    if (fileInput) fileInput.value = '';
};

const openEventModal = () => {
    resetEventForm();
    showEventModal.value = true;
};

const editEvent = (event) => {
    // Reset form first to ensure clean state
    eventForm.reset();
    eventForm.clearErrors();
    
    // Now populate with event data
    eventForm.title = event.title;
    eventForm.type = event.type;
    eventForm.event_date = event.event_date;
    eventForm.event_end_date = event.event_end_date || '';
    eventForm.description = event.description;
    eventForm.external_link = event.external_link || '';
    
    // Set the editing ID
    editingEventId.value = event.id;
    
    // Show preview of existing image
    imagePreview.value = mediaUrl(event.image_url);
    showEventModal.value = true;
};

const submitEvent = () => {
    eventError.value = '';

    if (editingEventId.value) {
        // For PATCH requests, we'll use fetch with FormData
        const formData = new FormData();
        formData.append('_method', 'PATCH');
        formData.append('title', eventForm.title);
        formData.append('type', eventForm.type);
        formData.append('event_date', eventForm.event_date || null);
        formData.append('description', eventForm.description);
        // Only append external_link if it has a value
        if (eventForm.external_link && eventForm.external_link.trim()) {
            formData.append('external_link', eventForm.external_link.trim());
        }
        
        if (eventForm.image && eventForm.image instanceof File) {
            formData.append('image', eventForm.image);
        }

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        console.log('Submitting update with event ID:', editingEventId.value);
        console.log('CSRF Token found:', csrfToken ? 'Yes' : 'No');
        console.log('Route:', route('admin.events.update', editingEventId.value));

        fetch(route('admin.events.update', editingEventId.value), {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: formData,
            redirect: 'follow',
        })
        .then(response => {
            console.log('Response status:', response.status);
            console.log('Response ok:', response.ok);
            console.log('Response headers:', response.headers);
            
            // Success: status 200, 201, 204, or 2xx range
            if (response.ok) {
                showSuccess('Event updated!');
                resetEventForm();
                showEventModal.value = false;
                location.reload();
                return;
            }
            
            // CSRF Token error
            if (response.status === 419) {
                eventError.value = 'Session expired. Please refresh the page and try again.';
                return;
            }
            
            // Validation errors: 422
            if (response.status === 422) {
                return response.json().then(data => {
                    console.log('Validation errors:', data);
                    eventError.value = Object.values(data.errors || {}).flat().join(', ') || 'Validation failed.';
                }).catch(err => {
                    console.error('Error parsing validation response:', err);
                    eventError.value = 'Validation failed.';
                });
            }
            
            // Server errors: 500, etc
            if (response.status >= 500) {
                return response.text().then(text => {
                    console.error('Server error:', text);
                    eventError.value = 'Server error (Status ' + response.status + '). Please contact support.';
                });
            }
            
            // Other errors
            return response.text().then(text => {
                console.error('Response text:', text);
                console.error('Response status code:', response.status);
                eventError.value = 'Failed to update event (Status: ' + response.status + '). Please try again.';
            });
        })
        .catch(error => {
            console.error('Update fetch error:', error);
            eventError.value = 'Network error: ' + error.message;
        });
    } else {
        eventForm.post(route('admin.events.store'), {
            onSuccess: () => {
                resetEventForm();
                showEventModal.value = false;
                showSuccess('Event Published!');
                location.reload();
            },
            onError: (errors) => {
                console.log('Event submission errors:', errors);
                eventError.value = Object.values(errors).flat().join(', ') || 'Failed to publish event. Please try again.';
            }
        });
    }
};

const deleteEvent = (eventId) => {
    confirmAction({
        title: 'Delete this event?',
        text: 'This action cannot be undone.',
        confirmText: 'Delete event',
    }).then((confirmed) => {
        if (!confirmed) return;

        const deleteForm = useForm({});
        deleteForm.delete(route('admin.events.destroy', eventId), {
            onSuccess: () => {
                showSuccess('Event deleted!');
                location.reload();
            },
            onError: (error) => {
                showError('Failed to delete event');
                console.log(error);
            }
        });
    });
};

// Review Application Modal
const selectedProfile = ref(null);
const showReviewModal = ref(false);
const openReviewModal = (profile) => {
    selectedProfile.value = profile;
    showReviewModal.value = true;
};
const closeReviewModal = () => {
    showReviewModal.value = false;
    selectedProfile.value = null;
};
const parsedDocuments = computed(() => {
    if (!selectedProfile.value?.document_paths) return {};
    try {
        const docs = typeof selectedProfile.value.document_paths === 'string'
            ? JSON.parse(selectedProfile.value.document_paths)
            : selectedProfile.value.document_paths;
        return docs || {};
    } catch { return {}; }
});
const documentLabels = {
    certificate_of_incorporation: 'Certificate of Incorporation',
    tpin_certificate: 'TPIN Certificate',
    zra_tax_clearance: 'ZRA Tax Clearance',
    napsa_certificate: 'NAPSA Certificate',
    wcfcb_certificate: 'WCFCB Certificate',
    company_profile: 'Company Profile',
};
const getDocUrl = (path) => path ? '/storage/' + path : null;

const showPaymentModal = ref(false);
const selectedPaymentProfileId = ref(null);
const paymentRecordForm = useForm({
    amount: '',
    payment_method: 'Cash',
    reference: '',
    payment_date: new Date().toISOString().slice(0, 10),
});

const selectedPaymentProfile = computed(() =>
    (props.profiles || []).find((profile) => profile.id === selectedPaymentProfileId.value) || null
);

const paymentProgress = (profile) => {
    const annualFee = Number(profile.annual_fee || 0);
    const amountPaid = Number(profile.amount_paid || 0);
    if (annualFee <= 0) return 0;
    return Math.max(0, Math.min(100, (amountPaid / annualFee) * 100));
};

const paymentEligibility = (profile) => {
    return paymentProgress(profile) >= 50;
};

const openPaymentModal = (profile) => {
    selectedPaymentProfileId.value = profile.id;
    paymentRecordForm.reset();
    paymentRecordForm.clearErrors();
    paymentRecordForm.payment_method = 'Cash';
    paymentRecordForm.payment_date = new Date().toISOString().slice(0, 10);
    showPaymentModal.value = true;
};

const closePaymentModal = () => {
    showPaymentModal.value = false;
    selectedPaymentProfileId.value = null;
};

const submitPaymentRecord = () => {
    if (!selectedPaymentProfileId.value) return;

    paymentRecordForm.post(route('admin.members.payments.store', selectedPaymentProfileId.value), {
        preserveScroll: true,
        onSuccess: () => {
            closePaymentModal();
            showSuccess('Payment saved successfully.');
            location.reload();
        },
        onError: () => {
            showError('Failed to save payment.');
        },
    });
};

const getSiteContent = (page, section) => {
    const rows = Array.isArray(props.siteContents) ? props.siteContents : [];
    return rows.find((item) => item.page === page && item.section === section)?.content || {};
};

const spotlightDefaults = getSiteContent('home', 'member_spotlight');
const spotlightForm = useForm({
    page: 'home',
    section: 'member_spotlight',
    content: {
        title: spotlightDefaults?.title || 'Member (Business Profile) Spotlight',
        subtitle: spotlightDefaults?.subtitle || 'Featured chamber member of the week',
        blurb: spotlightDefaults?.blurb || 'Discover outstanding member businesses and connect with trusted companies in our network.',
        cta_text: spotlightDefaults?.cta_text || 'View Full Profile',
        profile_id: spotlightDefaults?.profile_id || null,
    },
});

const approvedProfiles = computed(() => (props.profiles || []).filter((profile) => profile.status === 'approved'));

const defaultLeadershipMembers = [
    { position: 'President', name: 'Banwell Mwila', gender: 'male', contact: { phone: '', whatsapp: '', facebook: '', linkedin: '' } },
    { position: 'Vice President', name: 'Anthony Ranjan', gender: 'male', contact: { phone: '', whatsapp: '', facebook: '', linkedin: '' } },
    { position: 'Vice President', name: 'Peggy M. Hamukoma', gender: 'female', contact: { phone: '', whatsapp: '', facebook: '', linkedin: '' } },
    { position: 'Secretary', name: 'Peter Katebe', gender: 'male', contact: { phone: '', whatsapp: '', facebook: '', linkedin: '' } },
    { position: 'Vice Secretary', name: 'Steven Mwiinga', gender: 'male', contact: { phone: '', whatsapp: '', facebook: '', linkedin: '' } },
    { position: 'Treasurer', name: 'Kennedy Chaile', gender: 'male', contact: { phone: '', whatsapp: '', facebook: '', linkedin: '' } },
    { position: 'Marketing Officer', name: 'Petronella Mbesha', gender: 'female', contact: { phone: '', whatsapp: '', facebook: '', linkedin: '' } },
    { position: 'Membership Officer', name: 'Isaac Kapya', gender: 'male', contact: { phone: '', whatsapp: '', facebook: '', linkedin: '' } },
    { position: 'Research Officer', name: 'Diana Chipasha', gender: 'female', contact: { phone: '', whatsapp: '', facebook: '', linkedin: '' } },
    { position: 'Trustee', name: 'Nyambe Mwangala', gender: 'male', contact: { phone: '', whatsapp: '', facebook: '', linkedin: '' } },
    { position: 'Trustee', name: 'Dickson Mwika', gender: 'male', contact: { phone: '', whatsapp: '', facebook: '', linkedin: '' } },
    { position: 'Trustee', name: 'Ruth Hansen', gender: 'female', contact: { phone: '', whatsapp: '', facebook: '', linkedin: '' } },
];

const leadershipDefaults = getSiteContent('leadership', 'board_members');
const leadershipSeed = Array.isArray(leadershipDefaults) && leadershipDefaults.length > 0
    ? leadershipDefaults
    : defaultLeadershipMembers;

const leadershipForm = useForm({
    page: 'leadership',
    section: 'board_members',
    content: leadershipSeed.map((member) => ({
        name: member?.name || '',
        position: member?.position || '',
        gender: member?.gender === 'female' ? 'female' : 'male',
        contact: {
            phone: member?.contact?.phone || '',
            whatsapp: member?.contact?.whatsapp || '',
            facebook: member?.contact?.facebook || '',
            linkedin: member?.contact?.linkedin || '',
        },
    })),
});

const addLeadershipMember = () => {
    leadershipForm.content.push({
        name: '',
        position: '',
        gender: 'male',
        contact: {
            phone: '',
            whatsapp: '',
            facebook: '',
            linkedin: '',
        },
    });
};

const removeLeadershipMember = (index) => {
    leadershipForm.content.splice(index, 1);
};

const saveLeadershipMembers = () => {
    if (!Array.isArray(leadershipForm.content) || leadershipForm.content.length === 0) {
        showInfo('Please add at least one leadership member.');
        return;
    }

    leadershipForm.put(route('admin.content.upsert'), {
        preserveScroll: true,
        onSuccess: () => showSuccess('Leadership members updated successfully.'),
        onError: () => showError('Failed to update leadership members.'),
    });
};

const saveMemberSpotlight = () => {
    spotlightForm.put(route('admin.content.upsert'), {
        preserveScroll: true,
        onSuccess: () => showSuccess('Member spotlight updated successfully.'),
        onError: () => showError('Failed to update member spotlight.'),
    });
};

</script>

<template>
    <Head title="Secretariat Command Center" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-[#1D2A68] leading-tight">LivCCI {{ formattedRole }} Dashboard</h2>
                <div class="flex items-center gap-3">
                    <Link v-if="canViewReports" :href="route('admin.reports.index')" class="bg-[#1D2A68] text-white text-sm font-bold py-2 px-4 rounded hover:bg-[#15204f] shadow-sm transition">
                        Reports Center
                    </Link>
                    <Link v-if="canManageAccounts" :href="route('admin.accounts.index')" class="bg-white border border-[#1D2A68] text-[#1D2A68] text-sm font-bold py-2 px-4 rounded hover:bg-gray-50 shadow-sm transition">
                        Manage Accounts
                    </Link>
                    <button v-if="canManageContent" @click="openEventModal()" class="bg-[#1876C3] text-white text-sm font-bold py-2 px-4 rounded hover:bg-[#1460A0] shadow-md transition">
                        + Post New Event
                    </button>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">
                <FinanceTicker
                    v-if="canManageFinance"
                    :revenue-collected-today="Number(financialHealth?.revenueCollectedToday || 0)"
                    :total-outstanding-receivables="Number(financialHealth?.totalOutstandingReceivables || 0)"
                    :activation-pipeline="Number(financialHealth?.activationPipeline || 0)"
                />

                <div v-else-if="canManageContent" class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="bg-white shadow sm:rounded-lg p-6 border-l-4 border-[#1876C3]">
                        <div class="text-xs font-bold text-gray-400 uppercase">Published Updates</div>
                        <div class="mt-1 text-3xl font-bold text-[#1D2A68]">{{ publishedEventsCount }}</div>
                    </div>
                    <div class="bg-white shadow sm:rounded-lg p-6 border-l-4 border-[#F4B223]">
                        <div class="text-xs font-bold text-gray-400 uppercase">External Coverage Links</div>
                        <div class="mt-1 text-3xl font-bold text-[#1D2A68]">{{ externalLinksCount }}</div>
                    </div>
                    <div class="bg-white shadow sm:rounded-lg p-6 border-l-4 border-green-500">
                        <div class="text-xs font-bold text-gray-400 uppercase">Published News Posts</div>
                        <div class="mt-1 text-3xl font-bold text-[#1D2A68]">{{ publishedNewsCount }}</div>
                    </div>
                </div>

                <div class="bg-white shadow sm:rounded-lg p-2">
                    <div class="flex flex-wrap gap-2">
                        <button
                            @click="activeTab = 'overview'"
                            class="px-4 py-3 rounded-lg text-sm font-bold transition"
                            :class="activeTab === 'overview' ? 'bg-[#1D2A68] text-white shadow' : 'bg-white text-[#1D2A68] border border-[#1876C3] hover:bg-[#1876C3]/10'"
                        >
                            Overview
                        </button>
                        <button
                            v-if="canManageMembers"
                            @click="activeTab = 'member-management'"
                            class="px-4 py-3 rounded-lg text-sm font-bold transition"
                            :class="activeTab === 'member-management' ? 'bg-[#1D2A68] text-white shadow' : 'bg-white text-[#1D2A68] border border-[#1876C3] hover:bg-[#1876C3]/10'"
                        >
                            Member Management
                        </button>
                        <button
                            v-if="canManageFinance"
                            @click="activeTab = 'financials'"
                            class="px-4 py-3 rounded-lg text-sm font-bold transition"
                            :class="activeTab === 'financials' ? 'bg-[#1D2A68] text-white shadow' : 'bg-white text-[#1D2A68] border border-[#1876C3] hover:bg-[#1876C3]/10'"
                        >
                            Financials
                        </button>
                        <button
                            v-if="canManageMembers"
                            @click="activeTab = 'strategic-plan'"
                            class="px-4 py-3 rounded-lg text-sm font-bold transition"
                            :class="activeTab === 'strategic-plan' ? 'bg-[#1D2A68] text-white shadow' : 'bg-white text-[#1D2A68] border border-[#1876C3] hover:bg-[#1876C3]/10'"
                        >
                            Strategic Plan
                        </button>
                        <button
                            v-if="canManageContent"
                            @click="activeTab = 'leadership'"
                            class="px-4 py-3 rounded-lg text-sm font-bold transition"
                            :class="activeTab === 'leadership' ? 'bg-[#1D2A68] text-white shadow' : 'bg-white text-[#1D2A68] border border-[#1876C3] hover:bg-[#1876C3]/10'"
                        >
                            Leadership Management
                        </button>
                        <button
                            v-if="canManageContent"
                            @click="activeTab = 'settings'"
                            class="px-4 py-3 rounded-lg text-sm font-bold transition"
                            :class="activeTab === 'settings' ? 'bg-[#1D2A68] text-white shadow' : 'bg-white text-[#1D2A68] border border-[#1876C3] hover:bg-[#1876C3]/10'"
                        >
                            Published Events
                        </button>
                        <Link
                            v-if="canViewReports"
                            :href="route('admin.reports.index')"
                            class="px-4 py-3 rounded-lg text-sm font-bold transition text-center bg-white text-[#1D2A68] border border-[#1876C3] hover:bg-[#1876C3]/10"
                        >
                            Reports
                        </Link>
                    </div>
                </div>

                <div v-if="availableTabs.length === 0" class="bg-yellow-50 border border-yellow-200 text-yellow-800 rounded-lg p-4 text-sm font-medium">
                    No modules are currently assigned to your account. Contact a Super Admin to update your role permissions.
                </div>

                <template v-if="activeTab === 'overview'">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div class="bg-white shadow sm:rounded-lg p-6 border-l-4 border-[#1876C3]">
                            <div class="text-xs font-bold text-gray-400 uppercase">Total Applications</div>
                            <div class="mt-1 text-3xl font-bold text-[#1D2A68]">{{ profiles.length }}</div>
                        </div>
                        <div class="bg-white shadow sm:rounded-lg p-6 border-l-4 border-green-500">
                            <div class="text-xs font-bold text-gray-400 uppercase">Active Members</div>
                            <div class="mt-1 text-3xl font-bold text-green-600">{{ profiles.filter(p => p.status === 'approved').length }}</div>
                        </div>
                        <div class="bg-white shadow sm:rounded-lg p-6 border-l-4 border-yellow-500">
                            <div class="text-xs font-bold text-gray-400 uppercase">Pending Review</div>
                            <div class="mt-1 text-3xl font-bold text-yellow-600">{{ profiles.filter(p => p.status === 'pending').length }}</div>
                        </div>
                    </div>

                    <div class="bg-white shadow sm:rounded-lg p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-bold text-[#1D2A68]">Chamber Diversity</h3>
                            <span class="text-xs font-semibold text-gray-500 uppercase">Members by Sector</span>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-center">
                            <div class="flex justify-center">
                                <div class="relative h-56 w-56 rounded-full" :style="sectorChartStyle">
                                    <div class="absolute inset-8 rounded-full bg-white flex items-center justify-center text-center">
                                        <div>
                                            <div class="text-xs text-gray-500 uppercase">Sectors</div>
                                            <div class="text-2xl font-extrabold text-[#1D2A68]">{{ sectorStatsWithPercent.length }}</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="space-y-2 max-h-56 overflow-y-auto pr-1">
                                <div v-if="sectorStatsWithPercent.length === 0" class="text-sm text-gray-500">No approved members available for sector stats.</div>
                                <div v-for="item in sectorStatsWithPercent" :key="item.sector" class="flex items-center justify-between text-sm">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="h-3 w-3 rounded-full flex-shrink-0" :style="{ backgroundColor: item.color }"></span>
                                        <span class="text-gray-700 truncate">{{ item.sector }}</span>
                                    </div>
                                    <span class="font-semibold text-[#1D2A68]">{{ item.count }} ({{ item.percent.toFixed(1) }}%)</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-if="canManageFinance" class="bg-white shadow sm:rounded-lg p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-bold text-[#1D2A68]">Financial Snapshot</h3>
                            <span class="text-sm font-semibold text-[#1876C3]">{{ collectionPercentage.toFixed(1) }}% Collected</span>
                        </div>
                        <div class="w-full h-4 bg-gray-200 rounded-full overflow-hidden">
                            <div class="h-full bg-gradient-to-r from-[#1876C3] to-[#1D2A68] transition-all duration-300" :style="{ width: collectionPercentage + '%' }"></div>
                        </div>
                        <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                            <div class="rounded-lg bg-gray-50 p-4 border border-gray-200">
                                <div class="text-gray-500 uppercase text-xs font-semibold">Total Expected Revenue</div>
                                <div class="text-xl font-extrabold text-[#1D2A68] mt-1">ZMW {{ totalExpectedRevenue.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}</div>
                            </div>
                            <div class="rounded-lg bg-green-50 p-4 border border-green-200">
                                <div class="text-green-700 uppercase text-xs font-semibold">Total Actual Revenue</div>
                                <div class="text-xl font-extrabold text-green-700 mt-1">ZMW {{ totalActualRevenue.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}</div>
                            </div>
                        </div>
                    </div>
                </template>

                <template v-if="activeTab === 'member-management' && canManageMembers">
                    <div class="bg-white shadow sm:rounded-lg overflow-hidden">
                        <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50">
                            <h3 class="text-lg font-bold text-[#1D2A68]">Manage Member Directory</h3>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Company</th>
                                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Type/Category</th>
                                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Contact</th>
                                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">TPIN/PACRA</th>
                                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Financial</th>
                                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Status</th>
                                        <th class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase w-72">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-100">
                                    <tr v-for="profile in profiles" :key="profile.id" class="hover:bg-gray-50">
                                        <td class="px-6 py-4">
                                            <div class="text-sm font-bold text-gray-900">{{ profile.company_name }}</div>
                                            <div class="text-xs text-gray-500 max-w-xs truncate">{{ profile.short_description }}</div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="text-sm text-gray-900">
                                                <span class="font-medium">{{ profile.member_type }}</span>
                                            </div>
                                            <div class="text-xs text-gray-500">{{ profile.member_category }}</div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="text-sm text-gray-900">{{ profile.contact_email }}</div>
                                            <div class="text-xs text-gray-500">{{ profile.phone }}</div>
                                            <div v-if="profile.address" class="text-xs text-gray-500 max-w-xs truncate">{{ profile.address }}</div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="text-sm text-gray-900">{{ profile.tpin }}</div>
                                            <div v-if="profile.pacra_reg_no" class="text-xs text-gray-500">{{ profile.pacra_reg_no }}</div>
                                        </td>
                                        <td class="px-6 py-4 min-w-[240px]">
                                            <div class="text-xs text-gray-500 mb-1">
                                                Paid: ZMW {{ Number(profile.amount_paid || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }} /
                                                {{ Number(profile.annual_fee || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
                                            </div>
                                            <div class="w-full h-2 bg-gray-200 rounded-full overflow-hidden">
                                                <div class="h-full transition-all duration-300" :class="paymentEligibility(profile) ? 'bg-green-500' : 'bg-yellow-500'" :style="{ width: paymentProgress(profile).toFixed(2) + '%' }"></div>
                                            </div>
                                            <div class="mt-2">
                                                <span v-if="paymentEligibility(profile)" class="px-2 py-1 text-[10px] font-bold rounded-full bg-green-100 text-green-700 uppercase">Ready - Eligible for Directory</span>
                                                <span v-else class="px-2 py-1 text-[10px] font-bold rounded-full bg-yellow-100 text-yellow-700 uppercase">Inactive - Insufficient Payment</span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="px-2 py-1 text-[10px] font-bold rounded-full uppercase"
                                                  :class="profile.status === 'approved' ? 'bg-green-100 text-green-700' : profile.status === 'pending' ? 'bg-yellow-100 text-yellow-700' : 'bg-red-100 text-red-700'">
                                                {{ profile.status }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <details class="relative inline-block text-left">
                                                <summary class="list-none cursor-pointer inline-flex items-center gap-2 rounded-full border border-[#1D2A68]/20 bg-white px-3 py-1.5 text-xs font-bold text-[#1D2A68] hover:border-[#1876C3] hover:text-[#1876C3] transition">
                                                    Actions
                                                    <span class="text-[10px]">▼</span>
                                                </summary>
                                                <div class="absolute right-0 mt-2 w-44 rounded-lg border border-gray-200 bg-white shadow-lg z-20 p-1">
                                                    <button
                                                        @click="openReviewModal(profile)"
                                                        class="block w-full rounded-md px-3 py-2 text-left text-xs font-semibold text-[#1D2A68] hover:bg-[#1D2A68]/10"
                                                    >
                                                        📋 Review Application
                                                    </button>
                                                    <a
                                                        v-if="profile.status === 'approved'"
                                                        :href="route('admin.members.certificate', profile.id)"
                                                        class="block w-full rounded-md px-3 py-2 text-xs font-semibold text-[#1876C3] hover:bg-[#1876C3]/10"
                                                    >
                                                        Download Certificate
                                                    </a>
                                                    <button
                                                        @click="generateInvoice(profile)"
                                                        class="block w-full rounded-md px-3 py-2 text-left text-xs font-semibold text-[#1D2A68] hover:bg-[#1D2A68]/10"
                                                    >
                                                        Generate Invoice
                                                    </button>
                                                    <button
                                                        v-if="canManageFinance"
                                                        @click="openPaymentModal(profile)"
                                                        class="block w-full rounded-md px-3 py-2 text-left text-xs font-semibold text-[#1876C3] hover:bg-[#1876C3]/10"
                                                    >
                                                        Record Payment
                                                    </button>
                                                    <button
                                                        @click="updateStatus(profile.id, 'approved')"
                                                        class="block w-full rounded-md px-3 py-2 text-left text-xs font-semibold text-green-700 hover:bg-green-50"
                                                    >
                                                        Approve
                                                    </button>
                                                    <button
                                                        @click="updateStatus(profile.id, 'suspended')"
                                                        class="block w-full rounded-md px-3 py-2 text-left text-xs font-semibold text-orange-700 hover:bg-orange-50"
                                                    >
                                                        Suspend
                                                    </button>
                                                    <button
                                                        @click="updateStatus(profile.id, 'deactivated')"
                                                        class="block w-full rounded-md px-3 py-2 text-left text-xs font-semibold text-red-700 hover:bg-red-50"
                                                    >
                                                        Deactivate
                                                    </button>
                                                </div>
                                            </details>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="bg-white shadow sm:rounded-lg overflow-hidden mb-6">
                        <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50">
                            <h3 class="text-lg font-bold text-[#1D2A68]">Home Member Spotlight</h3>
                            <p class="text-sm text-gray-500 mt-1">Manage the spotlight section shown on the home page.</p>
                        </div>
                        <div class="p-6 space-y-4">
                            <div>
                                <label class="text-xs font-bold text-gray-500 uppercase">Spotlight Member</label>
                                <select v-model="spotlightForm.content.profile_id" class="w-full border-gray-200 rounded-lg p-3 mt-1">
                                    <option :value="null">-- Select Approved Member --</option>
                                    <option v-for="profile in approvedProfiles" :key="profile.id" :value="profile.id">{{ profile.company_name }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs font-bold text-gray-500 uppercase">Title</label>
                                <input v-model="spotlightForm.content.title" type="text" class="w-full border-gray-200 rounded-lg p-3 mt-1">
                            </div>
                            <div>
                                <label class="text-xs font-bold text-gray-500 uppercase">Subtitle</label>
                                <input v-model="spotlightForm.content.subtitle" type="text" class="w-full border-gray-200 rounded-lg p-3 mt-1">
                            </div>
                            <div>
                                <label class="text-xs font-bold text-gray-500 uppercase">Blurb</label>
                                <textarea v-model="spotlightForm.content.blurb" rows="3" class="w-full border-gray-200 rounded-lg p-3 mt-1"></textarea>
                            </div>
                            <div>
                                <label class="text-xs font-bold text-gray-500 uppercase">Button Text</label>
                                <input v-model="spotlightForm.content.cta_text" type="text" class="w-full border-gray-200 rounded-lg p-3 mt-1">
                            </div>
                            <div class="flex justify-end">
                                <button
                                    @click="saveMemberSpotlight"
                                    :disabled="spotlightForm.processing"
                                    class="bg-[#1D2A68] text-white text-sm font-bold px-6 py-2.5 rounded-lg hover:bg-[#1876C3] transition disabled:opacity-50"
                                >
                                    {{ spotlightForm.processing ? 'Saving...' : 'Save Spotlight' }}
                                </button>
                            </div>
                        </div>
                    </div>
                </template>

                <template v-if="activeTab === 'financials' && canManageFinance">
                    <div class="bg-white shadow sm:rounded-lg p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-bold text-[#1D2A68]">Financial Health</h3>
                            <span class="text-sm font-semibold text-[#1876C3]">{{ collectionPercentage.toFixed(1) }}% Collected</span>
                        </div>

                        <div class="w-full h-4 bg-gray-200 rounded-full overflow-hidden">
                            <div class="h-full bg-gradient-to-r from-[#1876C3] to-[#1D2A68] transition-all duration-300" :style="{ width: collectionPercentage + '%' }"></div>
                        </div>

                        <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                            <div class="rounded-lg bg-gray-50 p-4 border border-gray-200">
                                <div class="text-gray-500 uppercase text-xs font-semibold">Total Expected Revenue</div>
                                <div class="text-xl font-extrabold text-[#1D2A68] mt-1">ZMW {{ totalExpectedRevenue.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}</div>
                            </div>
                            <div class="rounded-lg bg-green-50 p-4 border border-green-200">
                                <div class="text-green-700 uppercase text-xs font-semibold">Total Actual Revenue</div>
                                <div class="text-xl font-extrabold text-green-700 mt-1">ZMW {{ totalActualRevenue.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white shadow sm:rounded-lg overflow-hidden">
                        <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50">
                            <h3 class="text-lg font-bold text-[#1D2A68]">Invoices</h3>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Invoice #</th>
                                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Company</th>
                                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Membership</th>
                                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Amount</th>
                                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Due Date</th>
                                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Status</th>
                                        <th class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase w-44">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-100">
                                    <tr v-for="invoice in invoices" :key="invoice.id" class="hover:bg-gray-50">
                                        <td class="px-6 py-4 text-sm font-semibold text-gray-900">{{ invoice.invoice_number }}</td>
                                        <td class="px-6 py-4 text-sm text-gray-900">{{ invoice.business_profile?.company_name || 'N/A' }}</td>
                                        <td class="px-6 py-4 text-sm text-gray-600">{{ invoice.business_profile?.membership_type || 'N/A' }}</td>
                                        <td class="px-6 py-4 text-sm font-medium text-[#1D2A68]">ZMW {{ Number(invoice.amount).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}</td>
                                        <td class="px-6 py-4 text-sm text-gray-600">{{ new Date(invoice.due_date).toLocaleDateString() }}</td>
                                        <td class="px-6 py-4">
                                            <span class="px-2 py-1 text-[10px] font-bold rounded-full uppercase" :class="invoice.status === 'Paid' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700'">
                                                {{ invoice.status }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <button
                                                v-if="invoice.status === 'Unpaid'"
                                                @click="confirmPayment(invoice.id)"
                                                :disabled="paymentForm.processing"
                                                class="inline-flex items-center whitespace-nowrap rounded-full border border-[#1876C3] bg-[#1876C3] px-3 py-1.5 text-xs font-bold text-white transition hover:bg-[#1460A0] disabled:cursor-not-allowed disabled:opacity-50"
                                            >
                                                Confirm Payment
                                            </button>
                                            <span v-else class="inline-flex items-center rounded-full border border-green-200 bg-green-50 px-3 py-1.5 text-xs font-bold text-green-700">Completed</span>
                                        </td>
                                    </tr>
                                    <tr v-if="!invoices || invoices.length === 0">
                                        <td colspan="7" class="px-6 py-8 text-center text-sm text-gray-500">No invoices found.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </template>

                <template v-if="activeTab === 'strategic-plan' && canManageMembers">
                    <div class="bg-white shadow sm:rounded-lg overflow-hidden">
                        <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50">
                            <h3 class="text-lg font-bold text-[#1D2A68]">Strategic Plan Tracker</h3>
                            <p class="text-sm text-gray-500 mt-1">Drag the slider or enter percentages for each LivCCI strategic goal.</p>
                        </div>
                        <div class="p-6 space-y-5">
                            <div v-for="goal in strategicGoals" :key="goal.key" class="rounded-lg border border-gray-200 p-4">
                                <div class="flex items-center justify-between gap-4 mb-3">
                                    <div class="text-sm font-bold text-[#1D2A68]">{{ goal.label }}</div>
                                    <div class="flex items-center gap-2">
                                        <input
                                            :value="strategicPlanForm[goal.key]"
                                            @input="setGoalValue(goal.key, $event.target.value)"
                                            type="number"
                                            min="0"
                                            max="100"
                                            class="w-20 border-gray-200 rounded-lg p-2 text-sm text-right"
                                        >
                                        <span class="text-sm font-semibold text-gray-500">%</span>
                                    </div>
                                </div>

                                <div class="w-full bg-gray-200 rounded-full h-3 overflow-hidden">
                                    <div class="h-full bg-[#1876C3] transition-all duration-200" :style="{ width: strategicPlanForm[goal.key] + '%' }"></div>
                                </div>

                                <input
                                    :value="strategicPlanForm[goal.key]"
                                    @input="setGoalValue(goal.key, $event.target.value)"
                                    type="range"
                                    min="0"
                                    max="100"
                                    class="w-full mt-3 accent-[#1D2A68]"
                                >
                            </div>

                            <div class="flex justify-end">
                                <button
                                    @click="saveStrategicPlan"
                                    :disabled="strategicPlanForm.processing"
                                    class="bg-[#1D2A68] text-white text-sm font-bold px-6 py-2.5 rounded-lg hover:bg-[#1876C3] transition disabled:opacity-50 disabled:cursor-not-allowed"
                                >
                                    <span v-if="strategicPlanForm.processing">Saving...</span>
                                    <span v-else>Save Strategic Progress</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </template>

                <template v-if="activeTab === 'leadership' && canManageContent">
                    <div class="bg-white shadow sm:rounded-lg overflow-hidden mb-6">
                        <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50">
                            <h3 class="text-lg font-bold text-[#1D2A68]">Leadership Management</h3>
                            <p class="text-sm text-gray-500 mt-1">Create, update, and remove elected leadership profiles shown on the public leadership page.</p>
                        </div>
                        <div class="p-6 space-y-4">
                            <div class="flex items-center justify-between">
                                <h4 class="text-sm font-bold text-gray-600 uppercase">Elected Leadership</h4>
                                <button
                                    type="button"
                                    @click="addLeadershipMember"
                                    class="inline-flex items-center rounded-full border border-[#1876C3] bg-white px-4 py-2 text-xs font-bold text-[#1876C3] hover:bg-[#1876C3]/10 transition"
                                >
                                    + Add Leader
                                </button>
                            </div>

                            <div class="space-y-4">
                                <div v-for="(member, index) in leadershipForm.content" :key="index" class="rounded-xl border border-gray-200 p-4 bg-gray-50/40">
                                    <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                                        <div>
                                            <label class="text-xs font-bold text-gray-500 uppercase">Name</label>
                                            <input v-model="member.name" type="text" class="w-full border-gray-200 rounded-lg p-2.5 mt-1" placeholder="Full name">
                                        </div>
                                        <div>
                                            <label class="text-xs font-bold text-gray-500 uppercase">Position</label>
                                            <input v-model="member.position" type="text" class="w-full border-gray-200 rounded-lg p-2.5 mt-1" placeholder="Role or office">
                                        </div>
                                        <div>
                                            <label class="text-xs font-bold text-gray-500 uppercase">Gender</label>
                                            <select v-model="member.gender" class="w-full border-gray-200 rounded-lg p-2.5 mt-1">
                                                <option value="male">Male</option>
                                                <option value="female">Female</option>
                                            </select>
                                        </div>
                                        <div class="flex items-end justify-end">
                                            <button
                                                type="button"
                                                @click="removeLeadershipMember(index)"
                                                :disabled="leadershipForm.content.length === 1"
                                                class="inline-flex items-center rounded-full border border-red-200 bg-red-50 px-4 py-2 text-xs font-bold text-red-700 hover:bg-red-600 hover:text-white transition disabled:opacity-50 disabled:cursor-not-allowed"
                                            >
                                                Remove
                                            </button>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3 mt-3">
                                        <div>
                                            <label class="text-xs font-bold text-gray-500 uppercase">Phone</label>
                                            <input v-model="member.contact.phone" type="text" class="w-full border-gray-200 rounded-lg p-2.5 mt-1" placeholder="+260...">
                                        </div>
                                        <div>
                                            <label class="text-xs font-bold text-gray-500 uppercase">WhatsApp</label>
                                            <input v-model="member.contact.whatsapp" type="text" class="w-full border-gray-200 rounded-lg p-2.5 mt-1" placeholder="260... or wa.me link">
                                        </div>
                                        <div>
                                            <label class="text-xs font-bold text-gray-500 uppercase">Facebook URL</label>
                                            <input v-model="member.contact.facebook" type="url" class="w-full border-gray-200 rounded-lg p-2.5 mt-1" placeholder="https://facebook.com/...">
                                        </div>
                                        <div>
                                            <label class="text-xs font-bold text-gray-500 uppercase">LinkedIn URL</label>
                                            <input v-model="member.contact.linkedin" type="url" class="w-full border-gray-200 rounded-lg p-2.5 mt-1" placeholder="https://linkedin.com/...">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="flex justify-end">
                                <button
                                    @click="saveLeadershipMembers"
                                    :disabled="leadershipForm.processing"
                                    class="bg-[#1D2A68] text-white text-sm font-bold px-6 py-2.5 rounded-lg hover:bg-[#1876C3] transition disabled:opacity-50"
                                >
                                    {{ leadershipForm.processing ? 'Saving...' : 'Save Leadership' }}
                                </button>
                            </div>
                        </div>
                    </div>

                </template>

                <template v-if="activeTab === 'settings' && canManageContent">

                    <div class="bg-white shadow sm:rounded-lg overflow-hidden">
                        <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50">
                            <h3 class="text-lg font-bold text-[#1D2A68]">Published Events</h3>
                        </div>
                        <div v-if="events && events.length > 0" class="divide-y divide-gray-200">
                            <div v-for="event in events" :key="event.id" class="p-6 hover:bg-gray-50 transition">
                                <div class="flex items-start justify-between mb-3">
                                    <div class="flex-1">
                                        <h4 class="text-lg font-bold text-[#1D2A68]">{{ event.title }}</h4>
                                        <p class="text-sm text-gray-600 mt-1">{{ event.description }}</p>
                                        <div v-if="event.external_link" class="mt-2">
                                            <a :href="event.external_link" target="_blank" rel="noopener noreferrer" class="text-[#1876C3] hover:underline text-sm font-medium inline-flex items-center gap-1">
                                                External Link →
                                            </a>
                                        </div>
                                    </div>
                                    <span class="px-3 py-1 rounded-full text-xs font-bold ml-4"
                                          :class="event.type === 'Meeting' ? 'bg-blue-100 text-blue-700' : event.type === 'Workshop' ? 'bg-purple-100 text-purple-700' : event.type === 'Expo' ? 'bg-green-100 text-green-700' : 'bg-orange-100 text-orange-700'">
                                        {{ event.type }}
                                    </span>
                                </div>
                                <div class="flex items-center justify-between mt-3 pt-3 border-t border-gray-200">
                                    <div class="text-sm text-gray-500">
                                        <span v-if="event.event_date">📅 {{ new Date(event.event_date).toLocaleDateString() }}</span>
                                        <span v-else>No date set</span>
                                    </div>
                                    <div class="flex gap-2">
                                        <button @click="editEvent(event)" class="inline-flex items-center rounded-full border border-[#1876C3] bg-[#1876C3] px-3 py-1.5 text-xs font-bold text-white transition hover:bg-[#1460A0]">
                                            Edit
                                        </button>
                                        <button @click="deleteEvent(event.id)" class="inline-flex items-center rounded-full border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-bold text-red-700 transition hover:bg-red-600 hover:text-white">
                                            Delete
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div v-else class="p-6 text-center text-gray-500">
                            No events published yet.
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <div v-if="showEventModal" class="fixed inset-0 bg-black/60 flex items-center justify-center z-50 p-4 backdrop-blur-sm">
            <div class="bg-white rounded-xl shadow-2xl max-w-md w-full p-8 border border-gray-100">
                <h3 class="text-2xl font-extrabold text-[#1D2A68] mb-6">{{ editingEventId ? 'Edit Event' : 'Create New Event' }}</h3>
                
                <div v-if="eventError" class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4 text-sm">
                    {{ eventError }}
                </div>

                <form @submit.prevent="submitEvent" class="space-y-5">
                    <div>
                        <label class="text-xs font-bold text-gray-500 uppercase tracking-wider">Event Title</label>
                        <input v-model="eventForm.title" type="text" class="w-full border-gray-200 rounded-lg p-3 mt-1 focus:ring-[#1876C3]" required>
                        <span v-if="eventForm.errors.title" class="text-red-500 text-xs mt-1">{{ eventForm.errors.title }}</span>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="text-xs font-bold text-gray-500 uppercase">Type</label>
                            <select v-model="eventForm.type" class="w-full border-gray-200 rounded-lg p-3 mt-1">
                                <option>Meeting</option><option>Workshop</option><option>Expo</option><option>News</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-xs font-bold text-gray-500 uppercase">Date</label>
                            <input v-model="eventForm.event_date" type="date" class="w-full border-gray-200 rounded-lg p-3 mt-1">
                            <span v-if="eventForm.errors.event_date" class="text-red-500 text-xs mt-1">{{ eventForm.errors.event_date }}</span>
                        </div>
                    </div>
                    <div>
                        <label class="text-xs font-bold text-gray-500 uppercase">Description</label>
                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase mb-1">End Date <span class="text-gray-400 font-normal normal-case">(optional – for multi-day events)</span></label>
                            <input
                                v-model="eventForm.event_end_date"
                                type="date"
                                :min="eventForm.event_date || undefined"
                                class="block w-full border-gray-300 rounded-md shadow-sm text-sm"
                            />
                            <p v-if="eventForm.errors.event_end_date" class="text-red-500 text-xs mt-1">{{ eventForm.errors.event_end_date }}</p>
                        </div>

                        <textarea v-model="eventForm.description" rows="3" class="w-full border-gray-200 rounded-lg p-3 mt-1" required></textarea>
                        <span v-if="eventForm.errors.description" class="text-red-500 text-xs mt-1">{{ eventForm.errors.description }}</span>
                    </div>
                    <div>
                        <label class="text-xs font-bold text-gray-500 uppercase">External Link (Optional)</label>
                        <input v-model="eventForm.external_link" type="url" placeholder="https://example.com" class="w-full border-gray-200 rounded-lg p-3 mt-1">
                        <span v-if="eventForm.errors.external_link" class="text-red-500 text-xs mt-1">{{ eventForm.errors.external_link }}</span>
                    </div>
                    <div>
                        <label class="text-xs font-bold text-gray-500 uppercase">Event Image</label>
                        <div class="mt-2 border-2 border-dashed border-gray-300 rounded-lg p-4">
                            <input 
                                type="file" 
                                accept="image/*" 
                                @change="handleImageUpload"
                                class="hidden"
                                id="imageInput"
                            >
                            <label for="imageInput" class="cursor-pointer">
                                <div v-if="imagePreview" class="relative">
                                    <img :src="imagePreview" alt="Preview" class="w-full h-32 object-cover rounded">
                                    <p class="text-xs text-gray-500 text-center mt-2">Click to change image</p>
                                </div>
                                <div v-else class="text-center py-4">
                                    <svg class="mx-auto h-8 w-8 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                        <path d="M28 8H12a4 4 0 00-4 4v20a4 4 0 004 4h24a4 4 0 004-4V20" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                                        <circle cx="34" cy="14" r="4" stroke-width="2"></circle>
                                        <path d="M9 37L19 27l8 8 12-12" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                                    </svg>
                                    <p class="text-xs text-gray-600 mt-2">Click to upload image</p>
                                </div>
                            </label>
                        </div>
                        <span v-if="eventForm.errors.image" class="text-red-500 text-xs mt-1">{{ eventForm.errors.image }}</span>
                    </div>
                    <div class="flex justify-end items-center space-x-4 pt-4">
                        <button type="button" @click="resetEventForm()" class="text-gray-400 font-bold hover:text-gray-600 transition">Cancel</button>
                        <button type="submit" :disabled="eventForm.processing" class="bg-[#1D2A68] text-white px-8 py-3 rounded-lg font-bold shadow-lg hover:bg-[#1876C3] transition disabled:opacity-50 disabled:cursor-not-allowed">
                            <span v-if="eventForm.processing">{{ editingEventId ? 'Updating...' : 'Publishing...' }}</span>
                            <span v-else>{{ editingEventId ? 'Update Event' : 'Publish to Portal' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div v-if="showPaymentModal && canManageFinance" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4 backdrop-blur-sm">
            <div class="bg-white rounded-xl shadow-2xl max-w-3xl w-full p-8 border border-gray-100 max-h-[92vh] overflow-y-auto">
                <h3 class="text-2xl font-extrabold text-[#1D2A68] mb-2">Record Payment</h3>
                <p class="text-sm text-gray-500 mb-6">{{ selectedPaymentProfile?.company_name || 'Business Profile' }}</p>

                <form @submit.prevent="submitPaymentRecord" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="text-xs font-bold text-gray-500 uppercase">Amount</label>
                        <input v-model="paymentRecordForm.amount" step="0.01" min="0.01" type="number" class="w-full border-gray-200 rounded-lg p-3 mt-1" required>
                        <span v-if="paymentRecordForm.errors.amount" class="text-red-500 text-xs mt-1">{{ paymentRecordForm.errors.amount }}</span>
                    </div>

                    <div>
                        <label class="text-xs font-bold text-gray-500 uppercase">Payment Method</label>
                        <select v-model="paymentRecordForm.payment_method" class="w-full border-gray-200 rounded-lg p-3 mt-1" required>
                            <option>Cash</option>
                            <option>Airtel Money</option>
                            <option>Bank Transfer</option>
                        </select>
                        <span v-if="paymentRecordForm.errors.payment_method" class="text-red-500 text-xs mt-1">{{ paymentRecordForm.errors.payment_method }}</span>
                    </div>

                    <div>
                        <label class="text-xs font-bold text-gray-500 uppercase">Reference Number</label>
                        <input v-model="paymentRecordForm.reference" type="text" class="w-full border-gray-200 rounded-lg p-3 mt-1" placeholder="Optional receipt/transaction ref">
                        <span v-if="paymentRecordForm.errors.reference" class="text-red-500 text-xs mt-1">{{ paymentRecordForm.errors.reference }}</span>
                    </div>

                    <div>
                        <label class="text-xs font-bold text-gray-500 uppercase">Date</label>
                        <input v-model="paymentRecordForm.payment_date" type="date" class="w-full border-gray-200 rounded-lg p-3 mt-1" required>
                        <span v-if="paymentRecordForm.errors.payment_date" class="text-red-500 text-xs mt-1">{{ paymentRecordForm.errors.payment_date }}</span>
                    </div>

                    <div class="md:col-span-2 flex justify-end items-center gap-3 pt-2">
                        <button type="button" @click="closePaymentModal" class="text-gray-500 font-bold hover:text-gray-700 transition">Cancel</button>
                        <button type="submit" :disabled="paymentRecordForm.processing" class="bg-[#1D2A68] text-white px-6 py-2.5 rounded-lg font-bold hover:bg-[#1876C3] transition disabled:opacity-50">
                            {{ paymentRecordForm.processing ? 'Saving...' : 'Save Payment' }}
                        </button>
                    </div>
                </form>

                <div class="mt-8 border-t border-gray-200 pt-6">
                    <h4 class="text-lg font-bold text-[#1D2A68] mb-3">Financial Summary</h4>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-bold text-gray-500 uppercase">Date</th>
                                    <th class="px-4 py-2 text-left text-xs font-bold text-gray-500 uppercase">Method</th>
                                    <th class="px-4 py-2 text-left text-xs font-bold text-gray-500 uppercase">Reference</th>
                                    <th class="px-4 py-2 text-left text-xs font-bold text-gray-500 uppercase">Amount</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-100">
                                <tr v-for="payment in selectedPaymentProfile?.payments || []" :key="payment.id">
                                    <td class="px-4 py-2 text-sm text-gray-700">{{ payment.payment_date ? new Date(payment.payment_date).toLocaleDateString() : '-' }}</td>
                                    <td class="px-4 py-2 text-sm text-gray-700">{{ payment.payment_method }}</td>
                                    <td class="px-4 py-2 text-sm text-gray-700">{{ payment.reference || payment.reference_number || '-' }}</td>
                                    <td class="px-4 py-2 text-sm font-semibold text-[#1D2A68]">ZMW {{ Number(payment.amount).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}</td>
                                </tr>
                                <tr v-if="!selectedPaymentProfile?.payments || selectedPaymentProfile.payments.length === 0">
                                    <td colspan="4" class="px-4 py-4 text-center text-sm text-gray-500">No payments recorded for this business yet.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <!-- Review Application Modal -->
        <div v-if="showReviewModal && selectedProfile" class="fixed inset-0 bg-black/60 flex items-start justify-center z-50 p-4 backdrop-blur-sm overflow-y-auto">
            <div class="bg-white rounded-xl shadow-2xl w-full max-w-3xl my-6">
                <!-- Header -->
                <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-[#1D2A68] to-[#1876C3] rounded-t-xl">
                    <div>
                        <h3 class="text-lg font-bold text-white">📋 Application Review</h3>
                        <p class="text-blue-100 text-sm">{{ selectedProfile.company_name }}</p>
                    </div>
                    <button @click="closeReviewModal" class="text-white hover:text-blue-200 text-2xl font-bold leading-none">×</button>
                </div>

                <div class="p-6 space-y-6 max-h-[75vh] overflow-y-auto">

                    <!-- Status badge -->
                    <div class="flex items-center gap-3">
                        <span :class="{
                            'bg-yellow-100 text-yellow-800': selectedProfile.status === 'pending',
                            'bg-green-100 text-green-800': selectedProfile.status === 'approved',
                            'bg-red-100 text-red-800': selectedProfile.status === 'suspended' || selectedProfile.status === 'deactivated',
                        }" class="px-3 py-1 rounded-full text-xs font-bold uppercase">
                            {{ selectedProfile.status }}
                        </span>
                        <span class="text-xs text-gray-500">Applied: {{ selectedProfile.created_at ? new Date(selectedProfile.created_at).toLocaleDateString() : '-' }}</span>
                    </div>

                    <!-- Business Info -->
                    <div>
                        <h4 class="text-sm font-bold text-[#1D2A68] uppercase tracking-wide mb-3 border-b pb-1">🏢 Business Information</h4>
                        <div class="grid grid-cols-2 gap-3 text-sm">
                            <div><span class="text-gray-500">Company:</span> <span class="font-medium">{{ selectedProfile.company_name }}</span></div>
                            <div><span class="text-gray-500">Sector:</span> <span class="font-medium">{{ selectedProfile.industry_sector }}</span></div>
                            <div><span class="text-gray-500">Member Type:</span> <span class="font-medium">{{ selectedProfile.member_type }}</span></div>
                            <div><span class="text-gray-500">Category:</span> <span class="font-medium">{{ selectedProfile.member_category }}</span></div>
                            <div><span class="text-gray-500">Employees:</span> <span class="font-medium">{{ selectedProfile.number_of_employees ?? '-' }}</span></div>
                            <div><span class="text-gray-500">Annual Turnover:</span> <span class="font-medium">{{ selectedProfile.annual_turnover ? 'ZMW ' + Number(selectedProfile.annual_turnover).toLocaleString() : '-' }}</span></div>
                            <div class="col-span-2"><span class="text-gray-500">Description:</span> <span class="font-medium">{{ selectedProfile.short_description }}</span></div>
                        </div>
                    </div>

                    <!-- Contact Info -->
                    <div>
                        <h4 class="text-sm font-bold text-[#1D2A68] uppercase tracking-wide mb-3 border-b pb-1">📞 Contact Information</h4>
                        <div class="grid grid-cols-2 gap-3 text-sm">
                            <div><span class="text-gray-500">Contact Email:</span> <span class="font-medium">{{ selectedProfile.contact_email }}</span></div>
                            <div><span class="text-gray-500">Phone:</span> <span class="font-medium">{{ selectedProfile.phone }}</span></div>
                            <div class="col-span-2"><span class="text-gray-500">Address:</span> <span class="font-medium">{{ selectedProfile.address ?? '-' }}</span></div>
                            <div><span class="text-gray-500">Website:</span> <span class="font-medium">{{ selectedProfile.website_url ?? '-' }}</span></div>
                        </div>
                    </div>

                    <!-- Contact Persons -->
                    <div>
                        <h4 class="text-sm font-bold text-[#1D2A68] uppercase tracking-wide mb-3 border-b pb-1">👥 Contact Persons</h4>
                        <div class="grid grid-cols-2 gap-3 text-sm">
                            <div><span class="text-gray-500">Owner/Director:</span> <span class="font-medium">{{ selectedProfile.owner_director_name ?? '-' }}</span></div>
                            <div><span class="text-gray-500">Owner Phone:</span> <span class="font-medium">{{ selectedProfile.owner_director_phone ?? '-' }}</span></div>
                            <div><span class="text-gray-500">Contact Person:</span> <span class="font-medium">{{ selectedProfile.contact_person_name ?? '-' }}</span></div>
                            <div><span class="text-gray-500">Contact Phone:</span> <span class="font-medium">{{ selectedProfile.contact_person_phone ?? '-' }}</span></div>
                        </div>
                    </div>

                    <!-- Registration Numbers -->
                    <div>
                        <h4 class="text-sm font-bold text-[#1D2A68] uppercase tracking-wide mb-3 border-b pb-1">🔢 Registration Numbers</h4>
                        <div class="grid grid-cols-2 gap-3 text-sm">
                            <div><span class="text-gray-500">TPIN:</span> <span class="font-medium font-mono">{{ selectedProfile.tpin ?? '-' }}</span></div>
                            <div><span class="text-gray-500">PACRA Reg No:</span> <span class="font-medium font-mono">{{ selectedProfile.pacra_reg_no ?? '-' }}</span></div>
                            <div><span class="text-gray-500">Business Reg No:</span> <span class="font-medium font-mono">{{ selectedProfile.business_reg_number ?? '-' }}</span></div>
                            <div><span class="text-gray-500">NAPSA Reg No:</span> <span class="font-medium font-mono">{{ selectedProfile.napsa_reg_number ?? '-' }}</span></div>
                            <div><span class="text-gray-500">WCFCB No:</span> <span class="font-medium font-mono">{{ selectedProfile.wcfcb_number ?? '-' }}</span></div>
                        </div>
                    </div>

                    <!-- Documents -->
                    <div>
                        <h4 class="text-sm font-bold text-[#1D2A68] uppercase tracking-wide mb-3 border-b pb-1">📄 Submitted Documents</h4>
                        <div v-if="Object.keys(parsedDocuments).length === 0" class="text-sm text-gray-400 italic">No documents uploaded.</div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <a
                                v-for="(path, key) in parsedDocuments"
                                :key="key"
                                :href="getDocUrl(path)"
                                target="_blank"
                                class="flex items-center gap-2 p-3 border border-gray-200 rounded-lg hover:border-[#1876C3] hover:bg-blue-50 transition group"
                            >
                                <span class="text-2xl">📎</span>
                                <div class="min-w-0">
                                    <div class="text-xs font-semibold text-[#1D2A68] group-hover:text-[#1876C3] truncate">{{ documentLabels[key] ?? key }}</div>
                                    <div class="text-xs text-gray-400 truncate">{{ path.split('/').pop() }}</div>
                                </div>
                                <span class="ml-auto text-xs text-[#1876C3] font-bold">View →</span>
                            </a>
                        </div>
                        <!-- Proof of Payment -->
                        <div v-if="selectedProfile.proof_of_payment_path" class="mt-2">
                            <a
                                :href="getDocUrl(selectedProfile.proof_of_payment_path)"
                                target="_blank"
                                class="flex items-center gap-2 p-3 border border-yellow-200 rounded-lg hover:border-yellow-400 hover:bg-yellow-50 transition group"
                            >
                                <span class="text-2xl">💳</span>
                                <div class="min-w-0">
                                    <div class="text-xs font-semibold text-yellow-700 group-hover:text-yellow-800">Proof of Payment</div>
                                    <div class="text-xs text-gray-400 truncate">{{ selectedProfile.proof_of_payment_path.split('/').pop() }}</div>
                                </div>
                                <span class="ml-auto text-xs text-yellow-700 font-bold">View →</span>
                            </a>
                        </div>
                    </div>

                </div>

                <!-- Footer Actions -->
                <div class="flex items-center justify-between px-6 py-4 border-t border-gray-200 bg-gray-50 rounded-b-xl">
                    <button @click="closeReviewModal" class="text-gray-500 font-semibold hover:text-gray-700 transition text-sm">Close</button>
                    <div class="flex gap-2" v-if="canManageMembers">
                        <button
                            v-if="selectedProfile.status !== 'approved'"
                            @click="updateStatus(selectedProfile.id, 'approved'); closeReviewModal()"
                            class="bg-green-600 hover:bg-green-700 text-white text-sm font-bold px-4 py-2 rounded-lg transition"
                        >✓ Approve</button>
                        <button
                            v-if="selectedProfile.status !== 'suspended'"
                            @click="updateStatus(selectedProfile.id, 'suspended'); closeReviewModal()"
                            class="bg-orange-500 hover:bg-orange-600 text-white text-sm font-bold px-4 py-2 rounded-lg transition"
                        >Suspend</button>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>