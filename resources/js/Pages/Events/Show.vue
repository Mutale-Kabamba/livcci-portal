<script setup>
import SiteHeader from '@/Components/Site/SiteHeader.vue';
import SiteFooter from '@/Components/Site/SiteFooter.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, reactive, ref, watch } from 'vue';
import { mediaUrl } from '@/utils/media';

const props = defineProps({
    event: { type: Object, required: true },
    interested: { type: Boolean, default: false },
});

const page = usePage();
const flash = computed(() => page.props.flash || {});
const e = computed(() => props.event);
const isPartner = computed(() => e.value.kind === 'partner');
const paragraphs = computed(() => String(e.value.description || '').split(/\n\s*\n/).map((p) => p.trim()).filter(Boolean));
const money = (n) => `K${Number(n).toLocaleString('en-ZM', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

// ── Booking ────────────────────────────────────────────────
// Public events can be booked as a guest ('none'); member events need one of the user's businesses.
const bookingOptions = computed(() => {
    const opts = [];
    if (e.value.audience === 'public') opts.push({ value: 'none', label: e.value.buyer ? 'Myself / my guests' : 'Myself' });
    e.value.businesses.forEach((b) => opts.push({ value: String(b.id), label: b.name }));
    return opts;
});
const bookingFor = ref(bookingOptions.value[0]?.value ?? 'none');
const lockFor = (typeId) => (e.value.locks[bookingFor.value] || e.value.locks.none || {})[typeId] || null;

const qty = reactive(Object.fromEntries(e.value.ticket_types.map((t) => [t.id, 0])));
// Start with one seat of the first ticket the visitor can buy.
const firstOpen = e.value.ticket_types.find((t) => !lockFor(t.id) && t.on_sale && t.left !== 0);
if (firstOpen) qty[firstOpen.id] = 1;

const maxFor = (t) => Math.min(10, t.left ?? 10, e.value.rsvp.seats_left ?? 10);
const step = (t, d) => { qty[t.id] = Math.max(0, Math.min(maxFor(t), qty[t.id] + d)); };
watch(bookingFor, () => e.value.ticket_types.forEach((t) => { if (lockFor(t.id)) qty[t.id] = 0; }));

const seats = computed(() => e.value.ticket_types.flatMap((t) => Array.from({ length: qty[t.id] }, (_, i) => ({ type: t, i }))));
const total = computed(() => seats.value.reduce((s, x) => s + x.type.price, 0));

// One name per seat; keep what was typed when quantities change.
const attendees = reactive({});
const seatKey = (s) => `${s.type.id}-${s.i}`;
watch(seats, (list) => {
    list.forEach((s, n) => {
        attendees[seatKey(s)] ??= { name: n === 0 ? (e.value.buyer?.name || '') : '', email: '' };
    });
}, { immediate: true });

const form = useForm({
    buyer: { name: e.value.buyer?.name || '', email: e.value.buyer?.email || '', phone: '' },
    business_profile_id: null,
    lines: [],
    pay_with: 'office',
    website: '',
});
// The first seat follows the buyer's name until it is edited.
watch(() => form.buyer.name, (name, old) => {
    const first = seats.value[0];
    if (first && (!attendees[seatKey(first)].name || attendees[seatKey(first)].name === old)) attendees[seatKey(first)].name = name;
});

const submit = () => {
    form.transform((data) => ({
        ...data,
        business_profile_id: bookingFor.value === 'none' ? null : Number(bookingFor.value),
        pay_with: total.value > 0 ? data.pay_with : null,
        lines: e.value.ticket_types.filter((t) => qty[t.id] > 0).map((t) => ({
            ticket_type_id: t.id,
            attendees: Array.from({ length: qty[t.id] }, (_, i) => attendees[`${t.id}-${i}`]),
        })),
    })).post(route('events.register', e.value.slug), { preserveScroll: true });
};

const lineErrors = computed(() => Object.entries(form.errors).filter(([k]) => k.startsWith('lines')).map(([, v]) => v));
const submitLabel = computed(() => {
    if (total.value <= 0) return seats.value.length > 1 ? `Register ${seats.value.length} people` : 'Register';
    return form.pay_with === 'lenco' ? `Pay ${money(total.value)} online` : 'Hold seats & pay at the office';
});

// ── Partner events: "I'm going" ────────────────────────────
const interest = useForm({ name: e.value.buyer?.name || '', email: e.value.buyer?.email || '', phone: '', organisation: '', website: '' });
const sendInterest = () => interest.post(route('events.interest', e.value.slug), { preserveScroll: true });

const input = 'mt-1 w-full rounded-base border-site-line text-sm focus:border-site-blue focus:ring-site-blue';
const fallback = 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=1600&q=75';
</script>

<template>
    <div class="site-public min-h-screen bg-site-canvas font-sans text-site-ink antialiased">
        <SiteHeader active="events" />

        <section class="border-b border-site-line bg-white py-10 md:py-14">
            <div class="site-container">
                <nav class="flex items-center gap-2 text-sm text-site-muted" aria-label="Breadcrumb">
                    <Link :href="route('events.index')" class="hover:text-site-blue">Events</Link>
                    <span aria-hidden="true">›</span>
                    <span>{{ isPartner ? 'Partner event' : (event.type || 'Chamber event') }}</span>
                </nav>
                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <span class="rounded-base bg-site-blue/10 px-2.5 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-site-blue">{{ isPartner ? 'Partner event' : 'Chamber event' }}</span>
                    <span v-if="event.audience !== 'public'" class="rounded-base bg-site-navy px-2.5 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-white">{{ event.audience_label }}</span>
                    <span v-if="event.price_label" class="rounded-base bg-site-gold/15 px-2.5 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-site-gold-dark">{{ event.price_label }}</span>
                    <span v-if="event.ended" class="rounded-base bg-site-canvas px-2.5 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-site-muted">Ended</span>
                </div>
                <h1 class="mt-3 max-w-4xl font-display text-3xl font-bold leading-tight tracking-tight md:text-4xl">{{ event.title }}</h1>
                <div class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-sm">
                    <span class="inline-flex items-center gap-1.5 font-semibold">
                        <svg class="h-4 w-4 text-site-blue" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path stroke-linecap="round" d="M16 3v4M8 3v4M3 10h18"/></svg>
                        {{ event.when }}
                    </span>
                    <span v-if="event.venue" class="inline-flex items-center gap-1.5 font-semibold">
                        <svg class="h-4 w-4 text-site-blue" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-7-6.2-7-11.5a7 7 0 1114 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
                        {{ event.venue }}
                        <a v-if="event.venue_map_url" :href="event.venue_map_url" target="_blank" rel="noopener noreferrer" class="font-normal text-site-blue hover:underline">Map</a>
                    </span>
                    <span class="text-site-muted">Organised by <strong class="text-site-ink">{{ event.organiser }}</strong></span>
                </div>
            </div>
        </section>

        <section class="py-10 md:py-14">
            <div class="site-container grid gap-10 lg:grid-cols-[1fr_400px]">
                <article class="min-w-0">
                    <div class="overflow-hidden rounded-xl border border-site-line bg-site-line">
                        <img :src="mediaUrl(event.image_url) || fallback" :alt="event.title" class="aspect-[21/9] w-full object-cover">
                    </div>
                    <div class="mt-8 max-w-3xl space-y-5 text-[17px] leading-relaxed">
                        <p v-for="(p, i) in paragraphs" :key="i" class="whitespace-pre-line">{{ p }}</p>
                    </div>

                    <div v-if="event.sessions.length" class="mt-12 max-w-3xl">
                        <p class="eyebrow text-site-blue">Agenda</p>
                        <ol class="mt-5 border-l-2 border-site-line">
                            <li v-for="(s, i) in event.sessions" :key="i" class="relative pb-6 pl-6 last:pb-0">
                                <span class="absolute -left-[7px] top-1.5 h-3 w-3 rounded-full border-2 border-white bg-site-blue ring-2 ring-site-blue/20"></span>
                                <p v-if="s.time" class="text-xs font-bold uppercase tracking-wider text-site-blue">{{ s.day ? `${s.day} · ` : '' }}{{ s.time }}</p>
                                <p class="mt-0.5 font-semibold">{{ s.title }}</p>
                                <p v-if="s.speaker || s.location" class="text-sm text-site-muted">{{ [s.speaker, s.location].filter(Boolean).join(' · ') }}</p>
                                <p v-if="s.description" class="mt-1 text-sm leading-relaxed text-site-ink/80">{{ s.description }}</p>
                            </li>
                        </ol>
                    </div>

                    <div class="mt-10 border-t border-site-line pt-6">
                        <Link :href="route('events.index')" class="text-sm font-semibold text-site-blue hover:underline">← All events</Link>
                    </div>
                </article>

                <aside class="flex flex-col gap-4 lg:sticky lg:top-36 lg:self-start">
                    <!-- Partner event: register with the organiser; tell the chamber you're going. -->
                    <template v-if="isPartner">
                        <div class="rounded-xl border border-site-line bg-white p-6 shadow-card">
                            <div class="flex items-center gap-3">
                                <img v-if="event.partner?.logo" :src="mediaUrl(event.partner.logo)" :alt="`${event.partner.name || 'Partner'} logo`" loading="lazy" class="h-12 w-12 rounded-base border border-site-line object-contain p-1">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wider text-site-muted">Organised by</p>
                                    <p class="font-semibold">{{ event.partner?.name || event.organiser }}</p>
                                </div>
                            </div>
                            <p class="mt-4 text-sm leading-relaxed text-site-muted">LivCCI is helping {{ event.partner?.name || 'our partner' }} reach the business community. Registration and tickets are handled by the organiser.</p>
                            <a v-if="event.partner?.registration_url && !event.ended" :href="event.partner.registration_url" target="_blank" rel="noopener noreferrer"
                               class="site-btn-primary mt-5 !h-11 w-full justify-center">Register with {{ event.partner?.name || 'the organiser' }} ↗</a>
                            <p v-if="event.partner?.contact" class="mt-3 text-xs text-site-muted">Enquiries: {{ event.partner.contact }}</p>
                        </div>

                        <div v-if="!event.ended" class="rounded-xl border border-site-line bg-white p-6">
                            <p class="font-semibold">Planning to attend?</p>
                            <div v-if="interested || flash.success" class="mt-3 rounded-base bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ flash.success || 'Thanks! We will remind you the day before.' }}</div>
                            <form v-else class="mt-3 space-y-3" @submit.prevent="sendInterest">
                                <p class="text-sm text-site-muted">Let us know and we'll send you a reminder the day before.</p>
                                <div><label class="text-xs font-semibold">Name</label><input v-model="interest.name" required :class="input"></div>
                                <div><label class="text-xs font-semibold">Email</label><input v-model="interest.email" type="email" required :class="input">
                                    <p v-if="interest.errors.email" class="mt-1 text-xs text-red-600">{{ interest.errors.email }}</p></div>
                                <div class="grid grid-cols-2 gap-3">
                                    <div><label class="text-xs font-semibold">Phone</label><input v-model="interest.phone" :class="input"></div>
                                    <div><label class="text-xs font-semibold">Organisation</label><input v-model="interest.organisation" :class="input"></div>
                                </div>
                                <input v-model="interest.website" type="text" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
                                <button type="submit" :disabled="interest.processing" class="site-btn-outline !h-10 w-full justify-center">I'm going</button>
                            </form>
                        </div>
                    </template>

                    <!-- Chamber event: tickets. -->
                    <div v-else id="register" class="rounded-xl border border-site-line bg-white shadow-card">
                        <div class="border-b border-site-line p-6 pb-4">
                            <p class="eyebrow text-site-blue">{{ event.price_label === 'Free' ? 'Register' : 'Tickets' }}</p>
                            <p v-if="event.rsvp.open && event.rsvp.seats_left !== null" class="mt-1 text-sm" :class="event.rsvp.seats_left <= 10 ? 'font-semibold text-red-600' : 'text-site-muted'">
                                {{ event.rsvp.seats_left === 0 ? (event.rsvp.waitlist ? 'Fully booked: join the waitlist' : 'Fully booked') : `${event.rsvp.seats_left} seats left` }}
                            </p>
                        </div>

                        <div v-if="!event.rsvp.open" class="p-6 text-sm text-site-muted">{{ event.rsvp.reason }}</div>

                        <div v-else-if="event.needs_login" class="p-6">
                            <p class="text-sm leading-relaxed text-site-muted">This event is for {{ event.audience === 'members' ? 'LivCCI members' : 'selected LivCCI members' }}. Sign in with your member account to register.</p>
                            <a :href="event.login_url" class="site-btn-primary mt-4 !h-11 w-full justify-center">Sign in to register</a>
                            <p class="mt-3 text-center text-xs text-site-muted">Not a member? <Link :href="route('membership')" class="font-semibold text-site-blue hover:underline">Join the Chamber</Link></p>
                        </div>

                        <div v-else-if="event.audience !== 'public' && !event.businesses.length" class="p-6 text-sm leading-relaxed text-site-muted">
                            {{ event.event_reason || 'Only active member businesses can register for this event.' }}
                        </div>

                        <form v-else class="p-6 pt-4" @submit.prevent="submit">
                            <div v-if="bookingOptions.length > 1 || event.audience !== 'public'" class="mb-4">
                                <label class="text-xs font-semibold uppercase tracking-wider text-site-muted">Booking for</label>
                                <select v-model="bookingFor" :class="input">
                                    <option v-for="o in bookingOptions" :key="o.value" :value="o.value">{{ o.label }}</option>
                                </select>
                                <p v-if="event.rsvp.per_business_limit && bookingFor !== 'none'" class="mt-1 text-xs text-site-muted">Up to {{ event.rsvp.per_business_limit }} member seat(s) per business.</p>
                            </div>

                            <ul class="divide-y divide-site-line rounded-lg border border-site-line">
                                <li v-for="t in event.ticket_types" :key="t.id" class="flex items-center gap-3 p-3" :class="lockFor(t.id) || !t.on_sale || t.left === 0 ? 'bg-site-canvas/60' : ''">
                                    <div class="min-w-0 flex-1">
                                        <p class="font-semibold leading-snug">{{ t.name }}</p>
                                        <p class="text-sm font-bold text-site-blue">{{ t.price_label }}</p>
                                        <p v-if="t.description" class="text-xs text-site-muted">{{ t.description }}</p>
                                        <p v-if="lockFor(t.id)" class="mt-1 text-xs text-amber-700">🔒 {{ lockFor(t.id) }}</p>
                                        <p v-else-if="!t.on_sale" class="mt-1 text-xs text-site-muted">Not on sale right now</p>
                                        <p v-else-if="t.left === 0" class="mt-1 text-xs font-semibold text-red-600">Sold out</p>
                                        <p v-else-if="t.left !== null && t.left <= 10" class="mt-1 text-xs text-red-600">{{ t.left }} left</p>
                                    </div>
                                    <div v-if="!lockFor(t.id) && t.on_sale && t.left !== 0" class="flex items-center rounded-base border border-site-line bg-white">
                                        <button type="button" class="h-9 w-9 text-lg font-bold text-site-muted hover:text-site-blue disabled:opacity-30" :disabled="qty[t.id] === 0" :aria-label="`Fewer ${t.name}`" @click="step(t, -1)">−</button>
                                        <span class="w-7 text-center font-semibold tabular-nums">{{ qty[t.id] }}</span>
                                        <button type="button" class="h-9 w-9 text-lg font-bold text-site-muted hover:text-site-blue disabled:opacity-30" :disabled="qty[t.id] >= maxFor(t)" :aria-label="`More ${t.name}`" @click="step(t, 1)">+</button>
                                    </div>
                                </li>
                            </ul>

                            <template v-if="seats.length">
                                <p class="mt-5 text-xs font-semibold uppercase tracking-wider text-site-muted">Who is attending?</p>
                                <div class="mt-2 space-y-2">
                                    <div v-for="(s, n) in seats" :key="seatKey(s)" class="rounded-base border border-site-line p-3">
                                        <p class="text-[11px] font-semibold uppercase tracking-wider text-site-muted">{{ s.type.name }} · seat {{ n + 1 }}</p>
                                        <input v-model="attendees[seatKey(s)].name" required placeholder="Full name (printed on the ticket)" :class="input">
                                        <input v-if="n > 0" v-model="attendees[seatKey(s)].email" type="email" placeholder="Their email (optional, to send their own ticket)" :class="input">
                                    </div>
                                </div>

                                <p class="mt-5 text-xs font-semibold uppercase tracking-wider text-site-muted">Your details</p>
                                <div class="mt-2 space-y-2">
                                    <input v-model="form.buyer.name" required placeholder="Your name" autocomplete="name" :class="input">
                                    <p v-if="form.errors['buyer.name']" class="text-xs text-red-600">{{ form.errors['buyer.name'] }}</p>
                                    <input v-model="form.buyer.email" type="email" required placeholder="Email (tickets are sent here)" autocomplete="email" :class="input">
                                    <p v-if="form.errors['buyer.email']" class="text-xs text-red-600">{{ form.errors['buyer.email'] }}</p>
                                    <input v-model="form.buyer.phone" placeholder="Phone (optional)" autocomplete="tel" :class="input">
                                </div>
                                <input v-model="form.website" type="text" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">

                                <div v-if="total > 0" class="mt-5 space-y-2">
                                    <p class="text-xs font-semibold uppercase tracking-wider text-site-muted">Payment</p>
                                    <div class="flex cursor-not-allowed gap-3 rounded-base border border-dashed border-site-line bg-site-canvas/70 p-3 opacity-80">
                                        <input type="radio" disabled class="mt-0.5 text-site-muted">
                                        <span>
                                            <span class="flex flex-wrap items-center gap-2 text-sm font-semibold text-site-muted">
                                                Pay online now
                                                <span class="rounded-full border border-amber-300 bg-amber-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-amber-800">Coming Soon</span>
                                            </span>
                                            <span class="block text-xs text-site-muted">Mobile money &amp; card payments are coming soon. Please use bank deposit for now.</span>
                                        </span>
                                    </div>
                                    <label :class="['flex cursor-pointer gap-3 rounded-base border p-3', form.pay_with === 'office' ? 'border-site-blue bg-site-blue/5' : 'border-site-line']">
                                        <input v-model="form.pay_with" type="radio" value="office" class="mt-0.5 text-site-blue focus:ring-site-blue">
                                        <span><span class="block text-sm font-semibold">Bank deposit / Pay at the LivCCI office</span><span class="block text-xs text-site-muted">Bank deposit slip or cash at the office. We hold your seats for 48 hours.</span></span>
                                    </label>
                                    <p v-if="form.errors.pay_with" class="text-xs text-red-600">{{ form.errors.pay_with }}</p>
                                </div>
                            </template>

                            <div v-if="form.errors.event || lineErrors.length" class="mt-4 rounded-base bg-red-50 px-3 py-2 text-sm text-red-700">
                                <p v-if="form.errors.event">{{ form.errors.event }}</p>
                                <p v-for="(m, i) in lineErrors" :key="i">{{ m }}</p>
                            </div>

                            <div class="mt-5 flex items-center justify-between border-t border-site-line pt-4">
                                <span class="text-sm text-site-muted">Total</span>
                                <span class="font-display text-2xl font-bold">{{ total > 0 ? money(total) : 'Free' }}</span>
                            </div>
                            <button type="submit" :disabled="!seats.length || form.processing" class="site-btn-primary mt-4 !h-12 w-full justify-center disabled:cursor-not-allowed disabled:opacity-50">
                                {{ form.processing ? 'Please wait…' : submitLabel }}
                            </button>
                            <p class="mt-3 text-center text-xs text-site-muted">Tickets with QR codes are emailed to you. Printed tickets: {{ money(event.print_fee) }} at the office.</p>
                        </form>
                    </div>

                    <a :href="event.calendar_url" class="inline-flex items-center justify-center gap-2 rounded-xl border border-site-line bg-white px-4 py-3 text-sm font-semibold hover:border-site-blue hover:text-site-blue">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path stroke-linecap="round" d="M16 3v4M8 3v4M3 10h18M12 14v4M10 16h4"/></svg>
                        Add to calendar
                    </a>
                </aside>
            </div>
        </section>

        <SiteFooter />
    </div>
</template>
