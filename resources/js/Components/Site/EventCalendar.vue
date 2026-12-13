<script setup>
import { Link } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

// Month calendar fed by the news/events the admin publishes. Days with items are marked;
// clicking one emits its date (YYYY-MM-DD) so the page can filter, clicking it again clears.
const props = defineProps({
    events: { type: Array, default: () => [] },
    selected: { type: String, default: null },
});
const emit = defineEmits(['select']);

const dayKey = (value) => (value ? String(value).slice(0, 10) : null);
const pad = (n) => String(n).padStart(2, '0');
const keyOf = (y, m, d) => `${y}-${pad(m + 1)}-${pad(d)}`;

const today = new Date();
const todayKey = keyOf(today.getFullYear(), today.getMonth(), today.getDate());

// Open on the month of the next upcoming item, else the latest past item, else the current month.
const startMonth = () => {
    const keys = props.events.map((e) => dayKey(e.event_date)).filter(Boolean).sort();
    const target = keys.find((k) => k >= todayKey) || keys[keys.length - 1];
    const base = target ? new Date(`${target}T00:00:00`) : today;
    return { y: base.getFullYear(), m: base.getMonth() };
};
const view = ref(startMonth());
watch(() => props.events, () => { view.value = startMonth(); });

const byDay = computed(() => {
    const map = {};
    for (const event of props.events) {
        const k = dayKey(event.event_date);
        if (k) (map[k] ||= []).push(event);
    }
    return map;
});

const monthLabel = computed(() =>
    new Date(view.value.y, view.value.m, 1).toLocaleDateString('en-GB', { month: 'long', year: 'numeric' }));

// Weeks start on Monday.
const cells = computed(() => {
    const { y, m } = view.value;
    const lead = (new Date(y, m, 1).getDay() + 6) % 7;
    const days = new Date(y, m + 1, 0).getDate();
    const out = Array.from({ length: lead }, () => null);
    for (let d = 1; d <= days; d++) {
        const key = keyOf(y, m, d);
        out.push({ d, key, count: byDay.value[key]?.length || 0 });
    }
    return out;
});

const monthItems = computed(() => {
    const prefix = `${view.value.y}-${pad(view.value.m + 1)}`;
    return props.events
        .filter((e) => dayKey(e.event_date)?.startsWith(prefix))
        .sort((a, b) => dayKey(a.event_date).localeCompare(dayKey(b.event_date)));
});

const shift = (delta) => {
    const d = new Date(view.value.y, view.value.m + delta, 1);
    view.value = { y: d.getFullYear(), m: d.getMonth() };
};
const goToday = () => { view.value = { y: today.getFullYear(), m: today.getMonth() }; };

const pick = (cell) => {
    if (!cell?.count) return;
    emit('select', props.selected === cell.key ? null : cell.key);
};

const shortDate = (value) => {
    const d = new Date(`${dayKey(value)}T00:00:00`);
    return { day: pad(d.getDate()), month: d.toLocaleDateString('en-GB', { month: 'short' }).toUpperCase() };
};
</script>

<template>
    <div class="rounded-lg border border-site-line bg-white shadow-card">
        <div class="flex items-center justify-between border-b border-site-line px-5 py-4">
            <div>
                <p class="eyebrow text-site-blue">Calendar</p>
                <h2 class="mt-1 font-display text-lg font-semibold">{{ monthLabel }}</h2>
            </div>
            <div class="flex items-center gap-1">
                <button type="button" class="flex h-8 w-8 items-center justify-center rounded-full text-site-muted hover:bg-site-canvas hover:text-site-ink" aria-label="Previous month" @click="shift(-1)">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m15 18-6-6 6-6"/></svg>
                </button>
                <button type="button" class="rounded-full px-2 py-1 text-xs font-semibold text-site-muted hover:bg-site-canvas hover:text-site-ink" @click="goToday">Today</button>
                <button type="button" class="flex h-8 w-8 items-center justify-center rounded-full text-site-muted hover:bg-site-canvas hover:text-site-ink" aria-label="Next month" @click="shift(1)">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m9 18 6-6-6-6"/></svg>
                </button>
            </div>
        </div>

        <div class="px-4 pb-4 pt-3">
            <div class="grid grid-cols-7 text-center text-[11px] font-bold uppercase tracking-wider text-site-muted">
                <span v-for="d in ['Mo','Tu','We','Th','Fr','Sa','Su']" :key="d" class="py-2">{{ d }}</span>
            </div>
            <div class="grid grid-cols-7 gap-1 text-center text-sm">
                <template v-for="(cell, i) in cells" :key="i">
                    <span v-if="!cell" />
                    <button v-else type="button" :disabled="!cell.count" @click="pick(cell)"
                            :title="cell.count ? `${cell.count} item${cell.count > 1 ? 's' : ''}` : undefined"
                            :class="['relative mx-auto flex h-9 w-9 items-center justify-center rounded-full transition-colors',
                                     selected === cell.key ? 'bg-site-navy font-bold text-white'
                                     : cell.count ? 'bg-site-cream font-bold text-site-navy hover:bg-site-gold'
                                     : 'cursor-default text-site-ink/70',
                                     cell.key === todayKey && selected !== cell.key ? 'ring-1 ring-site-blue' : '']">
                        {{ cell.d }}
                        <span v-if="cell.count && selected !== cell.key" class="absolute bottom-1 h-1 w-1 rounded-full bg-site-blue" />
                    </button>
                </template>
            </div>
        </div>

        <div class="border-t border-site-line px-5 py-4">
            <p class="text-xs font-bold uppercase tracking-wider text-site-muted">This month</p>
            <ul v-if="monthItems.length" class="mt-3 space-y-3">
                <li v-for="item in monthItems" :key="item.id">
                    <component :is="item.slug ? Link : 'button'" v-bind="item.slug ? { href: route('news.show', item.slug) } : { type: 'button' }"
                               class="group flex w-full items-start gap-3 text-left" @click="item.slug ? null : emit('select', dayKey(item.event_date))">
                        <span class="w-11 shrink-0 rounded-base bg-site-navy py-1.5 text-center text-white">
                            <span class="block font-display text-base font-bold leading-none">{{ shortDate(item.event_date).day }}</span>
                            <span class="mt-0.5 block text-[9px] font-bold tracking-wider text-site-gold">{{ shortDate(item.event_date).month }}</span>
                        </span>
                        <span class="min-w-0">
                            <span class="line-clamp-2 text-sm font-semibold leading-snug group-hover:text-site-blue">{{ item.title }}</span>
                            <span class="mt-0.5 block text-xs text-site-muted">{{ item.type || 'News' }}</span>
                        </span>
                    </component>
                </li>
            </ul>
            <p v-else class="mt-2 text-sm text-site-muted">Nothing scheduled this month.</p>
        </div>
    </div>
</template>
