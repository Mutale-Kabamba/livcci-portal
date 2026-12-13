<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

// The page a ticket's QR code opens. The public sees whether the ticket is genuine (name shortened);
// signed-in event staff see the full name and can check the person in.
const props = defineProps({
    ticket: { type: Object, default: null },
    token: { type: String, required: true },
    canCheckIn: { type: Boolean, default: false },
});

const page = usePage();
const flash = computed(() => page.props.flash || {});
const busy = ref(false);
const checkIn = () => {
    busy.value = true;
    router.post(route('events.ticket.check-in', props.token), {}, { preserveScroll: true, onFinish: () => { busy.value = false; } });
};

const state = computed(() => {
    if (!props.ticket) return 'invalid';
    if (!props.ticket.valid) return 'invalid';
    return props.ticket.checked_in_at ? 'used' : 'valid';
});
const tone = {
    valid: { bg: 'bg-emerald-600', label: 'Valid ticket' },
    used: { bg: 'bg-amber-500', label: 'Already checked in' },
    invalid: { bg: 'bg-red-600', label: 'Not a valid ticket' },
};
</script>

<template>
    <Head title="Ticket check" />
    <div class="site-public flex min-h-screen flex-col bg-site-canvas font-sans text-site-ink antialiased">
        <div :class="['px-6 py-10 text-center text-white', tone[state].bg]">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-white/20">
                <svg v-if="state === 'valid'" class="h-9 w-9" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                <svg v-else-if="state === 'used'" class="h-9 w-9" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 8v4l2.5 2.5"/><circle cx="12" cy="12" r="9"/></svg>
                <svg v-else class="h-9 w-9" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
            </div>
            <h1 class="mt-4 font-display text-3xl font-bold">{{ tone[state].label }}</h1>
            <p v-if="ticket && !ticket.valid" class="mt-1 text-white/90">{{ ticket.status }}</p>
            <p v-if="state === 'used'" class="mt-1 text-white/90">at {{ ticket.checked_in_at }}</p>
        </div>

        <div class="mx-auto w-full max-w-md flex-1 px-4 py-8">
            <div v-if="flash.success" class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-center font-semibold text-emerald-800">{{ flash.success }}</div>
            <div v-if="flash.error" class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-center font-semibold text-red-800">{{ flash.error }}</div>

            <div v-if="ticket" class="rounded-xl border border-site-line bg-white p-6 text-center shadow-card">
                <p class="font-display text-2xl font-bold">{{ ticket.attendee }}</p>
                <p class="text-site-muted">{{ ticket.type }}</p>
                <p class="mt-2 font-mono text-lg font-bold tracking-widest text-site-blue">{{ ticket.code }}</p>
                <div class="mt-5 border-t border-site-line pt-4 text-sm">
                    <p class="font-semibold">{{ ticket.event.title }}</p>
                    <p class="text-site-muted">{{ ticket.event.when }}</p>
                    <p v-if="ticket.event.venue" class="text-site-muted">{{ ticket.event.venue }}</p>
                </div>
                <button v-if="canCheckIn && state === 'valid'" type="button" :disabled="busy"
                        class="mt-6 h-14 w-full rounded-lg bg-emerald-600 text-lg font-bold text-white shadow hover:bg-emerald-700 disabled:opacity-60" @click="checkIn">
                    {{ busy ? 'Checking in…' : 'Check in' }}
                </button>
                <Link v-else-if="!canCheckIn" :href="route('events.show', ticket.event.slug)" class="mt-5 inline-block text-sm font-semibold text-site-blue hover:underline">About this event</Link>
            </div>
            <p v-else class="text-center text-site-muted">This code does not match any ticket. It may have been transferred or mistyped.</p>
        </div>
    </div>
</template>
