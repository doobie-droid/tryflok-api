<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\User;

class MessageChannelFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'id' => $this->faker->unique()->uuid,
            'group_channel_id' => 1234567,
            'group_name' => $this->faker->unique()->sentence(3),
            'provider' => $this->faker->randomElement(['telegram']),
            'type' => $this->faker->randomElement(['group', 'channel']),
            'user_id' => User::factory(),
        ];
    }
}
