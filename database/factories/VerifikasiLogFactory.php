<?php

namespace Database\Factories;

use App\Enums\StatusVerifikasi;
use App\Models\Perpustakaan;
use App\Models\User;
use App\Models\VerifikasiLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VerifikasiLog>
 */
class VerifikasiLogFactory extends Factory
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
            'verifikator_id' => User::factory()->adminBidangPerpustakaan(),
            'status_sebelumnya' => StatusVerifikasi::Pending,
            'status_sesudahnya' => StatusVerifikasi::Verified,
            'catatan' => fake()->sentence(),
        ];
    }
}
