<?php

namespace Database\Factories;

use App\Enums\RewardType;
use App\Models\Goal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Goal>
 */
class GoalFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => 'Learn Laravel',
            'type' => RewardType::Points,
            'target' => 300,
            'starts_on' => today(),
            'ends_on' => today()->addDays(89),
        ];
    }
}
