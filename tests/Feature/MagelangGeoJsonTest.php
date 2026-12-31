<?php

use App\Services\MagelangGeoService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

test('download command writes static geojson with nominatim kabupaten kemendagri 21-kecamatan format and overpass libraries', function () {
    $sampleSql = <<<'SQL'
INSERT INTO wilayah_boundaries_kec (`kode`,`nama`,`lat`,`lng`,`path`) VALUES
    ('33.08.08','Muntilan',-7.5925,110.2708,'[[[[-7.61,110.24],[-7.61,110.29],[-7.56,110.29],[-7.61,110.24]]]]'),
    ('33.08.09','Mungkid',-7.5683,110.2461,'[[[-7.53,110.26],[-7.57,110.28],[-7.58,110.22],[-7.53,110.26]]]');
SQL;

    Http::fake([
        'nominatim.openstreetmap.org/*' => Http::response([
            'type' => 'FeatureCollection',
            'features' => [
                [
                    'type' => 'Feature',
                    'properties' => [
                        'osm_type' => 'relation',
                        'osm_id' => 9686814,
                        'display_name' => 'Magelang, Jawa Tengah, Indonesia',
                    ],
                    'geometry' => [
                        'type' => 'Polygon',
                        'coordinates' => [
                            [[110.1, -7.6], [110.4, -7.6], [110.4, -7.4], [110.1, -7.4], [110.1, -7.6]],
                        ],
                    ],
                ],
            ],
        ], 200),
        'raw.githubusercontent.com/*' => Http::response($sampleSql, 200),
        'overpass-api.de/*' => Http::response([
            'version' => 0.6,
            'elements' => [
                [
                    'type' => 'node',
                    'id' => 9251976371,
                    'lat' => -7.59,
                    'lon' => 110.28,
                    'tags' => [
                        'amenity' => 'library',
                        'name' => 'Perpustakaan Daerah Kabupaten Magelang',
                        'operator' => 'DISPUSPA',
                    ],
                ],
            ],
        ], 200),
    ]);

    $tempPath = storage_path('app/testing-magelang.geojson');
    File::delete($tempPath);

    try {
        $this->artisan('sitemo:download-magelang-geojson', ['--output' => $tempPath])
            ->assertSuccessful();

        expect(File::exists($tempPath))->toBeTrue();
        $data = json_decode(File::get($tempPath), true);

        expect($data['type'])->toBe('FeatureCollection');
        $layers = collect($data['features'])->groupBy(fn (array $f) => $f['properties']['layer'] ?? '');

        expect($layers->get('kabupaten'))->toHaveCount(1);
        expect($layers->get('kecamatan'))->toHaveCount(2);
        expect($layers->get('library'))->toHaveCount(1);

        $muntilan = $layers->get('kecamatan')->firstWhere('properties.name', 'Muntilan');
        $mungkid = $layers->get('kecamatan')->firstWhere('properties.name', 'Mungkid');

        expect($muntilan['geometry']['type'])->toBe('MultiPolygon');
        expect($mungkid['geometry']['type'])->toBe('Polygon');
        // Ensure coordinates were swapped from [lat, lon] to GeoJSON [lon, lat]
        expect($mungkid['geometry']['coordinates'][0][0])->toBe([110.26, -7.53]);
    } finally {
        File::delete($tempPath);
    }
});

test('static public magelang geojson file contains kabupaten boundary and all 21 kecamatans', function () {
    $path = public_path(MagelangGeoService::PUBLIC_RELATIVE_PATH);

    expect(File::exists($path))->toBeTrue();
    $data = json_decode(File::get($path), true);

    expect($data)->toBeArray();
    expect($data['type'])->toBe('FeatureCollection');
    $layers = collect($data['features'])->groupBy(fn (array $f) => $f['properties']['layer'] ?? '');

    expect($layers->get('kabupaten'))->toHaveCount(1);
    expect($layers->get('kecamatan'))->toHaveCount(21);

    $names = $layers->get('kecamatan')->pluck('properties.name')->all();
    expect($names)->toContain('Mungkid', 'Borobudur', 'Kaliangkrik', 'Muntilan', 'Secang', 'Grabag', 'Salaman', 'Ngablak');

    foreach ($layers->get('kecamatan') as $kec) {
        $coord = $kec['geometry']['type'] === 'MultiPolygon'
            ? $kec['geometry']['coordinates'][0][0][0]
            : $kec['geometry']['coordinates'][0][0];

        expect($coord[0])->toBeGreaterThan(109.9)->toBeLessThan(110.6);
        expect($coord[1])->toBeGreaterThan(-7.8)->toBeLessThan(-7.2);
    }
});
