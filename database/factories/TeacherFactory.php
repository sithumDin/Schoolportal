<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Enums\TeacherStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

class TeacherFactory extends Factory
{
    public function definition(): array
    {
        $name = $this->faker->name();

        return [
            'name' => $name,
            'name_with_initials' => $name,
            'nic' => $this->faker->unique()->numerify('19##########'),
            'teacher_no' => $this->faker->unique()->numerify('T#####'),
            'phone' => $this->faker->numerify('07########'),
            'email' => $this->faker->unique()->safeEmail(),
            'password' => 'password123',
            'role' => Role::Teacher,
            'status' => TeacherStatus::Active,
            'locale' => 'si',
        ];
    }

    public function admin(): static
    {
        return $this->state(['role' => Role::Admin]);
    }

    public function viewer(): static
    {
        return $this->state(['role' => Role::Viewer]);
    }

    public function notRegistered(): static
    {
        return $this->state(['status' => TeacherStatus::NotRegistered, 'password' => null, 'email' => null, 'phone' => null]);
    }
}
