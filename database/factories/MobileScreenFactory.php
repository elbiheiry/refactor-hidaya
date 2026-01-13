<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class MobileScreenFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => $this->faker->word(),
            'destination' => $this->faker->word(),
        ];
    }
}
