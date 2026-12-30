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
});

const hasCustomFavicon = Boolean(props.settings?.site_favicon_path);

const form = useForm({
    site_name: props.settings?.site_name ?? '',
    instansi_nama: props.settings?.instansi_nama ?? '',
    hero_badge: props.settings?.hero_badge ?? '',
    hero_title: props.settings?.hero_title ?? '',
    hero_description: props.settings?.hero_description ?? '',
    pengumuman_mitra: props.settings?.pengumuman_mitra ?? '',
    kontak_alamat: props.settings?.kontak_alamat ?? '',
    kontak_email: props.settings?.kontak_email ?? '',
    kontak_telepon: props.settings?.kontak_telepon ?? '',
    logo: null,
    favicon: null,
    remove_logo: false,
    remove_favicon: false,
    favicon_follow_logo: !hasCustomFavicon,
});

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
                        Pengaturan dibagi menjadi beberapa stack agar mudah mengidentifikasi halaman mana yang terpengaruh.
                    </p>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <div v-if="$page.props.flash?.success" class="rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 p-4 text-sm text-emerald-800 dark:text-emerald-200">
                    {{ $page.props.flash.success }}
                </div>

                <!-- Navigasi Cepat Antar Stack -->
                <nav class="flex flex-wrap gap-2" aria-label="Navigasi stack pengaturan">
                    <a href="#stack-identitas" class="rounded-full border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-1.5 text-xs font-semibold text-[#0B3B8C] dark:text-blue-300 hover:bg-blue-50 dark:hover:bg-slate-800 transition">
                        1. Identitas, Logo &amp; Favicon
                    </a>
                    <a href="#stack-beranda" class="rounded-full border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-1.5 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                        2. Konten Hero Beranda
                    </a>
                    <a href="#stack-mitra" class="rounded-full border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-1.5 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                        3. Pengumuman Mitra
                    </a>
                    <a href="#stack-kontak" class="rounded-full border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-1.5 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                        4. Kontak &amp; Footer
                    </a>
                </nav>

                <form class="space-y-6" @submit.prevent="submit">
                    <!-- STACK 1: Identitas, Logo & Favicon -->
                    <section id="stack-identitas" class="scroll-mt-24 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                            <div>
                                <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                    1. Identitas, Logo &amp; Favicon
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Berlaku global untuk nama aplikasi, logo header/sidebar, halaman masuk, dan ikon tab browser.
                                </p>
                            </div>
                            <span class="inline-flex items-center rounded-full bg-blue-50 dark:bg-blue-950/60 ring-1 ring-inset ring-blue-600/20 px-2.5 py-0.5 text-[11px] font-semibold text-[#1352B8] dark:text-blue-300">
                                Semua Halaman &middot; Header &middot; Sidebar &middot; Tab Browser
                            </span>
                        </div>

                        <div class="p-6 space-y-6">
                            <!-- Logo & Favicon Grid -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <!-- Logo Upload Card -->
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

                                <!-- Favicon Upload Card -->
                                <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/50 dark:bg-slate-800/40 p-4 space-y-4">
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <div class="text-sm font-bold text-slate-900 dark:text-white">Favicon Tab Browser</div>
                                            <p class="text-xs text-slate-500 dark:text-slate-400">Otomatis mengikuti Logo atau unggah ikon terpisah.</p>
                                        </div>
                                        <!-- Mini Browser Tab Preview -->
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

                            <!-- Nama Aplikasi & Instansi -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <InputLabel for="site_name" value="Nama Aplikasi / Website *" />
                                    <TextInput id="site_name" v-model="form.site_name" type="text" class="mt-1 block w-full" required />
                                    <InputError :message="form.errors.site_name" class="mt-1" />
                                </div>
                                <div>
                                    <InputLabel for="instansi_nama" value="Nama Instansi *" />
                                    <TextInput id="instansi_nama" v-model="form.instansi_nama" type="text" class="mt-1 block w-full" required />
                                    <InputError :message="form.errors.instansi_nama" class="mt-1" />
                                </div>
                            </div>

                            <div class="flex justify-end pt-2 border-t border-slate-100 dark:border-slate-800">
                                <PrimaryButton type="submit" :disabled="form.processing">
                                    Simpan Identitas, Logo &amp; Favicon
                                </PrimaryButton>
                            </div>
                        </div>
                    </section>

                    <!-- STACK 2: Konten Hero Beranda -->
                    <section id="stack-beranda" class="scroll-mt-24 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                            <div>
                                <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                    2. Konten Hero Beranda
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Mengatur label atas, judul utama, dan deskripsi pada bagian paling atas Beranda portal publik.
                                </p>
                            </div>
                            <span class="inline-flex items-center rounded-full bg-teal-50 dark:bg-teal-950/60 ring-1 ring-inset ring-teal-600/20 px-2.5 py-0.5 text-[11px] font-semibold text-teal-700 dark:text-teal-300">
                                Portal Publik &middot; Halaman Beranda (/)
                            </span>
                        </div>

                        <div class="p-6 space-y-4">
                            <div>
                                <InputLabel for="hero_badge" value="Teks Label Atas Beranda *" />
                                <TextInput id="hero_badge" v-model="form.hero_badge" type="text" class="mt-1 block w-full" required />
                                <InputError :message="form.errors.hero_badge" class="mt-1" />
                            </div>
                            <div>
                                <InputLabel for="hero_title" value="Judul Utama Beranda *" />
                                <TextInput id="hero_title" v-model="form.hero_title" type="text" class="mt-1 block w-full" required />
                                <InputError :message="form.errors.hero_title" class="mt-1" />
                            </div>
                            <div>
                                <InputLabel for="hero_description" value="Deskripsi Beranda *" />
                                <TextareaInput id="hero_description" v-model="form.hero_description" rows="3" class="mt-1 block w-full" required />
                                <InputError :message="form.errors.hero_description" class="mt-1" />
                            </div>

                            <div class="flex justify-end pt-2 border-t border-slate-100 dark:border-slate-800">
                                <PrimaryButton type="submit" :disabled="form.processing">
                                    Simpan Konten Beranda
                                </PrimaryButton>
                            </div>
                        </div>
                    </section>

                    <!-- STACK 3: Pengumuman Mitra -->
                    <section id="stack-mitra" class="scroll-mt-24 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                            <div>
                                <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                    3. Pengumuman Dashboard Mitra
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Pesan pengingat atau informasi penting yang muncul bagi seluruh pengelola unit perpustakaan.
                                </p>
                            </div>
                            <span class="inline-flex items-center rounded-full bg-amber-50 dark:bg-amber-950/60 ring-1 ring-inset ring-amber-600/20 px-2.5 py-0.5 text-[11px] font-semibold text-amber-700 dark:text-amber-300">
                                Panel Mitra &middot; /mitra/dashboard
                            </span>
                        </div>

                        <div class="p-6 space-y-4">
                            <div>
                                <InputLabel for="pengumuman_mitra" value="Isi Pengumuman Mitra" />
                                <TextareaInput id="pengumuman_mitra" v-model="form.pengumuman_mitra" rows="3" class="mt-1 block w-full" placeholder="Kosongkan jika tidak ada pengumuman aktif." />
                                <InputError :message="form.errors.pengumuman_mitra" class="mt-1" />
                            </div>

                            <div class="flex justify-end pt-2 border-t border-slate-100 dark:border-slate-800">
                                <PrimaryButton type="submit" :disabled="form.processing">
                                    Simpan Pengumuman Mitra
                                </PrimaryButton>
                            </div>
                        </div>
                    </section>

                    <!-- STACK 4: Informasi Kontak & Footer -->
                    <section id="stack-kontak" class="scroll-mt-24 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                            <div>
                                <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                    4. Informasi Kontak &amp; Footer
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Ditampilkan pada bilah informasi paling atas dan bagian footer seluruh halaman portal publik.
                                </p>
                            </div>
                            <span class="inline-flex items-center rounded-full bg-slate-100 dark:bg-slate-800 ring-1 ring-inset ring-slate-500/20 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700 dark:text-slate-300">
                                Portal Publik &middot; Top Bar &amp; Footer
                            </span>
                        </div>

                        <div class="p-6 space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="md:col-span-2">
                                    <InputLabel for="kontak_alamat" value="Alamat Kantor" />
                                    <TextInput id="kontak_alamat" v-model="form.kontak_alamat" type="text" class="mt-1 block w-full" />
                                    <InputError :message="form.errors.kontak_alamat" class="mt-1" />
                                </div>
                                <div>
                                    <InputLabel for="kontak_email" value="Email Kontak" />
                                    <TextInput id="kontak_email" v-model="form.kontak_email" type="email" class="mt-1 block w-full" />
                                    <InputError :message="form.errors.kontak_email" class="mt-1" />
                                </div>
                                <div>
                                    <InputLabel for="kontak_telepon" value="Telepon Kontak" />
                                    <TextInput id="kontak_telepon" v-model="form.kontak_telepon" type="text" class="mt-1 block w-full" />
                                    <InputError :message="form.errors.kontak_telepon" class="mt-1" />
                                </div>
                            </div>

                            <div class="flex justify-end pt-2 border-t border-slate-100 dark:border-slate-800">
                                <PrimaryButton type="submit" :disabled="form.processing">
                                    Simpan Informasi Kontak
                                </PrimaryButton>
                            </div>
                        </div>
                    </section>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
