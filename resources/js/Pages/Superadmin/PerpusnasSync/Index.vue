<script setup>
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    syncLogs: {
        type: Array,
        default: () => [],
    },
    stats: {
        type: Object,
        default: () => ({
            total_perpusnas: 0,
            total_manual: 0,
            last_synced_at: null,
        }),
    },
    config: {
        type: Object,
        default: () => ({
            base_url: 'https://data.perpusnas.go.id',
            endpoint: '',
            has_token: false,
            kabupaten_kode: '3308',
        }),
    },
});

const fileForm = useForm({
    file: null,
    default_status: 'verified',
    only_magelang: true,
});

const endpointForm = useForm({
    endpoint_url: props.config?.endpoint ?? '',
    api_token: '',
    default_status: 'verified',
    only_magelang: true,
});

const handleFileChange = (event) => {
    fileForm.file = event.target.files?.[0] ?? null;
};

const submitFile = () => {
    fileForm.post(route('superadmin.perpusnas-sync.import'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            fileForm.reset('file');
        },
    });
};

const submitEndpoint = () => {
    endpointForm.post(route('superadmin.perpusnas-sync.endpoint'), {
        preserveScroll: true,
        onSuccess: () => {
            endpointForm.reset('api_token');
        },
    });
};

const logStatusClass = (status) => {
    switch (status) {
        case 'success':
            return 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-950/50 dark:text-emerald-300';
        case 'partial':
            return 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-950/50 dark:text-amber-300';
        default:
            return 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20 dark:bg-rose-950/50 dark:text-rose-300';
    }
};

const logStatusLabel = (status) => {
    switch (status) {
        case 'success':
            return 'Sukses';
        case 'partial':
            return 'Sebagian';
        default:
            return 'Gagal';
    }
};
</script>

<template>
    <AppLayout title="Sinkronisasi Data NPP Perpusnas">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-extrabold text-xl text-[#082558] dark:text-white leading-tight tracking-tight">
                        Sinkronisasi Data NPP — data.perpusnas.go.id
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Sinkronkan database perpustakaan Kabupaten Magelang (kode wilayah <span class="font-mono font-semibold">{{ config.kabupaten_kode }}</span>) tanpa menimpa status lokal TPBIS &amp; Akreditasi.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a
                        :href="config.base_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2 text-xs font-semibold text-[#0B3B8C] dark:text-blue-300 hover:bg-blue-50 dark:hover:bg-slate-700 transition"
                    >
                        Buka data.perpusnas.go.id &nearr;
                    </a>
                    <a
                        :href="route('superadmin.perpusnas-sync.template')"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-500 transition"
                    >
                        Unduh Template CSV
                    </a>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <div v-if="$page.props.flash?.success" class="rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 p-4 text-sm text-emerald-800 dark:text-emerald-200">
                    {{ $page.props.flash.success }}
                </div>
                <div v-if="$page.props.flash?.error" class="rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 p-4 text-sm text-rose-800 dark:text-rose-200">
                    {{ $page.props.flash.error }}
                </div>

                <!-- Summary KPIs -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-5">
                        <div class="text-xs font-semibold uppercase tracking-wide text-[#1352B8] dark:text-blue-400">Data Tersinkron Perpusnas</div>
                        <div class="mt-2 text-3xl font-extrabold text-[#082558] dark:text-white">{{ stats.total_perpusnas }}</div>
                    </div>
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-5">
                        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Data Input Mandiri / Lokal</div>
                        <div class="mt-2 text-3xl font-extrabold text-slate-700 dark:text-slate-200">{{ stats.total_manual }}</div>
                    </div>
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-5">
                        <div class="text-xs font-semibold uppercase tracking-wide text-teal-600 dark:text-teal-400">Sinkronisasi Terakhir</div>
                        <div class="mt-2 text-lg font-extrabold text-teal-700 dark:text-teal-300">
                            {{ stats.last_synced_at || 'Belum pernah disinkronkan' }}
                        </div>
                    </div>
                </div>

                <!-- Short Guide -->
                <div class="rounded-2xl bg-blue-50/80 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800/70 p-5 text-sm text-[#082558] dark:text-blue-100">
                    <div class="font-bold mb-2">Cara Sinkronisasi Resmi dengan data.perpusnas.go.id</div>
                    <ol class="list-decimal list-inside space-y-1 text-xs sm:text-sm text-slate-700 dark:text-blue-100">
                        <li>Buka <strong>data.perpusnas.go.id</strong>, masuk menu <strong>Direktori</strong>, lalu filter Provinsi <strong>Jawa Tengah</strong> &rarr; <strong>Kabupaten Magelang</strong>.</li>
                        <li>Klik tombol <strong>Excel / XLS</strong> atau <strong>CSV</strong> pada tabel direktori (atau gunakan format dari <strong>Template CSV</strong> di atas), kemudian unggah di panel kiri. Duplikat nama/alamat otomatis digabungkan dengan memilih 1 data terlengkap.</li>
                        <li>Jika instansi memiliki akses endpoint API resmi Satu Data / Perpusnas, masukkan URL &amp; Token di panel kanan atau jalankan perintah CLI <code class="px-1.5 py-0.5 rounded bg-white/80 dark:bg-slate-900 font-mono text-xs">php artisan perpusnas:sync</code>.</li>
                    </ol>
                </div>

                <!-- 2 Sync Panels -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Import XLS / CSV / JSON -->
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-6 space-y-4">
                        <div>
                            <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                1. Impor File XLS / CSV / JSON (data.perpusnas.go.id)
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                Mendukung ekspor tabel HTML <code>.xls</code> langsung dari data.perpusnas.go.id, NPP 15–16 karakter, deduplikasi otomatis (pilih 1 data terlengkap &amp; melengkapi kolom kosong), serta normalisasi Kecamatan, Desa, dan Jenis Perpustakaan.
                            </p>
                        </div>

                        <form class="space-y-4" @submit.prevent="submitFile">
                            <div>
                                <InputLabel for="sync_file" value="File XLS, HTML, CSV, atau JSON (maks. 20 MB) *" />
                                <input
                                    id="sync_file"
                                    type="file"
                                    accept=".xls,.html,.htm,.csv,.txt,.json"
                                    class="mt-1.5 block w-full text-sm text-slate-700 dark:text-slate-300 file:me-4 file:rounded-lg file:border-0 file:bg-blue-50 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-[#1352B8] hover:file:bg-blue-100"
                                    required
                                    @change="handleFileChange"
                                >
                                <InputError :message="fileForm.errors.file" class="mt-1" />
                            </div>

                            <div>
                                <InputLabel for="file_default_status" value="Status Data Baru *" />
                                <select id="file_default_status" v-model="fileForm.default_status" class="mt-1 block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm">
                                    <option value="verified">Terverifikasi (langsung tampil di direktori publik)</option>
                                    <option value="pending">Menunggu Verifikasi Bidang Perpustakaan</option>
                                </select>
                            </div>

                            <label class="flex items-center gap-2.5 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                                <input v-model="fileForm.only_magelang" type="checkbox" class="rounded border-slate-300 text-[#1352B8] focus:ring-[#1352B8]">
                                <span>Hanya proses NPP Kabupaten Magelang (awalan kode <span class="font-mono font-bold">{{ config.kabupaten_kode }}</span>)</span>
                            </label>

                            <PrimaryButton type="submit" class="w-full" :disabled="fileForm.processing">
                                Impor &amp; Sinkronkan File
                            </PrimaryButton>
                        </form>
                    </div>

                    <!-- Sync Endpoint API -->
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-6 space-y-4">
                        <div>
                            <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                2. Tarik dari Endpoint URL / API Perpusnas
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                Hubungkan endpoint JSON/CSV resmi Perpusnas atau Satu Data Kabupaten Magelang. Token juga dapat disimpan di <code class="font-mono">PERPUSNAS_API_TOKEN</code> pada <code class="font-mono">.env</code>.
                            </p>
                        </div>

                        <form class="space-y-4" @submit.prevent="submitEndpoint">
                            <div>
                                <InputLabel for="endpoint_url" value="URL Endpoint (JSON / CSV) *" />
                                <TextInput
                                    id="endpoint_url"
                                    v-model="endpointForm.endpoint_url"
                                    type="url"
                                    class="mt-1 block w-full font-mono text-xs"
                                    placeholder="https://data.perpusnas.go.id/api/..."
                                    required
                                />
                                <InputError :message="endpointForm.errors.endpoint_url" class="mt-1" />
                            </div>

                            <div>
                                <InputLabel for="api_token" :value="config.has_token ? 'Bearer Token (opsional, sudah ada di .env)' : 'Bearer Token (Opsional)'" />
                                <TextInput
                                    id="api_token"
                                    v-model="endpointForm.api_token"
                                    type="password"
                                    class="mt-1 block w-full"
                                    placeholder="Kosongkan jika endpoint tidak memerlukan token"
                                />
                                <InputError :message="endpointForm.errors.api_token" class="mt-1" />
                            </div>

                            <div>
                                <InputLabel for="endpoint_default_status" value="Status Data Baru *" />
                                <select id="endpoint_default_status" v-model="endpointForm.default_status" class="mt-1 block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm">
                                    <option value="verified">Terverifikasi (langsung tampil di direktori publik)</option>
                                    <option value="pending">Menunggu Verifikasi Bidang Perpustakaan</option>
                                </select>
                            </div>

                            <label class="flex items-center gap-2.5 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                                <input v-model="endpointForm.only_magelang" type="checkbox" class="rounded border-slate-300 text-[#1352B8] focus:ring-[#1352B8]">
                                <span>Hanya proses NPP Kabupaten Magelang (awalan kode <span class="font-mono font-bold">{{ config.kabupaten_kode }}</span>)</span>
                            </label>

                            <PrimaryButton type="submit" class="w-full" :disabled="endpointForm.processing">
                                Tarik &amp; Sinkronkan Endpoint
                            </PrimaryButton>
                        </form>
                    </div>
                </div>

                <!-- Sync Logs History -->
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800">
                        <h3 class="text-base font-bold text-[#082558] dark:text-white">Riwayat Sinkronisasi</h3>
                    </div>

                    <p v-if="syncLogs.length === 0" class="px-6 py-10 text-center text-sm text-slate-500">
                        Belum ada riwayat sinkronisasi data NPP.
                    </p>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                            <thead class="bg-slate-50 dark:bg-slate-800/70">
                                <tr>
                                    <th class="px-5 py-3 text-left text-xs font-bold text-slate-500 uppercase">Waktu</th>
                                    <th class="px-5 py-3 text-left text-xs font-bold text-slate-500 uppercase">Sumber</th>
                                    <th class="px-5 py-3 text-left text-xs font-bold text-slate-500 uppercase">Status</th>
                                    <th class="px-5 py-3 text-center text-xs font-bold text-slate-500 uppercase">Dibuat</th>
                                    <th class="px-5 py-3 text-center text-xs font-bold text-slate-500 uppercase">Diperbarui</th>
                                    <th class="px-5 py-3 text-center text-xs font-bold text-slate-500 uppercase">Dilewati</th>
                                    <th class="px-5 py-3 text-left text-xs font-bold text-slate-500 uppercase">Ringkasan / Catatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <tr v-for="log in syncLogs" :key="log.id" class="align-top">
                                    <td class="px-5 py-3 whitespace-nowrap text-xs text-slate-600 dark:text-slate-300">
                                        <div class="font-semibold">{{ log.created_at }}</div>
                                        <div class="text-slate-400">{{ log.actor_nama }}</div>
                                    </td>
                                    <td class="px-5 py-3 whitespace-nowrap text-xs">
                                        <span class="rounded bg-slate-100 dark:bg-slate-800 px-2 py-0.5 font-mono font-semibold text-slate-700 dark:text-slate-300">{{ log.sumber }}</span>
                                        <div v-if="log.referensi" class="mt-1 text-[11px] text-slate-400 max-w-[180px] truncate" :title="log.referensi">{{ log.referensi }}</div>
                                    </td>
                                    <td class="px-5 py-3 whitespace-nowrap">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="logStatusClass(log.status)">
                                            {{ logStatusLabel(log.status) }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3 text-center font-semibold text-emerald-600 dark:text-emerald-400">{{ log.total_dibuat }}</td>
                                    <td class="px-5 py-3 text-center font-semibold text-[#1352B8] dark:text-blue-400">{{ log.total_diperbarui }}</td>
                                    <td class="px-5 py-3 text-center font-semibold text-amber-600 dark:text-amber-400">{{ log.total_dilewati }}</td>
                                    <td class="px-5 py-3 text-xs text-slate-600 dark:text-slate-300">
                                        <div>{{ log.ringkasan }}</div>
                                        <ul v-if="log.detail_errors?.length" class="mt-1.5 space-y-0.5 text-[11px] text-rose-600 dark:text-rose-400 list-disc list-inside">
                                            <li v-for="(err, i) in log.detail_errors.slice(0, 5)" :key="i">{{ err }}</li>
                                        </ul>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
