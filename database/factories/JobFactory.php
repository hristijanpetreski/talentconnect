<?php

namespace Database\Factories;

use App\Enums\EmploymentType;
use App\Models\Job;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Arr;

/**
 * @extends Factory<Job>
 */
class JobFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * Jobs are open unless a state says otherwise. The owner is an employer.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->employer(),
            'title' => fake()->jobTitle(),
            'description' => fake()->paragraphs(2, true),
            'location' => fake()->randomElement(['Skopje', 'Bitola', 'Ohrid', 'Tetovo', 'Remote']),
            'category' => fake()->randomElement(Arr::wrap(config('talentconnect.categories'))),
            'employment_type' => fake()->randomElement(EmploymentType::cases()),
            'salary' => fake()->boolean() ? '40.000–60.000 MKD' : null,
            'views' => 0,
            'closed_at' => null,
        ];
    }

    /**
     * Indicate that the job is on the public board.
     */
    public function open(): static
    {
        return $this->state(fn (array $attributes): array => [
            'closed_at' => null,
            'deleted_at' => null,
        ]);
    }

    /**
     * Indicate that the employer has closed the job.
     *
     * A closed job is hidden from the board and is not archived.
     */
    public function closed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'closed_at' => now(),
            'deleted_at' => null,
        ]);
    }

    /**
     * Indicate that the job is archived.
     *
     * Archive is a soft delete. `closed_at` is left as it is, so an open or
     * a closed job can be archived.
     */
    public function archived(): static
    {
        return $this->state(fn (array $attributes): array => [
            'deleted_at' => now(),
        ]);
    }
}
