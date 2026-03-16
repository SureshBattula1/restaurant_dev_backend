<?php

namespace Database\Factories;

use App\Models\Person;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class SupplierFactory extends Factory
{
    protected $model = Supplier::class;

    public function definition(): array
    {
        return [
            'person_id' => Person::factory(),
            'supplier_code' => 'SUP-' . strtoupper(Str::random(8)),
            'company_name' => $this->faker->company(),
            'tax_id' => null,
            'payment_terms' => null,
            'whatsapp_number' => null,
            'balance' => 0,
            'status' => 'active',
        ];
    }
}
