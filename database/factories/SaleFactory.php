<?php

namespace Database\Factories;

use App\Models\Sale;
use App\Models\Location;
use App\Models\Customer;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

class SaleFactory extends Factory
{
    protected $model = Sale::class;

    public function definition(): array
    {
        return [
            'location_id' => Location::factory(),
            'sale_number' => 'SALE-' . now()->format('Ymd') . '-' . str_pad($this->faker->unique()->numberBetween(1, 9999), 4, '0', STR_PAD_LEFT),
            'sale_date' => $this->faker->dateTimeBetween('-30 days', 'now'),
            'customer_id' => Customer::factory(),
            'employee_id' => Employee::factory(),
            'table_number' => $this->faker->optional()->numberBetween(1, 20),
            'status' => $this->faker->randomElement(['pending', 'completed', 'cancelled']),
            'subtotal' => $this->faker->randomFloat(2, 100, 5000),
            'discount_amount' => $this->faker->randomFloat(2, 0, 500),
            'discount_type' => $this->faker->randomElement(['percentage', 'fixed', null]),
            'tax_amount' => $this->faker->randomFloat(2, 10, 500),
            'total' => $this->faker->randomFloat(2, 100, 5500),
            'payment_status' => $this->faker->randomElement(['pending', 'partial', 'paid']),
            'notes' => $this->faker->optional()->sentence(),
            'created_by' => 1,
        ];
    }
}




