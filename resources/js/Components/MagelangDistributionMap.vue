<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import LibraryProfileModal from '@/Components/LibraryProfileModal.vue';

const props = defineProps({
    kecamatans: {
        type: Array,
        default: () => [],
    },
    totalPerpustakaan: {
        type: Number,
        default: 0,
    },
    libraryPoints: {
        type: Array,
        default: () => [],
    },
    jenisOptions: {
        type: Array,
        default: () => [],
    },
});

const KECAMATAN_COORDS = {
    GRABAG: [-7.3812, 110.3178],
    NGABLAK: [-7.4067, 110.3917],
    SECANG: [-7.4044, 110.2464],
    WINDUSARI: [-7.4086, 110.1714],
    PAKIS: [-7.4567, 110.3389],
    TEGALREJO: [-7.4689, 110.2683],
    BANDONGAN: [-7.4608, 110.1819],
    KALIANGKRIK: [-7.4633, 110.1286],
    CANDIMULYO: [-7.5036, 110.2797],
    MERTOYUDAN: [-7.5186, 110.2244],
    TEMPURAN: [-7.5478, 110.1836],
    KAJORAN: [-7.5269, 110.1208],
    SAWANGAN: [-7.5150, 110.3125],
    DUKUN: [-7.5472, 110.3489],
    MUNGKID: [-7.5836, 110.2367],
    MUNTILAN: [-7.5806, 110.2914],
    SRUMBUNG: [-7.5994, 110.3547],
    SALAMAN: [-7.5900, 110.1322],
    BOROBUDUR: [-7.6079, 110.2038],
    SALAM: [-7.6383, 110.3211],
    NGLUWAR: [-7.6664, 110.2917],
};

const METRICS = [
    {
        key: 'total',
        label: 'Total',
        fullLabel: 'Total Perpustakaan',
        activeClass: 'bg-[#1352B8] text-white shadow-sm',
        legendText: 'text-[#1352B8] dark:text-blue-300',
    },
    {
        key: 'terverifikasi',
        label: 'Terverifikasi',
        fullLabel: 'Terverifikasi NPP',
        activeClass: 'bg-emerald-600 text-white shadow-sm',
        legendText: 'text-emerald-700 dark:text-emerald-300',
    },
    {
        key: 'tpbis',
        label: 'Sudah TPBIS',
        fullLabel: 'Sudah TPBIS',
        activeClass: 'bg-[#0E9F8B] text-white shadow-sm',
        legendText: 'text-teal-700 dark:text-teal-300',
    },
    {
        key: 'akreditasi',
        label: 'Sudah Akreditasi',
        fullLabel: 'Sudah Akreditasi',
        activeClass: 'bg-sky-600 text-white shadow-sm',
        legendText: 'text-sky-700 dark:text-sky-300',
    },
];

const OSM_TILE_URL = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
const TILE_ATTRIBUTION = '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors';

const WORLD_OUTER_RING = [
    [-85, -180],
    [-85, 180],
    [85, 180],
    [85, -180],
];

const mapContainer = ref(null);
const selectedMetric = ref('total');
const selectedKecamatanFilter = ref('');
const isDark = ref(false);
const geoLoading = ref(true);
const kabupatenGeoJson = ref(null);

// Kecamatan libraries panel state
const kecamatanGroups = ref([]);
const kecamatanLibrariesLoading = ref(false);
const kecamatanLibrariesError = ref('');
const kecamatanSearch = ref('');
const selectedJenisFilter = ref('');
const collapsedJenis = ref({});
const selectedLibraryDetail = ref(null);
const availableMarkerIds = ref(new Set());

const kecamatanCache = new Map();
let activeFetchController = null;

let mapInstance = null;
let tileLayer = null;
let canvasRenderer = null;
let boundarySvgRenderer = null;
let outsideMaskLayer = null;
let kabupatenLayer = null;
let libraryPointsLayer = null;
let markerByLibraryId = new Map();
let themeObserver = null;

const formatNumber = (val) => Number(val ?? 0).toLocaleString('id-ID');

const formatKecamatanName = (name) =>
    String(name ?? '')
        .toLowerCase()
        .replace(/\b\w/g, (char) => char.toUpperCase());

const escapeHtml = (str) =>
    String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

const activeMetricConfig = computed(() =>
    METRICS.find((m) => m.key === selectedMetric.value) ?? METRICS[0],
);

const pointMatchesMetric = (pt, metric) => {
    if (metric === 'terverifikasi') return pt.status === 'verified';
    if (metric === 'tpbis') return Boolean(pt.badge_tpbis);
    if (metric === 'akreditasi') return Boolean(pt.badge_akreditasi);
    return true;
};

const pointsByMetric = computed(() =>
    (props.libraryPoints ?? []).filter(
        (pt) => pointMatchesMetric(pt, selectedMetric.value)
            && Number.isFinite(Number(pt.lat))
            && Number.isFinite(Number(pt.lng)),
    ),
);

const coordCountByKecamatan = computed(() => {
    const map = new Map();
    pointsByMetric.value.forEach((pt) => {
        const key = String(pt.kecamatan ?? '').trim().toUpperCase();
        if (key) {
            map.set(key, (map.get(key) ?? 0) + 1);
        }
    });
    return map;
});

const kecamatanDropdownOptions = computed(() =>
    [...(props.kecamatans ?? [])]
        .sort((a, b) => String(a.nama ?? '').localeCompare(String(b.nama ?? ''), 'id'))
        .map((kec) => ({
            nama: kec.nama,
            label: formatKecamatanName(kec.nama),
            pointCount: coordCountByKecamatan.value.get(String(kec.nama ?? '').trim().toUpperCase()) ?? 0,
        })),
);

const rankedKecamatans = computed(() => {
    const key = selectedMetric.value;
    return [...(props.kecamatans ?? [])].sort(
        (a, b) => Number(b[key] ?? 0) - Number(a[key] ?? 0) || String(a.nama ?? '').localeCompare(String(b.nama ?? ''), 'id'),
    );
});

const kabupatenTotals = computed(() =>
    (props.kecamatans ?? []).reduce(
        (acc, kec) => ({
            total: acc.total + Number(kec.total ?? 0),
            terverifikasi: acc.terverifikasi + Number(kec.terverifikasi ?? 0),
            tpbis: acc.tpbis + Number(kec.tpbis ?? 0),
            akreditasi: acc.akreditasi + Number(kec.akreditasi ?? 0),
        }),
        { total: 0, terverifikasi: 0, tpbis: 0, akreditasi: 0 },
    ),
);

const selectedKecamatan = computed(() => {
    const filterUpper = String(selectedKecamatanFilter.value ?? '').trim().toUpperCase();
    if (!filterUpper) return null;
    return (props.kecamatans ?? []).find(
        (k) => String(k.nama ?? '').trim().toUpperCase() === filterUpper,
    ) ?? null;
});

const selectedRank = computed(() => {
    if (!selectedKecamatan.value) return 0;
    const idx = rankedKecamatans.value.findIndex((k) => k.nama === selectedKecamatan.value.nama);
    return idx >= 0 ? idx + 1 : 0;
});

const filteredLibraryPoints = computed(() => {
    const filterUpper = String(selectedKecamatanFilter.value ?? '').trim().toUpperCase();
    if (!filterUpper) {
        return pointsByMetric.value;
    }

    return pointsByMetric.value.filter(
        (pt) => String(pt.kecamatan ?? '').trim().toUpperCase() === filterUpper,
    );
});

const topFiveKecamatans = computed(() => rankedKecamatans.value.slice(0, 5));

const jenisDotClass = (value) => {
    switch (value) {
        case 'umum':
            return 'bg-[#1352B8] dark:bg-blue-400';
        case 'sekolah':
            return 'bg-emerald-600 dark:bg-emerald-400';
        case 'perguruan_tinggi':
            return 'bg-amber-500';
        default:
            return 'bg-teal-600 dark:bg-teal-400';
    }
};

const statusPillClass = (status) => {
    switch (status) {
        case 'verified':
            return 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-950/60 dark:text-emerald-300';
        case 'pending':
            return 'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-950/60 dark:text-amber-300';
        case 'revision':
            return 'bg-rose-50 text-rose-700 ring-rose-600/20 dark:bg-rose-950/60 dark:text-rose-300';
        case 'suspended':
            return 'bg-purple-50 text-purple-700 ring-purple-600/20 dark:bg-purple-950/60 dark:text-purple-300';
        default:
            return 'bg-slate-100 text-slate-600 ring-slate-500/20 dark:bg-slate-800 dark:text-slate-300';
    }
};

const libraryMatchesActiveMetric = (lib) => {
    const metric = selectedMetric.value;
    if (metric === 'terverifikasi') return lib.status === 'verified';
    if (metric === 'tpbis') return Boolean(lib.badge_tpbis);
    if (metric === 'akreditasi') return Boolean(lib.badge_akreditasi);
    return true;
};

const metricFilteredGroups = computed(() => {
    const groups = kecamatanGroups.value ?? [];
    return groups
        .map((group) => {
            const items = (group.items ?? []).filter(libraryMatchesActiveMetric);
            return {
                ...group,
                items,
                total: items.length,
            };
        })
        .filter((group) => group.total > 0);
});

const jenisFilterOptions = computed(() =>
    metricFilteredGroups.value.map((group) => ({
        value: group.value,
        label: group.label,
        total: group.total,
    })),
);

const filteredKecamatanGroups = computed(() => {
    const query = kecamatanSearch.value.trim().toLowerCase();
    const jenisFilter = selectedJenisFilter.value;

    return metricFilteredGroups.value
        .filter((group) => !jenisFilter || group.value === jenisFilter)
        .map((group) => {
            const items = !query
                ? group.items
                : group.items.filter((lib) =>
                    [lib.nama, lib.sub_jenis_perpustakaan, lib.lembaga_induk, lib.desa, lib.npp, lib.alamat]
                        .some((field) => String(field ?? '').toLowerCase().includes(query)),
                );

            return {
                ...group,
                items,
                total: items.length,
            };
        })
        .filter((group) => group.total > 0);
});

const totalDisplayedLibraries = computed(() =>
    filteredKecamatanGroups.value.reduce((acc, group) => acc + group.total, 0),
);

const isJenisCollapsed = (value) => Boolean(collapsedJenis.value[value]);

const toggleJenisGroup = (value) => {
    collapsedJenis.value = {
        ...collapsedJenis.value,
        [value]: !collapsedJenis.value[value],
    };
};

const fetchKecamatanLibraries = async (kecamatanNama) => {
    const cleanName = String(kecamatanNama ?? '').trim();
    if (!cleanName) {
        if (activeFetchController) {
            activeFetchController.abort();
            activeFetchController = null;
        }
        kecamatanGroups.value = [];
        kecamatanLibrariesLoading.value = false;
        kecamatanLibrariesError.value = '';
        return;
    }

    const cacheKey = cleanName.toUpperCase();
    if (kecamatanCache.has(cacheKey)) {
        if (activeFetchController) {
            activeFetchController.abort();
            activeFetchController = null;
        }
        kecamatanGroups.value = kecamatanCache.get(cacheKey);
        kecamatanLibrariesLoading.value = false;
        kecamatanLibrariesError.value = '';
        return;
    }

    if (activeFetchController) {
        activeFetchController.abort();
    }
    const controller = new AbortController();
    activeFetchController = controller;

    kecamatanLibrariesLoading.value = true;
    kecamatanLibrariesError.value = '';

    try {
        const res = await fetch(route('statistik.kecamatan-perpustakaan', { kecamatan: cleanName }), {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        });
        if (!res.ok) {
            throw new Error(`HTTP ${res.status}`);
        }
        const payload = await res.json();
        const groups = Array.isArray(payload?.groups) ? payload.groups : [];
        kecamatanCache.set(cacheKey, groups);

        if (activeFetchController === controller) {
            kecamatanGroups.value = groups;
        }
    } catch (err) {
        if (err?.name === 'AbortError') {
            return;
        }
        if (activeFetchController === controller) {
            kecamatanGroups.value = [];
            kecamatanLibrariesError.value = 'Gagal memuat daftar perpustakaan. Silakan coba lagi.';
        }
    } finally {
        if (activeFetchController === controller) {
            kecamatanLibrariesLoading.value = false;
            activeFetchController = null;
        }
    }
};

const extractLatLngRings = (feature) => {
    const geom = feature?.geometry;
    if (!geom || !Array.isArray(geom.coordinates)) return [];

    const toLatLngRing = (ring) =>
        Array.isArray(ring)
            ? ring
                .filter((coord) => Array.isArray(coord) && coord.length >= 2)
                .map((coord) => [Number(coord[1]), Number(coord[0])])
            : [];

    if (geom.type === 'Polygon') {
        return geom.coordinates.map(toLatLngRing).filter((r) => r.length >= 3);
    }

    if (geom.type === 'MultiPolygon') {
        const rings = [];
        geom.coordinates.forEach((polygon) => {
            if (Array.isArray(polygon)) {
                polygon.forEach((ring) => {
                    const converted = toLatLngRing(ring);
                    if (converted.length >= 3) {
                        rings.push(converted);
                    }
                });
            }
        });
        return rings;
    }

    return [];
};

const buildLibraryPointTooltipHtml = (pt) => {
    const wilayah = [pt.desa, pt.kecamatan].filter(Boolean).map(formatKecamatanName).join(', ');
    const meta = [pt.sub_jenis_perpustakaan, pt.lembaga_induk].filter(Boolean).map(escapeHtml).join(' • ');
    return `
        <div style="font-family: inherit; min-width: 190px; max-width: 260px; line-height: 1.4;">
            <div style="font-weight: 800; font-size: 12px; color: #082558;">${escapeHtml(pt.nama)}</div>
            ${meta ? `<div style="font-size: 10px; color: #0f766e; font-weight: 600; margin-top: 2px;">${meta}</div>` : ''}
            <div style="font-size: 11px; color: #334155; margin-top: 2px;">${escapeHtml(wilayah || '-')}</div>
            <div style="font-size: 10px; font-family: monospace; color: #64748b; margin-top: 2px;">${Number(pt.lat).toFixed(6)}, ${Number(pt.lng).toFixed(6)}</div>
        </div>
    `;
};

const buildLibraryPointPopupHtml = (pt) => {
    const isVerified = pt.status === 'verified';
    const statusBg = isVerified ? '#ecfdf5' : '#fffbeb';
    const statusColor = isVerified ? '#047857' : '#b45309';
    const badges = [];
    if (pt.badge_tpbis) {
        badges.push('<span style="display:inline-block;padding:1px 6px;border-radius:9999px;background:#f0fdfa;color:#0f766e;font-size:10px;font-weight:700;">Sudah TPBIS</span>');
    }
    if (pt.badge_akreditasi) {
        const predikat = pt.akreditasi && pt.akreditasi !== 'belum' ? ` (${escapeHtml(pt.akreditasi)})` : '';
        badges.push(`<span style="display:inline-block;padding:1px 6px;border-radius:9999px;background:#f0f9ff;color:#0369a1;font-size:10px;font-weight:700;">Akreditasi${predikat}</span>`);
    }

    const latStr = Number(pt.lat).toFixed(6);
    const lngStr = Number(pt.lng).toFixed(6);
    const gmapsUrl = `https://www.google.com/maps?q=${encodeURIComponent(`${pt.lat},${pt.lng}`)}`;
    const nppUrl = isVerified && pt.npp
        ? route('data-npp.index', { search: pt.npp })
        : '';

    return `
        <div style="font-family: inherit; min-width: 230px; max-width: 280px; line-height: 1.45; color: #1e293b;">
            <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-bottom:4px;">
                <span style="display:inline-block;padding:1px 7px;border-radius:9999px;background:${statusBg};color:${statusColor};font-size:10px;font-weight:700;">
                    ${escapeHtml(pt.status_label || (isVerified ? 'Terverifikasi' : 'Menunggu'))}
                </span>
                ${badges.join('')}
            </div>
            <div style="font-weight: 800; font-size: 14px; line-height: 1.3; color: #082558;">${escapeHtml(pt.nama)}</div>
            ${pt.npp ? `<div style="font-family: monospace; font-size: 11px; color: #1352B8; font-weight: 700; margin-top: 2px;">NPP: ${escapeHtml(pt.npp)}</div>` : ''}
            <div style="font-size: 11px; color: #475569; margin-top: 4px;">
                ${pt.jenis_label ? `<div><strong>Jenis:</strong> ${escapeHtml(pt.jenis_label)}</div>` : ''}
                ${pt.sub_jenis_perpustakaan ? `<div style="margin-top:2px;"><strong>Sub Jenis:</strong> ${escapeHtml(pt.sub_jenis_perpustakaan)}</div>` : ''}
                ${pt.lembaga_induk ? `<div style="margin-top:2px;"><strong>Lembaga Induk:</strong> ${escapeHtml(pt.lembaga_induk)}</div>` : ''}
                ${pt.alamat ? `<div style="margin-top:2px;"><strong>Alamat:</strong> ${escapeHtml(pt.alamat)}</div>` : ''}
                <div style="margin-top:2px;font-family:monospace;color:#64748b;"><strong>Koordinat:</strong> ${latStr}, ${lngStr}</div>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:10px;">
                <a href="${gmapsUrl}" target="_blank" rel="noopener noreferrer" style="display:inline-flex;align-items:center;gap:4px;padding:5px 10px;border-radius:8px;background:#0E9F8B;color:#ffffff;font-size:11px;font-weight:700;text-decoration:none;box-shadow:0 1px 2px rgba(0,0,0,0.08);">
                    Buka di Google Maps &#8599;
                </a>
                ${nppUrl ? `<a href="${nppUrl}" style="display:inline-flex;align-items:center;gap:4px;padding:5px 10px;border-radius:8px;background:#1352B8;color:#ffffff;font-size:11px;font-weight:700;text-decoration:none;">Lihat di Data NPP &rarr;</a>` : ''}
            </div>
        </div>
    `;
};

const updateTileLayer = () => {
    if (!mapInstance || tileLayer) return;
    tileLayer = L.tileLayer(OSM_TILE_URL, {
        attribution: TILE_ATTRIBUTION,
        maxZoom: 18,
    }).addTo(mapInstance);
};

const getOutsideMaskStyle = () => ({
    fillColor: isDark.value ? '#020617' : '#cbd5e1',
    fillOpacity: isDark.value ? 0.80 : 0.76,
});

const getKabupatenBorderStyle = () => ({
    color: isDark.value ? '#60a5fa' : '#082558',
    weight: 2.5,
    dashArray: '6 4',
    fill: false,
});

const updateKabupatenThemeStyles = () => {
    if (outsideMaskLayer) {
        outsideMaskLayer.setStyle(getOutsideMaskStyle());
    }
    if (kabupatenLayer) {
        kabupatenLayer.setStyle(getKabupatenBorderStyle());
    }
};

const renderKabupatenBoundary = () => {
    if (!mapInstance) return;
    if (outsideMaskLayer) {
        mapInstance.removeLayer(outsideMaskLayer);
        outsideMaskLayer = null;
    }
    if (kabupatenLayer) {
        mapInstance.removeLayer(kabupatenLayer);
        kabupatenLayer = null;
    }

    if (!kabupatenGeoJson.value) return;

    const kabupatenRings = extractLatLngRings(kabupatenGeoJson.value);
    if (kabupatenRings.length > 0) {
        outsideMaskLayer = L.polygon([WORLD_OUTER_RING, ...kabupatenRings], {
            pane: 'kabupatenBoundaryPane',
            renderer: boundarySvgRenderer,
            interactive: false,
            stroke: false,
            fill: true,
            fillRule: 'evenodd',
            ...getOutsideMaskStyle(),
        }).addTo(mapInstance);
    }

    kabupatenLayer = L.geoJSON(kabupatenGeoJson.value, {
        pane: 'kabupatenBoundaryPane',
        renderer: boundarySvgRenderer,
        interactive: false,
        style: getKabupatenBorderStyle,
    }).addTo(mapInstance);
};

const renderLibraryPoints = () => {
    if (!mapInstance || !libraryPointsLayer) return;
    libraryPointsLayer.clearLayers();
    markerByLibraryId.clear();

    const nextIds = new Set();
    const isFiltered = Boolean(selectedKecamatanFilter.value);
    const radius = isFiltered ? 7 : 5.5;

    filteredLibraryPoints.value.forEach((pt) => {
        const isVerified = pt.status === 'verified';
        const marker = L.circleMarker([Number(pt.lat), Number(pt.lng)], {
            renderer: canvasRenderer,
            interactive: true,
            radius,
            fillColor: isVerified ? '#10b981' : '#f59e0b',
            color: '#ffffff',
            weight: isFiltered ? 2 : 1.5,
            opacity: 1,
            fillOpacity: 0.94,
        });

        marker.bindTooltip(buildLibraryPointTooltipHtml(pt), {
            direction: 'top',
            offset: [0, -7],
            opacity: 0.98,
        });
        marker.bindPopup(buildLibraryPointPopupHtml(pt), {
            maxWidth: 300,
            minWidth: 230,
            autoPan: true,
            closeButton: true,
        });

        marker.addTo(libraryPointsLayer);
        markerByLibraryId.set(pt.id, marker);
        nextIds.add(pt.id);
    });

    availableMarkerIds.value = nextIds;
};

const focusLibraryOnMap = (lib) => {
    if (!mapInstance) return;
    const marker = markerByLibraryId.get(lib.id);
    if (!marker) return;

    mapInstance.setView(marker.getLatLng(), Math.max(mapInstance.getZoom(), 14), { animate: true });
    marker.openPopup();
};

const fitKabupaten = () => {
    if (!mapInstance) return;
    if (kabupatenLayer) {
        const bounds = kabupatenLayer.getBounds();
        if (bounds.isValid()) {
            mapInstance.fitBounds(bounds, { padding: [24, 24], maxZoom: 11 });
            return;
        }
    }

    const coordList = Object.values(KECAMATAN_COORDS);
    const bounds = L.latLngBounds(coordList);
    mapInstance.fitBounds(bounds, { padding: [32, 32], maxZoom: 11 });
};

const focusFilteredPoints = () => {
    if (!mapInstance) return;

    if (!selectedKecamatanFilter.value) {
        fitKabupaten();
        return;
    }

    const pts = filteredLibraryPoints.value;
    if (pts.length === 1) {
        mapInstance.flyTo([pts[0].lat, pts[0].lng], 14, { duration: 0.45 });
        return;
    }

    if (pts.length > 1) {
        const bounds = L.latLngBounds(pts.map((p) => [p.lat, p.lng]));
        if (bounds.isValid()) {
            mapInstance.fitBounds(bounds, { padding: [48, 48], maxZoom: 14 });
            return;
        }
    }

    const fallback = KECAMATAN_COORDS[String(selectedKecamatanFilter.value).trim().toUpperCase()];
    if (fallback) {
        mapInstance.flyTo(fallback, 13, { duration: 0.45 });
    }
};

const selectKecamatan = (nama) => {
    selectedKecamatanFilter.value = nama;
};

const resetView = () => {
    selectedKecamatanFilter.value = '';
    fitKabupaten();
};

const syncDarkState = () => {
    isDark.value = document.documentElement.classList.contains('dark');
};

const loadKabupatenBoundary = async () => {
    geoLoading.value = true;
    try {
        const res = await fetch('/geojson/magelang.geojson', {
            headers: { Accept: 'application/json' },
        });
        if (!res.ok) {
            throw new Error(`HTTP ${res.status}`);
        }
        const collection = await res.json();
        const features = Array.isArray(collection?.features) ? collection.features : [];
        kabupatenGeoJson.value = features.find((f) => f?.properties?.layer === 'kabupaten') ?? null;

        renderKabupatenBoundary();
        if (!selectedKecamatanFilter.value && kabupatenGeoJson.value) {
            fitKabupaten();
        }
    } catch {
        kabupatenGeoJson.value = null;
    } finally {
        geoLoading.value = false;
    }
};

onMounted(() => {
    if (!mapContainer.value) return;

    syncDarkState();

    canvasRenderer = L.canvas({ padding: 0.5, tolerance: 8 });

    mapInstance = L.map(mapContainer.value, {
        center: [-7.52, 110.245],
        zoom: 11,
        minZoom: 10,
        maxZoom: 18,
        scrollWheelZoom: false,
        zoomControl: true,
        renderer: canvasRenderer,
    });

    const boundaryPane = mapInstance.createPane('kabupatenBoundaryPane');
    boundaryPane.style.zIndex = '350';
    boundaryPane.style.pointerEvents = 'none';
    boundarySvgRenderer = L.svg({ pane: 'kabupatenBoundaryPane', padding: 0.5 });

    updateTileLayer();
    libraryPointsLayer = L.layerGroup().addTo(mapInstance);
    renderLibraryPoints();
    fitKabupaten();

    loadKabupatenBoundary();

    themeObserver = new MutationObserver(() => {
        const nextDark = document.documentElement.classList.contains('dark');
        if (nextDark !== isDark.value) {
            isDark.value = nextDark;
        }
    });
    themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
});

watch(isDark, () => {
    updateKabupatenThemeStyles();
});

watch(selectedKecamatanFilter, (nextVal) => {
    kecamatanSearch.value = '';
    selectedJenisFilter.value = '';
    collapsedJenis.value = {};
    renderLibraryPoints();
    focusFilteredPoints();
    fetchKecamatanLibraries(nextVal);
});

watch([selectedMetric, () => props.libraryPoints], () => {
    renderLibraryPoints();
}, { deep: true });

onBeforeUnmount(() => {
    if (activeFetchController) {
        activeFetchController.abort();
        activeFetchController = null;
    }
    if (themeObserver) {
        themeObserver.disconnect();
        themeObserver = null;
    }
    if (mapInstance) {
        mapInstance.remove();
        mapInstance = null;
    }
    tileLayer = null;
    canvasRenderer = null;
    boundarySvgRenderer = null;
    outsideMaskLayer = null;
    kabupatenLayer = null;
    libraryPointsLayer = null;
    markerByLibraryId.clear();
});
</script>

<template>
    <section
        id="peta-sebaran"
        class="scroll-mt-20 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden"
    >
        <!-- Header & Controls -->
        <div class="px-6 py-5 border-b border-slate-200/80 dark:border-slate-800 space-y-3.5 bg-slate-50/50 dark:bg-slate-800/30">
            <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h2 class="text-lg font-extrabold text-[#082558] dark:text-white">
                            Peta Sebaran Perpustakaan Kabupaten Magelang
                        </h2>
                        <span class="inline-flex items-center rounded-full bg-emerald-50 dark:bg-emerald-950/60 ring-1 ring-inset ring-emerald-600/20 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700 dark:text-emerald-300">
                            {{ formatNumber(filteredLibraryPoints.length) }} Titik Koordinat
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Pilih kecamatan untuk memfokuskan titik koordinat dan melihat daftar perpustakaan per jenis di samping peta.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <!-- Metric Switcher -->
                    <div class="inline-flex flex-wrap gap-1 rounded-xl bg-slate-200/70 dark:bg-slate-800 p-1">
                        <button
                            v-for="metric in METRICS"
                            :key="metric.key"
                            type="button"
                            class="rounded-lg px-3 py-1.5 text-xs font-bold transition"
                            :class="selectedMetric === metric.key
                                ? metric.activeClass
                                : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                            @click="selectedMetric = metric.key"
                        >
                            {{ metric.label }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- Kecamatan Dropdown Picker & Reset -->
            <div class="flex flex-col sm:flex-row sm:items-center gap-2.5">
                <label for="map_kecamatan_picker" class="text-xs font-bold text-slate-600 dark:text-slate-300 shrink-0">
                    Pilih Kecamatan:
                </label>
                <select
                    id="map_kecamatan_picker"
                    v-model="selectedKecamatanFilter"
                    class="w-full sm:w-72 rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-semibold text-slate-800 dark:text-slate-100 focus:border-[#1352B8] focus:ring-[#1352B8] py-2"
                >
                    <option value="">Semua Kecamatan ({{ formatNumber(pointsByMetric.length) }} titik)</option>
                    <option
                        v-for="opt in kecamatanDropdownOptions"
                        :key="opt.nama"
                        :value="opt.nama"
                    >
                        {{ opt.label }} ({{ formatNumber(opt.pointCount) }} titik)
                    </option>
                </select>
                <button
                    type="button"
                    class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition shrink-0"
                    @click="resetView"
                >
                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                    </svg>
                    <span>Reset Peta</span>
                </button>
            </div>
        </div>

        <!-- Map + Detail Panel -->
        <div class="grid grid-cols-1 lg:grid-cols-12">
            <!-- Interactive Leaflet Map -->
            <div
                class="lg:col-span-7 relative z-0 isolate overflow-hidden min-h-[460px] sm:min-h-[580px] bg-slate-100 dark:bg-slate-950 border-b lg:border-b-0 lg:border-r border-slate-200/80 dark:border-slate-800"
                :class="{ 'osm-dark-tiles': isDark }"
            >
                <div
                    ref="mapContainer"
                    class="w-full h-[460px] sm:h-[580px]"
                />

                <!-- Compact Legend -->
                <div class="absolute bottom-4 left-4 z-[400] rounded-xl bg-white/95 dark:bg-slate-900/95 backdrop-blur border border-slate-200/90 dark:border-slate-700/80 shadow-md px-3.5 py-2.5 text-[11px] space-y-1.5">
                    <div class="flex flex-wrap items-center gap-3 text-slate-700 dark:text-slate-200 font-semibold">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="size-2.5 rounded-full bg-emerald-500 ring-1 ring-white" />
                            Terverifikasi
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="size-2.5 rounded-full bg-amber-500 ring-1 ring-white" />
                            Lainnya
                        </span>
                    </div>
                    <div class="pt-1 border-t border-slate-200/80 dark:border-slate-700/70 text-[10px] text-slate-500 dark:text-slate-400">
                        <span v-if="geoLoading">Memuat batas kabupaten...</span>
                        <span v-else>
                            {{ formatNumber(filteredLibraryPoints.length) }} titik tampil &middot;
                            {{ selectedKecamatan ? `Kec. ${formatKecamatanName(selectedKecamatan.nama)}` : 'Kabupaten Magelang' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Right Detail Panel -->
            <div class="lg:col-span-5 p-4 sm:p-5 flex flex-col justify-between gap-4 min-h-[460px] sm:max-h-[580px]">
                <!-- Selected Kecamatan: Libraries Grouped by Jenis Perpustakaan -->
                <div v-if="selectedKecamatan" class="flex flex-col gap-3 min-h-0 flex-1">
                    <!-- Header -->
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center rounded-full bg-blue-50 dark:bg-blue-950/60 px-2 py-0.5 text-[10px] font-bold text-[#1352B8] dark:text-blue-300">
                                    Peringkat #{{ selectedRank }}
                                </span>
                                <button
                                    type="button"
                                    class="text-[11px] font-semibold text-slate-500 hover:text-[#1352B8] dark:text-slate-400 dark:hover:text-blue-300 underline"
                                    @click="resetView"
                                >
                                    Semua Kecamatan
                                </button>
                            </div>
                            <h3 class="mt-1.5 text-lg font-extrabold text-[#082558] dark:text-white leading-tight truncate">
                                Kecamatan {{ formatKecamatanName(selectedKecamatan.nama) }}
                            </h3>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="text-xl font-extrabold tabular-nums" :class="activeMetricConfig.legendText">
                                {{ formatNumber(totalDisplayedLibraries) }}
                            </div>
                            <div class="text-[10px] text-slate-500 dark:text-slate-400">
                                unit tampil
                            </div>
                        </div>
                    </div>

                    <!-- Compact 4-column stat strip -->
                    <div class="grid grid-cols-4 gap-1.5 text-center">
                        <div class="rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700/70 px-2 py-1.5">
                            <div class="text-sm font-extrabold tabular-nums text-[#082558] dark:text-white">{{ formatNumber(selectedKecamatan.total) }}</div>
                            <div class="text-[10px] text-slate-500 dark:text-slate-400 font-medium">Total</div>
                        </div>
                        <div class="rounded-lg bg-emerald-50/70 dark:bg-emerald-950/40 border border-emerald-200/60 dark:border-emerald-900/60 px-2 py-1.5">
                            <div class="text-sm font-extrabold tabular-nums text-emerald-700 dark:text-emerald-300">{{ formatNumber(selectedKecamatan.terverifikasi) }}</div>
                            <div class="text-[10px] text-emerald-700/80 dark:text-emerald-400 font-medium">Verif</div>
                        </div>
                        <div class="rounded-lg bg-teal-50/70 dark:bg-teal-950/40 border border-teal-200/60 dark:border-teal-900/60 px-2 py-1.5">
                            <div class="text-sm font-extrabold tabular-nums text-teal-700 dark:text-teal-300">{{ formatNumber(selectedKecamatan.tpbis) }}</div>
                            <div class="text-[10px] text-teal-700/80 dark:text-teal-400 font-medium">TPBIS</div>
                        </div>
                        <div class="rounded-lg bg-sky-50/70 dark:bg-sky-950/40 border border-sky-200/60 dark:border-sky-900/60 px-2 py-1.5">
                            <div class="text-sm font-extrabold tabular-nums text-sky-700 dark:text-sky-300">{{ formatNumber(selectedKecamatan.akreditasi) }}</div>
                            <div class="text-[10px] text-sky-700/80 dark:text-sky-400 font-medium">Akred</div>
                        </div>
                    </div>

                    <!-- Search input -->
                    <div class="relative">
                        <svg class="size-3.5 text-slate-400 absolute left-3 top-2.5 pointer-events-none" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd" />
                        </svg>
                        <input
                            v-model="kecamatanSearch"
                            type="text"
                            placeholder="Cari nama, desa, atau NPP..."
                            class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:border-[#1352B8] focus:ring-[#1352B8] ps-8 pe-7 py-2"
                        >
                        <button
                            v-if="kecamatanSearch"
                            type="button"
                            class="absolute right-2.5 top-2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200"
                            aria-label="Hapus pencarian"
                            @click="kecamatanSearch = ''"
                        >
                            <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <!-- Jenis filter pills -->
                    <div v-if="jenisFilterOptions.length > 0" class="flex flex-wrap gap-1.5">
                        <button
                            type="button"
                            class="rounded-full px-2.5 py-1 text-[10px] font-bold transition ring-1 ring-inset"
                            :class="!selectedJenisFilter
                                ? 'bg-[#082558] text-white ring-[#082558] dark:bg-blue-600 dark:ring-blue-600'
                                : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 ring-slate-200 dark:ring-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800'"
                            @click="selectedJenisFilter = ''"
                        >
                            Semua ({{ metricFilteredGroups.reduce((acc, g) => acc + g.total, 0) }})
                        </button>
                        <button
                            v-for="opt in jenisFilterOptions"
                            :key="opt.value"
                            type="button"
                            class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[10px] font-bold transition ring-1 ring-inset"
                            :class="selectedJenisFilter === opt.value
                                ? 'bg-[#1352B8] text-white ring-[#1352B8]'
                                : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 ring-slate-200 dark:ring-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800'"
                            @click="selectedJenisFilter = selectedJenisFilter === opt.value ? '' : opt.value"
                        >
                            <span
                                class="size-1.5 rounded-full"
                                :class="selectedJenisFilter === opt.value ? 'bg-white' : jenisDotClass(opt.value)"
                            />
                            <span>{{ opt.label }} ({{ opt.total }})</span>
                        </button>
                    </div>

                    <!-- Scrollable grouped list -->
                    <div class="flex-1 min-h-0 max-h-[340px] sm:max-h-[380px] overflow-y-auto pr-1 space-y-2.5">
                        <!-- Loading state -->
                        <div v-if="kecamatanLibrariesLoading" class="space-y-2.5 py-2">
                            <div
                                v-for="n in 4"
                                :key="n"
                                class="h-14 rounded-xl bg-slate-100 dark:bg-slate-800 animate-pulse"
                            />
                        </div>

                        <!-- Error state -->
                        <div
                            v-else-if="kecamatanLibrariesError"
                            class="rounded-xl border border-rose-200 dark:border-rose-900/60 bg-rose-50 dark:bg-rose-950/40 p-4 text-center space-y-2"
                        >
                            <p class="text-xs font-semibold text-rose-700 dark:text-rose-300">
                                {{ kecamatanLibrariesError }}
                            </p>
                            <button
                                type="button"
                                class="inline-flex items-center rounded-lg bg-rose-600 hover:bg-rose-700 px-3 py-1.5 text-[11px] font-bold text-white transition"
                                @click="fetchKecamatanLibraries(selectedKecamatan.nama)"
                            >
                                Coba Lagi
                            </button>
                        </div>

                        <!-- Empty state -->
                        <div
                            v-else-if="filteredKecamatanGroups.length === 0"
                            class="rounded-xl border border-dashed border-slate-300 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40 p-6 text-center space-y-2"
                        >
                            <p class="text-xs font-semibold text-slate-600 dark:text-slate-300">
                                Tidak ada perpustakaan yang sesuai filter saat ini.
                            </p>
                            <button
                                v-if="kecamatanSearch || selectedJenisFilter"
                                type="button"
                                class="text-[11px] font-bold text-[#1352B8] dark:text-blue-400 hover:underline"
                                @click="kecamatanSearch = ''; selectedJenisFilter = ''"
                            >
                                Reset filter daftar
                            </button>
                        </div>

                        <!-- Grouped sections -->
                        <div
                            v-for="group in filteredKecamatanGroups"
                            v-else
                            :key="group.value"
                            class="rounded-xl border border-slate-200/80 dark:border-slate-800 overflow-hidden bg-white dark:bg-slate-900"
                        >
                            <button
                                type="button"
                                class="w-full flex items-center justify-between gap-2 px-3 py-2 bg-slate-50 dark:bg-slate-800/70 hover:bg-slate-100 dark:hover:bg-slate-800 transition text-left"
                                @click="toggleJenisGroup(group.value)"
                            >
                                <span class="flex items-center gap-2 min-w-0">
                                    <span class="size-2.5 rounded-full shrink-0" :class="jenisDotClass(group.value)" />
                                    <span class="text-xs font-extrabold text-[#082558] dark:text-white truncate">
                                        {{ group.label }}
                                    </span>
                                    <span class="inline-flex items-center rounded-full bg-slate-200/80 dark:bg-slate-700 px-2 py-0.5 text-[10px] font-bold tabular-nums text-slate-700 dark:text-slate-200">
                                        {{ formatNumber(group.total) }}
                                    </span>
                                </span>
                                <svg
                                    class="size-4 text-slate-400 shrink-0 transition-transform"
                                    :class="{ '-rotate-90': isJenisCollapsed(group.value) }"
                                    viewBox="0 0 20 20"
                                    fill="currentColor"
                                    aria-hidden="true"
                                >
                                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                                </svg>
                            </button>

                            <ul v-show="!isJenisCollapsed(group.value)" class="divide-y divide-slate-100 dark:divide-slate-800">
                                <li
                                    v-for="lib in group.items"
                                    :key="lib.id"
                                    class="px-3 py-2.5 flex items-start justify-between gap-2 hover:bg-blue-50/40 dark:hover:bg-slate-800/50 transition"
                                >
                                    <div class="min-w-0 space-y-1">
                                        <div class="text-xs font-bold text-slate-900 dark:text-white leading-snug line-clamp-2">
                                            {{ lib.nama }}
                                        </div>
                                        <div v-if="lib.lembaga_induk" class="text-[10px] text-slate-600 dark:text-slate-300 truncate" :title="lib.lembaga_induk">
                                            {{ lib.lembaga_induk }}
                                        </div>
                                        <div class="text-[10px] text-slate-500 dark:text-slate-400 flex flex-wrap items-center gap-x-1.5 gap-y-0.5">
                                            <span v-if="lib.desa">{{ formatKecamatanName(lib.desa) }}</span>
                                            <span v-if="lib.desa && lib.npp">&middot;</span>
                                            <span v-if="lib.npp" class="font-mono">{{ lib.npp }}</span>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-1 pt-0.5">
                                            <span
                                                v-if="lib.sub_jenis_perpustakaan"
                                                class="inline-flex items-center rounded-full px-1.5 py-0.5 text-[9px] font-bold bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20 dark:bg-indigo-950/60 dark:text-indigo-300"
                                            >
                                                {{ lib.sub_jenis_perpustakaan }}
                                            </span>
                                            <span
                                                class="inline-flex items-center rounded-full px-1.5 py-0.5 text-[9px] font-bold ring-1 ring-inset"
                                                :class="statusPillClass(lib.status)"
                                            >
                                                {{ lib.status_label || (lib.status === 'verified' ? 'Terverifikasi' : 'Belum Terverifikasi') }}
                                            </span>
                                            <span
                                                v-if="lib.badge_tpbis"
                                                class="inline-flex items-center rounded-full px-1.5 py-0.5 text-[9px] font-bold bg-teal-50 text-teal-700 ring-1 ring-inset ring-teal-600/20 dark:bg-teal-950/60 dark:text-teal-300"
                                            >
                                                TPBIS
                                            </span>
                                            <span
                                                v-if="lib.badge_akreditasi"
                                                class="inline-flex items-center rounded-full px-1.5 py-0.5 text-[9px] font-bold bg-sky-50 text-sky-700 ring-1 ring-inset ring-sky-600/20 dark:bg-sky-950/60 dark:text-sky-300"
                                            >
                                                Akreditasi
                                            </span>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-1 shrink-0 pt-0.5">
                                        <button
                                            v-if="availableMarkerIds.has(lib.id)"
                                            type="button"
                                            title="Fokus ke titik di peta"
                                            aria-label="Fokus ke titik di peta"
                                            class="inline-flex items-center justify-center rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 p-1.5 text-emerald-600 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/50 transition"
                                            @click="focusLibraryOnMap(lib)"
                                        >
                                            <svg class="size-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path fill-rule="evenodd" d="m9.69 18.933.003.001C9.89 19.02 10 19 10 19s.11.02.308-.066l.002-.001.006-.003.018-.008a5.741 5.741 0 0 0 .281-.14c.186-.096.446-.24.757-.433.62-.384 1.445-.966 2.274-1.765C15.302 14.988 17 12.493 17 9A7 7 0 1 0 3 9c0 3.492 1.698 5.988 3.355 7.584a13.731 13.731 0 0 0 2.273 1.765 11.842 11.842 0 0 0 .976.544l.062.029.018.008.006.003ZM10 11.25a2.25 2.25 0 1 0 0-4.5 2.25 2.25 0 0 0 0 4.5Z" clip-rule="evenodd" />
                                            </svg>
                                        </button>
                                        <button
                                            type="button"
                                            class="inline-flex items-center rounded-lg bg-[#1352B8] hover:bg-[#0B3B8C] px-2.5 py-1.5 text-[11px] font-bold text-white shadow-sm transition"
                                            @click="selectedLibraryDetail = lib"
                                        >
                                            Detail
                                        </button>
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <!-- Footer action -->
                    <Link
                        :href="route('data-npp.index', { kecamatan: selectedKecamatan.nama })"
                        class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl border border-blue-200 dark:border-blue-800 bg-blue-50/70 dark:bg-blue-950/50 hover:bg-[#1352B8] hover:text-white hover:border-[#1352B8] px-4 py-2 text-xs font-bold text-[#1352B8] dark:text-blue-300 transition shrink-0"
                    >
                        <span>Buka di Direktori Data NPP</span>
                        <span aria-hidden="true">&rarr;</span>
                    </Link>
                </div>

                <!-- Kabupaten Summary (Default) -->
                <template v-else>
                    <div class="space-y-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="inline-flex items-center rounded-full bg-teal-50 dark:bg-teal-950/60 px-2.5 py-0.5 text-[11px] font-bold text-teal-700 dark:text-teal-300">
                                    Semua Wilayah &middot; {{ kecamatans.length }} Kecamatan
                                </div>
                                <h3 class="mt-2 text-xl font-extrabold text-[#082558] dark:text-white leading-tight">
                                    Kabupaten Magelang
                                </h3>
                                <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                                    {{ formatNumber(filteredLibraryPoints.length) }} titik berkoordinat tampil di peta
                                </p>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="text-2xl font-extrabold tabular-nums" :class="activeMetricConfig.legendText">
                                    {{ formatNumber(kabupatenTotals[selectedMetric]) }}
                                </div>
                                <div class="text-[11px] text-slate-500 dark:text-slate-400">
                                    {{ activeMetricConfig.label }}
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5">
                            <div class="rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700/70 p-3">
                                <div class="text-[11px] text-slate-500 dark:text-slate-400 font-medium">Total Unit</div>
                                <div class="mt-0.5 text-lg font-extrabold tabular-nums text-[#082558] dark:text-white">
                                    {{ formatNumber(kabupatenTotals.total) }}
                                </div>
                            </div>
                            <div class="rounded-xl bg-emerald-50/70 dark:bg-emerald-950/40 border border-emerald-200/60 dark:border-emerald-900/60 p-3">
                                <div class="text-[11px] text-emerald-700 dark:text-emerald-300 font-medium">Terverifikasi</div>
                                <div class="mt-0.5 text-lg font-extrabold tabular-nums text-emerald-700 dark:text-emerald-300">
                                    {{ formatNumber(kabupatenTotals.terverifikasi) }}
                                </div>
                            </div>
                            <div class="rounded-xl bg-teal-50/70 dark:bg-teal-950/40 border border-teal-200/60 dark:border-teal-900/60 p-3">
                                <div class="text-[11px] text-teal-700 dark:text-teal-300 font-medium">Sudah TPBIS</div>
                                <div class="mt-0.5 text-lg font-extrabold tabular-nums text-teal-700 dark:text-teal-300">
                                    {{ formatNumber(kabupatenTotals.tpbis) }}
                                </div>
                            </div>
                            <div class="rounded-xl bg-sky-50/70 dark:bg-sky-950/40 border border-sky-200/60 dark:border-sky-900/60 p-3">
                                <div class="text-[11px] text-sky-700 dark:text-sky-300 font-medium">Sudah Akreditasi</div>
                                <div class="mt-0.5 text-lg font-extrabold tabular-nums text-sky-700 dark:text-sky-300">
                                    {{ formatNumber(kabupatenTotals.akreditasi) }}
                                </div>
                            </div>
                        </div>

                        <Link
                            :href="route('data-npp.index')"
                            class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#1352B8] hover:bg-[#0B3B8C] px-4 py-2.5 text-xs font-bold text-white shadow-sm transition"
                        >
                            <span>Lihat Semua Data NPP</span>
                            <span aria-hidden="true">&rarr;</span>
                        </Link>
                    </div>

                    <!-- Top 5 Quick List -->
                    <div class="pt-4 border-t border-slate-200/80 dark:border-slate-800 space-y-2">
                        <div class="text-[11px] font-bold text-slate-500 dark:text-slate-400">
                            5 Kecamatan Tertinggi ({{ activeMetricConfig.label }})
                        </div>
                        <div class="space-y-1.5">
                            <button
                                v-for="(item, idx) in topFiveKecamatans"
                                :key="item.nama"
                                type="button"
                                class="w-full flex items-center justify-between gap-2 rounded-xl px-3 py-2 text-xs transition text-left hover:bg-slate-50 dark:hover:bg-slate-800/60 text-slate-700 dark:text-slate-300"
                                @click="selectKecamatan(item.nama)"
                            >
                                <span class="flex items-center gap-2 min-w-0">
                                    <span class="inline-flex size-5 shrink-0 items-center justify-center rounded-full bg-slate-200/80 dark:bg-slate-700 text-[10px] font-bold text-slate-700 dark:text-slate-200">
                                        {{ idx + 1 }}
                                    </span>
                                    <span class="font-semibold truncate">{{ formatKecamatanName(item.nama) }}</span>
                                </span>
                                <span class="font-extrabold tabular-nums shrink-0">{{ formatNumber(item[selectedMetric]) }}</span>
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <LibraryProfileModal
            :library="selectedLibraryDetail"
            @close="selectedLibraryDetail = null"
        />
    </section>
</template>

<style scoped>
.osm-dark-tiles :deep(.leaflet-tile-pane) {
    filter: invert(100%) hue-rotate(180deg) brightness(92%) contrast(90%);
}
</style>
