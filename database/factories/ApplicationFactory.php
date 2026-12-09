<?php

namespace Database\Factories;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Job;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Application>
 */
class ApplicationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * The default application is new and has not been withdrawn. `cv_path` and
     * `original_name` are the apply-time copy, not the candidate's current CV.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'job_id' => Job::factory(),
            'user_id' => User::factory()->candidate(),
            'cv_path' => 'applications/'.Str::uuid().'.pdf',
            'original_name' => fake()->lexify('cv-????').'.pdf',
            'cover_letter' => fake()->boolean() ? fake()->paragraph() : null,
            'status' => ApplicationStatus::New,
            'withdrawn_at' => null,
        ];
    }

    /**
     * Indicate that the employer has marked the application reviewed.
     */
    public function reviewed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ApplicationStatus::Reviewed,
        ]);
    }

    /**
     * Indicate that the employer has shortlisted the application.
     */
    public function shortlisted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ApplicationStatus::Shortlisted,
        ]);
    }

    /**
     * Indicate that the employer has rejected the application.
     */
    public function rejected(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ApplicationStatus::Rejected,
        ]);
    }

    /**
     * Indicate that the candidate has withdrawn the application.
     *
     * Withdrawal does not change `status`.
     */
    public function withdrawn(): static
    {
        return $this->state(fn (array $attributes): array => [
            'withdrawn_at' => now(),
        ]);
    }
}
