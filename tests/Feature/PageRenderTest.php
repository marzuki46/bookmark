<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\Collection;
use App\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class PageRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_login_page_loads(): void
    {
        User::factory()->create(['setup_completed' => true]);

        $this->get('/login')->assertStatus(200);
    }

    public function test_authenticated_user_can_visit_all_pages(): void
    {
        $user = User::factory()->create();

        $pages = [
            'dashboard',
            'bookmarks',
            'notes',
            'collections',
            'website-tracking',
            'tags',
            'prompts',
            'snippets',
            'files',
            'secrets',
            'ai',
            'search',
            'activity',
            'backup',
            'extension',
            'settings',
        ];

        foreach ($pages as $page) {
            $this->actingAs($user)->get(route($page))->assertOk();
        }
    }

    public function test_authenticated_pages_are_not_indexable_or_cached(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('website-tracking'));

        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive, nosnippet')
            ->assertHeader('Cache-Control');
        self::assertStringContainsString('private', (string) $response->headers->get('Cache-Control'));
        self::assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $response->assertSee('noindex, nofollow, noarchive, nosnippet', false);
    }

    public function test_collection_items_load_from_legacy_pivot_without_timestamps(): void
    {
        $user = User::factory()->create();
        $collection = Collection::query()->create([
            'user_id' => $user->id,
            'name' => 'Favorit',
            'slug' => 'favorit-'.uniqid(),
        ]);
        $item = Item::query()->create([
            'user_id' => $user->id,
            'type' => 'bookmark',
            'title' => 'Contoh',
            'url' => 'https://example.com',
        ]);

        $collection->items()->attach($item->id);

        $this->assertCount(1, $collection->fresh()->items);
    }
}
