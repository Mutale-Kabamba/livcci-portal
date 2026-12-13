<script setup>
import SiteHeader from '@/Components/Site/SiteHeader.vue';
import SiteFooter from '@/Components/Site/SiteFooter.vue';
import LanguagePicker from '@/Components/Application/LanguagePicker.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';

const props = defineProps({
    opportunity: { type: Object, required: true },
    reference: { type: String, default: null },
});

const apply = computed(() => props.opportunity.apply);
const showForm = ref(false);
// A link to …#apply opens the form straight away.
onMounted(() => { if (window.location.hash === '#apply') showForm.value = true; });

const form = useForm({
    name: '',
    email: '',
    phone: '',
    answers: Object.fromEntries(apply.value.fields.map((f) => [f.key, f.type === 'checkbox' ? false : ''])),
    documents: Object.fromEntries(apply.value.documents.map((d) => [d.key, null])),
    [apply.value.honeypot]: '',
});

const fileError = ref({});
const pickFile = (doc, event) => {
    const file = event.target.files?.[0] || null;
    fileError.value[doc.key] = null;
    if (file && file.size > doc.max_size_mb * 1024 * 1024) {
        fileError.value[doc.key] = `This file is larger than ${doc.max_size_mb} MB.`;
        event.target.value = '';
        form.documents[doc.key] = null;
        return;
    }
    form.documents[doc.key] = file;
};

const submit = () => {
    form.post(route('opportunities.apply', props.opportunity.slug), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => { form.reset(); showForm.value = false; },
    });
};

const err = (key) => form.errors[key];
// Any text question about languages gets the language picker (answer stays comma-separated text).
const isLanguageField = (field) => field.type === 'text' && /\blanguages?\b/i.test(field.label);
const input = 'mt-1 w-full rounded-base border-site-line text-sm focus:border-site-blue focus:ring-site-blue';
</script>

<template>
    <Head :title="opportunity.title" />
    <div class="site-public min-h-screen bg-site-canvas font-sans text-site-ink antialiased">
        <SiteHeader active="opportunities" />

        <section class="border-b border-site-line bg-white py-10 md:py-14">
            <div class="site-container">
                <nav class="flex items-center gap-2 text-sm text-site-muted" aria-label="Breadcrumb">
                    <Link :href="route('opportunities.index')" class="hover:text-site-blue">Opportunities</Link>
                    <span aria-hidden="true">›</span>
                    <span>{{ opportunity.type_label }}</span>
                </nav>
                <h1 class="mt-4 max-w-4xl font-display text-3xl font-bold leading-tight tracking-tight md:text-4xl">{{ opportunity.title }}</h1>
                <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-site-muted">
                    <span class="font-semibold text-site-ink">
                        <Link v-if="opportunity.business" :href="route('directory.show', opportunity.business.slug)" class="hover:text-site-blue">{{ opportunity.organisation }}</Link>
                        <template v-else>{{ opportunity.organisation }}</template>
                    </span>
                    <span v-if="opportunity.location">{{ opportunity.location }}</span>
                    <span v-if="opportunity.work_mode">{{ opportunity.work_mode }}</span>
                    <span>{{ opportunity.closed ? `Closed ${opportunity.deadline_label}` : (opportunity.deadline_label ? `Closes ${opportunity.deadline_label}` : 'Open until filled') }}</span>
                    <span v-if="opportunity.closing_soon" class="rounded-base bg-red-50 px-2 py-0.5 text-[11px] font-bold uppercase tracking-wider text-red-700">Closing soon</span>
                </div>
            </div>
        </section>

        <section class="py-10 md:py-14">
            <div class="site-container grid gap-8 lg:grid-cols-[1fr_340px]">
                <div class="space-y-6">
                    <!-- Submitted -->
                    <div v-if="reference" class="rounded-lg border border-green-200 bg-green-50 p-6" role="status">
                        <p class="font-display text-lg font-bold text-green-900">Application received</p>
                        <p v-if="reference !== 'received'" class="mt-2 text-sm text-green-900">
                            Your reference code is <strong class="font-mono text-base">{{ reference }}</strong>. We've emailed you a copy.
                            Keep it to <Link :href="route('opportunities.track', { code: reference })" class="font-semibold underline">track your application</Link>.
                        </p>
                    </div>

                    <article class="overflow-hidden rounded-lg border border-site-line bg-white shadow-card">
                        <img v-if="opportunity.image_url" :src="opportunity.image_url" alt="" class="aspect-[21/9] w-full object-cover">
                        <div class="p-6 md:p-8">
                        <p v-if="opportunity.summary" class="mb-6 text-lg leading-relaxed text-site-muted">{{ opportunity.summary }}</p>
                        <!-- Sanitised on the server. -->
                        <div v-if="opportunity.description_html" class="listing-body" v-html="opportunity.description_html"></div>
                        </div>
                    </article>

                    <!-- Apply on the site -->
                    <div v-if="apply.mode === 'platform_form' && apply.accepting && (showForm || form.hasErrors)" id="apply" class="rounded-lg border border-site-line bg-white p-6 shadow-card md:p-8">
                        <h2 class="font-display text-2xl font-bold">Apply for this {{ opportunity.type_label.toLowerCase() }}</h2>
                        <p class="mt-1 text-sm text-site-muted">Fields marked * are required. Your application goes to {{ opportunity.organisation }}.</p>

                        <form class="mt-6 space-y-5" @submit.prevent="submit" novalidate>
                            <p v-if="err('listing')" class="rounded-base bg-red-50 p-3 text-sm text-red-700">{{ err('listing') }}</p>

                            <div class="grid gap-5 md:grid-cols-2">
                                <label class="block text-sm font-semibold">Full name *
                                    <input v-model="form.name" type="text" autocomplete="name" required :class="input">
                                    <span v-if="err('name')" class="mt-1 block text-xs font-normal text-red-600">{{ err('name') }}</span>
                                </label>
                                <label class="block text-sm font-semibold">Email *
                                    <input v-model="form.email" type="email" autocomplete="email" required :class="input">
                                    <span v-if="err('email')" class="mt-1 block text-xs font-normal text-red-600">{{ err('email') }}</span>
                                </label>
                                <label class="block text-sm font-semibold">Phone
                                    <input v-model="form.phone" type="tel" autocomplete="tel" :class="input">
                                    <span v-if="err('phone')" class="mt-1 block text-xs font-normal text-red-600">{{ err('phone') }}</span>
                                </label>
                            </div>

                            <div v-for="field in apply.fields" :key="field.key">
                                <div v-if="isLanguageField(field)">
                                    <label :for="`answer-${field.key}`" class="block text-sm font-semibold">{{ field.label }}<template v-if="field.required"> *</template></label>
                                    <LanguagePicker :id="`answer-${field.key}`" v-model="form.answers[field.key]" />
                                </div>
                                <label v-else-if="field.type === 'checkbox'" class="flex items-start gap-3 text-sm">
                                    <input v-model="form.answers[field.key]" type="checkbox" class="mt-0.5 rounded border-site-line text-site-blue">
                                    <span>{{ field.label }}<template v-if="field.required"> *</template></span>
                                </label>
                                <label v-else class="block text-sm font-semibold">{{ field.label }}<template v-if="field.required"> *</template>
                                    <textarea v-if="field.type === 'textarea'" v-model="form.answers[field.key]" rows="4" :placeholder="field.placeholder" :class="input"></textarea>
                                    <select v-else-if="field.type === 'select'" v-model="form.answers[field.key]" :class="input">
                                        <option value="">Choose…</option>
                                        <option v-for="opt in field.options" :key="opt" :value="opt">{{ opt }}</option>
                                    </select>
                                    <input v-else v-model="form.answers[field.key]" :placeholder="field.placeholder" :class="input"
                                           :type="{ email: 'email', phone: 'tel', url: 'url', number: 'number' }[field.type] || 'text'">
                                </label>
                                <span v-if="err(`answers.${field.key}`)" class="mt-1 block text-xs text-red-600">{{ err(`answers.${field.key}`) }}</span>
                            </div>

                            <div v-for="doc in apply.documents" :key="doc.key" class="rounded-base border border-dashed border-site-line p-4">
                                <label class="block text-sm font-semibold">{{ doc.label }}<template v-if="doc.required"> *</template>
                                    <input type="file" :accept="doc.accept" class="mt-2 block w-full text-sm file:mr-3 file:rounded-base file:border-0 file:bg-site-blue/10 file:px-3 file:py-1.5 file:font-semibold file:text-site-blue" @change="pickFile(doc, $event)">
                                </label>
                                <span class="mt-1 block text-xs text-site-muted">{{ doc.types_label }} · up to {{ doc.max_size_mb }} MB</span>
                                <span v-if="fileError[doc.key] || err(`documents.${doc.key}`)" class="mt-1 block text-xs text-red-600">{{ fileError[doc.key] || err(`documents.${doc.key}`) }}</span>
                            </div>

                            <!-- Spam trap: people never see or fill this. -->
                            <div class="absolute -left-[9999px]" aria-hidden="true">
                                <label>Website <input v-model="form[apply.honeypot]" type="text" tabindex="-1" autocomplete="off"></label>
                            </div>

                            <div class="flex flex-wrap items-center gap-4 pt-2">
                                <button type="submit" class="site-btn-primary" :disabled="form.processing">
                                    {{ form.processing ? 'Sending…' : 'Submit application' }}
                                </button>
                                <button type="button" class="text-sm font-semibold text-site-muted hover:text-site-ink" @click="showForm = false; form.clearErrors()">Cancel</button>
                            </div>
                        </form>
                    </div>
                </div>

                <aside class="space-y-5 lg:sticky lg:top-36 lg:self-start">
                    <div class="rounded-lg border border-site-line bg-white p-6 shadow-card">
                        <dl class="space-y-3 text-sm">
                            <div class="flex justify-between gap-4"><dt class="text-site-muted">Type</dt><dd class="font-semibold">{{ opportunity.type_label }}</dd></div>
                            <div v-if="opportunity.location" class="flex justify-between gap-4"><dt class="text-site-muted">Location</dt><dd class="text-right font-semibold">{{ opportunity.location }}</dd></div>
                            <div v-if="opportunity.compensation" class="flex justify-between gap-4"><dt class="text-site-muted">Pay</dt><dd class="text-right font-semibold">{{ opportunity.compensation }}</dd></div>
                            <div class="flex justify-between gap-4"><dt class="text-site-muted">Closing date</dt><dd class="font-semibold">{{ opportunity.deadline_label || 'Open' }}</dd></div>
                            <div v-if="opportunity.posted" class="flex justify-between gap-4"><dt class="text-site-muted">Posted</dt><dd class="font-semibold">{{ opportunity.posted }}</dd></div>
                        </dl>

                        <p v-if="opportunity.closed" class="mt-6 rounded-base bg-site-canvas p-3 text-center text-sm font-semibold text-site-muted">Applications have closed.</p>
                        <template v-else-if="apply.mode === 'platform_form'">
                            <a v-if="apply.accepting" href="#apply" class="site-btn-primary mt-6 w-full" @click="showForm = true">Apply now</a>
                            <p class="mt-3 text-xs leading-relaxed text-site-muted">Apply here on the LiVCCI website. You'll get a reference code to track your application.</p>
                        </template>
                        <template v-else-if="apply.mode === 'email'">
                            <a :href="apply.email_href" class="site-btn-primary mt-6 w-full">Apply by email</a>
                            <p class="mt-2 break-all text-center text-xs text-site-muted">{{ apply.email }}</p>
                            <div v-if="apply.documents_checklist.length" class="mt-4 text-sm">
                                <p class="font-semibold">Attach:</p>
                                <ul class="mt-1 list-disc space-y-0.5 pl-5 text-site-muted">
                                    <li v-for="item in apply.documents_checklist" :key="item">{{ item }}</li>
                                </ul>
                            </div>
                        </template>
                        <a v-else-if="apply.mode === 'external_link'" :href="apply.external_url" target="_blank" rel="noopener noreferrer" class="site-btn-primary mt-6 w-full">Apply on their website</a>
                        <p v-if="apply.instructions && !opportunity.closed" class="mt-4 whitespace-pre-line text-sm leading-relaxed text-site-muted">{{ apply.instructions }}</p>
                    </div>

                    <div v-if="opportunity.business" class="flex items-center gap-4 rounded-lg border border-site-line bg-white p-5">
                        <img :src="opportunity.business.logo_url || '/images/member.png'" :alt="opportunity.business.name" class="h-12 w-12 shrink-0 rounded-base border border-site-line object-contain p-1">
                        <div class="min-w-0">
                            <p class="text-xs uppercase tracking-wider text-site-muted">Posted by</p>
                            <Link :href="route('directory.show', opportunity.business.slug)" class="block truncate font-semibold hover:text-site-blue">{{ opportunity.business.name }}</Link>
                        </div>
                    </div>

                    <div class="flex flex-col gap-2 text-sm">
                        <Link :href="route('opportunities.track')" class="font-semibold text-site-blue hover:underline">Track an application →</Link>
                        <Link :href="route('opportunities.index')" class="font-semibold text-site-blue hover:underline">← All opportunities</Link>
                    </div>
                </aside>
            </div>
        </section>

        <SiteFooter />
    </div>
</template>

<style scoped>
.listing-body { font-size: 15px; line-height: 1.75; }
.listing-body :deep(p), .listing-body :deep(ul), .listing-body :deep(ol), .listing-body :deep(blockquote) { margin-bottom: 1rem; }
.listing-body :deep(h1), .listing-body :deep(h2), .listing-body :deep(h3) { margin: 1.5rem 0 0.5rem; font-weight: 700; line-height: 1.3; }
.listing-body :deep(h1), .listing-body :deep(h2) { font-size: 1.25rem; }
.listing-body :deep(h3) { font-size: 1.1rem; }
.listing-body :deep(ul) { list-style: disc; padding-left: 1.25rem; }
.listing-body :deep(ol) { list-style: decimal; padding-left: 1.25rem; }
.listing-body :deep(a) { color: #1876C3; text-decoration: underline; }
.listing-body :deep(blockquote) { border-left: 3px solid #e5e7eb; padding-left: 1rem; color: #6b7280; }
.listing-body :deep(> :last-child) { margin-bottom: 0; }
</style>
