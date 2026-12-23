<script setup>
import SiteHeader from '@/Components/Site/SiteHeader.vue';
import SiteFooter from '@/Components/Site/SiteFooter.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';

const props = defineProps({
    order: { type: Object, required: true },
    autoPay: { type: Boolean, default: false },
});

const page = usePage();
const flash = computed(() => page.props.flash || {});
const o = computed(() => props.order);
const money = (n) => `K${Number(n).toLocaleString('en-ZM', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
const settled = computed(() => ['paid', 'free'].includes(o.value.status));
const validTickets = computed(() => o.value.tickets.filter((t) => t.status === 'valid'));
const waitlisted = computed(() => o.value.tickets.some((t) => t.status === 'waitlisted'));

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || page.props.csrf_token || '';
const post = (url) => fetch(url, {
    method: 'POST',
    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' },
    credentials: 'same-origin',
}).then(async (r) => ({ ok: r.ok, data: await r.json().catch(() => ({})) }));

// ── Online payment (Lenco inline widget) ───────────────────
const paying = ref(false);
const payMessage = ref('');
const loadScript = (src) => new Promise((resolve) => {
    if (window.LencoPay) return resolve(true);
    const s = document.createElement('script');
    s.src = src;
    s.onload = () => resolve(!!window.LencoPay);
    s.onerror = () => resolve(false);
    document.head.appendChild(s);
});

const verify = async () => {
    payMessage.value = 'Confirming your payment…';
    const { ok, data } = await post(o.value.urls.pay_verify);
    if (ok) {
        router.reload({ only: ['order'] });
        payMessage.value = '';
    } else {
        payMessage.value = data.message || 'We could not confirm the payment yet. It is checked again automatically; refresh this page in a few minutes.';
    }
};

const pay = async () => {
    if (!o.value.urls.pay_initiate || paying.value) return;
    paying.value = true;
    payMessage.value = '';
    try {
        const { ok, data } = await post(o.value.urls.pay_initiate);
        if (!ok || !data.ok) { payMessage.value = data.message || 'Online payment could not start.'; return; }
        if (!(await loadScript(data.script))) { payMessage.value = 'Could not load the payment window. Check your connection and try again.'; return; }
        window.LencoPay.getPaid({
            key: data.key,
            reference: data.reference,
            email: data.email,
            amount: Number(data.amount),
            currency: data.currency,
            channels: data.channels,
            customer: data.customer,
            onSuccess: () => verify(),
            onConfirmationPending: () => { payMessage.value = 'Approve the payment on your phone. This page updates once it is confirmed.'; setTimeout(verify, 15000); },
            onClose: () => { paying.value = false; },
        });
    } finally {
        paying.value = false;
    }
};

onMounted(() => {
    if (props.autoPay) {
        payMessage.value = 'Online payments are coming soon. For now, please pay via bank deposit and quote your booking reference.';
    }
});

const resending = ref(false);
const resend = () => {
    resending.value = true;
    router.post(o.value.urls.resend, {}, { preserveScroll: true, onFinish: () => { resending.value = false; } });
};

const statusTone = {
    paid: 'bg-emerald-50 text-emerald-800 border-emerald-200',
    free: 'bg-emerald-50 text-emerald-800 border-emerald-200',
    pending: 'bg-amber-50 text-amber-900 border-amber-200',
    cancelled: 'bg-red-50 text-red-800 border-red-200',
    refunded: 'bg-red-50 text-red-800 border-red-200',
    expired: 'bg-site-canvas text-site-muted border-site-line',
};
</script>

<template>
    <Head :title="`Booking ${order.reference}`" />
    <div class="site-public min-h-screen bg-site-canvas font-sans text-site-ink antialiased">
        <SiteHeader active="events" />

        <section class="border-b border-site-line bg-white py-10">
            <div class="site-container">
                <nav class="flex items-center gap-2 text-sm text-site-muted" aria-label="Breadcrumb">
                    <Link :href="order.urls.event" class="hover:text-site-blue">{{ order.event.title }}</Link>
                    <span aria-hidden="true">›</span>
                    <span>Booking {{ order.reference }}</span>
                </nav>
                <h1 class="mt-4 font-display text-3xl font-bold tracking-tight md:text-4xl">
                    {{ settled ? (waitlisted && !validTickets.length ? 'You are on the waitlist' : (validTickets.length > 1 ? 'Your tickets' : 'Your ticket')) : order.status === 'pending' ? 'Complete your booking' : 'Booking ' + order.status_label.toLowerCase() }}
                </h1>
                <p class="mt-2 text-site-muted">{{ order.event.when }}<span v-if="order.event.venue"> · {{ order.event.venue }}</span></p>
            </div>
        </section>

        <section class="py-10">
            <div class="site-container grid gap-8 lg:grid-cols-[1fr_340px]">
                <div class="min-w-0 space-y-6">
                    <div v-if="flash.success" class="rounded-lg border border-emerald-200 bg-emerald-50 px-5 py-3 text-sm text-emerald-800">{{ flash.success }}</div>

                    <!-- Waiting for payment -->
                    <div v-if="order.status === 'pending'" class="rounded-xl border border-amber-200 bg-amber-50 p-6">
                        <template v-if="order.method === 'lenco'">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-semibold text-amber-900">Online payments are coming soon</p>
                                <span class="rounded-full border border-amber-300 bg-amber-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-amber-800">Coming Soon</span>
                            </div>
                            <p class="mt-1 text-sm leading-relaxed text-amber-900/80">
                                For now, please pay <strong>{{ money(order.total) }}</strong> via <strong>bank deposit</strong> (or cash at the LivCCI office) and quote <strong class="font-mono">{{ order.reference }}</strong>. We'll email your tickets once payment is confirmed.
                            </p>
                            <p class="mt-3 text-sm text-amber-900/80">LivCCI, Room 1, Old Civic Centre, Mosi-oa-Tunya Road, Livingstone · +260 977 105068</p>
                        </template>
                        <template v-else>
                            <p class="font-semibold text-amber-900">Pay at the LivCCI office to confirm</p>
                            <p class="mt-1 text-sm leading-relaxed text-amber-900/80">
                                Your seats are held until <strong>{{ order.expires_at }}</strong>. Pay <strong>{{ money(order.total) }}</strong> in cash at the office,
                                or bring a bank deposit slip, and quote <strong class="font-mono">{{ order.reference }}</strong>. We'll email your tickets once payment is recorded.
                            </p>
                            <p class="mt-3 text-sm text-amber-900/80">LivCCI, Room 1, Old Civic Centre, Mosi-oa-Tunya Road, Livingstone · +260 977 105068</p>
                        </template>
                        <p v-if="payMessage" class="mt-3 text-sm font-semibold text-amber-900">{{ payMessage }}</p>
                    </div>

                    <div v-else-if="!settled" :class="['rounded-xl border p-6', statusTone[order.status]]">
                        <p class="font-semibold">This booking is {{ order.status_label.toLowerCase() }}.</p>
                        <p class="mt-1 text-sm">Its tickets no longer work. <Link :href="order.urls.event" class="font-semibold underline">Book again</Link> or contact the chamber if you think this is a mistake.</p>
                    </div>

                    <!-- Tickets -->
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div v-for="t in order.tickets" :key="t.code"
                             :class="['overflow-hidden rounded-xl border bg-white shadow-card', t.status === 'valid' ? 'border-site-line' : 'border-dashed border-site-line opacity-70']">
                            <div class="flex items-center justify-between bg-site-navy px-4 py-2.5 text-white">
                                <span class="text-[11px] font-bold uppercase tracking-[0.16em] text-site-gold">{{ t.type || 'Ticket' }}</span>
                                <span class="text-xs">{{ t.status_label }}</span>
                            </div>
                            <div class="p-5 text-center">
                                <img v-if="t.qr" :src="t.qr" :alt="`QR code for ${t.attendee}`" class="mx-auto h-44 w-44">
                                <div v-else-if="t.status === 'valid'" class="mx-auto flex h-28 w-full items-center justify-center rounded-lg bg-site-navy font-mono text-2xl font-bold tracking-[0.2em] text-white">{{ t.code }}</div>
                                <div v-else class="mx-auto flex h-28 items-center justify-center rounded-lg bg-site-canvas text-sm text-site-muted">
                                    {{ t.status === 'waitlisted' ? 'Waitlisted: we\'ll email you if a seat opens' : t.status === 'reserved' ? 'Available once paid' : 'Not valid' }}
                                </div>
                                <p class="mt-3 font-display text-lg font-semibold">{{ t.attendee }}</p>
                                <p class="font-mono text-sm font-bold tracking-widest text-site-blue">{{ t.code }}</p>
                                <p v-if="t.checked_in" class="mt-2 inline-block rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700">Checked in</p>
                            </div>
                        </div>
                    </div>
                    <p v-if="validTickets.length" class="text-sm text-site-muted">Show {{ validTickets[0].qr ? 'the QR code' : 'the ticket code' }} on your phone at the entrance, or print the PDF. Each ticket works once.</p>
                </div>

                <aside class="space-y-4 lg:sticky lg:top-36 lg:self-start">
                    <div class="rounded-xl border border-site-line bg-white p-6 shadow-card">
                        <dl class="space-y-3 text-sm">
                            <div class="flex justify-between gap-4"><dt class="text-site-muted">Reference</dt><dd class="font-mono font-semibold">{{ order.reference }}</dd></div>
                            <div class="flex justify-between gap-4"><dt class="text-site-muted">Status</dt>
                                <dd><span :class="['rounded-full border px-2 py-0.5 text-xs font-semibold', statusTone[order.status]]">{{ order.status_label }}</span></dd></div>
                            <div class="flex justify-between gap-4"><dt class="text-site-muted">Booked by</dt><dd class="text-right font-semibold">{{ order.buyer_name }}</dd></div>
                            <div class="flex justify-between gap-4"><dt class="text-site-muted">Total</dt><dd class="font-semibold">{{ order.total > 0 ? money(order.total) : 'Free' }}</dd></div>
                            <div v-if="order.total > 0 && settled" class="flex justify-between gap-4"><dt class="text-site-muted">Paid by</dt><dd class="font-semibold">{{ order.method_label }}</dd></div>
                            <div v-if="order.receipt_number" class="flex justify-between gap-4"><dt class="text-site-muted">Receipt</dt><dd class="font-mono text-xs font-semibold">{{ order.receipt_number }}</dd></div>
                        </dl>
                        <div class="mt-5 space-y-2">
                            <a v-if="order.urls.tickets_pdf" :href="order.urls.tickets_pdf" target="_blank" class="site-btn-primary !h-11 w-full justify-center">Download tickets (PDF)</a>
                            <a v-if="order.urls.receipt_pdf" :href="order.urls.receipt_pdf" target="_blank" class="site-btn-outline !h-11 w-full justify-center">Download receipt</a>
                            <a :href="order.urls.calendar" class="site-btn-outline !h-11 w-full justify-center">Add to calendar</a>
                            <button v-if="order.urls.resend" type="button" :disabled="resending" class="w-full pt-1 text-center text-sm font-semibold text-site-blue hover:underline" @click="resend">
                                Email the tickets to {{ order.buyer_email }} again
                            </button>
                        </div>
                    </div>
                    <p class="px-1 text-xs leading-relaxed text-site-muted">Keep this page's link private: it opens your tickets. Need a ticket printed? The office prints them for a small fee.</p>
                </aside>
            </div>
        </section>

        <SiteFooter />
    </div>
</template>
