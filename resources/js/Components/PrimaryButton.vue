<script setup>
defineProps({
    type: {
        type: String,
        default: 'submit',
    },
});
</script>

<template>
    <button
        :type="type"
        class="inline-flex items-center justify-center px-4 py-2.5 bg-[#1352B8] dark:bg-[#1D63D8] border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-wider shadow-sm hover:bg-[#0B3B8C] dark:hover:bg-[#1352B8] focus:bg-[#0B3B8C] focus:outline-none focus:ring-2 focus:ring-[#1352B8] focus:ring-offset-2 dark:focus:ring-offset-slate-900 disabled:opacity-50 transition ease-in-out duration-150"
    >
        <slot />
    </button>
</template>
