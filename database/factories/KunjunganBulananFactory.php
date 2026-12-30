<?php

namespace Database\Factories;

use App\Models\KunjunganBulanan;
use App\Models\Perpustakaan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KunjunganBulanan>
 */
class KunjunganBulananFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'perpustakaan_id' => Perpustakaan::factory(),
            'user_id' => User::factory()->mitra(),
            'tahun' => (int) now()->year,
            'bulan' => (int) now()->month,
            'jumlah_kunjungan' => fake()->numberBetween(20, 1500),
            'jumlah_anggota_baru' => fake()->numberBetween(0, 80),
            'catatan' => null,
        ];
    }
}
