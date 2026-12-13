<script>
// Living languages (ISO 639-3, SIL), fetched once per page and shared by every picker.
let languagesPromise = null;
const loadLanguages = () => {
    languagesPromise ??= fetch('/data/languages.json')
        .then((r) => (r.ok ? r.json() : []))
        .catch(() => { languagesPromise = null; return []; });
    return languagesPromise;
};
</script>

<script setup>
import { computed, ref } from 'vue';

/**
 * Pick several languages: quick picks for Zambia and in-demand international languages, plus a
 * search across every living language. The value is a comma-separated string, e.g. "Bemba (Zambia), English".
 */
const props = defineProps({
    modelValue: { type: String, default: '' },
    id: { type: String, default: null },
    max: { type: Number, default: 15 },
});
const emit = defineEmits(['update:modelValue']);

const SUGGESTED = [
    { title: 'Zambian languages', items: [
        ['Bemba (Zambia)', 'Bemba'], ['Nyanja (Chichewa)', 'Nyanja'], ['Tonga (Zambia)', 'Tonga'], ['Lozi', 'Lozi'], ['Kaonde', 'Kaonde'],
    ] },
    { title: 'In demand', items: [
        ['English', 'English'], ['French', 'French'], ['German', 'German'], ['Spanish', 'Spanish'], ['Mandarin Chinese', 'Mandarin Chinese'],
    ] },
];

const selected = computed(() => String(props.modelValue || '').split(',').map((s) => s.trim()).filter(Boolean));
const isSelected = (name) => selected.value.some((s) => s.toLowerCase() === name.toLowerCase());
const write = (list) => emit('update:modelValue', list.join(', '));

const toggle = (name) => {
    if (isSelected(name)) {
        write(selected.value.filter((s) => s.toLowerCase() !== name.toLowerCase()));
    } else if (selected.value.length < props.max) {
        write([...selected.value, name]);
    }
};
const remove = (name) => write(selected.value.filter((s) => s !== name));

// ---- search ----
const all = ref([]);
const loading = ref(false);
const query = ref('');
const open = ref(false);
const highlight = ref(0);

const ensureLoaded = async () => {
    if (all.value.length) return;
    loading.value = true;
    all.value = await loadLanguages();
    loading.value = false;
};

const results = computed(() => {
    const q = query.value.trim().toLowerCase();
    if (!q) return [];
    const starts = [];
    const contains = [];
    for (const [code, name] of all.value) {
        const n = name.toLowerCase();
        if (n.startsWith(q) || code === q) starts.push(name);
        else if (n.includes(q)) contains.push(name);
        if (starts.length >= 8) break;
    }
    return [...starts, ...contains].slice(0, 8);
});

const choose = (name) => {
    if (!isSelected(name)) toggle(name);
    query.value = '';
    highlight.value = 0;
};

const onKeydown = (e) => {
    if (e.key === 'ArrowDown') { e.preventDefault(); highlight.value = Math.min(highlight.value + 1, results.value.length - 1); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); highlight.value = Math.max(highlight.value - 1, 0); }
    else if (e.key === 'Enter') { e.preventDefault(); if (results.value[highlight.value]) choose(results.value[highlight.value]); }
    else if (e.key === 'Escape') { open.value = false; }
    else if (e.key === 'Backspace' && !query.value && selected.value.length) { remove(selected.value[selected.value.length - 1]); }
};
// Let a click on a result land before the list closes.
const closeSoon = () => setTimeout(() => { open.value = false; }, 150);
const listId = computed(() => `${props.id || 'languages'}-results`);
</script>

<template>
    <div class="mt-1 space-y-3">
        <!-- Chosen -->
        <div v-if="selected.length" class="flex flex-wrap gap-2">
            <span v-for="name in selected" :key="name" class="inline-flex items-center gap-1 rounded-full bg-site-blue px-3 py-1 text-xs font-semibold text-white">
                {{ name }}
                <button type="button" class="-mr-1 rounded-full px-1 leading-none hover:bg-white/20" :aria-label="`Remove ${name}`" @click="remove(name)">×</button>
            </span>
        </div>

        <!-- Quick picks -->
        <div v-for="group in SUGGESTED" :key="group.title">
            <p class="mb-1.5 text-[11px] font-bold uppercase tracking-wider text-site-muted">{{ group.title }}</p>
            <div class="flex flex-wrap gap-2">
                <button v-for="[name, label] in group.items" :key="name" type="button" :aria-pressed="isSelected(name)" @click="toggle(name)"
                        :class="['rounded-full border px-3 py-1 text-xs font-semibold transition-colors',
                                 isSelected(name) ? 'border-site-blue bg-site-blue/10 text-site-blue' : 'border-site-line bg-white text-site-ink hover:border-site-blue']">
                    {{ isSelected(name) ? '✓ ' : '+ ' }}{{ label }}
                </button>
            </div>
        </div>

        <!-- Search every language -->
        <div class="relative">
            <input :id="id" v-model="query" type="search" role="combobox" autocomplete="off"
                   :aria-expanded="open && results.length > 0" :aria-controls="listId"
                   placeholder="Search all languages (e.g. Swahili, Portuguese, Luvale)…"
                   class="w-full rounded-base border-site-line text-sm font-normal focus:border-site-blue focus:ring-site-blue"
                   @focus="ensureLoaded(); open = true" @input="open = true; highlight = 0" @keydown="onKeydown" @blur="closeSoon">
            <ul v-if="open && query.trim()" :id="listId" role="listbox"
                class="absolute z-20 mt-1 max-h-64 w-full overflow-auto rounded-base border border-site-line bg-white py-1 text-sm shadow-lg">
                <li v-if="loading" class="px-3 py-2 text-site-muted">Loading languages…</li>
                <li v-else-if="!results.length" class="px-3 py-2 text-site-muted">No language matches “{{ query }}”.</li>
                <li v-for="(name, i) in results" :key="name" role="option" :aria-selected="i === highlight"
                    :class="['flex cursor-pointer items-center justify-between px-3 py-2', i === highlight ? 'bg-site-blue/10' : '']"
                    @mousedown.prevent="choose(name)" @mouseenter="highlight = i">
                    <span>{{ name }}</span>
                    <span v-if="isSelected(name)" class="text-xs font-semibold text-site-blue">Added</span>
                </li>
            </ul>
        </div>
        <p v-if="selected.length >= max" class="text-xs text-site-muted">You can choose up to {{ max }} languages.</p>
    </div>
</template>
