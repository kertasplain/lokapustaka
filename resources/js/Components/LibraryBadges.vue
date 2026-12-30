<script setup>
defineProps({
    tpbis: {
        type: Boolean,
        default: false,
    },
    tahunTpbis: {
        type: [Number, String],
        default: null,
    },
    akreditasi: {
        type: Boolean,
        default: false,
    },
    tahunAkreditasi: {
        type: [Number, String],
        default: null,
    },
    status: {
        type: String,
        default: null,
    },
    statusLabel: {
        type: String,
        default: null,
    },
    size: {
        type: String,
        default: 'sm',
    },
});

const statusClass = (value) => {
    switch (value) {
        case 'verified':
            return 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-950/50 dark:text-emerald-300 dark:ring-emerald-500/30';
        case 'pending':
            return 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-950/50 dark:text-amber-300 dark:ring-amber-500/30';
        case 'revision':
            return 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20 dark:bg-rose-950/50 dark:text-rose-300 dark:ring-rose-500/30';
        case 'suspended':
            return 'bg-purple-50 text-purple-700 ring-1 ring-inset ring-purple-600/20 dark:bg-purple-950/50 dark:text-purple-300 dark:ring-purple-500/30';
        default:
            return 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-500/20 dark:bg-slate-800 dark:text-slate-300 dark:ring-slate-600/40';
    }
};
</script>

<template>
    <div class="inline-flex flex-wrap items-center gap-1.5">
        <span
            v-if="status && statusLabel"
            class="inline-flex items-center rounded-full font-semibold"
            :class="[statusClass(status), size === 'xs' ? 'px-2 py-0.5 text-[10px]' : 'px-2.5 py-0.5 text-xs']"
        >
            {{ statusLabel }}
        </span>
        <span
            v-if="tpbis"
            class="inline-flex items-center gap-1 rounded-full bg-teal-50 text-teal-700 ring-1 ring-inset ring-teal-600/25 dark:bg-teal-950/60 dark:text-teal-300 dark:ring-teal-500/30 font-semibold"
            :class="size === 'xs' ? 'px-2 py-0.5 text-[10px]' : 'px-2.5 py-0.5 text-[11px]'"
        >
            <svg class="size-3 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M10 1a.75.75 0 0 1 .65.375l1.64 2.86 3.22.63a.75.75 0 0 1 .41 1.29l-2.24 2.38.4 3.25a.75.75 0 0 1-1.08.78L10 11.12l-2.99 1.44a.75.75 0 0 1-1.08-.78l.4-3.25L4.09 6.15a.75.75 0 0 1 .41-1.29l3.22-.63L9.35 1.375A.75.75 0 0 1 10 1Z" clip-rule="evenodd" />
            </svg>
            SUDAH TPBIS<template v-if="tahunTpbis"> ({{ tahunTpbis }})</template>
        </span>
        <span
            v-if="akreditasi"
            class="inline-flex items-center gap-1 rounded-full bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-600/25 dark:bg-amber-950/60 dark:text-amber-300 dark:ring-amber-500/30 font-semibold"
            :class="size === 'xs' ? 'px-2 py-0.5 text-[10px]' : 'px-2.5 py-0.5 text-[11px]'"
        >
            <svg class="size-3 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M10 2a1 1 0 0 1 .7.29l6 6a1 1 0 0 1 .29.7V11a7 7 0 0 1-14 0V9a1 1 0 0 1 .29-.71l6-6A1 1 0 0 1 10 2Zm3.7 6.3a1 1 0 0 0-1.4-1.4L9 10.17 7.7 8.88a1 1 0 0 0-1.4 1.41l2 2a1 1 0 0 0 1.4 0l4-4Z" clip-rule="evenodd" />
            </svg>
            SUDAH AKREDITASI<template v-if="tahunAkreditasi"> ({{ tahunAkreditasi }})</template>
        </span>
    </div>
</template>
