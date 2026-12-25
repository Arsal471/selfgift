<?php

namespace Database\Factories;

use App\Models\Gift;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Gift>
 */
class GiftFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'note' => fake()->sentence(4),
            'given_on' => today(),
            'for_date' => today()->addDay(),
        ];
    }

    public function arrived(): static
    {
        return $this->state(fn () => ['given_on' => today()->subDay(), 'for_date' => today()]);
    }
}
