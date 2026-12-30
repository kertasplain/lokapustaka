<script setup>
import { Link } from '@inertiajs/vue3';
import ApplicationMark from '@/Components/ApplicationMark.vue';
</script>

<template>
    <Link :href="'/'" class="flex flex-col items-center gap-2.5">
        <ApplicationMark class="size-14 shadow-lg rounded-xl" />
        <div class="text-center">
            <div class="text-lg font-extrabold tracking-tight text-[#082558] dark:text-white">
                {{ $page.props.siteSettings?.site_name ?? 'SITEMO NPP' }}
            </div>
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">
                {{ $page.props.siteSettings?.instansi_nama ?? 'DISPUSPA Kabupaten Magelang' }}
            </div>
        </div>
    </Link>
</template>
