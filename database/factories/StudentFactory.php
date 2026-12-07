<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class StudentFactory extends Factory
{
    public function definition(): array
    {
        $name = $this->faker->name();

        return [
            'admission_no' => (string) $this->faker->unique()->numberBetween(1000, 999999),
            'name' => $name,
            'name_with_initials' => $name,
            'gender' => $this->faker->randomElement(['M', 'F']),
        ];
    }
}
