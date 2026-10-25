<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Page;
use App\Models\Role;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageSettingsTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::factory()->create();
        $this->admin->roles()->attach(Role::factory()->create(['slug' => config('admin.super_admin_role')]));
        $this->actingAs($this->admin, 'admin');
    }

    public function test_the_seeder_lands_the_four_pages_once(): void
    {
        $this->seed(PageSeeder::class);
        $this->seed(PageSeeder::class);

        $this->assertSame(4, Page::query()->count());
        $this->assertSame(
            ['Delivery Policy', 'Privacy Policy', 'Return Policy', 'About Us'],
            Page::query()->orderBy('id')->pluck('title')->all(),
        );
    }

    public function test_the_list_shows_the_four_pages(): void
    {
        $this->seed(PageSeeder::class);

        $this->get(route('admin.settings.pages.index'))
            ->assertOk()
            ->assertSee('Delivery Policy')
            ->assertSee('About Us')
            ->assertSee('Not written yet');
    }

    public function test_a_page_is_written_in_the_editor_and_saved(): void
    {
        $this->seed(PageSeeder::class);
        $page = Page::query()->where('slug', 'return-policy')->sole();

        $this->get(route('admin.settings.pages.edit', $page))
            ->assertOk()
            ->assertSee('name="content"', false)
            ->assertSee('<trix-editor', false);

        $this->put(route('admin.settings.pages.update', $page), [
            'content' => '<div><strong>Seven days</strong> from delivery.</div>',
        ])->assertRedirect(route('admin.settings.pages.edit', $page));

        $this->assertSame('<div><strong>Seven days</strong> from delivery.</div>', $page->refresh()->content);
    }

    public function test_the_body_is_rebuilt_from_the_allowlist(): void
    {
        $this->seed(PageSeeder::class);
        $page = Page::query()->where('slug', 'privacy-policy')->sole();

        $this->put(route('admin.settings.pages.update', $page), [
            'content' => '<p onclick="steal()">We keep <script>alert(1)</script><strong>nothing</strong> and '
                .'<em>this</em>.</p><a href="javascript:alert(1)">x</a><a href="https://example.com">ok</a>',
        ])->assertRedirect();

        $saved = (string) $page->refresh()->content;

        $this->assertStringNotContainsString('<script', $saved);
        $this->assertStringNotContainsString('alert(1)', $saved);
        $this->assertStringNotContainsString('onclick', $saved);
        $this->assertStringNotContainsString('javascript:', $saved);
        $this->assertStringContainsString('<strong>nothing</strong>', $saved);
        $this->assertStringContainsString('href="https://example.com"', $saved);
    }

    public function test_an_empty_body_clears_the_page(): void
    {
        $this->seed(PageSeeder::class);
        $page = Page::query()->where('slug', 'about-us')->sole();

        $page->update(['content' => '<p>Something</p>']);

        $this->put(route('admin.settings.pages.update', $page), ['content' => ''])->assertRedirect();

        $this->assertNull($page->refresh()->content);
    }

    public function test_there_is_no_route_to_create_or_remove_a_page(): void
    {
        $this->seed(PageSeeder::class);
        $page = Page::query()->firstOrFail();

        $this->post('/admin/settings/pages')->assertStatus(405);
        $this->delete(route('admin.settings.pages.edit', $page))->assertStatus(405);
    }

    public function test_a_member_without_the_permission_is_refused(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');

        $this->get(route('admin.settings.pages.index'))->assertForbidden();
    }
}
