<script setup>
import { onBeforeUnmount, ref, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticationCard from '@/Components/AuthenticationCard.vue';
import AuthenticationCardLogo from '@/Components/AuthenticationCardLogo.vue';
import Checkbox from '@/Components/Checkbox.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';

const registerMode = ref('manual'); // 'manual' | 'google'

const form = useForm({
    name: '',
    email: '',
    whatsapp_number: '',
    hubungkan_perpustakaan: false,
    perpustakaan_id: null,
    catatan_pemohon: '',
    terms: false,
});

const libraryQuery = ref('');
const searchResults = ref([]);
const searching = ref(false);
const searchAttempted = ref(false);
const selectedLibrary = ref(null);
let searchTimer = null;

const runSearch = async (query) => {
    const trimmed = query.trim();
    if (trimmed.length < 2) {
        searchResults.value = [];
        searchAttempted.value = false;
        searching.value = false;
        return;
    }

    searching.value = true;
    searchAttempted.value = true;

    try {
        const url = `${route('register.perpustakaan.search')}?q=${encodeURIComponent(trimmed)}`;
        const response = await fetch(url, {
            headers: { Accept: 'application/json' },
        });
        if (response.ok) {
            searchResults.value = await response.json();
        } else {
            searchResults.value = [];
        }
    } catch {
        searchResults.value = [];
    } finally {
        searching.value = false;
    }
};

watch(libraryQuery, (val) => {
    if (searchTimer) {
        clearTimeout(searchTimer);
    }

    if (!form.hubungkan_perpustakaan || selectedLibrary.value) {
        return;
    }

    searchTimer = setTimeout(() => {
        runSearch(val);
    }, 300);
});

watch(() => form.hubungkan_perpustakaan, (enabled) => {
    if (!enabled) {
        selectedLibrary.value = null;
        form.perpustakaan_id = null;
        form.catatan_pemohon = '';
        libraryQuery.value = '';
        searchResults.value = [];
        searchAttempted.value = false;
    }
});

onBeforeUnmount(() => {
    if (searchTimer) {
        clearTimeout(searchTimer);
    }
});

const selectLibrary = (item) => {
    selectedLibrary.value = item;
    form.perpustakaan_id = item.id;
    searchResults.value = [];
    searchAttempted.value = false;
    form.clearErrors('perpustakaan_id');
};

const clearSelectedLibrary = () => {
    selectedLibrary.value = null;
    form.perpustakaan_id = null;
    libraryQuery.value = '';
    searchResults.value = [];
    searchAttempted.value = false;
};

const submit = () => {
    form.post(route('register'));
};

const continueWithGoogle = () => {
    if (form.hubungkan_perpustakaan && !form.perpustakaan_id) {
        form.setError('perpustakaan_id', 'Pilih perpustakaan yang ingin dihubungkan terlebih dahulu.');
        return;
    }

    form.clearErrors('perpustakaan_id');

    let targetUrl = route('auth.google.redirect');
    if (form.hubungkan_perpustakaan && form.perpustakaan_id) {
        const params = new URLSearchParams({
            perpustakaan_id: String(form.perpustakaan_id),
        });
        if (form.catatan_pemohon.trim() !== '') {
            params.set('catatan_pemohon', form.catatan_pemohon.trim());
        }
        targetUrl = `${targetUrl}?${params.toString()}`;
    }

    window.location.href = targetUrl;
};
</script>

<template>
    <AuthenticationCard>
        <Head title="Daftar Akun Mitra" />

        <template #logo>
            <AuthenticationCardLogo />
        </template>

        <div class="mb-5 text-center">
            <h1 class="text-xl font-extrabold text-[#082558] dark:text-white tracking-tight">Daftar Akun Mitra</h1>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                <template v-if="$page.props.authFeatures?.google_enabled !== false">
                    Pilih metode pendaftaran: daftar manual menggunakan email aktif atau daftar cepat menggunakan akun Google.
                </template>
                <template v-else>
                    Lengkapi formulir berikut untuk mendaftarkan akun pengelola perpustakaan.
                </template>
            </p>
        </div>

        <div v-if="$page.props.flash?.error" class="mb-4 rounded-lg bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 p-3 text-xs text-rose-700 dark:text-rose-300">
            {{ $page.props.flash.error }}
        </div>

        <!-- Pilihan Metode Pendaftaran -->
        <div
            v-if="$page.props.authFeatures?.google_enabled !== false"
            class="mb-5 grid grid-cols-2 gap-2 rounded-xl bg-slate-100 dark:bg-slate-800/80 p-1"
        >
            <button
                type="button"
                class="rounded-lg px-3 py-2 text-left transition"
                :class="registerMode === 'manual'
                    ? 'bg-white dark:bg-slate-900 text-[#082558] dark:text-white shadow-sm ring-1 ring-slate-200 dark:ring-slate-700'
                    : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                @click="registerMode = 'manual'"
            >
                <div class="text-xs font-bold leading-tight">Daftar Manual</div>
                <div class="text-[10px] opacity-80 mt-0.5">Nama, Email &amp; WhatsApp</div>
            </button>
            <button
                type="button"
                class="rounded-lg px-3 py-2 text-left transition"
                :class="registerMode === 'google'
                    ? 'bg-white dark:bg-slate-900 text-[#082558] dark:text-white shadow-sm ring-1 ring-slate-200 dark:ring-slate-700'
                    : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                @click="registerMode = 'google'"
            >
                <div class="text-xs font-bold leading-tight">Akun Google</div>
                <div class="text-[10px] opacity-80 mt-0.5">Daftar dengan Google</div>
            </button>
        </div>

        <!-- Mode Daftar Manual -->
        <form v-if="registerMode === 'manual' || $page.props.authFeatures?.google_enabled === false" class="space-y-4" @submit.prevent="submit">
            <div>
                <InputLabel for="name" value="Nama Lengkap *" />
                <TextInput
                    id="name"
                    v-model="form.name"
                    type="text"
                    class="mt-1 block w-full"
                    required
                    autofocus
                    autocomplete="name"
                />
                <InputError class="mt-1.5" :message="form.errors.name" />
            </div>

            <div>
                <InputLabel for="email" value="Email *" />
                <TextInput
                    id="email"
                    v-model="form.email"
                    type="email"
                    class="mt-1 block w-full"
                    placeholder="nama@email.com"
                    required
                    autocomplete="username"
                />
                <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                    Gunakan alamat email aktif (tidak wajib <code>@gmail.com</code>).
                </p>
                <InputError class="mt-1" :message="form.errors.email" />
            </div>

            <div>
                <InputLabel for="whatsapp_number" value="Nomor WhatsApp Aktif *" />
                <TextInput
                    id="whatsapp_number"
                    v-model="form.whatsapp_number"
                    type="tel"
                    :uppercase="false"
                    class="mt-1 block w-full"
                    placeholder="Contoh: 081234567890"
                    required
                    autocomplete="tel"
                />
                <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                    Tautan aktivasi akun Mitra akan dikirim langsung ke nomor WhatsApp ini.
                </p>
                <InputError class="mt-1" :message="form.errors.whatsapp_number" />
            </div>

            <div class="rounded-xl border border-amber-200 dark:border-amber-800/70 bg-amber-50/70 dark:bg-amber-950/30 p-3 text-xs text-amber-800 dark:text-amber-200 leading-relaxed">
                Setelah mendaftar, silakan klik <strong>tautan aktivasi yang dikirim melalui WhatsApp</strong> untuk mengaktifkan akun Anda. Kata sandi default akun Mitra Perpustakaan baru adalah <code class="font-bold px-1 py-0.5 rounded bg-amber-100 dark:bg-amber-900/60">dispuspajaya</code> dan dapat diubah kapan saja melalui menu <strong>Profil &amp; Keamanan</strong>.
            </div>

            <!-- Hubungkan dengan Perpustakaan yang Sudah Ada -->
            <div class="rounded-xl border border-blue-200 dark:border-blue-800/70 bg-blue-50/50 dark:bg-blue-950/30 p-3.5 space-y-3">
                <label class="flex items-start gap-2.5 cursor-pointer">
                    <Checkbox id="hubungkan_perpustakaan" v-model:checked="form.hubungkan_perpustakaan" class="mt-0.5" />
                    <div class="text-xs leading-snug">
                        <div class="font-bold text-[#082558] dark:text-blue-100">Hubungkan dengan perpustakaan yang sudah ada</div>
                        <div class="text-slate-600 dark:text-slate-400 mt-0.5">
                            Permohonan penghubungan akan diverifikasi oleh Admin Bidang Perpustakaan atau Superadmin sebelum Anda dapat mengubah data.
                        </div>
                    </div>
                </label>

                <div v-if="form.hubungkan_perpustakaan" class="space-y-3 pt-1">
                    <!-- Selected Library Card -->
                    <div
                        v-if="selectedLibrary"
                        class="rounded-lg border border-emerald-300 dark:border-emerald-700 bg-white dark:bg-slate-900 p-3 flex items-start justify-between gap-2"
                    >
                        <div class="min-w-0 text-xs">
                            <div class="font-mono text-[11px] font-bold text-[#1352B8] dark:text-blue-400">{{ selectedLibrary.npp }}</div>
                            <div class="font-bold text-slate-900 dark:text-white">{{ selectedLibrary.nama }}</div>
                            <div class="text-slate-500 dark:text-slate-400 truncate">
                                {{ [selectedLibrary.desa, selectedLibrary.kecamatan].filter(Boolean).join(', ') || selectedLibrary.alamat }}
                            </div>
                        </div>
                        <button
                            type="button"
                            class="text-[11px] font-semibold text-rose-600 dark:text-rose-400 hover:underline shrink-0"
                            @click="clearSelectedLibrary"
                        >
                            Ganti
                        </button>
                    </div>

                    <!-- Search Box -->
                    <div v-else class="space-y-2">
                        <InputLabel for="library_search" value="Cari Nama Perpustakaan / NPP / Desa *" />
                        <TextInput
                            id="library_search"
                            v-model="libraryQuery"
                            type="text"
                            class="mt-1 block w-full"
                            placeholder="Ketik minimal 2 huruf, contoh: SMAN 1 atau SAWITAN"
                        />
                        <div v-if="searching" class="text-[11px] text-slate-500 dark:text-slate-400">
                            Mencari data perpustakaan...
                        </div>
                        <div
                            v-else-if="searchResults.length > 0"
                            class="max-h-48 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900"
                        >
                            <button
                                v-for="item in searchResults"
                                :key="item.id"
                                type="button"
                                class="w-full text-left px-3 py-2 hover:bg-blue-50 dark:hover:bg-slate-800 transition text-xs"
                                @click="selectLibrary(item)"
                            >
                                <div class="font-bold text-slate-900 dark:text-white">{{ item.nama }}</div>
                                <div class="text-[11px] text-slate-500 dark:text-slate-400 flex flex-wrap gap-x-2">
                                    <span class="font-mono text-[#1352B8] dark:text-blue-400">{{ item.npp }}</span>
                                    <span>{{ [item.desa, item.kecamatan].filter(Boolean).join(', ') }}</span>
                                </div>
                            </button>
                        </div>
                        <div
                            v-else-if="searchAttempted && libraryQuery.trim().length >= 2"
                            class="text-[11px] text-amber-700 dark:text-amber-300"
                        >
                            Tidak ditemukan perpustakaan yang cocok dengan "{{ libraryQuery }}".
                        </div>
                    </div>
                    <InputError :message="form.errors.perpustakaan_id" class="mt-1" />

                    <div>
                        <InputLabel for="catatan_pemohon" value="Keterangan / Jabatan Pengelola (Opsional)" />
                        <TextareaInput
                            id="catatan_pemohon"
                            v-model="form.catatan_pemohon"
                            rows="2"
                            class="mt-1 block w-full"
                            placeholder="Contoh: Kepala Perpustakaan / Pustakawan Sekolah"
                        />
                        <InputError :message="form.errors.catatan_pemohon" class="mt-1" />
                    </div>
                </div>
            </div>

            <div v-if="$page.props.jetstream.hasTermsAndPrivacyPolicyFeature">
                <InputLabel for="terms">
                    <div class="flex items-start gap-2">
                        <Checkbox id="terms" v-model:checked="form.terms" name="terms" class="mt-0.5" required />
                        <div class="text-xs text-slate-600 dark:text-slate-400">
                            Saya menyetujui
                            <a target="_blank" :href="route('terms.show')" class="font-semibold text-[#1352B8] underline">Syarat Layanan</a>
                            dan
                            <a target="_blank" :href="route('policy.show')" class="font-semibold text-[#1352B8] underline">Kebijakan Privasi</a>.
                        </div>
                    </div>
                    <InputError class="mt-1.5" :message="form.errors.terms" />
                </InputLabel>
            </div>

            <PrimaryButton class="w-full py-3 text-sm normal-case tracking-normal font-semibold" :class="{ 'opacity-50': form.processing }" :disabled="form.processing">
                Daftar Akun Mitra
            </PrimaryButton>
        </form>

        <!-- Mode Daftar dengan Akun Google -->
        <div v-else class="space-y-4">
            <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 p-3.5 text-xs text-slate-600 dark:text-slate-300 leading-relaxed space-y-1.5">
                <p>
                    Nama lengkap dan alamat email akan diambil otomatis dari akun Google yang Anda pilih. Mendukung akun <strong>@gmail.com</strong> maupun akun Google instansi/sekolah.
                </p>
                <p>
                    Akun Mitra baru juga otomatis memperoleh kata sandi default <code class="font-bold px-1 py-0.5 rounded bg-slate-200 dark:bg-slate-700">dispuspajaya</code> untuk masuk menggunakan email &amp; kata sandi standar (dapat diubah melalui menu <strong>Profil &amp; Keamanan</strong>).
                </p>
            </div>

            <!-- Hubungkan dengan Perpustakaan yang Sudah Ada -->
            <div class="rounded-xl border border-blue-200 dark:border-blue-800/70 bg-blue-50/50 dark:bg-blue-950/30 p-3.5 space-y-3">
                <label class="flex items-start gap-2.5 cursor-pointer">
                    <Checkbox id="hubungkan_perpustakaan_google" v-model:checked="form.hubungkan_perpustakaan" class="mt-0.5" />
                    <div class="text-xs leading-snug">
                        <div class="font-bold text-[#082558] dark:text-blue-100">Hubungkan dengan perpustakaan yang sudah ada</div>
                        <div class="text-slate-600 dark:text-slate-400 mt-0.5">
                            Permohonan penghubungan akan diverifikasi oleh Admin Bidang Perpustakaan atau Superadmin sebelum Anda dapat mengubah data.
                        </div>
                    </div>
                </label>

                <div v-if="form.hubungkan_perpustakaan" class="space-y-3 pt-1">
                    <!-- Selected Library Card -->
                    <div
                        v-if="selectedLibrary"
                        class="rounded-lg border border-emerald-300 dark:border-emerald-700 bg-white dark:bg-slate-900 p-3 flex items-start justify-between gap-2"
                    >
                        <div class="min-w-0 text-xs">
                            <div class="font-mono text-[11px] font-bold text-[#1352B8] dark:text-blue-400">{{ selectedLibrary.npp }}</div>
                            <div class="font-bold text-slate-900 dark:text-white">{{ selectedLibrary.nama }}</div>
                            <div class="text-slate-500 dark:text-slate-400 truncate">
                                {{ [selectedLibrary.desa, selectedLibrary.kecamatan].filter(Boolean).join(', ') || selectedLibrary.alamat }}
                            </div>
                        </div>
                        <button
                            type="button"
                            class="text-[11px] font-semibold text-rose-600 dark:text-rose-400 hover:underline shrink-0"
                            @click="clearSelectedLibrary"
                        >
                            Ganti
                        </button>
                    </div>

                    <!-- Search Box -->
                    <div v-else class="space-y-2">
                        <InputLabel for="library_search_google" value="Cari Nama Perpustakaan / NPP / Desa *" />
                        <TextInput
                            id="library_search_google"
                            v-model="libraryQuery"
                            type="text"
                            class="mt-1 block w-full"
                            placeholder="Ketik minimal 2 huruf, contoh: SMAN 1 atau SAWITAN"
                        />
                        <div v-if="searching" class="text-[11px] text-slate-500 dark:text-slate-400">
                            Mencari data perpustakaan...
                        </div>
                        <div
                            v-else-if="searchResults.length > 0"
                            class="max-h-48 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900"
                        >
                            <button
                                v-for="item in searchResults"
                                :key="item.id"
                                type="button"
                                class="w-full text-left px-3 py-2 hover:bg-blue-50 dark:hover:bg-slate-800 transition text-xs"
                                @click="selectLibrary(item)"
                            >
                                <div class="font-bold text-slate-900 dark:text-white">{{ item.nama }}</div>
                                <div class="text-[11px] text-slate-500 dark:text-slate-400 flex flex-wrap gap-x-2">
                                    <span class="font-mono text-[#1352B8] dark:text-blue-400">{{ item.npp }}</span>
                                    <span>{{ [item.desa, item.kecamatan].filter(Boolean).join(', ') }}</span>
                                </div>
                            </button>
                        </div>
                        <div
                            v-else-if="searchAttempted && libraryQuery.trim().length >= 2"
                            class="text-[11px] text-amber-700 dark:text-amber-300"
                        >
                            Tidak ditemukan perpustakaan yang cocok dengan "{{ libraryQuery }}".
                        </div>
                    </div>
                    <InputError :message="form.errors.perpustakaan_id" class="mt-1" />

                    <div>
                        <InputLabel for="catatan_pemohon_google" value="Keterangan / Jabatan Pengelola (Opsional)" />
                        <TextareaInput
                            id="catatan_pemohon_google"
                            v-model="form.catatan_pemohon"
                            rows="2"
                            class="mt-1 block w-full"
                            placeholder="Contoh: Kepala Perpustakaan / Pustakawan Sekolah"
                        />
                        <InputError :message="form.errors.catatan_pemohon" class="mt-1" />
                    </div>
                </div>
            </div>

            <button
                type="button"
                class="w-full inline-flex items-center justify-center gap-2.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-4 py-3 text-sm font-semibold text-slate-700 dark:text-slate-100 shadow-sm hover:bg-slate-50 dark:hover:bg-slate-700 transition"
                @click="continueWithGoogle"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" />
                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" />
                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" />
                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" />
                </svg>
                <span>Daftar dengan Akun Google</span>
            </button>
        </div>

        <p class="mt-6 text-center text-xs text-slate-500 dark:text-slate-400">
            Sudah punya akun?
            <a :href="route('login')" class="font-semibold text-[#1352B8] dark:text-blue-400 hover:underline">
                Masuk di sini
            </a>
        </p>
    </AuthenticationCard>
</template>
