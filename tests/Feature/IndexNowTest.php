<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class IndexNowTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_configured_key_is_served_from_the_root(): void
    {
        config(['services.indexnow.key' => 'test-key-12345']);

        $this->get('/test-key-12345.txt')
            ->assertOk()
            ->assertSee('test-key-12345')
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8');

        $this->get('/other-key-12345.txt')->assertNotFound();
    }

    public function test_the_command_submits_urls_with_the_key_and_host(): void
    {
        config([
            'services.indexnow.key' => 'test-key-12345',
            'services.indexnow.endpoint' => 'https://api.indexnow.test/indexnow',
            'app.url' => 'https://shop.test',
        ]);
        URL::forceRootUrl('https://shop.test');

        Http::fake();

        $this->artisan('seo:indexnow', ['--url' => ['https://shop.test/product/example']])
            ->assertSuccessful();

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://api.indexnow.test/indexnow'
                && $request['host'] === 'shop.test'
                && $request['key'] === 'test-key-12345'
                && $request['keyLocation'] === 'https://shop.test/test-key-12345.txt'
                && $request['urlList'] === ['https://shop.test/product/example'];
        });
    }

    public function test_the_command_refuses_to_run_without_a_key(): void
    {
        config(['services.indexnow.key' => null]);

        Http::fake();

        $this->artisan('seo:indexnow', ['--url' => ['https://shop.test/']])
            ->assertFailed();

        Http::assertNothingSent();
    }

    public function test_a_dry_run_lists_public_urls_without_calling_indexnow(): void
    {
        config(['services.indexnow.key' => 'test-key-12345']);

        $category = Category::factory()->create(['status' => Category::STATUS_ACTIVE]);
        Product::factory()->create(['category_id' => $category->id, 'published' => true]);
        Page::query()->create(['slug' => 'about', 'title' => 'About', 'content' => '<p>Story.</p>']);

        Http::fake();

        $this->artisan('seo:indexnow', ['--dry-run' => true])
            ->expectsOutputToContain(route('frontend.category', ['category' => $category->slug]))
            ->assertSuccessful();

        Http::assertNothingSent();
    }
}
