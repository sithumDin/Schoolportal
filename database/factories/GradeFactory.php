<?php

namespace Database\Factories;

use App\Models\Grade;
use Illuminate\Database\Eloquent\Factories\Factory;

class GradeFactory extends Factory
{
    public function definition(): array
    {
        $number = $this->faker->unique()->numberBetween(6, 13);

        return ['number' => $number, 'level' => Grade::levelFor($number)];
    }
}
