<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\MessageChannel;
use App\Models\User;

class MessageChannelMemberSubscriptionFactory extends Factory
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
            'email' => $this->faker->unique()->safeEmail,
            'amount' => 1,
            'status' => 'active',
            'start' => now(),
            'end' => now()->addMonth(),
            'auto_renew' => 1,
        ];
    }

    public function flutterwave()
    {
        return $this->state(function (array $attributes) {
            return [
                'card_token' => '123456789',
                'provider' => 'flutterwave',
            ];
        });
    }

    public function stripe()
    {
        return $this->state(function (array $attributes) {
            return [
                'customer_id' => 'CUS123456789',
                'provider' => 'stripe',
            ];
        });
    }

    public function wallet()
    {
        return $this->state(function (array $attributes) {
            return [
                'flok_user_id' => User::factory(),
                'provider' => 'wallet'
            ];
        });
    }
}
