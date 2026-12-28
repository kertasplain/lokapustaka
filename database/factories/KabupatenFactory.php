<?php

namespace Database\Factories;

use App\Models\Kabupaten;
use App\Models\Provinsi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Kabupaten>
 */
class KabupatenFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'provinsi_id' => Provinsi::factory(),
            'kode' => (string) fake()->unique()->numberBetween(1101, 9999),
            'nama' => fake()->unique()->city(),
            'tipe' => fake()->randomElement(['kabupaten', 'kota']),
        ];
    }
}
