<script setup>
import SiteHeader from '@/Components/Site/SiteHeader.vue';
import SiteFooter from '@/Components/Site/SiteFooter.vue';
import PageHeader from '@/Components/Site/PageHeader.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';

const props = defineProps({
    code: { type: String, default: '' },
    email: { type: String, default: '' },
    searched: { type: Boolean, default: false },
    result: { type: Object, default: null },
    errors: { type: Object, default: () => ({}) },
});

const form = reactive({ code: props.code, email: props.email });
const busy = ref(false);

// The result opens as a popup; closing it leaves a small summary to reopen it.
const showResult = ref(false);
const dialog = ref(null);
const openResult = async () => {
    showResult.value = true;
    await nextTick();
    dialog.value?.focus();
};
const closeResult = () => { showResult.value = false; };
const onKey = (e) => { if (e.key === 'Escape' && showResult.value) closeResult(); };
watch(() => props.result, (r) => { if (r) openResult(); else showResult.value = false; });
watch(showResult, (open) => { document.body.style.overflow = open ? 'hidden' : ''; });
onMounted(() => { window.addEventListener('keydown', onKey); if (props.result) openResult(); });
onBeforeUnmount(() => { window.removeEventListener('keydown', onKey); document.body.style.overflow = ''; });

const search = () => {
    router.get(route('opportunities.track'), { code: form.code.trim(), email: form.email.trim() }, {
        preserveState: true,
        onStart: () => (busy.value = true),
        onFinish: () => (busy.value = false),
    });
};

// Where each status sits on the progress bar.
const steps = ['submitted', 'under_review', 'shortlisted', 'interview', 'accepted'];
const stepLabels = { submitted: 'Submitted', under_review: 'Under review', shortlisted: 'Shortlisted', interview: 'Interview', accepted: 'Accepted' };
const reached = (status, step) => status !== 'rejected' && steps.indexOf(status) >= steps.indexOf(step);
const input = 'mt-1 w-full rounded-base border-site-line text-sm focus:border-site-blue focus:ring-site-blue';
</script>

<template>
    <Head title="Track your application" />
    <div class="site-public min-h-screen bg-site-canvas font-sans text-site-ink antialiased">
        <SiteHeader active="opportunities" />

        <PageHeader eyebrow="Opportunities" title="Track your application"
                    description="Enter the reference code from your confirmation email and the email address you applied with."
                    image="https://images.unsplash.com/photo-1521791136064-7986c2920216?auto=format&fit=crop&w=1800&q=80" />

        <section class="py-10 md:py-14">
            <div class="site-container grid max-w-4xl gap-8">
                <form class="grid gap-4 rounded-lg border border-site-line bg-white p-6 shadow-card md:grid-cols-[1fr_1fr_auto] md:items-end" @submit.prevent="search">
                    <label class="block text-sm font-semibold">Reference code
                        <input v-model="form.code" type="text" required placeholder="e.g. LIV-2026-K7Q2ZP" autocapitalize="characters" :class="[input, 'font-mono uppercase']">
                        <span v-if="errors.code" class="mt-1 block text-xs font-normal text-red-600">{{ errors.code }}</span>
                    </label>
                    <label class="block text-sm font-semibold">Email
                        <input v-model="form.email" type="email" required autocomplete="email" :class="input">
                        <span v-if="errors.email" class="mt-1 block text-xs font-normal text-red-600">{{ errors.email }}</span>
                    </label>
                    <button type="submit" class="site-btn-primary" :disabled="busy">{{ busy ? 'Checking…' : 'Check status' }}</button>
                </form>

                <div v-if="searched && !result" class="rounded-lg border border-amber-200 bg-amber-50 p-6 text-sm text-amber-900" role="status">
                    No application matches that reference code and email. Check both against your confirmation email.
                </div>

                <Teleport to="body">
                    <Transition enter-from-class="opacity-0" enter-active-class="transition-opacity duration-200" leave-to-class="opacity-0" leave-active-class="transition-opacity duration-150">
                        <div v-if="result && showResult" class="fixed inset-0 z-[100] flex items-end justify-center bg-site-deep/60 p-0 backdrop-blur-sm sm:items-center sm:p-6" @click.self="closeResult">
                            <div ref="dialog" role="dialog" aria-modal="true" aria-labelledby="track-result-title" tabindex="-1"
                                 class="relative max-h-[92svh] w-full max-w-2xl overflow-y-auto rounded-t-2xl bg-white p-6 shadow-2xl outline-none sm:rounded-2xl md:p-8">
                                <button type="button" class="absolute right-4 top-4 rounded-full p-2 text-site-muted hover:bg-site-canvas hover:text-site-ink" aria-label="Close" @click="closeResult">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                                </button>
                                        <p class="text-xs uppercase tracking-wider text-site-muted">Reference <span class="font-mono">{{ result.reference_code }}</span></p>
                                        <h2 id="track-result-title" class="mt-2 pr-8 font-display text-2xl font-bold">
                                            <Link v-if="result.listing?.slug" :href="route('opportunities.show', result.listing.slug)" class="hover:text-site-blue">{{ result.listing.title }}</Link>
                                            <template v-else>{{ result.listing?.title || 'Application' }}</template>
                                        </h2>
                                        <p v-if="result.listing" class="text-sm text-site-muted">{{ result.listing.organisation }}</p>

                                        <div class="mt-6">
                                            <p class="text-sm">Status: <strong :class="result.status === 'rejected' ? 'text-red-700' : 'text-site-blue'">{{ result.status_label }}</strong></p>
                                            <ol v-if="result.status !== 'rejected'" class="mt-4 grid grid-cols-5 gap-2" aria-label="Progress">
                                                <li v-for="step in steps" :key="step" class="text-center">
                                                    <span :class="['block h-1.5 rounded-full', reached(result.status, step) ? 'bg-site-blue' : 'bg-site-line']"></span>
                                                    <span :class="['mt-2 block text-[11px] font-semibold uppercase tracking-wider', reached(result.status, step) ? 'text-site-ink' : 'text-site-muted']">{{ stepLabels[step] }}</span>
                                                </li>
                                            </ol>
                                            <p v-else class="mt-2 text-sm text-site-muted">Thank you for applying. This application was not successful this time.</p>
                                            <p class="mt-4 text-xs text-site-muted">Applied {{ result.applied }}<template v-if="result.updated"> · last updated {{ result.updated }}</template></p>
                                        </div>

                                        <div v-if="result.interviews.length" class="mt-8 space-y-4">
                                            <h3 class="font-display text-lg font-bold">Your interview{{ result.interviews.length > 1 ? 's' : '' }}</h3>
                                            <div v-for="round in result.interviews" :key="round.round_number" class="rounded-base border border-site-line p-4 text-sm">
                                                <p class="font-semibold">
                                                    {{ round.title || `Round ${round.round_number} of ${round.rounds_total}` }}
                                                    <span v-if="round.interview_type_label" class="font-normal text-site-muted">· {{ round.interview_type_label }}</span>
                                                </p>
                                                <p class="mt-1">
                                                    {{ round.date_label || 'Date to be confirmed' }}
                                                    <template v-if="round.time_slot"> · {{ round.time_slot }}<template v-if="round.end_time_slot">–{{ round.end_time_slot }}</template> {{ round.timezone }}</template>
                                                </p>
                                                <p v-if="round.format_label" class="mt-1 text-site-muted">{{ round.format_label }}<template v-if="round.platform_label"> · {{ round.platform_label }}</template></p>
                                                <p v-if="round.location" class="mt-1">
                                                    {{ round.location }}
                                                    <a v-if="round.map_url" :href="round.map_url" target="_blank" rel="noopener noreferrer" class="ml-1 text-site-blue underline">Map</a>
                                                </p>
                                                <p v-if="round.instructions" class="mt-2 whitespace-pre-line text-site-muted">{{ round.instructions }}</p>
                                                <p v-if="round.contact" class="mt-2 text-site-muted">Contact: {{ round.contact }}<template v-if="round.contact_details"> ({{ round.contact_details }})</template></p>
                                                <div class="mt-3 flex flex-wrap gap-4">
                                                    <a v-if="round.meeting_link" :href="round.meeting_link" target="_blank" rel="noopener noreferrer" class="font-semibold text-site-blue hover:underline">Join meeting</a>
                                                    <a v-if="round.google_calendar_url" :href="round.google_calendar_url" target="_blank" rel="noopener noreferrer" class="font-semibold text-site-blue hover:underline">Add to Google Calendar</a>
                                                </div>
                                            </div>
                                        </div>
                            </div>
                        </div>
                    </Transition>
                </Teleport>

                <button v-if="result && !showResult" type="button" class="rounded-lg border border-site-line bg-white p-4 text-left text-sm shadow-card hover:border-site-blue" @click="openResult">
                    <span class="font-semibold">{{ result.listing?.title || 'Your application' }}</span> · <span class="text-site-blue">{{ result.status_label }}</span>
                    <span class="ml-2 font-semibold text-site-blue">View details →</span>
                </button>

                <Link :href="route('opportunities.index')" class="text-sm font-semibold text-site-blue hover:underline">← All opportunities</Link>
            </div>
        </section>

        <SiteFooter />
    </div>
</template>
