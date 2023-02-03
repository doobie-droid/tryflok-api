<?php

namespace Database\Factories;

use App\Models\Configuration;
use Illuminate\Database\Eloquent\Factories\Factory;

class ConfigurationFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Configuration::class;

    /**
     * /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'id' => $this->faker->unique()->uuid,
            'name' => $this->faker->unique()->word,
            'value' => $this->faker->randomFloat(200, 5, 1000),
        ];
    }

    public function naira_to_dollar()
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => 'exchange_rate',
                'name' => 'naira_to_dollar',
                'value' => 700.5345
            ];
        });
    }
}
