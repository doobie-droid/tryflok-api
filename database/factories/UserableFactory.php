<?php

namespace Database\Factories;

use App\Models\Content;
use App\Models\User;
use App\Models\Userable;
use Illuminate\Database\Eloquent\Factories\Factory;

class UserableFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Userable::class;
    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'id' => $this->faker->unique()->uuid,
            'user_id' => User::factory(),
            'userable_type' => 'content',
            'userable_id' => Content::factory(),
            'status' => 'available',
        ];
    }
}
