<script setup>
import SiteHeader from '@/Components/Site/SiteHeader.vue';
import SiteFooter from '@/Components/Site/SiteFooter.vue';
import PageHeader from '@/Components/Site/PageHeader.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    contact: { type: Object, required: true },
    subjects: { type: Object, required: true },
});

const form = useForm({
    name: '',
    email: '',
    phone: '',
    subject: 'general',
    message: '',
    website: '', // honeypot
});

const sent = ref(false);

const submit = () => {
    form.post(route('contact.store'), {
        preserveScroll: true,
        onSuccess: () => {
            sent.value = true;
            form.reset();
        },
    });
};

const telHref = (phone) => `tel:${String(phone).replace(/[^\d+]/g, '')}`;

const mapSrc = computed(() =>
    `https://www.google.com/maps?q=${encodeURIComponent(props.contact.map_query)}&z=16&output=embed`);
const directionsHref = computed(() =>
    `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(props.contact.map_query)}`);

const field = 'mt-1.5 block w-full rounded-base border border-site-line bg-white px-3.5 py-2.5 text-[15px] text-site-ink placeholder:text-site-muted/70 focus:border-site-blue focus:outline-none focus:ring-2 focus:ring-site-blue/20';
</script>

<template>
    <Head title="Contact Us" />
    <div class="site-public min-h-screen bg-site-canvas font-sans text-site-ink antialiased">
        <SiteHeader active="contact" />

        <PageHeader image="https://images.unsplash.com/photo-1489392191049-fc10c97e64b6?auto=format&fit=crop&w=1920&q=80" eyebrow="Contact us" title="Get in touch"
                    description="Questions about membership, events or doing business in Livingstone? Send us a message and the secretariat will get back to you." />

        <section class="py-12 md:py-16">
            <div class="site-container grid gap-8 lg:grid-cols-[1.4fr_1fr]">
                <!-- INQUIRY BOX -->
                <div class="rounded-xl border border-site-line bg-white p-6 shadow-card md:p-8">
                    <p class="eyebrow text-site-blue">Email inquiry</p>
                    <h2 class="mt-2 font-display text-2xl font-bold tracking-tight">Send us a message</h2>

                    <div v-if="sent" class="mt-6 rounded-lg border border-emerald-200 bg-emerald-50 p-6" role="status">
                        <p class="font-display text-lg font-semibold text-emerald-800">Thank you, your message has been sent.</p>
                        <p class="mt-1 text-sm leading-relaxed text-emerald-800/80">The secretariat usually replies within two working days. For anything urgent, please call us.</p>
                        <button type="button" class="mt-4 text-sm font-semibold text-site-blue hover:underline" @click="sent = false">Send another message</button>
                    </div>

                    <form v-else class="mt-6 grid gap-5 sm:grid-cols-2" novalidate @submit.prevent="submit">
                        <div>
                            <label for="c-name" class="text-sm font-semibold">Full name <span class="text-red-600">*</span></label>
                            <input id="c-name" v-model="form.name" type="text" autocomplete="name" required :class="field">
                            <p v-if="form.errors.name" class="mt-1 text-sm text-red-600">{{ form.errors.name }}</p>
                        </div>
                        <div>
                            <label for="c-email" class="text-sm font-semibold">Email address <span class="text-red-600">*</span></label>
                            <input id="c-email" v-model="form.email" type="email" autocomplete="email" required :class="field">
                            <p v-if="form.errors.email" class="mt-1 text-sm text-red-600">{{ form.errors.email }}</p>
                        </div>
                        <div>
                            <label for="c-phone" class="text-sm font-semibold">Phone <span class="font-normal text-site-muted">(optional)</span></label>
                            <input id="c-phone" v-model="form.phone" type="tel" autocomplete="tel" :class="field">
                            <p v-if="form.errors.phone" class="mt-1 text-sm text-red-600">{{ form.errors.phone }}</p>
                        </div>
                        <div>
                            <label for="c-subject" class="text-sm font-semibold">Topic <span class="text-red-600">*</span></label>
                            <select id="c-subject" v-model="form.subject" :class="field">
                                <option v-for="(label, key) in subjects" :key="key" :value="key">{{ label }}</option>
                            </select>
                            <p v-if="form.errors.subject" class="mt-1 text-sm text-red-600">{{ form.errors.subject }}</p>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="c-message" class="text-sm font-semibold">Message <span class="text-red-600">*</span></label>
                            <textarea id="c-message" v-model="form.message" rows="6" required :class="field" placeholder="How can we help?"></textarea>
                            <p v-if="form.errors.message" class="mt-1 text-sm text-red-600">{{ form.errors.message }}</p>
                        </div>
                        <!-- Honeypot: hidden from people, filled in by bots -->
                        <div class="hidden" aria-hidden="true">
                            <label for="c-website">Website</label>
                            <input id="c-website" v-model="form.website" type="text" tabindex="-1" autocomplete="off">
                        </div>
                        <div class="flex flex-wrap items-center gap-4 sm:col-span-2">
                            <button type="submit" class="site-btn-primary !h-11" :disabled="form.processing">
                                {{ form.processing ? 'Sending…' : 'Send message' }}
                            </button>
                            <p class="text-sm text-site-muted">We reply by email, usually within two working days.</p>
                        </div>
                    </form>
                </div>

                <!-- CONTACT DETAILS -->
                <aside class="flex flex-col gap-4">
                    <div class="rounded-xl bg-site-navy p-6 text-white md:p-8">
                        <p class="eyebrow text-site-gold">Contact details</p>
                        <h2 class="mt-2 font-display text-2xl font-bold tracking-tight">LivCCI Secretariat</h2>
                        <ul class="mt-6 space-y-5 text-[15px]">
                            <li v-if="contact.address" class="flex gap-3">
                                <svg class="mt-0.5 h-5 w-5 shrink-0 text-site-gold" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wider text-white/60">Office</p>
                                    <p class="mt-0.5 leading-relaxed">{{ contact.address }}</p>
                                    <p v-if="contact.postal" class="text-white/70">{{ contact.postal }}</p>
                                </div>
                            </li>
                            <li v-if="contact.phones.length" class="flex gap-3">
                                <svg class="mt-0.5 h-5 w-5 shrink-0 text-site-gold" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z"/></svg>
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wider text-white/60">Phone</p>
                                    <a v-for="phone in contact.phones" :key="phone" :href="telHref(phone)" class="block hover:text-site-gold">{{ phone }}</a>
                                </div>
                            </li>
                            <li class="flex gap-3">
                                <svg class="mt-0.5 h-5 w-5 shrink-0 text-site-gold" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"/></svg>
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wider text-white/60">Email</p>
                                    <a :href="`mailto:${contact.email}`" class="hover:text-site-gold">{{ contact.email }}</a>
                                </div>
                            </li>
                            <li class="flex gap-3">
                                <svg class="mt-0.5 h-5 w-5 shrink-0 text-site-gold" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wider text-white/60">Office hours</p>
                                    <p class="mt-0.5">{{ contact.hours }}</p>
                                </div>
                            </li>
                        </ul>
                    </div>
                    <div class="rounded-xl border border-site-line bg-white p-6">
                        <p class="font-display text-lg font-semibold">Want to join the Chamber?</p>
                        <p class="mt-1 text-sm leading-relaxed text-site-muted">See membership categories, fees and benefits, then apply online.</p>
                        <a :href="route('membership')" class="mt-4 inline-block text-sm font-semibold text-site-blue hover:underline">View membership →</a>
                    </div>
                </aside>
            </div>
        </section>

        <!-- MAP -->
        <section class="pb-16 md:pb-20">
            <div class="site-container">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="eyebrow text-site-blue">Find us</p>
                        <h2 class="mt-2 font-display text-2xl font-bold tracking-tight">Visit our office</h2>
                    </div>
                    <a :href="directionsHref" target="_blank" rel="noopener noreferrer" class="site-btn-outline !h-10 normal-case tracking-normal">Get directions</a>
                </div>
                <div class="mt-6 overflow-hidden rounded-xl border border-site-line bg-site-line shadow-card">
                    <iframe :src="mapSrc" title="Map showing the LivCCI office in Livingstone" class="block h-[380px] w-full md:h-[440px]"
                            loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                </div>
            </div>
        </section>

        <SiteFooter />
    </div>
</template>
