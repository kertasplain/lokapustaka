<script setup>
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    hcaptcha: {
        type: Object,
        default: () => ({}),
    },
});

const form = useForm({
    hcaptcha_enabled: Boolean(props.hcaptcha?.hcaptcha_enabled),
    hcaptcha_site_key: props.hcaptcha?.hcaptcha_site_key ?? '',
    hcaptcha_secret_key: '',
    clear_secret_key: false,
});

const submit = () => {
    form.put(route('superadmin.hcaptcha.update'), {
        preserveScroll: true,
        onSuccess: () => {
            form.hcaptcha_secret_key = '';
            form.clear_secret_key = false;
        },
    });
};
</script>

<template>
    <AppLayout title="Keamanan Login (hCaptcha)">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-extrabold text-xl text-[#082558] dark:text-white leading-tight tracking-tight">
                        Keamanan Login (hCaptcha)
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Aktifkan verifikasi anti-bot hCaptcha pada halaman Masuk untuk melindungi akun dari percobaan login otomatis.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset"
                        :class="hcaptcha.hcaptcha_enabled
                            ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 ring-emerald-600/20'
                            : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 ring-slate-500/20'"
                    >
                        <span class="size-2 rounded-full" :class="hcaptcha.hcaptcha_enabled ? 'bg-emerald-500' : 'bg-slate-400'" />
                        {{ hcaptcha.hcaptcha_enabled ? 'Aktif' : 'Nonaktif' }}
                    </span>
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset"
                        :class="hcaptcha.is_configured
                            ? 'bg-blue-50 dark:bg-blue-950/60 text-[#1352B8] dark:text-blue-300 ring-blue-600/20'
                            : 'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 ring-amber-600/20'"
                    >
                        {{ hcaptcha.is_configured ? 'Terkonfigurasi' : 'Belum Lengkap' }}
                    </span>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <div v-if="$page.props.flash?.success" class="rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 p-4 text-sm text-emerald-800 dark:text-emerald-200">
                    {{ $page.props.flash.success }}
                </div>

                <div v-if="$page.props.flash?.error" class="rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 p-4 text-sm text-rose-800 dark:text-rose-200">
                    {{ $page.props.flash.error }}
                </div>

                <div
                    v-if="hcaptcha.hcaptcha_enabled && !hcaptcha.is_configured"
                    class="rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 p-4 text-sm text-amber-800 dark:text-amber-200"
                >
                    hCaptcha sudah diaktifkan, namun Site Key atau Secret Key belum lengkap. Selama kunci belum lengkap, widget hCaptcha tidak ditampilkan agar pengguna tidak terkunci dari halaman login.
                </div>

                <!-- STACK 1: Status & Kredensial hCaptcha -->
                <form class="space-y-6" @submit.prevent="submit">
                    <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                            <div>
                                <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                    1. Status &amp; Kredensial hCaptcha
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Nilai yang diisi di sini akan mengesampingkan variabel <code>HCAPTCHA_SITE_KEY</code> dan <code>HCAPTCHA_SECRET_KEY</code> pada file <code>.env</code>.
                                </p>
                            </div>
                            <span class="inline-flex items-center rounded-full bg-blue-50 dark:bg-blue-950/60 ring-1 ring-inset ring-blue-600/20 px-2.5 py-0.5 text-[11px] font-semibold text-[#1352B8] dark:text-blue-300">
                                Proteksi Halaman Login
                            </span>
                        </div>

                        <div class="p-6 space-y-5">
                            <label class="flex items-start gap-3 rounded-xl border border-blue-200 dark:border-blue-800/70 bg-blue-50/50 dark:bg-blue-950/30 p-4 cursor-pointer">
                                <input
                                    id="hcaptcha_enabled"
                                    v-model="form.hcaptcha_enabled"
                                    type="checkbox"
                                    class="mt-0.5 rounded border-slate-300 text-[#1352B8] focus:ring-[#1352B8]"
                                >
                                <div class="text-xs">
                                    <div class="font-bold text-[#082558] dark:text-blue-100">Aktifkan hCaptcha di Halaman Login</div>
                                    <div class="text-slate-600 dark:text-slate-400 mt-0.5">
                                        Saat aktif dan Site Key serta Secret Key sudah lengkap, pengguna wajib menyelesaikan verifikasi hCaptcha sebelum dapat masuk menggunakan email &amp; kata sandi.
                                    </div>
                                </div>
                            </label>
                            <InputError :message="form.errors.hcaptcha_enabled" />

                            <div class="grid grid-cols-1 gap-4">
                                <div>
                                    <InputLabel for="hcaptcha_site_key" value="hCaptcha Site Key" />
                                    <TextInput
                                        id="hcaptcha_site_key"
                                        v-model="form.hcaptcha_site_key"
                                        :uppercase="false"
                                        type="text"
                                        class="mt-1 block w-full font-mono text-xs"
                                        placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx"
                                        autocomplete="off"
                                    />
                                    <p v-if="hcaptcha.using_env_site_key" class="mt-1 text-[11px] text-emerald-600 dark:text-emerald-400">
                                        Saat ini menggunakan fallback <code>HCAPTCHA_SITE_KEY</code> dari <code>.env</code>.
                                    </p>
                                    <p v-else class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                        Kosongkan jika ingin memakai <code>HCAPTCHA_SITE_KEY</code> dari <code>.env</code>.
                                    </p>
                                    <InputError :message="form.errors.hcaptcha_site_key" class="mt-1" />
                                </div>

                                <div>
                                    <InputLabel for="hcaptcha_secret_key" value="hCaptcha Secret Key" />
                                    <TextInput
                                        id="hcaptcha_secret_key"
                                        v-model="form.hcaptcha_secret_key"
                                        :uppercase="false"
                                        type="password"
                                        class="mt-1 block w-full font-mono text-xs"
                                        :placeholder="hcaptcha.has_secret_key ? '•••••••• (biarkan kosong jika tidak diubah)' : 'ES_...'"
                                        autocomplete="new-password"
                                    />
                                    <div v-if="hcaptcha.has_secret_key" class="mt-1.5 flex items-center justify-between gap-2 text-[11px]">
                                        <span class="text-emerald-600 dark:text-emerald-400 font-medium">Secret Key tersimpan terenkripsi di database.</span>
                                        <label class="inline-flex items-center gap-1.5 text-rose-600 dark:text-rose-400 cursor-pointer">
                                            <input v-model="form.clear_secret_key" type="checkbox" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                                            <span>Hapus Secret Key tersimpan</span>
                                        </label>
                                    </div>
                                    <p v-else-if="hcaptcha.using_env_secret_key" class="mt-1 text-[11px] text-emerald-600 dark:text-emerald-400">
                                        Saat ini menggunakan fallback <code>HCAPTCHA_SECRET_KEY</code> dari <code>.env</code>.
                                    </p>
                                    <InputError :message="form.errors.hcaptcha_secret_key" class="mt-1" />
                                </div>
                            </div>

                            <div class="flex justify-end pt-3 border-t border-slate-100 dark:border-slate-800">
                                <PrimaryButton type="submit" :disabled="form.processing">
                                    {{ form.processing ? 'Menyimpan...' : 'Simpan Pengaturan hCaptcha' }}
                                </PrimaryButton>
                            </div>
                        </div>
                    </section>
                </form>

                <!-- STACK 2: Panduan Singkat -->
                <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40">
                        <h3 class="text-base font-bold text-[#082558] dark:text-white">
                            2. Panduan Pengaturan Kunci hCaptcha
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Langkah cepat mendapatkan Site Key &amp; Secret Key dari dasbor resmi hCaptcha.
                        </p>
                    </div>
                    <div class="p-6 space-y-3 text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                        <ol class="list-decimal list-inside space-y-2">
                            <li>Buka <a href="https://dashboard.hcaptcha.com" target="_blank" rel="noopener noreferrer" class="font-semibold text-[#1352B8] dark:text-blue-400 hover:underline">dashboard.hcaptcha.com</a> lalu buat atau pilih Site baru.</li>
                            <li>Tambahkan domain aplikasi Anda (contoh: <code>lokapustaka.dispuspa.my.id</code>) ke daftar hostname yang diizinkan.</li>
                            <li>Salin <strong>Site Key</strong> dari pengaturan site dan <strong>Secret Key</strong> dari pengaturan akun Anda, lalu tempelkan pada formulir di atas.</li>
                            <li><strong>Secret Key</strong> selalu disimpan secara terenkripsi di database dan tidak pernah dikirim ke browser pengguna.</li>
                            <li>Jika hCaptcha dimatikan atau kunci belum lengkap, halaman login tetap dapat digunakan seperti biasa.</li>
                        </ol>
                    </div>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
