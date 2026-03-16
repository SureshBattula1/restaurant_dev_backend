<?php

namespace Tests\Feature;

use App\Models\Person;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Requires database migrations to complete successfully (MySQL recommended for full migration support).
 */
class SupplierControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_can_create_supplier_with_whatsapp_number(): void
    {
        $response = $this->actingAs($this->user)->postJson('/api/purchase/suppliers', [
            'first_name' => 'John',
            'last_name' => 'Supplier',
            'email' => 'john@supplier.com',
            'phone' => '9876543210',
            'whatsapp_number' => '919876543210',
            'company_name' => 'Test Co',
        ]);

        $response->assertStatus(201);
        $response->assertJsonStructure(['supplier' => ['id', 'supplier_code', 'person']]);
        $this->assertDatabaseHas('people', ['first_name' => 'John', 'whatsapp_number' => '919876543210']);
    }

    public function test_can_update_supplier_whatsapp_number(): void
    {
        $person = Person::factory()->create(['whatsapp_number' => null]);
        $supplier = Supplier::factory()->create(['person_id' => $person->id]);

        $response = $this->actingAs($this->user)->putJson("/api/purchase/suppliers/{$supplier->id}", [
            'whatsapp_number' => '919999999999',
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('people', ['id' => $person->id, 'whatsapp_number' => '919999999999']);
    }

    public function test_can_show_supplier(): void
    {
        $supplier = Supplier::factory()->create();

        $response = $this->actingAs($this->user)->getJson("/api/purchase/suppliers/{$supplier->id}");

        $response->assertStatus(200);
        $response->assertJsonPath('id', $supplier->id);
    }
}
