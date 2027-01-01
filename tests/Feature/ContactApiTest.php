<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ContactApiTest extends TestCase
{
    private User $owner;
    private array $headers = ['X-API-KEY' => 'test-token', 'Origin' => 'https://hospital.test'];
    private array $data = ['name' => 'Visitor', 'email' => 'guest@example.test', 'subject' => 'Visiting hours', 'message' => 'Opening hours?'];

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'contact_test', 'database.connections.contact_test' => [
            'driver' => 'sqlite', 'database' => ':memory:',
        ]]);
        Schema::create('users', function ($table) {
            $table->id();
            $table->string('name');
            $table->integer('role');
            $table->string('api_token');
            $table->timestamps();
        });
        $this->artisan('migrate', ['--database' => 'contact_test', '--path' => [
            'database/migrations/2026_10_28_000003_create_user_api_domains_table.php',
            'database/migrations/2026_10_28_000004_add_is_active_to_user_api_domains_table.php',
            'database/migrations/2027_01_01_000001_create_user_enquiries_table.php',
        ]])->assertSuccessful();
        $this->owner = User::forceCreate(['name' => 'Test Hospital', 'role' => 1, 'api_token' => 'test-token']);
        $this->owner->apiDomains()->create(['domain' => 'hospital.test']);
    }

    public function test_contact_api_checks_credentials_and_validates_fields(): void
    {
        $this->postJson('/api/contact', $this->data)->assertUnauthorized();
        $this->postJson('/api/contact', $this->data, ['X-API-KEY' => 'test-token'])->assertForbidden();
        $this->post('/api/contact', [], $this->headers)->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'subject', 'message']);
        $this->assertDatabaseCount('user_enquiries', 0);
        $this->postJson('/api/contact', $this->data + ['user_id' => 99, 'status' => 'resolved'], $this->headers)
            ->assertCreated()->assertJsonPath('error', false)->assertJsonMissingPath('data');
        $this->assertDatabaseHas('user_enquiries', $this->data + ['user_id' => $this->owner->id, 'status' => 'new']);
    }

    public function test_contact_api_accepts_six_valid_submissions_in_one_minute(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/api/contact', $this->data, $this->headers)->assertCreated();
        }
        $this->assertSame(6, $this->owner->enquiries()->count());
    }
}
