<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Subscriber>
 */
class SubscriberFactory extends Factory
{
    protected $model = \App\Models\Subscriber::class;

    public function definition(): array
    {
        return [
            'branch_id' => null,
            'name' => $this->faker->name(),
            'phone' => $this->faker->numerify('07########'),
            'status' => 'active',
            'auto_renew_consent' => false,
        ];
    }
}