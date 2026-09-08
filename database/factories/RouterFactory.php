<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Router>
 */
class RouterFactory extends Factory
{
    protected $model = \App\Models\Router::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->words(2, true),
            'vendor' => 'mikrotik',
            'ip_address' => $this->faker->ipv4(),
            'api_port' => 8728,
            'api_ssl' => false,
            'username' => 'admin',
            'password' => 'admin',
            'status' => 'unknown',
        ];
    }
}