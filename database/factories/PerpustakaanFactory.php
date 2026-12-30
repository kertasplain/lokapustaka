<?php

namespace Database\Factories;

use App\Enums\JenisPerpustakaan;
use App\Enums\StatusAkreditasi;
use App\Enums\StatusVerifikasi;
use App\Models\Kabupaten;
use App\Models\Perpustakaan;
use App\Models\Provinsi;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Perpustakaan>
 */
class PerpustakaanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $resolveKabupaten = static function (): Kabupaten {
            $existing = Kabupaten::query()->where('kode', '3308')->first();

            if ($existing) {
                return $existing;
            }

            $provinsi = Provinsi::firstOrCreate(
                ['kode' => '33'],
                ['nama' => 'JAWA TENGAH'],
            );

            return Kabupaten::firstOrCreate(
                ['kode' => '3308'],
                [
                    'provinsi_id' => $provinsi->id,
                    'nama' => 'KABUPATEN MAGELANG',
                    'tipe' => 'kabupaten',
                ],
            );
        };

        return [
            'user_id' => User::factory()->mitra(),
            'kabupaten_id' => fn (): int => $resolveKabupaten()->id,
            'provinsi_id' => fn (array $attributes): int => Kabupaten::query()
                ->findOrFail($attributes['kabupaten_id'])
                ->provinsi_id,
            'npp' => fake()->unique()->numerify('3308############'),
            'nama' => mb_strtoupper('PERPUSTAKAAN '.fake()->company(), 'UTF-8'),
            'jenis_perpustakaan' => fake()->randomElement(JenisPerpustakaan::values()),
            'status_kelembagaan' => fake()->randomElement(['NEGERI', 'SWASTA', 'KOMUNITAS']),
            'nama_pengelola' => mb_strtoupper(fake()->name(), 'UTF-8'),
            'kontak_pengelola' => fake()->numerify('08##########'),
            'email_pengelola' => fake()->safeEmail(),
            'alamat' => mb_strtoupper(fake()->streetAddress(), 'UTF-8'),
            'kecamatan' => 'MUNGKID',
            'desa' => 'SAWITAN',
            'latitude' => fake()->latitude(-7.7, -7.3),
            'longitude' => fake()->longitude(110.1, 110.4),
            'jumlah_pustakawan' => fake()->numberBetween(1, 10),
            'jumlah_tenaga_teknis' => fake()->numberBetween(0, 8),
            'jumlah_judul_buku' => fake()->numberBetween(100, 5000),
            'jumlah_eksemplar_buku' => fake()->numberBetween(200, 10000),
            'jumlah_koleksi_digital' => fake()->numberBetween(0, 500),
            'jumlah_anggota' => fake()->numberBetween(10, 1200),
            'luas_gedung' => fake()->randomFloat(2, 36, 1500),
            'jumlah_pengunjung_bulanan' => fake()->numberBetween(50, 2000),
            'status_akreditasi' => fake()->randomElement(StatusAkreditasi::values()),
            'badge_tpbis' => false,
            'tahun_tpbis' => null,
            'badge_akreditasi' => false,
            'tahun_akreditasi' => null,
            'badge_catatan' => null,
            'badge_updated_at' => null,
            'badge_updated_by' => null,
            'jam_operasional' => 'SENIN - JUMAT, 08:00 - 16:00',
            'dokumen_sk_path' => null,
            'status' => StatusVerifikasi::Draft,
            'catatan_verifikasi' => null,
            'verified_at' => null,
            'verified_by' => null,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StatusVerifikasi::Draft,
            'verified_at' => null,
            'verified_by' => null,
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StatusVerifikasi::Pending,
            'verified_at' => null,
            'verified_by' => null,
        ]);
    }

    public function revision(?string $catatan = 'DOKUMEN SK BELUM TERBACA JELAS.'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StatusVerifikasi::Revision,
            'catatan_verifikasi' => $catatan !== null ? mb_strtoupper($catatan, 'UTF-8') : null,
            'verified_at' => null,
            'verified_by' => null,
        ]);
    }

    public function verified(?User $verifikator = null): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StatusVerifikasi::Verified,
            'catatan_verifikasi' => 'DATA LENGKAP DAN SESUAI.',
            'verified_at' => now(),
            'verified_by' => $verifikator?->id ?? User::factory()->superadmin(),
        ]);
    }

    public function suspended(?string $catatan = 'DATA DITANGGUHKAN SEMENTARA UNTUK AUDIT.'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StatusVerifikasi::Suspended,
            'catatan_verifikasi' => $catatan !== null ? mb_strtoupper($catatan, 'UTF-8') : null,
        ]);
    }
}
