<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use Illuminate\Database\Eloquent\Factories\Factory;

class TermFactory extends Factory
{
    public function definition(): array
    {
        return [
            'academic_year_id' => AcademicYear::factory(),
            'number' => 1,
            'name_si' => '1 වන වාරය',
            'name_en' => 'Term 1',
            'start_date' => today()->subMonths(2),
            'end_date' => today()->addMonth(),
            'is_open_for_marks' => true,
        ];
    }
}
