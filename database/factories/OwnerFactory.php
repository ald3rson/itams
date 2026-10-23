<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Owner>
 */
class OwnerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'bureau' => $this->faker->bureau(),
            'division' => $this->faker->division(),
            'email' => $this->faker->email(),
            'created_by' => $this->faker->created_by(),
            'relation_type' => $this->faker->randomElement(),
        ];
    }
}
