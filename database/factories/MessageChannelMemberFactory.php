<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\MessageChannel;

class MessageChannelMemberFactory extends Factory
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
            'message_channel_id' => MessageChannel::factory(),
            'channel_user_id' => 9898989898,
            'phone' => '+2348030000001',
            'name' => $this->faker->name,
            'email' => $this->faker->unique()->safeEmail,
            'is_admin' => 0,
            'is_active' => 1
        ];
    }
}
