<script setup>
import { computed, ref } from 'vue';

/**
 * One registration document upload. Holds an array of Files (one, or several when `multiple`).
 * Checks type and size in the browser; the server checks again.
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
});
const emit = defineEmits(['update:modelValue', 'clear-error']);

const input = ref(null);
const localError = ref(null);
const ALLOWED = ['application/pdf', 'image/jpeg', 'image/png'];
const EXT = /\.(pdf|jpe?g|png)$/i;

const files = computed(() => props.modelValue || []);
const limit = computed(() => (props.multiple ? props.maxFiles : 1));
const canAdd = computed(() => files.value.length < limit.value);
const shownError = computed(() => localError.value || props.error);

const sizeLabel = (bytes) => (bytes >= 1048576 ? `${(bytes / 1048576).toFixed(1)} MB` : `${Math.max(1, Math.round(bytes / 1024))} KB`);

const pick = (event) => {
    localError.value = null;
    const chosen = Array.from(event.target.files || []);
    event.target.value = '';
    const next = props.multiple ? [...files.value] : [];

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
    }

    emit('update:modelValue', next);
    emit('clear-error', props.type);
};

const remove = (index) => {
    const next = [...files.value];
    next.splice(index, 1);
    emit('update:modelValue', next);
};
</script>

<template>
    <div :class="['rounded-lg border p-4', shownError ? 'border-red-300 bg-red-50/40' : files.length ? 'border-emerald-200 bg-emerald-50/40' : 'border-gray-200 bg-white']">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-sm font-semibold text-gray-800">{{ label }}</p>
                <p v-if="hint" class="mt-0.5 text-xs text-gray-500">{{ hint }}</p>
            </div>
            <span :class="['shrink-0 rounded px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider', required ? 'bg-[#1D2A68] text-white' : 'bg-gray-100 text-gray-500']">
                {{ required ? 'Required' : 'Optional' }}
            </span>
        </div>

        <ul v-if="files.length" class="mt-3 space-y-1.5">
            <li v-for="(file, index) in files" :key="`${file.name}-${index}`" class="flex items-center justify-between gap-2 rounded bg-white px-3 py-1.5 text-sm shadow-sm">
                <span class="min-w-0 truncate">📎 {{ file.name }} <span class="text-xs text-gray-400">· {{ sizeLabel(file.size) }}</span></span>
                <button type="button" class="shrink-0 text-xs font-semibold text-red-600 hover:underline" @click="remove(index)">Remove</button>
            </li>
        </ul>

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
