<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import ApplicationMark from '@/Components/ApplicationMark.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';

const props = defineProps({
    settings: {
        type: Object,
        default: () => ({}),
    },
    defaults: {
        type: Object,
        default: () => ({}),
    },
});

const getInitial = (key) => props.settings?.[key] ?? props.defaults?.[key] ?? '';

const hasCustomFavicon = Boolean(props.settings?.site_favicon_path);
const activeTab = ref('identitas');

const form = useForm({
    // Identitas & Navigasi
    site_name: getInitial('site_name'),
    instansi_nama: getInitial('instansi_nama'),
    public_topbar_text: getInitial('public_topbar_text'),
    public_topbar_wilayah: getInitial('public_topbar_wilayah'),
    public_nav_beranda: getInitial('public_nav_beranda'),
    public_nav_statistik: getInitial('public_nav_statistik'),
    public_nav_data_npp: getInitial('public_nav_data_npp'),
    public_nav_kalender: getInitial('public_nav_kalender'),
    public_btn_masuk: getInitial('public_btn_masuk'),
    public_btn_daftar: getInitial('public_btn_daftar'),
    public_btn_dashboard: getInitial('public_btn_dashboard'),
    // Beranda Publik
    hero_badge: getInitial('hero_badge'),
    hero_title: getInitial('hero_title'),
    hero_description: getInitial('hero_description'),
    public_hero_cta_google: getInitial('public_hero_cta_google'),
    public_hero_cta_login: getInitial('public_hero_cta_login'),
    public_hero_cta_directory: getInitial('public_hero_cta_directory'),
    public_search_title: getInitial('public_search_title'),
    public_search_subtitle: getInitial('public_search_subtitle'),
    public_search_placeholder: getInitial('public_search_placeholder'),
    public_search_button: getInitial('public_search_button'),
    public_feature_statistik_title: getInitial('public_feature_statistik_title'),
    public_feature_statistik_desc: getInitial('public_feature_statistik_desc'),
    public_feature_statistik_cta: getInitial('public_feature_statistik_cta'),
    public_feature_npp_title: getInitial('public_feature_npp_title'),
    public_feature_npp_desc: getInitial('public_feature_npp_desc'),
    public_feature_npp_cta: getInitial('public_feature_npp_cta'),
    public_alur_title: getInitial('public_alur_title'),
    public_alur_subtitle: getInitial('public_alur_subtitle'),
    public_alur_1_title: getInitial('public_alur_1_title'),
    public_alur_1_desc: getInitial('public_alur_1_desc'),
    public_alur_2_title: getInitial('public_alur_2_title'),
    public_alur_2_desc: getInitial('public_alur_2_desc'),
    public_alur_3_title: getInitial('public_alur_3_title'),
    public_alur_3_desc: getInitial('public_alur_3_desc'),
    // Statistik & Data NPP
    public_statistik_badge: getInitial('public_statistik_badge'),
    public_statistik_title: getInitial('public_statistik_title'),
    public_statistik_desc: getInitial('public_statistik_desc'),
    public_statistik_cta: getInitial('public_statistik_cta'),
    public_statistik_jenis_title: getInitial('public_statistik_jenis_title'),
    public_statistik_jenis_desc: getInitial('public_statistik_jenis_desc'),
    public_statistik_akreditasi_title: getInitial('public_statistik_akreditasi_title'),
    public_statistik_akreditasi_desc: getInitial('public_statistik_akreditasi_desc'),
    public_statistik_kecamatan_title: getInitial('public_statistik_kecamatan_title'),
    public_statistik_kecamatan_desc: getInitial('public_statistik_kecamatan_desc'),
    public_npp_badge: getInitial('public_npp_badge'),
    public_npp_title: getInitial('public_npp_title'),
    public_npp_desc: getInitial('public_npp_desc'),
    public_npp_cta: getInitial('public_npp_cta'),
    public_npp_search_placeholder: getInitial('public_npp_search_placeholder'),
    public_npp_filter_hint: getInitial('public_npp_filter_hint'),
    public_npp_empty_text: getInitial('public_npp_empty_text'),
    // Kalender Event & Mitra
    public_event_badge: getInitial('public_event_badge'),
    public_event_title: getInitial('public_event_title'),
    public_event_desc: getInitial('public_event_desc'),
    public_event_search_placeholder: getInitial('public_event_search_placeholder'),
    public_event_upcoming_title: getInitial('public_event_upcoming_title'),
    public_event_upcoming_desc: getInitial('public_event_upcoming_desc'),
    public_event_empty_text: getInitial('public_event_empty_text'),
    pengumuman_mitra: getInitial('pengumuman_mitra'),
    // Kontak & Footer
    kontak_alamat: getInitial('kontak_alamat'),
    kontak_email: getInitial('kontak_email'),
    kontak_telepon: getInitial('kontak_telepon'),
    public_footer_copyright: getInitial('public_footer_copyright'),
    // Branding uploads
    logo: null,
    favicon: null,
    remove_logo: false,
    remove_favicon: false,
    favicon_follow_logo: !hasCustomFavicon,
});

const tabFieldMap = {
    identitas: [
        'logo',
        'favicon',
        'site_name',
        'instansi_nama',
        'public_topbar_text',
        'public_topbar_wilayah',
        'public_nav_beranda',
        'public_nav_statistik',
        'public_nav_data_npp',
        'public_nav_kalender',
        'public_btn_masuk',
        'public_btn_daftar',
        'public_btn_dashboard',
    ],
    beranda: [
        'hero_badge',
        'hero_title',
        'hero_description',
        'public_hero_cta_google',
        'public_hero_cta_login',
        'public_hero_cta_directory',
        'public_search_title',
        'public_search_subtitle',
        'public_search_placeholder',
        'public_search_button',
        'public_feature_statistik_title',
        'public_feature_statistik_desc',
        'public_feature_statistik_cta',
        'public_feature_npp_title',
        'public_feature_npp_desc',
        'public_feature_npp_cta',
        'public_alur_title',
        'public_alur_subtitle',
        'public_alur_1_title',
        'public_alur_1_desc',
        'public_alur_2_title',
        'public_alur_2_desc',
        'public_alur_3_title',
        'public_alur_3_desc',
    ],
    statistik_npp: [
        'public_statistik_badge',
        'public_statistik_title',
        'public_statistik_desc',
        'public_statistik_cta',
        'public_statistik_jenis_title',
        'public_statistik_jenis_desc',
        'public_statistik_akreditasi_title',
        'public_statistik_akreditasi_desc',
        'public_statistik_kecamatan_title',
        'public_statistik_kecamatan_desc',
        'public_npp_badge',
        'public_npp_title',
        'public_npp_desc',
        'public_npp_cta',
        'public_npp_search_placeholder',
        'public_npp_filter_hint',
        'public_npp_empty_text',
    ],
    event_mitra: [
        'public_event_badge',
        'public_event_title',
        'public_event_desc',
        'public_event_search_placeholder',
        'public_event_upcoming_title',
        'public_event_upcoming_desc',
        'public_event_empty_text',
        'pengumuman_mitra',
    ],
    kontak: [
        'kontak_alamat',
        'kontak_email',
        'kontak_telepon',
        'public_footer_copyright',
    ],
};

const tabs = [
    { id: 'identitas', label: 'Identitas & Navigasi' },
    { id: 'beranda', label: 'Beranda Publik' },
    { id: 'statistik_npp', label: 'Statistik & Data NPP' },
    { id: 'event_mitra', label: 'Kalender Event & Mitra' },
    { id: 'kontak', label: 'Kontak & Footer' },
];

const hasTabError = (tabId) => {
    const keys = tabFieldMap[tabId] ?? [];
    return keys.some((key) => Boolean(form.errors?.[key]));
};

const resetActiveTabToDefaults = () => {
    const keys = tabFieldMap[activeTab.value] ?? [];
    keys.forEach((key) => {
        if (key === 'logo' || key === 'favicon') {
            return;
        }
        if (Object.prototype.hasOwnProperty.call(props.defaults ?? {}, key)) {
            form[key] = props.defaults[key];
        }
    });
};

const logoInput = ref(null);
const faviconInput = ref(null);
const logoPreviewUrl = ref('');
const faviconPreviewUrl = ref('');

const revokeUrl = (url) => {
    if (url && url.startsWith('blob:')) {
        URL.revokeObjectURL(url);
    }
};

const currentLogoUrl = computed(() => {
    if (form.remove_logo) {
        return '';
    }

    return logoPreviewUrl.value || props.settings?.site_logo_url || '';
});

const currentFaviconUrl = computed(() => {
    if (form.favicon_follow_logo) {
        return currentLogoUrl.value;
    }

    if (form.remove_favicon) {
        return '';
    }

    return faviconPreviewUrl.value || props.settings?.site_favicon_url || currentLogoUrl.value || '';
});

const handleLogoChange = (event) => {
    const file = event.target.files?.[0] ?? null;
    revokeUrl(logoPreviewUrl.value);
    form.logo = file;
    form.remove_logo = false;
    logoPreviewUrl.value = file ? URL.createObjectURL(file) : '';
};

const handleFaviconChange = (event) => {
    const file = event.target.files?.[0] ?? null;
    revokeUrl(faviconPreviewUrl.value);
    form.favicon = file;
    form.remove_favicon = false;
    if (file) {
        form.favicon_follow_logo = false;
    }
    faviconPreviewUrl.value = file ? URL.createObjectURL(file) : '';
};

const resetLogoToDefault = () => {
    revokeUrl(logoPreviewUrl.value);
    logoPreviewUrl.value = '';
    form.logo = null;
    form.remove_logo = true;
    if (logoInput.value) {
        logoInput.value.value = '';
    }
};

const resetFaviconToDefault = () => {
    revokeUrl(faviconPreviewUrl.value);
    faviconPreviewUrl.value = '';
    form.favicon = null;
    form.remove_favicon = true;
    form.favicon_follow_logo = true;
    if (faviconInput.value) {
        faviconInput.value.value = '';
    }
};

watch(() => form.favicon_follow_logo, (follow) => {
    if (follow) {
        revokeUrl(faviconPreviewUrl.value);
        faviconPreviewUrl.value = '';
        form.favicon = null;
        if (faviconInput.value) {
            faviconInput.value.value = '';
        }
    }
});

onBeforeUnmount(() => {
    revokeUrl(logoPreviewUrl.value);
    revokeUrl(faviconPreviewUrl.value);
});

const submit = () => {
    form.transform((data) => ({
        ...data,
        _method: 'put',
    })).post(route('superadmin.settings.update'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            revokeUrl(logoPreviewUrl.value);
            revokeUrl(faviconPreviewUrl.value);
            logoPreviewUrl.value = '';
            faviconPreviewUrl.value = '';
            form.logo = null;
            form.favicon = null;
            form.remove_logo = false;
            form.remove_favicon = false;
            if (logoInput.value) {
                logoInput.value.value = '';
            }
            if (faviconInput.value) {
                faviconInput.value.value = '';
            }
        },
        onError: (errors) => {
            const firstTabWithError = tabs.find((tab) =>
                (tabFieldMap[tab.id] ?? []).some((key) => Boolean(errors[key])),
            );
            if (firstTabWithError) {
                activeTab.value = firstTabWithError.id;
            }
        },
    });
};
</script>

<template>
    <AppLayout title="Pengaturan Website">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-extrabold text-xl text-[#082558] dark:text-white leading-tight tracking-tight">
                        Pengaturan Website
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Atur logo, favicon, kontak, dan seluruh redaksi tampilan frontend publik dalam satu tempat.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a
                        :href="route('welcome')"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition"
                    >
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                        </svg>
                        <span>Lihat Portal Publik</span>
                    </a>
                    <PrimaryButton
                        type="submit"
                        form="site-settings-form"
                        :class="{ 'opacity-25': form.processing }"
                        :disabled="form.processing"
                    >
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                    </PrimaryButton>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <!-- Flash Messages -->
                <div
                    v-if="$page.props.flash?.success"
                    class="rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 p-4 text-sm text-emerald-800 dark:text-emerald-200"
                >
                    {{ $page.props.flash.success }}
                </div>
                <div
                    v-if="$page.props.flash?.error"
                    class="rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 p-4 text-sm text-rose-800 dark:text-rose-200"
                >
                    {{ $page.props.flash.error }}
                </div>

                <!-- Segmented Pill Tabs -->
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="inline-flex flex-wrap gap-1.5 rounded-2xl bg-slate-100/90 dark:bg-slate-800/80 p-1.5 border border-slate-200/70 dark:border-slate-700/70">
                        <button
                            v-for="tab in tabs"
                            :key="tab.id"
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-bold transition"
                            :class="activeTab === tab.id
                                ? 'bg-white dark:bg-slate-900 text-[#082558] dark:text-white shadow-sm'
                                : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                            @click="activeTab = tab.id"
                        >
                            <span>{{ tab.label }}</span>
                            <span
                                v-if="hasTabError(tab.id)"
                                class="size-2 rounded-full bg-rose-500"
                                title="Ada kesalahan validasi pada tab ini"
                            />
                        </button>
                    </div>

                    <button
                        type="button"
                        class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition"
                        @click="resetActiveTabToDefaults"
                    >
                        Reset Tab ke Bawaan
                    </button>
                </div>

                <form id="site-settings-form" class="space-y-6" @submit.prevent="submit">
                    <!-- TAB 1: IDENTITAS & NAVIGASI -->
                    <div v-show="activeTab === 'identitas'" class="space-y-6">
                        <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                                <div>
                                    <h3 class="text-base font-bold text-[#082558] dark:text-white">Logo, Favicon &amp; Identitas Utama</h3>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">Berlaku global untuk nama aplikasi, logo header/sidebar, halaman masuk, dan ikon tab browser.</p>
                                </div>
                                <span class="inline-flex items-center rounded-full bg-blue-50 dark:bg-blue-950/60 ring-1 ring-inset ring-blue-600/20 px-2.5 py-0.5 text-[11px] font-semibold text-[#1352B8] dark:text-blue-300">
                                    Semua Halaman
                                </span>
                            </div>

                            <div class="p-6 space-y-6">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <!-- Logo Card -->
                                    <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/50 dark:bg-slate-800/40 p-4 space-y-4">
                                        <div class="flex items-start justify-between gap-3">
                                            <div>
                                                <div class="text-sm font-bold text-slate-900 dark:text-white">Logo Website</div>
                                                <p class="text-xs text-slate-500 dark:text-slate-400">PNG, JPG, WEBP, atau SVG (maks. 2 MB).</p>
                                            </div>
                                            <div class="size-14 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 flex items-center justify-center overflow-hidden shadow-sm shrink-0">
                                                <img v-if="currentLogoUrl" :src="currentLogoUrl" alt="Pratinjau Logo" class="size-full object-contain p-1">
                                                <ApplicationMark v-else class="size-12 rounded-lg" />
                                            </div>
                                        </div>

                                        <div>
                                            <input
                                                ref="logoInput"
                                                id="site_logo"
                                                type="file"
                                                accept=".png,.jpg,.jpeg,.webp,.svg"
                                                class="block w-full text-xs text-slate-700 dark:text-slate-300 file:me-3 file:rounded-lg file:border-0 file:bg-blue-50 dark:file:bg-blue-950/60 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-[#1352B8] dark:file:text-blue-300 hover:file:bg-blue-100"
                                                @change="handleLogoChange"
                                            >
                                            <InputError :message="form.errors.logo" class="mt-1" />
                                        </div>

                                        <div v-if="settings.site_logo_url || logoPreviewUrl" class="flex items-center justify-between gap-2">
                                            <span class="text-[11px] text-slate-500 dark:text-slate-400">
                                                {{ logoPreviewUrl ? 'Pratinjau logo baru (belum disimpan).' : 'Logo khusus sedang aktif.' }}
                                            </span>
                                            <SecondaryButton type="button" class="!py-1 !px-2.5 !text-xs" @click="resetLogoToDefault">
                                                Reset Default
                                            </SecondaryButton>
                                        </div>
                                        <p v-else-if="form.remove_logo" class="text-[11px] text-amber-600 dark:text-amber-400">
                                            Logo akan dikembalikan ke ikon bawaan setelah disimpan.
                                        </p>
                                    </div>

                                    <!-- Favicon Card -->
                                    <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/50 dark:bg-slate-800/40 p-4 space-y-4">
                                        <div class="flex items-start justify-between gap-3">
                                            <div>
                                                <div class="text-sm font-bold text-slate-900 dark:text-white">Favicon Tab Browser</div>
                                                <p class="text-xs text-slate-500 dark:text-slate-400">Otomatis mengikuti Logo atau unggah ikon terpisah.</p>
                                            </div>
                                            <div class="inline-flex items-center gap-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-2.5 py-1.5 shadow-sm shrink-0 max-w-[160px]">
                                                <img v-if="currentFaviconUrl" :src="currentFaviconUrl" alt="Pratinjau Favicon" class="size-4 object-contain shrink-0">
                                                <ApplicationMark v-else class="size-4 rounded shrink-0" />
                                                <span class="text-[11px] font-semibold text-slate-700 dark:text-slate-200 truncate">
                                                    {{ form.site_name || 'SITEMO NPP' }}
                                                </span>
                                            </div>
                                        </div>

                                        <label class="flex items-center gap-2.5 text-xs font-medium text-slate-700 dark:text-slate-300 cursor-pointer">
                                            <input
                                                v-model="form.favicon_follow_logo"
                                                type="checkbox"
                                                class="rounded border-slate-300 text-[#1352B8] focus:ring-[#1352B8]"
                                            >
                                            <span>Samakan Favicon dengan Logo secara otomatis</span>
                                        </label>

                                        <div v-if="!form.favicon_follow_logo" class="space-y-3">
                                            <input
                                                ref="faviconInput"
                                                id="site_favicon"
                                                type="file"
                                                accept=".ico,.png,.svg,.webp,.jpg,.jpeg"
                                                class="block w-full text-xs text-slate-700 dark:text-slate-300 file:me-3 file:rounded-lg file:border-0 file:bg-teal-50 dark:file:bg-teal-950/60 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-teal-700 dark:file:text-teal-300 hover:file:bg-teal-100"
                                                @change="handleFaviconChange"
                                            >
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400">ICO, PNG, SVG, WEBP, atau JPG (maks. 1 MB).</p>
                                            <InputError :message="form.errors.favicon" class="mt-1" />

                                            <div v-if="settings.site_favicon_path || faviconPreviewUrl" class="flex justify-end">
                                                <SecondaryButton type="button" class="!py-1 !px-2.5 !text-xs" @click="resetFaviconToDefault">
                                                    Gunakan Logo / Default
                                                </SecondaryButton>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <InputLabel for="site_name" value="Nama Aplikasi / Website *" />
                                        <TextInput id="site_name" v-model="form.site_name" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" required />
                                        <InputError :message="form.errors.site_name" class="mt-1" />
                                    </div>
                                    <div>
                                        <InputLabel for="instansi_nama" value="Nama Instansi *" />
                                        <TextInput id="instansi_nama" v-model="form.instansi_nama" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" required />
                                        <InputError :message="form.errors.instansi_nama" class="mt-1" />
                                    </div>
                                </div>
                            </div>
                        </section>

                        <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                                <div>
                                    <h3 class="text-base font-bold text-[#082558] dark:text-white">Bilah Informasi Atas, Menu Navigasi &amp; Tombol Header</h3>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">Sesuaikan seluruh teks pada top bar dan header portal publik (desktop maupun mobile).</p>
                                </div>
                                <span class="inline-flex items-center rounded-full bg-teal-50 dark:bg-teal-950/60 ring-1 ring-inset ring-teal-600/20 px-2.5 py-0.5 text-[11px] font-semibold text-teal-700 dark:text-teal-300">
                                    PublicLayout
                                </span>
                            </div>

                            <div class="p-6 space-y-6">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <InputLabel for="public_topbar_text" value="Teks Bilah Informasi Atas" />
                                        <TextInput id="public_topbar_text" v-model="form.public_topbar_text" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                        <InputError :message="form.errors.public_topbar_text" class="mt-1" />
                                    </div>
                                    <div>
                                        <InputLabel for="public_topbar_wilayah" value="Label Wilayah Bilah Atas" />
                                        <TextInput id="public_topbar_wilayah" v-model="form.public_topbar_wilayah" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Akan diikuti otomatis oleh jumlah kecamatan (contoh: Kabupaten Magelang &middot; 21 Kecamatan).</p>
                                        <InputError :message="form.errors.public_topbar_wilayah" class="mt-1" />
                                    </div>
                                </div>

                                <div class="border-t border-slate-100 dark:border-slate-800 pt-5">
                                    <div class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-3">Label Menu Navigasi</div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                        <div>
                                            <InputLabel for="public_nav_beranda" value="Menu Beranda" />
                                            <TextInput id="public_nav_beranda" v-model="form.public_nav_beranda" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                            <InputError :message="form.errors.public_nav_beranda" class="mt-1" />
                                        </div>
                                        <div>
                                            <InputLabel for="public_nav_statistik" value="Menu Statistik" />
                                            <TextInput id="public_nav_statistik" v-model="form.public_nav_statistik" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                            <InputError :message="form.errors.public_nav_statistik" class="mt-1" />
                                        </div>
                                        <div>
                                            <InputLabel for="public_nav_data_npp" value="Menu Data NPP" />
                                            <TextInput id="public_nav_data_npp" v-model="form.public_nav_data_npp" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                            <InputError :message="form.errors.public_nav_data_npp" class="mt-1" />
                                        </div>
                                        <div>
                                            <InputLabel for="public_nav_kalender" value="Menu Kalender Event" />
                                            <TextInput id="public_nav_kalender" v-model="form.public_nav_kalender" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                            <InputError :message="form.errors.public_nav_kalender" class="mt-1" />
                                        </div>
                                    </div>
                                </div>

                                <div class="border-t border-slate-100 dark:border-slate-800 pt-5">
                                    <div class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-3">Label Tombol Aksi Header</div>
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                        <div>
                                            <InputLabel for="public_btn_masuk" value="Tombol Masuk" />
                                            <TextInput id="public_btn_masuk" v-model="form.public_btn_masuk" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                            <InputError :message="form.errors.public_btn_masuk" class="mt-1" />
                                        </div>
                                        <div>
                                            <InputLabel for="public_btn_daftar" value="Tombol Daftar Mitra" />
                                            <TextInput id="public_btn_daftar" v-model="form.public_btn_daftar" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                            <InputError :message="form.errors.public_btn_daftar" class="mt-1" />
                                        </div>
                                        <div>
                                            <InputLabel for="public_btn_dashboard" value="Tombol Dashboard (Saat Login)" />
                                            <TextInput id="public_btn_dashboard" v-model="form.public_btn_dashboard" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                            <InputError :message="form.errors.public_btn_dashboard" class="mt-1" />
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </section>
                    </div>

                    <!-- TAB 2: BERANDA PUBLIK -->
                    <div v-show="activeTab === 'beranda'" class="space-y-6">
                        <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                                <div>
                                    <h3 class="text-base font-bold text-[#082558] dark:text-white">Hero &amp; Tombol Aksi Beranda</h3>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">Bagian banner paling atas halaman Beranda (/).</p>
                                </div>
                                <span class="inline-flex items-center rounded-full bg-teal-50 dark:bg-teal-950/60 ring-1 ring-inset ring-teal-600/20 px-2.5 py-0.5 text-[11px] font-semibold text-teal-700 dark:text-teal-300">
                                    Beranda &middot; /
                                </span>
                            </div>

                            <div class="p-6 space-y-4">
                                <div>
                                    <InputLabel for="hero_badge" value="Teks Label Atas Beranda *" />
                                    <TextInput id="hero_badge" v-model="form.hero_badge" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" required />
                                    <InputError :message="form.errors.hero_badge" class="mt-1" />
                                </div>
                                <div>
                                    <InputLabel for="hero_title" value="Judul Utama Beranda (H1 — Otomatis Huruf Kapital) *" />
                                    <TextInput id="hero_title" v-model="form.hero_title" type="text" class="mt-1 block w-full rounded-xl" required />
                                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Hanya judul utama (H1) yang otomatis ditampilkan huruf kapital semua.</p>
                                    <InputError :message="form.errors.hero_title" class="mt-1" />
                                </div>
                                <div>
                                    <InputLabel for="hero_description" value="Deskripsi Beranda *" />
                                    <TextareaInput id="hero_description" v-model="form.hero_description" :uppercase="false" rows="3" class="mt-1 block w-full rounded-xl" required />
                                    <InputError :message="form.errors.hero_description" class="mt-1" />
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2 border-t border-slate-100 dark:border-slate-800">
                                    <div>
                                        <InputLabel for="public_hero_cta_google" value="Label Tombol Google" />
                                        <TextInput id="public_hero_cta_google" v-model="form.public_hero_cta_google" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                        <InputError :message="form.errors.public_hero_cta_google" class="mt-1" />
                                    </div>
                                    <div>
                                        <InputLabel for="public_hero_cta_login" value="Label Tombol Masuk Portal" />
                                        <TextInput id="public_hero_cta_login" v-model="form.public_hero_cta_login" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                        <InputError :message="form.errors.public_hero_cta_login" class="mt-1" />
                                    </div>
                                    <div>
                                        <InputLabel for="public_hero_cta_directory" value="Label Tombol Jelajahi Data NPP" />
                                        <TextInput id="public_hero_cta_directory" v-model="form.public_hero_cta_directory" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                        <InputError :message="form.errors.public_hero_cta_directory" class="mt-1" />
                                    </div>
                                </div>
                            </div>
                        </section>

                        <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40">
                                <h3 class="text-base font-bold text-[#082558] dark:text-white">Kartu Pencarian Cepat</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">Redaksi pada kotak pencarian cepat perpustakaan di Beranda.</p>
                            </div>
                            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <InputLabel for="public_search_title" value="Judul Pencarian" />
                                    <TextInput id="public_search_title" v-model="form.public_search_title" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                    <InputError :message="form.errors.public_search_title" class="mt-1" />
                                </div>
                                <div>
                                    <InputLabel for="public_search_button" value="Label Tombol Cari" />
                                    <TextInput id="public_search_button" v-model="form.public_search_button" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                    <InputError :message="form.errors.public_search_button" class="mt-1" />
                                </div>
                                <div class="md:col-span-2">
                                    <InputLabel for="public_search_subtitle" value="Subjudul Pencarian" />
                                    <TextInput id="public_search_subtitle" v-model="form.public_search_subtitle" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                    <InputError :message="form.errors.public_search_subtitle" class="mt-1" />
                                </div>
                                <div class="md:col-span-2">
                                    <InputLabel for="public_search_placeholder" value="Placeholder Kolom Pencarian" />
                                    <TextInput id="public_search_placeholder" v-model="form.public_search_placeholder" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                    <InputError :message="form.errors.public_search_placeholder" class="mt-1" />
                                </div>
                            </div>
                        </section>

                        <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40">
                                <h3 class="text-base font-bold text-[#082558] dark:text-white">Dua Kartu Fitur Utama</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">Kartu pintasan menuju halaman Statistik dan Direktori Data NPP.</p>
                            </div>
                            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="space-y-4 rounded-xl border border-slate-200/80 dark:border-slate-700/80 p-4 bg-slate-50/40 dark:bg-slate-800/30">
                                    <div class="text-xs font-bold uppercase tracking-wider text-[#1352B8] dark:text-blue-300">Kartu 1: Statistik</div>
                                    <div>
                                        <InputLabel for="public_feature_statistik_title" value="Judul Kartu" />
                                        <TextInput id="public_feature_statistik_title" v-model="form.public_feature_statistik_title" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                        <InputError :message="form.errors.public_feature_statistik_title" class="mt-1" />
                                    </div>
                                    <div>
                                        <InputLabel for="public_feature_statistik_desc" value="Deskripsi Kartu" />
                                        <TextareaInput id="public_feature_statistik_desc" v-model="form.public_feature_statistik_desc" :uppercase="false" rows="3" class="mt-1 block w-full rounded-xl" />
                                        <InputError :message="form.errors.public_feature_statistik_desc" class="mt-1" />
                                    </div>
                                    <div>
                                        <InputLabel for="public_feature_statistik_cta" value="Label Tautan" />
                                        <TextInput id="public_feature_statistik_cta" v-model="form.public_feature_statistik_cta" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                        <InputError :message="form.errors.public_feature_statistik_cta" class="mt-1" />
                                    </div>
                                </div>

                                <div class="space-y-4 rounded-xl border border-slate-200/80 dark:border-slate-700/80 p-4 bg-slate-50/40 dark:bg-slate-800/30">
                                    <div class="text-xs font-bold uppercase tracking-wider text-teal-700 dark:text-teal-300">Kartu 2: Direktori Data NPP</div>
                                    <div>
                                        <InputLabel for="public_feature_npp_title" value="Judul Kartu" />
                                        <TextInput id="public_feature_npp_title" v-model="form.public_feature_npp_title" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                        <InputError :message="form.errors.public_feature_npp_title" class="mt-1" />
                                    </div>
                                    <div>
                                        <InputLabel for="public_feature_npp_desc" value="Deskripsi Kartu" />
                                        <TextareaInput id="public_feature_npp_desc" v-model="form.public_feature_npp_desc" :uppercase="false" rows="3" class="mt-1 block w-full rounded-xl" />
                                        <InputError :message="form.errors.public_feature_npp_desc" class="mt-1" />
                                    </div>
                                    <div>
                                        <InputLabel for="public_feature_npp_cta" value="Label Tautan" />
                                        <TextInput id="public_feature_npp_cta" v-model="form.public_feature_npp_cta" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                        <InputError :message="form.errors.public_feature_npp_cta" class="mt-1" />
                                    </div>
                                </div>
                            </div>
                        </section>

                        <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40">
                                <h3 class="text-base font-bold text-[#082558] dark:text-white">Tiga Langkah Alur Pendataan</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">Bagian penjelasan tahapan pendaftaran hingga pelaporan bulanan di Beranda.</p>
                            </div>
                            <div class="p-6 space-y-5">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <InputLabel for="public_alur_title" value="Judul Bagian Alur" />
                                        <TextInput id="public_alur_title" v-model="form.public_alur_title" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                        <InputError :message="form.errors.public_alur_title" class="mt-1" />
                                    </div>
                                    <div>
                                        <InputLabel for="public_alur_subtitle" value="Subjudul Bagian Alur" />
                                        <TextInput id="public_alur_subtitle" v-model="form.public_alur_subtitle" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                        <InputError :message="form.errors.public_alur_subtitle" class="mt-1" />
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div class="rounded-xl border border-slate-200/80 dark:border-slate-700/80 p-4 space-y-3 bg-slate-50/40 dark:bg-slate-800/30">
                                        <div class="text-xs font-bold text-[#1352B8] dark:text-blue-300">Langkah 01</div>
                                        <div>
                                            <InputLabel for="public_alur_1_title" value="Judul" />
                                            <TextInput id="public_alur_1_title" v-model="form.public_alur_1_title" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                            <InputError :message="form.errors.public_alur_1_title" class="mt-1" />
                                        </div>
                                        <div>
                                            <InputLabel for="public_alur_1_desc" value="Deskripsi" />
                                            <TextareaInput id="public_alur_1_desc" v-model="form.public_alur_1_desc" :uppercase="false" rows="4" class="mt-1 block w-full rounded-xl" />
                                            <InputError :message="form.errors.public_alur_1_desc" class="mt-1" />
                                        </div>
                                    </div>
                                    <div class="rounded-xl border border-slate-200/80 dark:border-slate-700/80 p-4 space-y-3 bg-slate-50/40 dark:bg-slate-800/30">
                                        <div class="text-xs font-bold text-amber-700 dark:text-amber-300">Langkah 02</div>
                                        <div>
                                            <InputLabel for="public_alur_2_title" value="Judul" />
                                            <TextInput id="public_alur_2_title" v-model="form.public_alur_2_title" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                            <InputError :message="form.errors.public_alur_2_title" class="mt-1" />
                                        </div>
                                        <div>
                                            <InputLabel for="public_alur_2_desc" value="Deskripsi" />
                                            <TextareaInput id="public_alur_2_desc" v-model="form.public_alur_2_desc" :uppercase="false" rows="4" class="mt-1 block w-full rounded-xl" />
                                            <InputError :message="form.errors.public_alur_2_desc" class="mt-1" />
                                        </div>
                                    </div>
                                    <div class="rounded-xl border border-slate-200/80 dark:border-slate-700/80 p-4 space-y-3 bg-slate-50/40 dark:bg-slate-800/30">
                                        <div class="text-xs font-bold text-teal-700 dark:text-teal-300">Langkah 03</div>
                                        <div>
                                            <InputLabel for="public_alur_3_title" value="Judul" />
                                            <TextInput id="public_alur_3_title" v-model="form.public_alur_3_title" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                            <InputError :message="form.errors.public_alur_3_title" class="mt-1" />
                                        </div>
                                        <div>
                                            <InputLabel for="public_alur_3_desc" value="Deskripsi" />
                                            <TextareaInput id="public_alur_3_desc" v-model="form.public_alur_3_desc" :uppercase="false" rows="4" class="mt-1 block w-full rounded-xl" />
                                            <InputError :message="form.errors.public_alur_3_desc" class="mt-1" />
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </section>
                    </div>

                    <!-- TAB 3: STATISTIK & DATA NPP -->
                    <div v-show="activeTab === 'statistik_npp'" class="space-y-6">
                        <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                                <div>
                                    <h3 class="text-base font-bold text-[#082558] dark:text-white">Halaman Statistik</h3>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">Redaksi banner dan judul bagian pada halaman statistik publik.</p>
                                </div>
                                <span class="inline-flex items-center rounded-full bg-blue-50 dark:bg-blue-950/60 ring-1 ring-inset ring-blue-600/20 px-2.5 py-0.5 text-[11px] font-semibold text-[#1352B8] dark:text-blue-300">
                                    /statistik
                                </span>
                            </div>
                            <div class="p-6 space-y-5">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <InputLabel for="public_statistik_badge" value="Badge Atas Hero" />
                                        <TextInput id="public_statistik_badge" v-model="form.public_statistik_badge" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                        <InputError :message="form.errors.public_statistik_badge" class="mt-1" />
                                    </div>
                                    <div>
                                        <InputLabel for="public_statistik_cta" value="Label Tombol Aksi" />
                                        <TextInput id="public_statistik_cta" v-model="form.public_statistik_cta" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                        <InputError :message="form.errors.public_statistik_cta" class="mt-1" />
                                    </div>
                                    <div class="md:col-span-2">
                                        <InputLabel for="public_statistik_title" value="Judul Halaman Statistik (H1)" />
                                        <TextInput id="public_statistik_title" v-model="form.public_statistik_title" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Ditampilkan otomatis huruf kapital sebagai H1 pada halaman /statistik.</p>
                                        <InputError :message="form.errors.public_statistik_title" class="mt-1" />
                                    </div>
                                    <div class="md:col-span-2">
                                        <InputLabel for="public_statistik_desc" value="Deskripsi Halaman Statistik" />
                                        <TextareaInput id="public_statistik_desc" v-model="form.public_statistik_desc" :uppercase="false" rows="2" class="mt-1 block w-full rounded-xl" />
                                        <InputError :message="form.errors.public_statistik_desc" class="mt-1" />
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 border-t border-slate-100 dark:border-slate-800 pt-5">
                                    <div class="space-y-3 rounded-xl border border-slate-200/80 dark:border-slate-700/80 p-4 bg-slate-50/40 dark:bg-slate-800/30">
                                        <div class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Bagian Jenis</div>
                                        <TextInput v-model="form.public_statistik_jenis_title" :uppercase="false" type="text" class="block w-full rounded-xl" placeholder="Judul" />
                                        <TextareaInput v-model="form.public_statistik_jenis_desc" :uppercase="false" rows="2" class="block w-full rounded-xl" placeholder="Deskripsi" />
                                        <InputError :message="form.errors.public_statistik_jenis_title || form.errors.public_statistik_jenis_desc" class="mt-1" />
                                    </div>
                                    <div class="space-y-3 rounded-xl border border-slate-200/80 dark:border-slate-700/80 p-4 bg-slate-50/40 dark:bg-slate-800/30">
                                        <div class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Bagian Akreditasi</div>
                                        <TextInput v-model="form.public_statistik_akreditasi_title" :uppercase="false" type="text" class="block w-full rounded-xl" placeholder="Judul" />
                                        <TextareaInput v-model="form.public_statistik_akreditasi_desc" :uppercase="false" rows="2" class="block w-full rounded-xl" placeholder="Deskripsi" />
                                        <InputError :message="form.errors.public_statistik_akreditasi_title || form.errors.public_statistik_akreditasi_desc" class="mt-1" />
                                    </div>
                                    <div class="space-y-3 rounded-xl border border-slate-200/80 dark:border-slate-700/80 p-4 bg-slate-50/40 dark:bg-slate-800/30">
                                        <div class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Bagian Kecamatan</div>
                                        <TextInput v-model="form.public_statistik_kecamatan_title" :uppercase="false" type="text" class="block w-full rounded-xl" placeholder="Judul" />
                                        <TextareaInput v-model="form.public_statistik_kecamatan_desc" :uppercase="false" rows="2" class="block w-full rounded-xl" placeholder="Deskripsi" />
                                        <InputError :message="form.errors.public_statistik_kecamatan_title || form.errors.public_statistik_kecamatan_desc" class="mt-1" />
                                    </div>
                                </div>
                            </div>
                        </section>

                        <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                                <div>
                                    <h3 class="text-base font-bold text-[#082558] dark:text-white">Halaman Direktori Data NPP</h3>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">Redaksi banner, placeholder pencarian, dan pesan kosong direktori publik.</p>
                                </div>
                                <span class="inline-flex items-center rounded-full bg-teal-50 dark:bg-teal-950/60 ring-1 ring-inset ring-teal-600/20 px-2.5 py-0.5 text-[11px] font-semibold text-teal-700 dark:text-teal-300">
                                    /data-npp
                                </span>
                            </div>
                            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <InputLabel for="public_npp_badge" value="Badge Atas Hero" />
                                    <TextInput id="public_npp_badge" v-model="form.public_npp_badge" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                    <InputError :message="form.errors.public_npp_badge" class="mt-1" />
                                </div>
                                <div>
                                    <InputLabel for="public_npp_cta" value="Label Tombol Aksi" />
                                    <TextInput id="public_npp_cta" v-model="form.public_npp_cta" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                    <InputError :message="form.errors.public_npp_cta" class="mt-1" />
                                </div>
                                <div class="md:col-span-2">
                                    <InputLabel for="public_npp_title" value="Judul Halaman Data NPP (H1)" />
                                    <TextInput id="public_npp_title" v-model="form.public_npp_title" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Ditampilkan otomatis huruf kapital sebagai H1 pada halaman /data-npp.</p>
                                    <InputError :message="form.errors.public_npp_title" class="mt-1" />
                                </div>
                                <div class="md:col-span-2">
                                    <InputLabel for="public_npp_desc" value="Deskripsi Halaman Data NPP" />
                                    <TextareaInput id="public_npp_desc" v-model="form.public_npp_desc" :uppercase="false" rows="2" class="mt-1 block w-full rounded-xl" />
                                    <InputError :message="form.errors.public_npp_desc" class="mt-1" />
                                </div>
                                <div class="md:col-span-2">
                                    <InputLabel for="public_npp_search_placeholder" value="Placeholder Pencarian" />
                                    <TextInput id="public_npp_search_placeholder" v-model="form.public_npp_search_placeholder" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                    <InputError :message="form.errors.public_npp_search_placeholder" class="mt-1" />
                                </div>
                                <div>
                                    <InputLabel for="public_npp_filter_hint" value="Petunjuk Filter" />
                                    <TextareaInput id="public_npp_filter_hint" v-model="form.public_npp_filter_hint" :uppercase="false" rows="2" class="mt-1 block w-full rounded-xl" />
                                    <InputError :message="form.errors.public_npp_filter_hint" class="mt-1" />
                                </div>
                                <div>
                                    <InputLabel for="public_npp_empty_text" value="Pesan Hasil Kosong" />
                                    <TextareaInput id="public_npp_empty_text" v-model="form.public_npp_empty_text" :uppercase="false" rows="2" class="mt-1 block w-full rounded-xl" />
                                    <InputError :message="form.errors.public_npp_empty_text" class="mt-1" />
                                </div>
                            </div>
                        </section>
                    </div>

                    <!-- TAB 4: KALENDER EVENT & MITRA -->
                    <div v-show="activeTab === 'event_mitra'" class="space-y-6">
                        <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                                <div>
                                    <h3 class="text-base font-bold text-[#082558] dark:text-white">Halaman Calendar of Event Publik</h3>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">Redaksi banner, kotak pencarian, dan sidebar agenda mendatang.</p>
                                </div>
                                <span class="inline-flex items-center rounded-full bg-violet-50 dark:bg-violet-950/60 ring-1 ring-inset ring-violet-600/20 px-2.5 py-0.5 text-[11px] font-semibold text-violet-700 dark:text-violet-300">
                                    /kalender-event
                                </span>
                            </div>
                            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <InputLabel for="public_event_badge" value="Badge Atas Hero" />
                                    <TextInput id="public_event_badge" v-model="form.public_event_badge" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                    <InputError :message="form.errors.public_event_badge" class="mt-1" />
                                </div>
                                <div>
                                    <InputLabel for="public_event_title" value="Judul Halaman (H1)" />
                                    <TextInput id="public_event_title" v-model="form.public_event_title" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Ditampilkan otomatis huruf kapital sebagai H1 pada halaman /kalender-event.</p>
                                    <InputError :message="form.errors.public_event_title" class="mt-1" />
                                </div>
                                <div class="md:col-span-2">
                                    <InputLabel for="public_event_desc" value="Deskripsi Halaman" />
                                    <TextareaInput id="public_event_desc" v-model="form.public_event_desc" :uppercase="false" rows="2" class="mt-1 block w-full rounded-xl" />
                                    <InputError :message="form.errors.public_event_desc" class="mt-1" />
                                </div>
                                <div class="md:col-span-2">
                                    <InputLabel for="public_event_search_placeholder" value="Placeholder Pencarian Event" />
                                    <TextInput id="public_event_search_placeholder" v-model="form.public_event_search_placeholder" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                    <InputError :message="form.errors.public_event_search_placeholder" class="mt-1" />
                                </div>
                                <div>
                                    <InputLabel for="public_event_upcoming_title" value="Judul Sidebar Agenda Akan Datang" />
                                    <TextInput id="public_event_upcoming_title" v-model="form.public_event_upcoming_title" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                    <InputError :message="form.errors.public_event_upcoming_title" class="mt-1" />
                                </div>
                                <div>
                                    <InputLabel for="public_event_upcoming_desc" value="Subjudul Sidebar Agenda" />
                                    <TextInput id="public_event_upcoming_desc" v-model="form.public_event_upcoming_desc" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                    <InputError :message="form.errors.public_event_upcoming_desc" class="mt-1" />
                                </div>
                                <div class="md:col-span-2">
                                    <InputLabel for="public_event_empty_text" value="Pesan Saat Belum Ada Agenda" />
                                    <TextareaInput id="public_event_empty_text" v-model="form.public_event_empty_text" :uppercase="false" rows="2" class="mt-1 block w-full rounded-xl" />
                                    <InputError :message="form.errors.public_event_empty_text" class="mt-1" />
                                </div>
                            </div>
                        </section>

                        <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                                <div>
                                    <h3 class="text-base font-bold text-[#082558] dark:text-white">Pengumuman Dashboard Mitra</h3>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">Pesan pengingat atau informasi penting bagi seluruh pengelola unit perpustakaan.</p>
                                </div>
                                <span class="inline-flex items-center rounded-full bg-amber-50 dark:bg-amber-950/60 ring-1 ring-inset ring-amber-600/20 px-2.5 py-0.5 text-[11px] font-semibold text-amber-700 dark:text-amber-300">
                                    /mitra/dashboard
                                </span>
                            </div>
                            <div class="p-6">
                                <InputLabel for="pengumuman_mitra" value="Isi Pengumuman Mitra" />
                                <TextareaInput id="pengumuman_mitra" v-model="form.pengumuman_mitra" :uppercase="false" rows="3" class="mt-1 block w-full rounded-xl" placeholder="Kosongkan jika tidak ada pengumuman aktif." />
                                <InputError :message="form.errors.pengumuman_mitra" class="mt-1" />
                            </div>
                        </section>
                    </div>

                    <!-- TAB 5: KONTAK & FOOTER -->
                    <div v-show="activeTab === 'kontak'" class="space-y-6">
                        <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                                <div>
                                    <h3 class="text-base font-bold text-[#082558] dark:text-white">Informasi Kontak &amp; Footer</h3>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">Ditampilkan pada bilah informasi atas dan bagian footer seluruh halaman portal publik.</p>
                                </div>
                                <span class="inline-flex items-center rounded-full bg-slate-100 dark:bg-slate-800 ring-1 ring-inset ring-slate-500/20 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700 dark:text-slate-300">
                                    Top Bar &amp; Footer
                                </span>
                            </div>
                            <div class="p-6 space-y-5">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div class="md:col-span-2">
                                        <InputLabel for="kontak_alamat" value="Alamat Kantor" />
                                        <TextInput id="kontak_alamat" v-model="form.kontak_alamat" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Digunakan pada portal publik dan sebagai alamat perpustakaan ({alamat_perpustakaan}) pada pesan notifikasi WhatsApp.</p>
                                        <InputError :message="form.errors.kontak_alamat" class="mt-1" />
                                    </div>
                                    <div>
                                        <InputLabel for="kontak_email" value="Email Kontak" />
                                        <TextInput id="kontak_email" v-model="form.kontak_email" :uppercase="false" type="email" class="mt-1 block w-full rounded-xl" />
                                        <InputError :message="form.errors.kontak_email" class="mt-1" />
                                    </div>
                                    <div>
                                        <InputLabel for="kontak_telepon" value="Telepon Kontak" />
                                        <TextInput id="kontak_telepon" v-model="form.kontak_telepon" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                        <InputError :message="form.errors.kontak_telepon" class="mt-1" />
                                    </div>
                                    <div class="md:col-span-2">
                                        <InputLabel for="public_footer_copyright" value="Teks Hak Cipta Footer" />
                                        <TextInput id="public_footer_copyright" v-model="form.public_footer_copyright" :uppercase="false" type="text" class="mt-1 block w-full rounded-xl" />
                                        <InputError :message="form.errors.public_footer_copyright" class="mt-1" />
                                    </div>
                                </div>

                                <!-- Mini Footer Preview -->
                                <div class="rounded-xl bg-[#061B40] text-slate-300 border border-slate-700/60 px-5 py-4 space-y-3">
                                    <div class="text-[10px] font-bold uppercase tracking-wider text-teal-300">Pratinjau Ringkas Footer</div>
                                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                                        <span class="inline-flex items-center gap-2 self-start sm:self-center shrink-0 rounded-xl border border-white/15 bg-white/5 px-3 py-1.5 text-xs font-semibold text-slate-200">
                                            <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10.5 12 3m0 0 7.5 7.5M12 3v18" />
                                            </svg>
                                            <span>Kembali ke atas</span>
                                        </span>
                                        <div class="flex-1 flex flex-col items-start sm:items-end text-left sm:text-right gap-1">
                                            <div class="flex flex-wrap items-center sm:justify-end gap-x-2 gap-y-1 text-xs text-slate-300 leading-relaxed">
                                                <span v-if="form.kontak_alamat">{{ form.kontak_alamat }}</span>
                                                <span v-if="form.kontak_alamat && (form.kontak_email || form.kontak_telepon)" class="text-slate-500 hidden sm:inline">&bull;</span>
                                                <span v-if="form.kontak_email" class="whitespace-nowrap">{{ form.kontak_email }}</span>
                                                <span v-if="form.kontak_email && form.kontak_telepon" class="text-slate-500 hidden sm:inline">&bull;</span>
                                                <span v-if="form.kontak_telepon" class="whitespace-nowrap">{{ form.kontak_telepon }}</span>
                                            </div>
                                            <div class="text-[11px] leading-relaxed text-slate-400">
                                                &copy; {{ new Date().getFullYear() }} {{ form.instansi_nama || 'DISPUSPA Kabupaten Magelang' }}. {{ form.public_footer_copyright || 'Seluruh hak cipta dilindungi.' }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </section>
                    </div>

                    <!-- Bottom Save Bar -->
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm px-5 py-4 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2 text-xs">
                            <span
                                class="size-2 rounded-full"
                                :class="form.isDirty ? 'bg-amber-500' : 'bg-emerald-500'"
                            />
                            <span class="font-medium text-slate-600 dark:text-slate-300">
                                {{ form.isDirty ? 'Ada perubahan yang belum disimpan.' : 'Seluruh pengaturan sinkron dengan data tersimpan.' }}
                            </span>
                        </div>
                        <PrimaryButton
                            type="submit"
                            :class="{ 'opacity-25': form.processing }"
                            :disabled="form.processing"
                        >
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Pengaturan' }}
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
