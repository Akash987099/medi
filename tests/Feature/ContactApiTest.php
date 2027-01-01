<?php

namespace Tests\Feature;

use App\Models\Admin;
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
            'database/migrations/2026_10_29_000004_create_contact_messages_table.php',
            'database/migrations/2026_11_21_000007_create_user_panel_settings_table.php',
            'database/migrations/2027_01_01_000001_create_user_enquiries_table.php',
            'database/migrations/2027_01_01_000002_add_source_domain_to_user_enquiries.php',
        ]])->assertSuccessful();
        $this->owner = User::forceCreate(['name' => 'Test Hospital', 'role' => 1, 'api_token' => 'test-token']);
        $this->owner->apiDomains()->create(['domain' => 'hospital.test']);
    }

    public function test_admin_inbox_identifies_verified_websites_and_updates_only_the_selected_source(): void
    {
        $direct = \App\Models\ContactMessage::create(['subject' => 'Direct contact'] + $this->data);
        $this->postJson('/api/contact', $this->data + ['source_domain' => 'fake.test'], $this->headers)->assertCreated();
        $entry = $this->owner->enquiries()->firstOrFail();
        $this->assertSame($direct->id, $entry->id);
        $this->assertSame('hospital.test', $entry->source_domain);
        $this->owner->enquiries()->create(['subject' => 'Old contact'] + $this->data);
        $this->actingAs(new Admin(['id' => 1]), 'admin')->get('/admin/contact-messages')
            ->assertOk()->assertSee('MediCare website')->assertSee('Test Hospital')
            ->assertSee('hospital.test')->assertSee('Domain not recorded')->assertSee('3 messages found');
        $this->get('/admin/contact-messages?q=hospital.test')->assertOk()
            ->assertSee('Visiting hours')->assertDontSee('Direct contact')->assertDontSee('Old contact');
        $this->patch(route('admin.enquiries.status', $entry), ['status' => 'resolved'])->assertRedirect();
        $this->assertSame('resolved', $entry->fresh()->status);
        $this->assertSame('new', $direct->fresh()->status);
        $this->get('/admin/contact-messages?status=resolved')->assertOk()->assertSee('1 message found');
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
        $this->assertDatabaseHas('user_enquiries', $this->data + ['user_id' => $this->owner->id]);
    }

    public function test_enquiries_are_private_and_search_stays_within_the_users_account(): void
    {
        $this->getJson('/admin/enquiries')->assertUnauthorized();
        $this->getJson('/user/enquiries')->assertUnauthorized();
        $this->postJson('/api/contact', $this->data, $this->headers)->assertCreated();
        $doctor = User::forceCreate(['name' => 'Other Doctor', 'role' => 2, 'api_token' => 'other']);
        $doctor->enquiries()->create(['message' => 'Confidential request'] + $this->data);

        $this->actingAs($this->owner, 'user')->get('/user/enquiries')->assertOk()
            ->assertSee('Opening hours?')->assertSee('Visiting hours')->assertSee('guest@example.test')
            ->assertDontSee('Confidential request');
        $this->get('/user/enquiries?q=Confidential')->assertOk()->assertSee('No enquiries match')
            ->assertDontSee('Confidential request');
        $this->getJson('/admin/enquiries')->assertUnauthorized();
        $this->actingAs($doctor, 'user')->get('/user/enquiries')->assertOk()
            ->assertSee('Confidential request')->assertDontSee('Opening hours?');
    }

    public function test_admin_can_read_and_search_by_account_across_paginated_enquiries(): void
    {
        $this->owner->enquiries()->create($this->data);
        $doctor = User::forceCreate(['name' => 'Other Doctor', 'role' => 2, 'api_token' => 'other']);
        $doctor->enquiries()->create(['message' => '<script>example</script>'] + $this->data);
        $this->actingAs(new Admin(['id' => 1]), 'admin')->get('/admin/enquiries')->assertOk()
            ->assertSee('Test Hospital')->assertSee('Other Doctor')->assertSee('Opening hours?')
            ->assertSee('&lt;script&gt;example&lt;/script&gt;', false);
        $this->get('/admin/enquiries?q=Hospital')->assertOk()->assertSee('Opening hours?')->assertDontSee('Other Doctor');
        for ($i = 0; $i < 15; $i++) {
            $this->owner->enquiries()->create(['message' => 'Newer enquiry'] + $this->data);
        }
        $this->get('/admin/enquiries?q=Hospital')->assertOk()->assertDontSee('Opening hours?')->assertSee('page=2');
        $this->get('/admin/enquiries?q=Hospital&page=2')->assertOk()->assertSee('Opening hours?');
    }

    public function test_contact_api_accepts_six_valid_submissions_in_one_minute(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/api/contact', $this->data, $this->headers)->assertCreated();
        }
        $this->assertSame(6, $this->owner->enquiries()->count());
    }
}
