<?php

namespace Tests\Feature;

use App\Mail\JobCardSummary;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class JobCardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $databases = collect(DB::select('PRAGMA database_list'))->pluck('name');
        if (! $databases->contains('tj_api')) {
            DB::statement("ATTACH DATABASE ':memory:' AS tj_api");
        }

        DB::statement('CREATE TABLE IF NOT EXISTS tj_api.dim_customer (
            id INTEGER PRIMARY KEY,
            customer_code TEXT,
            customer_name TEXT,
            email TEXT,
            is_active INTEGER
        )');
    }

    public function test_job_card_can_be_started_moved_and_emailed(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $technician = User::factory()->create(['name' => 'Shane']);
        $customerId = $this->createCustomer('customer@example.test');
        $productId = $this->createProduct('SKU-JOB');

        $response = $this->actingAs($user)
            ->postJson('/api/job-cards', [
                'customer_id' => $customerId,
                'appliance' => 'Stove',
                'serial_number' => 'SN-1',
                'technician_id' => $technician->id,
                'booked_date' => '2026-11-04',
                'priority' => 'High',
                'fault' => 'Does not heat',
                'lines' => [
                    ['product_id' => $productId, 'quantity' => 1, 'unit_price' => 12],
                ],
                'labour' => [
                    ['description' => 'Diagnosis', 'hours' => 1, 'rate' => 250],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('code', 'JC-00001')
            ->assertJsonPath('customer_name', 'Workshop Customer')
            ->assertJsonPath('appliance', 'Stove')
            ->assertJsonPath('work', 'Does not heat')
            ->assertJsonPath('technician', 'Shane')
            ->assertJsonPath('status', 'Open')
            ->assertJsonPath('lines.0.product_code', 'SKU-JOB')
            ->assertJsonPath('lines.0.description', 'Job part')
            ->assertJsonPath('lines.0.quantity', '1.0000')
            ->assertJsonPath('labour.0.hours', '1.00')
            ->assertJsonPath('labour.0.rate', '250.00')
            ->assertJsonPath('activity.0.description', 'Job opened.');

        $id = $response->json('id');

        $this->getJson('/api/job-cards')
            ->assertOk()
            ->assertJsonPath('data.0.code', 'JC-00001')
            ->assertJsonPath('data.0.technician', 'Shane')
            ->assertJsonPath('data.0.status', 'Open');

        $this->postJson("/api/job-cards/{$id}/status", ['status' => 'In progress'])
            ->assertOk()
            ->assertJsonPath('status', 'In progress');

        $this->postJson("/api/job-cards/{$id}/status", ['status' => 'Awaiting parts'])
            ->assertOk()
            ->assertJsonPath('status', 'Awaiting parts');

        $this->postJson("/api/job-cards/{$id}/status", ['status' => 'Completed'])
            ->assertOk()
            ->assertJsonPath('status', 'Completed');

        $this->postJson("/api/job-cards/{$id}/status", ['status' => 'In progress'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $this->postJson("/api/job-cards/{$id}/email")
            ->assertOk()
            ->assertJsonPath('activity.4.description', 'Emailed to customer@example.test.');

        Mail::assertSent(JobCardSummary::class, function (JobCardSummary $mail) use ($id) {
            return $mail->hasTo('customer@example.test') && $mail->jobCard->id === $id;
        });

        $this->postJson("/api/job-cards/{$id}/status", ['status' => 'Invoiced'])
            ->assertOk()
            ->assertJsonPath('status', 'Invoiced');
    }

    public function test_job_card_rejects_guests_inactive_customers_and_missing_email(): void
    {
        $productId = $this->createProduct('SKU-JOB-2');
        $payload = [
            'customer_id' => $this->createCustomer(null, false),
            'appliance' => 'Heater',
            'technician_id' => User::factory()->create()->id,
            'booked_date' => '2026-11-04',
            'priority' => 'Normal',
            'fault' => 'No power',
            'lines' => [
                ['product_id' => $productId, 'quantity' => 1, 'unit_price' => 0],
            ],
        ];

        $this->postJson('/api/job-cards', $payload)->assertUnauthorized();

        $this->actingAs(User::factory()->create())
            ->postJson('/api/job-cards', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['customer_id']);

        $this->assertSame(0, DB::table('job_cards')->count());

        $customerId = $this->createCustomer('');
        $card = $this->postJson('/api/job-cards', [
            ...$payload,
            'customer_id' => $customerId,
        ])->assertCreated();

        $this->postJson('/api/job-cards/'.$card->json('id').'/email')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    private function createCustomer(?string $email, bool $active = true): int
    {
        return DB::table('tj_api.dim_customer')->insertGetId([
            'customer_code' => 'CUST-'.($email ?: 'none'),
            'customer_name' => 'Workshop Customer',
            'email' => $email,
            'is_active' => $active ? 1 : 0,
        ]);
    }

    private function createProduct(string $code): int
    {
        $categoryId = DB::table('product_categories')->insertGetId([
            'category_code' => 'CAT-'.$code,
            'category_name' => 'Workshop category',
            'parent_category_id' => null,
            'is_active' => true,
            'source_system' => 'test',
            'source_category_key' => strtolower($code),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('products')->insertGetId([
            'product_code' => $code,
            'product_name' => 'Job part',
            'barcode' => $code,
            'sku' => $code,
            'category_id' => $categoryId,
            'brand' => 'Test',
            'unit_of_measure' => 'each',
            'product_type' => 'stock',
            'is_serialized' => false,
            'is_weighted' => false,
            'tax_code' => 'VAT15',
            'tax_rate' => 15,
            'standard_cost' => 8,
            'list_price' => 12,
            'is_active' => true,
            'source_system' => 'test',
            'source_product_key' => strtolower($code),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
