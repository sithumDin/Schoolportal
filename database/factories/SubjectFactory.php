<?php

namespace Database\Factories;

use App\Enums\SubjectType;
use Illuminate\Database\Eloquent\Factories\Factory;

class SubjectFactory extends Factory
{
    public function definition(): array
    {
        $name = $this->faker->unique()->word();

        return [
            'code' => strtoupper($this->faker->unique()->lexify('?????')),
            'name_si' => $name,
            'name_en' => ucfirst($name),
            'type' => SubjectType::Core,
        ];
    }
}
