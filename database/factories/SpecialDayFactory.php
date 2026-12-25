<?php

namespace Database\Factories;

use App\Models\SpecialDay;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SpecialDay>
 */
class SpecialDayFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => 'FYP defense',
            'date' => today()->addDays(30),
        ];
    }
}
