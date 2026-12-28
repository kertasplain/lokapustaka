<script setup>
import { Link } from '@inertiajs/vue3';
import ApplicationMark from '@/Components/ApplicationMark.vue';
</script>

<template>
    <Link :href="'/'" class="flex flex-col items-center gap-2">
        <ApplicationMark class="size-14 shadow-md rounded-xl" />
        <div class="text-center">
            <div class="text-lg font-bold tracking-tight text-gray-900 dark:text-gray-100">
                SITEMO NPP
            </div>
            <div class="text-xs text-gray-500 dark:text-gray-400">
                Database Perpustakaan Berbasis NPP
            </div>
        </div>
    </Link>
</template>
