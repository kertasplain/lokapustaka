<?php

namespace Database\Factories;

use App\Enums\JenisPerpustakaan;
use App\Enums\StatusAkreditasi;
use App\Enums\StatusVerifikasi;
use App\Models\Kabupaten;
use App\Models\Perpustakaan;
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
        $kabupaten = Kabupaten::factory();

        return [
            'user_id' => User::factory()->mitra(),
            'kabupaten_id' => $kabupaten,
            'provinsi_id' => function (array $attributes) {
                $kabupatenId = $attributes['kabupaten_id'];

                return Kabupaten::query()->findOrFail($kabupatenId)->provinsi_id;
            },
            'npp' => fake()->unique()->numerify('################'),
            'nama' => 'Perpustakaan '.fake()->company(),
            'jenis_perpustakaan' => fake()->randomElement(JenisPerpustakaan::values()),
            'status_kelembagaan' => fake()->randomElement(['Negeri', 'Swasta', 'Komunitas']),
            'alamat' => fake()->streetAddress(),
            'kecamatan' => 'Kecamatan '.fake()->citySuffix(),
            'desa' => 'Desa '.fake()->lastName(),
            'latitude' => fake()->latitude(-8.5, 5.5),
            'longitude' => fake()->longitude(95.0, 141.0),
            'jumlah_pustakawan' => fake()->numberBetween(1, 10),
            'jumlah_tenaga_teknis' => fake()->numberBetween(0, 8),
            'jumlah_judul_buku' => fake()->numberBetween(100, 5000),
            'jumlah_eksemplar_buku' => fake()->numberBetween(200, 10000),
            'jumlah_koleksi_digital' => fake()->numberBetween(0, 500),
            'luas_gedung' => fake()->randomFloat(2, 36, 1500),
            'jumlah_pengunjung_bulanan' => fake()->numberBetween(50, 2000),
            'status_akreditasi' => fake()->randomElement(StatusAkreditasi::values()),
            'jam_operasional' => 'Senin - Jumat, 08:00 - 16:00',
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

    public function revision(?string $catatan = 'Dokumen SK belum terbaca jelas.'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StatusVerifikasi::Revision,
            'catatan_verifikasi' => $catatan,
            'verified_at' => null,
            'verified_by' => null,
        ]);
    }

    public function verified(?User $verifikator = null): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StatusVerifikasi::Verified,
            'catatan_verifikasi' => 'Data lengkap dan sesuai.',
            'verified_at' => now(),
            'verified_by' => $verifikator?->id ?? User::factory()->superadmin(),
        ]);
    }

    public function suspended(?string $catatan = 'Data ditangguhkan sementara untuk audit.'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StatusVerifikasi::Suspended,
            'catatan_verifikasi' => $catatan,
        ]);
    }
}
