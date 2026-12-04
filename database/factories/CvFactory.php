<?php

namespace Database\Factories;

use App\Models\Cv;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Cv>
 */
class CvFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * Each CV belongs to its own candidate. The path points at the private disk.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->candidate(),
            'path' => 'cvs/'.Str::uuid().'.pdf',
            'original_name' => fake()->lexify('cv-????').'.pdf',
            'size' => fake()->numberBetween(20_000, 2_000_000),
        ];
    }
}
