<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class AcademicYearFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => (string) $this->faker->unique()->numberBetween(2000, 2100),
            'start_date' => today()->subMonths(6)->startOfMonth(),
            'end_date' => today()->addMonths(6)->endOfMonth(),
            'is_current' => true,
        ];
    }
}
