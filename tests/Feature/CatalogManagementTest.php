<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\Item;
use Tests\TestCase;

/** CRUD alat, kategori, paket, dan artikel oleh staff; halaman publik tetap berjalan. */
class CatalogManagementTest extends TestCase
{
    public function test_public_pages_render(): void
    {
        Article::create(['title' => 'Tips memilih tenda', 'slug' => 'tips-memilih-tenda', 'excerpt' => 'Ringkas', 'body' => str_repeat('Isi artikel. ', 20), 'is_published' => true, 'published_at' => now()->subDay()]);

        foreach (['/', '/katalog', '/katalog?kategori=tenda', '/reservasi', '/artikel', '/artikel/tips-memilih-tenda', '/cek-booking', '/masuk', '/daftar'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/artikel/tidak-ada')->assertNotFound();
    }

    public function test_staff_can_create_update_and_delete_item(): void
    {
        $category = Category::first();
        $this->actingAs($this->staff)->post(route('dashboard.items.store'), [
            'category_id' => $category->id, 'name' => 'Kompor Lapangan', 'daily_rate' => 20000, 'deposit' => 30000,
            'replacement_cost' => 400000, 'total_stock' => 5, 'out_of_service' => 0, 'is_active' => '1',
        ])->assertRedirect(route('dashboard.items.index'));

        $item = Item::where('name', 'Kompor Lapangan')->first();
        $this->assertSame('kompor-lapangan', $item->slug);

        $this->actingAs($this->staff)->put(route('dashboard.items.update', $item), [
            'category_id' => $category->id, 'name' => 'Kompor Lapangan', 'daily_rate' => 22000, 'deposit' => 30000,
            'replacement_cost' => 400000, 'total_stock' => 6, 'out_of_service' => 7, 'is_active' => '1',
        ])->assertSessionHasErrors('out_of_service');

        $this->actingAs($this->staff)->put(route('dashboard.items.update', $item), [
            'category_id' => $category->id, 'name' => 'Kompor Lapangan', 'daily_rate' => 22000, 'deposit' => 30000,
            'replacement_cost' => 400000, 'total_stock' => 6, 'out_of_service' => 1, 'is_active' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertSame(22000, $item->refresh()->daily_rate);

        $this->actingAs($this->staff)->delete(route('dashboard.items.destroy', $item))->assertSessionHasNoErrors();
        $this->assertModelMissing($item);
        $this->assertDatabaseHas('activity_logs', ['action' => 'item.deleted', 'user_id' => $this->staff->id]);
    }

    public function test_item_used_in_package_cannot_be_deleted(): void
    {
        $item = Item::where('slug', 'tenda-dome-2-orang')->first();
        $this->actingAs($this->staff)->delete(route('dashboard.items.destroy', $item))->assertSessionHasErrors('item');
        $this->assertModelExists($item);
    }

    public function test_category_crud_and_guard(): void
    {
        $this->actingAs($this->staff)->post(route('dashboard.categories.store'), ['name' => 'Survival'])->assertSessionHasNoErrors();
        $this->actingAs($this->staff)->post(route('dashboard.categories.store'), ['name' => 'Survival'])->assertSessionHasErrors('slug_check');

        $used = Category::where('slug', 'tenda')->first();
        $this->actingAs($this->staff)->delete(route('dashboard.categories.destroy', $used))->assertSessionHasErrors('category');

        $empty = Category::where('slug', 'survival')->first();
        $this->actingAs($this->staff)->delete(route('dashboard.categories.destroy', $empty))->assertSessionHasNoErrors();
        $this->assertModelMissing($empty);
    }

    public function test_package_crud(): void
    {
        $tent = Item::where('slug', 'tenda-dome-2-orang')->first();
        $this->actingAs($this->staff)->post(route('dashboard.packages.store'), [
            'name' => 'Paket Solo', 'daily_rate' => 50000, 'deposit' => 50000, 'is_active' => '1', 'components' => [$tent->id => 1],
        ])->assertRedirect(route('dashboard.packages.index'));
        $this->assertDatabaseHas('packages', ['slug' => 'paket-solo']);

        $this->actingAs($this->staff)->post(route('dashboard.packages.store'), [
            'name' => 'Paket Kosong', 'daily_rate' => 50000, 'deposit' => 0, 'components' => [$tent->id => 0],
        ])->assertSessionHasErrors('components');
    }

    public function test_article_crud_strips_raw_html(): void
    {
        $this->actingAs($this->staff)->post(route('dashboard.articles.store'), [
            'title' => 'Memilih lokasi tenda', 'excerpt' => 'Ringkasan',
            'body' => "## Judul\n\nIsi aman <script>alert('x')</script> dengan **tebal** dan teks cukup panjang untuk validasi.", 'is_published' => '1',
        ])->assertRedirect(route('dashboard.articles.index'));

        $article = Article::first();
        $this->get(route('articles.show', $article->slug))->assertOk()->assertSee('<strong>tebal</strong>', false)->assertDontSee("<script>alert('x')</script>", false);

        $this->actingAs($this->staff)->put(route('dashboard.articles.update', $article), [
            'title' => 'Memilih lokasi tenda', 'excerpt' => 'Ringkasan', 'body' => $article->body, 'is_published' => '0',
        ]);
        $this->get(route('articles.show', $article->slug))->assertNotFound();

        $this->actingAs($this->staff)->delete(route('dashboard.articles.destroy', $article));
        $this->assertModelMissing($article);
    }

    public function test_pages_support_system_color_scheme_and_theme_toggle(): void
    {
        foreach (['/', '/katalog', '/masuk'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('<meta name="color-scheme" content="light dark">', false)
                ->assertSee("localStorage.getItem('color-scheme')", false)
                ->assertSee('data-theme-toggle', false)
                ->assertSee('Ganti ke mode gelap');
        }

        $this->actingAs($this->staff)->get(route('dashboard'))->assertOk()
            ->assertSee('<meta name="color-scheme" content="light dark">', false)
            ->assertSee('data-theme-toggle', false);
    }
}
