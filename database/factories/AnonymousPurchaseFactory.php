<?php

namespace Database\Factories;

use App\Models\AnonymousPurchase;
use App\Models\Content;
use App\Models\Collection;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class AnonymousPurchaseFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = AnonymousPurchase::class;
    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'id' => $this->faker->unique()->uuid,
            'email' =>$this->faker->safeEmail,
            'access_token'=> Str::random(10) . date('Ymd'),
            'anonymous_purchaseable_type'=>'content',
            'anonymous_purchaseable_id'=>Content::factory(),
        ];
    }

    public function collection()
    {
        return $this->state(function (array $attributes) {
            return [
                'anonymous_purchaseable_type' => 'collection',
                'anonymous_purchaseable_id' => Collection::factory(),
            ];
        });
    }
}
