<?php

namespace Database\Factories;
use App\Models\Peripheral;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Owner>
 */
class PeripheralFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */ 
    public function definition(): array
    {
        return [
            'type_id' => $this->faker->typeId(),
            'sn' => $this->faker->sn(),
            'brand_id' => $this->faker->brandId(),
            'osystem_id' => $this->faker->osystemId(),
            'processor_id' => $this->faker->processorId(),
            'scapacity_id' => $this->faker->scapacityId(),
            'rcapacity_id' => $this->faker->rcapacityId(),
            'created_by' => $this->faker->createdBy(),

        ];
    }
}
