<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserApiDomain;
use Tests\TestCase;

class ServicesApiTest extends TestCase
{
    public function test_service_links_open_active_services_without_exposing_ids(): void
    {
        config(['database.default' => 'services_test', 'database.connections.services_test' => [
            'driver' => 'sqlite', 'database' => ':memory:',
        ]]);
        $this->artisan('migrate', ['--database' => 'services_test', '--path' => [
            'database/migrations/2026_10_26_000001_create_services_table.php',
            'database/migrations/2026_10_26_000021_create_user_services_table.php',
            'database/migrations/2026_10_28_000003_create_user_api_domains_table.php',
            'database/migrations/2026_10_28_000004_add_is_active_to_user_api_domains_table.php',
        ]])->assertSuccessful();
        \Illuminate\Support\Facades\Schema::create('users', function ($table) {
            $table->id();
            $table->integer('role');
            $table->string('api_token');
            $table->timestamps();
        });

        $user = User::forceCreate([
            'role' => 2, 'api_token' => 'test-token',
        ]);
        UserApiDomain::create(['user_id' => $user->id, 'domain' => 'hospital.test', 'is_active' => true]);
        $this->withHeaders(['X-API-KEY' => 'test-token', 'Origin' => 'https://hospital.test']);

        $title = 'GI & Hepatobiliary Cancers';
        $url = '/service/gi-hepatobiliary-cancers';
        $image = '148/example.webp';
        $first = $user->services()->create(['title' => $title, 'content' => 'First', 'image_path' => $image]);
        $user->services()->create(['title' => $title, 'content' => 'Second']);
        $user->services()->create(['title' => 'Hidden', 'is_active' => false]);

        $this->getJson('/api/services')->assertOk()->assertExactJson([
            'error' => false, 'data' => [
                ['title' => $title, 'url' => $url, 'content' => 'First', 'image_path' => $image],
                ['title' => $title, 'url' => $url.'-2', 'content' => 'Second', 'image_path' => null],
            ],
        ]);
        $this->getJson('/api'.$url)->assertOk()->assertExactJson([
            'error' => false, 'data' => [
                'title' => $title, 'url' => $url, 'content' => 'First', 'image_path' => $image,
            ],
        ]);
        $this->getJson('/api'.$url.'-2')->assertOk()->assertJsonPath('data.content', 'Second');
        $this->getJson('/api/service/hidden')->assertNotFound();
        $this->getJson('/api/service/'.$first->id)->assertNotFound();
    }
}
