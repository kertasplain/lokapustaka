<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class MagelangGeoService
{
    public const PUBLIC_RELATIVE_PATH = 'geojson/magelang.geojson';

    public const NOMINATIM_URL = 'https://nominatim.openstreetmap.org/search?q=Kabupaten+Magelang,Jawa+Tengah&format=geojson&polygon_geojson=1';

    public const KEMENDAGRI_KEC_JATENG_URL = 'https://raw.githubusercontent.com/cahyadsn/wilayah_boundaries/main/db/kec/wilayah_boundaries_kec_33.sql';

    public const OVERPASS_URL = 'https://overpass-api.de/api/interpreter';

    private const USER_AGENT = 'Lokapustaka-DISPUSPA-Magelang/1.0';

    /**
     * Unduh data OSM sekali lalu simpan sebagai file GeoJSON statis.
     *
     * @return array{path: string, bytes: int, kabupaten_count: int, kecamatan_count: int, library_count: int, generated_at: string}
     */
    public function downloadToPath(string $absolutePath): array
    {
        $collection = $this->fetchFeatureCollection();
        $features = $collection['features'] ?? [];

        if ($features === []) {
            throw new RuntimeException('Gagal mengunduh data GeoJSON Kabupaten Magelang dari Nominatim/Overpass.');
        }

        File::ensureDirectoryExists(dirname($absolutePath));

        $encoded = json_encode($collection, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (! is_string($encoded)) {
            throw new RuntimeException('Gagal mengenkode data GeoJSON.');
        }

        File::put($absolutePath, $encoded);

        $kabupatenCount = 0;
        $kecamatanCount = 0;
        $libraryCount = 0;

        foreach ($features as $feature) {
            match ($feature['properties']['layer'] ?? '') {
                'kabupaten' => $kabupatenCount++,
                'kecamatan' => $kecamatanCount++,
                'library' => $libraryCount++,
                default => null,
            };
        }

        return [
            'path' => $absolutePath,
            'bytes' => strlen($encoded),
            'kabupaten_count' => $kabupatenCount,
            'kecamatan_count' => $kecamatanCount,
            'library_count' => $libraryCount,
            'generated_at' => (string) ($collection['metadata']['generated_at'] ?? now()->toIso8601String()),
        ];
    }

    /**
     * Ambil seluruh poligon batas kabupaten, kecamatan, dan titik perpustakaan sebagai 1 FeatureCollection.
     *
     * @return array<string, mixed>
     */
    public function fetchFeatureCollection(): array
    {
        $raw = $this->fetchFromOsm();
        /** @var list<array<string, mixed>> $features */
        $features = [];

        if (! empty($raw['kabupaten']) && is_array($raw['kabupaten'])) {
            $kab = $raw['kabupaten'];
            $kab['properties'] = [
                'layer' => 'kabupaten',
                'osm_id' => isset($kab['properties']['osm_id']) ? (int) $kab['properties']['osm_id'] : null,
                'name' => 'Kabupaten Magelang',
                'display_name' => (string) ($kab['properties']['display_name'] ?? 'Kabupaten Magelang, Jawa Tengah, Indonesia'),
            ];
            $features[] = $kab;
        }

        foreach ($raw['kecamatans']['features'] ?? [] as $kecFeature) {
            $kecFeature['properties'] = array_merge($kecFeature['properties'] ?? [], [
                'layer' => 'kecamatan',
            ]);
            $features[] = $kecFeature;
        }

        foreach ($raw['libraries']['features'] ?? [] as $libFeature) {
            $libFeature['properties'] = array_merge($libFeature['properties'] ?? [], [
                'layer' => 'library',
            ]);
            $features[] = $libFeature;
        }

        return [
            'type' => 'FeatureCollection',
            'metadata' => [
                'source' => 'OpenStreetMap (Nominatim & Overpass API)',
                'generated_at' => now()->toIso8601String(),
            ],
            'features' => $features,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function fetchFromOsm(): array
    {
        $kabupatenFeature = null;
        $osmRelationId = null;

        try {
            $nomResponse = Http::withHeaders([
                'User-Agent' => self::USER_AGENT,
                'Accept' => 'application/json',
            ])
                ->timeout(20)
                ->get(self::NOMINATIM_URL);

            if ($nomResponse->successful()) {
                $nomData = $nomResponse->json();
                foreach ($nomData['features'] ?? [] as $feature) {
                    $geomType = (string) ($feature['geometry']['type'] ?? '');
                    if (! in_array($geomType, ['Polygon', 'MultiPolygon'], true)) {
                        continue;
                    }

                    $kabupatenFeature = $feature;
                    if (($feature['properties']['osm_type'] ?? '') === 'relation' && ! empty($feature['properties']['osm_id'])) {
                        $osmRelationId = (int) $feature['properties']['osm_id'];
                    }
                    break;
                }
            }
        } catch (Throwable) {
            // Tetap lanjut mencoba Overpass agar fitur lain tetap bisa diambil bila tersedia.
        }

        $kecamatanCollection = $this->emptyFeatureCollection();
        $libraryCollection = $this->emptyFeatureCollection();

        // 1. Prioritaskan batas 21 kecamatan lengkap dari Kemendagri (wilayah_boundaries)
        try {
            $sqlResponse = Http::withHeaders([
                'User-Agent' => self::USER_AGENT,
                'Accept' => 'text/plain',
            ])
                ->timeout(30)
                ->get(self::KEMENDAGRI_KEC_JATENG_URL);

            if ($sqlResponse->successful()) {
                $kecamatanCollection = $this->parseKemendagriKecamatanSql($sqlResponse->body(), '33.08.');
            }
        } catch (Throwable) {
            // Fallback ke poligon Overpass bila unduhan Kemendagri gagal.
        }

        // 2. Ambil titik perpustakaan (dan fallback kecamatan jika diperlukan) dari Overpass API
        try {
            $query = $this->buildOverpassQuery($osmRelationId);
            $overpassResponse = Http::asForm()
                ->withHeaders([
                    'User-Agent' => self::USER_AGENT,
                    'Accept' => 'application/json',
                ])
                ->timeout(30)
                ->post(self::OVERPASS_URL, [
                    'data' => $query,
                ]);

            if ($overpassResponse->successful()) {
                $overpassJson = $overpassResponse->json();
                if (is_array($overpassJson)) {
                    [$overpassKecamatans, $libraryCollection] = $this->convertOverpassToGeoJson($overpassJson);
                    if (empty($kecamatanCollection['features'])) {
                        $kecamatanCollection = $overpassKecamatans;
                    }
                }
            }
        } catch (Throwable) {
            // Error ditangani oleh downloadToPath bila seluruh fitur kosong.
        }

        return [
            'kabupaten' => $kabupatenFeature,
            'kecamatans' => $kecamatanCollection,
            'libraries' => $libraryCollection,
        ];
    }

    /**
     * Parse SQL wilayah_boundaries tingkat kecamatan Kemendagri menjadi GeoJSON FeatureCollection standar [lon, lat].
     *
     * @return array<string, mixed>
     */
    public function parseKemendagriKecamatanSql(string $sql, string $kabupatenPrefix = '33.08.'): array
    {
        $pattern = "/\(\s*'(".preg_quote($kabupatenPrefix, '/')."\\d{2})'\s*,\s*'([^']+)'\s*,\s*(-?\\d+(?:\\.\\d+)?)\s*,\s*(-?\\d+(?:\\.\\d+)?)\s*,\s*'(\\[.*?\\])'\s*\)/s";

        if (! preg_match_all($pattern, $sql, $matches, PREG_SET_ORDER)) {
            return $this->emptyFeatureCollection();
        }

        /** @var list<array<string, mixed>> $features */
        $features = [];

        foreach ($matches as $match) {
            $kode = $match[1];
            $nama = trim(str_replace("''", "'", $match[2]));
            $centroidLat = (float) $match[3];
            $centroidLon = (float) $match[4];
            $rawCoords = json_decode($match[5], true);

            if (! is_array($rawCoords) || $rawCoords === []) {
                continue;
            }

            $isMultiPolygon = isset($rawCoords[0][0][0]) && is_array($rawCoords[0][0][0]);

            if ($isMultiPolygon) {
                $polygons = [];
                foreach ($rawCoords as $polygon) {
                    if (! is_array($polygon)) {
                        continue;
                    }
                    $convertedRings = [];
                    foreach ($polygon as $ring) {
                        $converted = $this->convertLatLonRingToGeoJson($ring);
                        if ($converted !== []) {
                            $convertedRings[] = $converted;
                        }
                    }
                    if ($convertedRings !== []) {
                        $polygons[] = $convertedRings;
                    }
                }

                if ($polygons === []) {
                    continue;
                }

                $geometry = [
                    'type' => 'MultiPolygon',
                    'coordinates' => $polygons,
                ];
            } else {
                $convertedRings = [];
                foreach ($rawCoords as $ring) {
                    $converted = $this->convertLatLonRingToGeoJson($ring);
                    if ($converted !== []) {
                        $convertedRings[] = $converted;
                    }
                }

                if ($convertedRings === []) {
                    continue;
                }

                $geometry = [
                    'type' => 'Polygon',
                    'coordinates' => $convertedRings,
                ];
            }

            $features[] = [
                'type' => 'Feature',
                'properties' => [
                    'layer' => 'kecamatan',
                    'kode' => $kode,
                    'name' => $nama,
                    'centroid' => [$centroidLat, $centroidLon],
                    'source' => 'kemendagri',
                ],
                'geometry' => $geometry,
            ];
        }

        return [
            'type' => 'FeatureCollection',
            'features' => $features,
        ];
    }

    /**
     * Balik pasangan koordinat [lat, lon] ke standar GeoJSON [lon, lat] dan pastikan ring tertutup.
     *
     * @param  mixed  $ring
     * @return list<array{0: float, 1: float}>
     */
    private function convertLatLonRingToGeoJson($ring): array
    {
        if (! is_array($ring)) {
            return [];
        }

        $coords = [];
        foreach ($ring as $point) {
            if (! is_array($point) || count($point) < 2) {
                continue;
            }
            $coords[] = [(float) $point[1], (float) $point[0]];
        }

        if (count($coords) < 3) {
            return [];
        }

        $first = $coords[0];
        $last = $coords[count($coords) - 1];
        if ($first[0] !== $last[0] || $first[1] !== $last[1]) {
            $coords[] = $first;
        }

        return $coords;
    }

    public function buildOverpassQuery(?int $osmRelationId = null): string
    {
        if ($osmRelationId !== null && $osmRelationId > 0) {
            return "[out:json][timeout:25];\n"
                ."rel({$osmRelationId});\n"
                ."map_to_area->.searchArea;\n"
                ."(\n"
                ."  relation[\"admin_level\"=\"6\"](area.searchArea);\n"
                ."  node[\"amenity\"=\"library\"](area.searchArea);\n"
                .");\n"
                ."out body;\n"
                .">;\n"
                .'out skel qt;';
        }

        return "[out:json][timeout:25];\n"
            ."area[\"name\"~\"^(Kabupaten )?Magelang$\"][\"admin_level\"=\"5\"]->.searchArea;\n"
            ."(\n"
            ."  relation[\"admin_level\"=\"6\"](area.searchArea);\n"
            ."  node[\"amenity\"=\"library\"](area.searchArea);\n"
            .");\n"
            ."out body;\n"
            .">;\n"
            .'out skel qt;';
    }

    /**
     * @param  array<string, mixed>  $overpassJson
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    public function convertOverpassToGeoJson(array $overpassJson): array
    {
        $elements = $overpassJson['elements'] ?? [];

        /** @var array<int, array{0: float, 1: float}> $nodes */
        $nodes = [];
        /** @var array<int, list<int>> $ways */
        $ways = [];
        /** @var list<array<string, mixed>> $kecRelations */
        $kecRelations = [];
        /** @var list<array<string, mixed>> $libraryFeatures */
        $libraryFeatures = [];

        foreach ($elements as $el) {
            $type = $el['type'] ?? '';
            $id = (int) ($el['id'] ?? 0);

            if ($type === 'node') {
                if (isset($el['lon'], $el['lat'])) {
                    $nodes[$id] = [(float) $el['lon'], (float) $el['lat']];
                }

                $tags = $el['tags'] ?? [];
                if (($tags['amenity'] ?? '') === 'library' && isset($el['lon'], $el['lat'])) {
                    $addressParts = array_filter([
                        $tags['addr:street'] ?? null,
                        $tags['addr:housenumber'] ?? null,
                        $tags['addr:city'] ?? null,
                    ]);

                    $libraryFeatures[] = [
                        'type' => 'Feature',
                        'properties' => [
                            'osm_id' => $id,
                            'name' => (string) ($tags['name'] ?? 'Perpustakaan'),
                            'operator' => isset($tags['operator']) ? (string) $tags['operator'] : null,
                            'alamat' => $addressParts !== [] ? implode(' ', $addressParts) : null,
                            'website' => isset($tags['website']) ? (string) $tags['website'] : null,
                        ],
                        'geometry' => [
                            'type' => 'Point',
                            'coordinates' => [(float) $el['lon'], (float) $el['lat']],
                        ],
                    ];
                }
            } elseif ($type === 'way') {
                if (! empty($el['nodes']) && is_array($el['nodes'])) {
                    $ways[$id] = array_map('intval', $el['nodes']);
                }
            } elseif ($type === 'relation') {
                $tags = $el['tags'] ?? [];
                if ((string) ($tags['admin_level'] ?? '') === '6' && ! empty($tags['name'])) {
                    $kecRelations[] = $el;
                }
            }
        }

        /** @var list<array<string, mixed>> $kecamatanFeatures */
        $kecamatanFeatures = [];

        foreach ($kecRelations as $relation) {
            $tags = $relation['tags'] ?? [];
            $outerNodeLists = [];

            foreach ($relation['members'] ?? [] as $member) {
                if (($member['type'] ?? '') !== 'way') {
                    continue;
                }

                $role = (string) ($member['role'] ?? '');
                if ($role !== '' && $role !== 'outer') {
                    continue;
                }

                $wayId = (int) ($member['ref'] ?? 0);
                if (isset($ways[$wayId]) && count($ways[$wayId]) >= 2) {
                    $outerNodeLists[] = $ways[$wayId];
                }
            }

            $rings = $this->stitchWaysToRings($outerNodeLists, $nodes);
            if ($rings === []) {
                continue;
            }

            $geometry = count($rings) === 1
                ? [
                    'type' => 'Polygon',
                    'coordinates' => [$rings[0]],
                ]
                : [
                    'type' => 'MultiPolygon',
                    'coordinates' => array_map(fn (array $ring): array => [$ring], $rings),
                ];

            $kecamatanFeatures[] = [
                'type' => 'Feature',
                'properties' => [
                    'osm_id' => (int) ($relation['id'] ?? 0),
                    'name' => (string) $tags['name'],
                    'admin_level' => (string) ($tags['admin_level'] ?? '6'),
                ],
                'geometry' => $geometry,
            ];
        }

        return [
            [
                'type' => 'FeatureCollection',
                'features' => $kecamatanFeatures,
            ],
            [
                'type' => 'FeatureCollection',
                'features' => $libraryFeatures,
            ],
        ];
    }

    /**
     * @param  list<list<int>>  $wayNodeLists
     * @param  array<int, array{0: float, 1: float}>  $nodes
     * @return list<list<array{0: float, 1: float}>>
     */
    private function stitchWaysToRings(array $wayNodeLists, array $nodes): array
    {
        $segments = array_values($wayNodeLists);
        $rings = [];

        while ($segments !== []) {
            $current = array_shift($segments);

            while (count($current) >= 2 && $current[0] !== $current[count($current) - 1]) {
                $tail = $current[count($current) - 1];
                $matchedIndex = null;
                $reverse = false;

                foreach ($segments as $idx => $candidate) {
                    $candStart = $candidate[0];
                    $candEnd = $candidate[count($candidate) - 1];

                    if ($candStart === $tail) {
                        $matchedIndex = $idx;
                        $reverse = false;
                        break;
                    }

                    if ($candEnd === $tail) {
                        $matchedIndex = $idx;
                        $reverse = true;
                        break;
                    }
                }

                if ($matchedIndex === null) {
                    break;
                }

                $nextSegment = $segments[$matchedIndex];
                array_splice($segments, $matchedIndex, 1);

                if ($reverse) {
                    $nextSegment = array_reverse($nextSegment);
                }

                array_shift($nextSegment);
                $current = array_merge($current, $nextSegment);
            }

            if (count($current) < 4) {
                continue;
            }

            if ($current[0] !== $current[count($current) - 1]) {
                $current[] = $current[0];
            }

            $coords = [];
            foreach ($current as $nodeId) {
                if (isset($nodes[$nodeId])) {
                    $coords[] = $nodes[$nodeId];
                }
            }

            if (count($coords) >= 4) {
                $first = $coords[0];
                $last = $coords[count($coords) - 1];
                if ($first[0] !== $last[0] || $first[1] !== $last[1]) {
                    $coords[] = $first;
                }
                $rings[] = $coords;
            }
        }

        return $rings;
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyFeatureCollection(): array
    {
        return [
            'type' => 'FeatureCollection',
            'features' => [],
        ];
    }
}
