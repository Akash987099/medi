<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserApiDomain;
use Tests\TestCase;

class BlogsApiTest extends TestCase
{
    public function test_blog_links_open_active_blogs_without_exposing_ids(): void
    {
        config(['database.default' => 'blogs_test', 'database.connections.blogs_test' => [
            'driver' => 'sqlite', 'database' => ':memory:',
        ]]);
        $this->artisan('migrate', ['--database' => 'blogs_test', '--path' => [
            'database/migrations/2026_10_26_000022_create_user_blogs_table.php',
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

        $title = 'Health & Wellness';
        $url = '/blog/health-wellness';
        $first = ['title' => $title, 'content' => 'First', 'image_path' => 'first.webp'];
        $second = ['title' => $title, 'content' => 'Second', 'image_path' => 'second.webp'];
        $other = User::forceCreate(['role' => 2, 'api_token' => 'other-token']);
        $other->blogs()->create(['title' => 'Private'] + $first);
        $blog = $user->blogs()->create($first);
        $user->blogs()->create($second);
        $hidden = $user->blogs()->create(['title' => 'Hidden'] + $first);
        $hidden->forceFill(['is_active' => false])->save();

        $this->getJson('/api/blogs')->assertOk()->assertExactJson([
            'error' => false, 'data' => [
                $first + ['url' => $url],
                $second + ['url' => $url.'-2'],
            ],
        ]);
        $this->getJson('/api'.$url)->assertOk()->assertExactJson([
            'error' => false, 'data' => $first + ['url' => $url],
        ]);
        $this->getJson('/api'.$url.'-2')->assertOk()->assertExactJson([
            'error' => false, 'data' => $second + ['url' => $url.'-2'],
        ]);
        $this->getJson('/api/blog/hidden')->assertNotFound();
        $this->getJson('/api/blog/private')->assertNotFound();
        $this->getJson('/api/blog/'.$blog->id)->assertNotFound();
    }
}
