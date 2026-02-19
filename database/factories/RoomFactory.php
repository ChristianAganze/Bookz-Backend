<?php

namespace Database\Factories;

use App\Models\Hotel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Room>
 */
class RoomFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'hotel_id' => Hotel::factory(),
            'name' => 'Room ' . $this->faker->numberBetween(100, 999),
            'price_total' => $this->faker->randomFloat(2, 50000, 200000),
            'capacity' => 2,
            'status' => 'available',
        ];
    }
}
