<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();

const logoUrl = computed(() => page.props.siteSettings?.site_logo_url || '');
const siteName = computed(() => page.props.siteSettings?.site_name || 'SITEMO NPP');
</script>

<template>
    <img
        v-if="logoUrl"
        :src="logoUrl"
        :alt="siteName"
        class="object-contain bg-white/95 dark:bg-slate-900 p-0.5"
    >
    <svg v-else viewBox="0 0 44 44" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <rect width="44" height="44" rx="11" fill="url(#perpusnas-crest-grad)" />
        <rect x="1.5" y="1.5" width="41" height="41" rx="9.5" stroke="white" stroke-opacity="0.18" />
        <!-- Open book crest -->
        <path
            d="M11 15.2C11 14.3 11.7 13.6 12.6 13.6H19.4C20.8 13.6 22 14.8 22 16.2V31.4C21.2 30.5 20.1 30 18.8 30H12.6C11.7 30 11 29.3 11 28.4V15.2Z"
            fill="white"
            fill-opacity="0.96"
        />
        <path
            d="M33 15.2C33 14.3 32.3 13.6 31.4 13.6H24.6C23.2 13.6 22 14.8 22 16.2V31.4C22.8 30.5 23.9 30 25.2 30H31.4C32.3 30 33 29.3 33 28.4V15.2Z"
            fill="white"
            fill-opacity="0.82"
        />
        <!-- Bookmark / knowledge lines -->
        <path d="M14.2 18.2H18.8M14.2 21.6H18.8M14.2 25H17.4" stroke="#0B3B8C" stroke-width="1.5" stroke-linecap="round" />
        <path d="M25.2 18.2H29.8M25.2 21.6H29.8M25.2 25H28.4" stroke="#0E9F8B" stroke-width="1.5" stroke-linecap="round" />
        <!-- Gold accreditation dot -->
        <circle cx="33.5" cy="10.5" r="5" fill="#F59E0B" stroke="#082558" stroke-width="1.6" />
        <path d="M33.5 8.1L34.25 9.65L35.95 9.9L34.72 11.1L35.01 12.8L33.5 12L31.99 12.8L32.28 11.1L31.05 9.9L32.75 9.65L33.5 8.1Z" fill="white" />
        <defs>
            <linearGradient id="perpusnas-crest-grad" x1="0" y1="0" x2="44" y2="44" gradientUnits="userSpaceOnUse">
                <stop stop-color="#082558" />
                <stop offset="0.6" stop-color="#1352B8" />
                <stop offset="1" stop-color="#0E9F8B" />
            </linearGradient>
        </defs>
    </svg>
</template>
