<script setup>
import { computed, ref } from 'vue';

/**
 * One registration document upload. Holds an array of Files (one, or several when `multiple`).
 * Checks type and size in the browser, then runs a quick server-side verification check so
 * the applicant immediately sees warnings (wrong doc type, mismatch, expiry) before submitting.
 */
const props = defineProps({
    type: { type: String, required: true },
    label: { type: String, required: true },
    hint: { type: String, default: null },
    required: { type: Boolean, default: false },
    multiple: { type: Boolean, default: false },
    modelValue: { type: Array, default: () => [] },
    error: { type: String, default: null },
    maxMb: { type: Number, default: 10 },
    maxFiles: { type: Number, default: 5 },
    context: { type: Object, default: () => ({}) },
    checkUrl: { type: String, default: '/apply/check-document' },
});
const emit = defineEmits(['update:modelValue', 'clear-error']);

const input = ref(null);
const localError = ref(null);
const checking = ref(false);
const checks = ref({});
const ALLOWED = ['application/pdf', 'image/jpeg', 'image/png'];
const EXT = /\.(pdf|jpe?g|png)$/i;

const files = computed(() => props.modelValue || []);
const limit = computed(() => (props.multiple ? props.maxFiles : 1));
const canAdd = computed(() => files.value.length < limit.value);
const shownError = computed(() => localError.value || props.error);

const sizeLabel = (bytes) => (bytes >= 1048576 ? `${(bytes / 1048576).toFixed(1)} MB` : `${Math.max(1, Math.round(bytes / 1024))} KB`);
const fileKey = (file) => `${file.name}-${file.size}-${file.lastModified}`;

const statusClass = (status) => ({
    passed: 'border-emerald-200 bg-emerald-50 text-emerald-800',
    warning: 'border-amber-300 bg-amber-50 text-amber-900',
    failed: 'border-red-300 bg-red-50 text-red-800',
    manual_review: 'border-sky-200 bg-sky-50 text-sky-900',
}[status] || 'border-gray-200 bg-gray-50 text-gray-700');

const hasIssue = computed(() => files.value.some((f) => ['failed', 'warning'].includes(checks.value[fileKey(f)]?.status)));

const checkFile = async (file) => {
    if (!props.checkUrl) return;
    const key = fileKey(file);
    checking.value = true;
    try {
        const fd = new FormData();
        fd.append('document_type', props.type);
        fd.append('file', file);
        Object.entries(props.context || {}).forEach(([k, v]) => {
            if (v !== null && v !== undefined && String(v).trim() !== '') {
                fd.append(k, String(v).trim());
            }
        });
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const res = await fetch(props.checkUrl, {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            body: fd,
        });
        if (res.ok) {
            checks.value = { ...checks.value, [key]: await res.json() };
        }
    } catch {
        // Silent fallback: the server still checks on final submit.
    } finally {
        checking.value = false;
    }
};

const pick = (event) => {
    localError.value = null;
    const chosen = Array.from(event.target.files || []);
    event.target.value = '';
    const next = props.multiple ? [...files.value] : [];
    const added = [];

    for (const file of chosen) {
        if (!(ALLOWED.includes(file.type) || EXT.test(file.name))) {
            localError.value = `${file.name}: please upload a PDF, JPG or PNG file.`;
            continue;
        }
        if (file.size > props.maxMb * 1048576) {
            localError.value = `${file.name} is larger than ${props.maxMb} MB.`;
            continue;
        }
        if (next.length >= limit.value) {
            localError.value = `You can add up to ${limit.value} files here.`;
            break;
        }
        next.push(file);
        added.push(file);
    }

    emit('update:modelValue', next);
    emit('clear-error', props.type);
    added.forEach((f) => checkFile(f));
};

const remove = (index) => {
    const next = [...files.value];
    const [removed] = next.splice(index, 1);
    if (removed) {
        const copy = { ...checks.value };
        delete copy[fileKey(removed)];
        checks.value = copy;
    }
    emit('update:modelValue', next);
};
</script>

<template>
    <div :class="['rounded-lg border p-4', shownError ? 'border-red-300 bg-red-50/40' : hasIssue ? 'border-amber-300 bg-amber-50/40' : files.length ? 'border-emerald-200 bg-emerald-50/40' : 'border-gray-200 bg-white']">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-sm font-semibold text-gray-800">{{ label }}</p>
                <p v-if="hint" class="mt-0.5 text-xs text-gray-500">{{ hint }}</p>
            </div>
            <span :class="['shrink-0 rounded px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider', required ? 'bg-[#1D2A68] text-white' : 'bg-gray-100 text-gray-500']">
                {{ required ? 'Required' : 'Optional' }}
            </span>
        </div>

        <ul v-if="files.length" class="mt-3 space-y-2">
            <li v-for="(file, index) in files" :key="`${file.name}-${index}`" class="rounded bg-white px-3 py-2 text-sm shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <span class="min-w-0 truncate">📎 {{ file.name }} <span class="text-xs text-gray-400">· {{ sizeLabel(file.size) }}</span></span>
                    <button type="button" class="shrink-0 text-xs font-semibold text-red-600 hover:underline" @click="remove(index)">Remove</button>
                </div>
                <div v-if="checks[fileKey(file)]" :class="['mt-2 rounded border px-2.5 py-1.5 text-xs', statusClass(checks[fileKey(file)].status)]">
                    <p class="font-bold">
                        {{ checks[fileKey(file)].label }}
                        <span v-if="checks[fileKey(file)].expires_at" class="font-normal"> · Valid until {{ checks[fileKey(file)].expires_at }}</span>
                    </p>
                    <ul v-if="checks[fileKey(file)].notes?.length" class="mt-1 space-y-0.5">
                        <li v-for="(note, nIdx) in checks[fileKey(file)].notes" :key="nIdx">• {{ note }}</li>
                    </ul>
                    <p v-if="['failed', 'warning'].includes(checks[fileKey(file)].status)" class="mt-1 font-semibold">
                        You can replace this file now or submit for staff review.
                    </p>
                </div>
            </li>
        </ul>

        <p v-if="checking" class="mt-2 text-xs text-[#1876C3]">Checking document…</p>

        <div v-if="canAdd" class="mt-3">
            <input :id="`doc-${type}`" ref="input" type="file" class="sr-only" accept="application/pdf,image/jpeg,image/png" :multiple="multiple" @change="pick">
            <label :for="`doc-${type}`"
                   class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-dashed border-gray-300 bg-white px-3 py-2 text-sm font-medium text-[#1876C3] hover:border-[#1876C3]">
                {{ files.length ? (multiple ? '+ Add another file' : 'Replace file') : (multiple ? 'Choose file(s)' : 'Choose file') }}
            </label>
            <span class="ml-2 text-xs text-gray-400">PDF, JPG or PNG · max {{ maxMb }} MB{{ multiple ? ` · up to ${maxFiles} files` : '' }}</span>
        </div>

        <p v-if="shownError" class="mt-2 text-sm text-[#DC2626]">{{ shownError }}</p>
    </div>
</template>
