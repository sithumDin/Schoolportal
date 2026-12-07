<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\Grade;
use Illuminate\Database\Eloquent\Factories\Factory;

class SchoolClassFactory extends Factory
{
    public function definition(): array
    {
        $division = $this->faker->unique()->lexify('??');

        return [
            'academic_year_id' => fn () => AcademicYear::current()?->id ?? AcademicYear::factory()->create()->id,
            'grade_id' => fn () => Grade::firstOrCreate(['number' => 10], ['level' => 'ol'])->id,
            'division' => $division,
            'display_name' => '10-'.$division,
        ];
    }
}
