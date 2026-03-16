<?php

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

class LocationFactory extends Factory
{
    protected $model = Location::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->company() . ' Branch',
            'code' => strtoupper($this->faker->unique()->lexify('??')),
            'address' => $this->faker->address(),
            'status' => 'active',
        ];
    }
}
