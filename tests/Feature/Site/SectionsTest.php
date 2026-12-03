<?php

namespace Tests\Feature\Site;

use App\Models\Category;
use App\Models\Media;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SectionsTest extends TestCase
{
    use RefreshDatabase;

    private function menuMigration(): Migration
    {
        return require database_path('migrations/2026_12_03_100000_add_new_sections_and_smjer_to_menu.php');
    }

    public function test_home_and_footer_link_the_new_sections_and_smjer_to_their_categories(): void
    {
        $category = Category::factory()->create(['slug' => 'novinarska-sekcija', 'name' => 'Novinarska sekcija']);
        $media = Media::factory()->create();
        Post::factory()->create(['featured_media_id' => $media->id])->categories()->attach($category);

        $html = $this->get('/')->assertOk()->getContent();

        foreach (['likovna-sekcija', 'novinarska-sekcija', 'recitatorsko-literarna-sekcija'] as $slug) {
            // Chip in "Vannastavne aktivnosti" + footer list.
            $this->assertSame(2, substr_count((string) $html, "href=\"/category/{$slug}/\""), $slug);
        }

        $this->assertStringContainsString('href="/category/drustveno-jezicki-smjer/" class="track"', (string) $html);
        // A section with posts shows the newest post's photo; the others an icon.
        $this->assertStringContainsString((string) $media->url('thumb'), (string) $html);
        $this->assertStringContainsString('<use href="#i-heart"/>', (string) $html);
    }

    public function test_menu_migration_finds_categories_by_slug_whatever_their_ids(): void
    {
        // Created in a different order than locally, so the IDs differ.
        $likovna = Category::factory()->create(['slug' => 'likovna-sekcija']);
        $smjer = Category::factory()->create(['slug' => 'drustveno-jezicki-smjer']);
        $racunarski = Category::factory()->create(['slug' => 'racunarski-smjer']);
        $novinarska = Category::factory()->create(['slug' => 'novinarska-sekcija']);
        $recitatorska = Category::factory()->create(['slug' => 'recitatorsko-literarna-sekcija']);

        $oNama = MenuItem::query()->create(['sort_order' => 0, 'type' => 'custom', 'label' => 'O nama']);
        MenuItem::query()->create(['parent_id' => $oNama->id, 'sort_order' => 0, 'type' => 'custom', 'label' => 'Istorijat', 'url' => '/istorijat/']);
        $racunarskiItem = MenuItem::query()->create(['parent_id' => $oNama->id, 'sort_order' => 1, 'type' => 'category', 'category_id' => $racunarski->id]);
        $sekcije = MenuItem::query()->create(['sort_order' => 1, 'type' => 'custom', 'label' => 'Sekcije']);
        MenuItem::query()->create(['parent_id' => $sekcije->id, 'sort_order' => 0, 'type' => 'custom', 'label' => 'Dramska', 'url' => '/dramska-sekcija/']);

        $this->menuMigration()->up();
        $this->menuMigration()->up(); // running again adds nothing

        $children = fn (MenuItem $parent) => MenuItem::query()->where('parent_id', $parent->id)->orderBy('sort_order')->get();

        $this->assertSame(
            [null, $smjer->id, $racunarski->id],
            $children($oNama)->pluck('category_id')->all(),
        );
        $this->assertSame(2, $racunarskiItem->fresh()?->sort_order);
        $this->assertSame(
            [null, $likovna->id, $novinarska->id, $recitatorska->id],
            $children($sekcije)->pluck('category_id')->all(),
        );
    }

    public function test_music_and_english_menu_items_open_their_categories_and_the_pages_stay(): void
    {
        $music = Page::factory()->create(['slug' => 'muzicka-kultura', 'title' => 'Muzička kultura']);
        $english = Page::factory()->create(['slug' => 'engleski-jezik', 'title' => 'Engleski jezik']);
        $musicCategory = Category::factory()->create(['slug' => 'muzicka-kultura', 'name' => 'Muzička kultura']);

        $sekcije = MenuItem::query()->create(['sort_order' => 0, 'type' => 'custom', 'label' => 'Sekcije']);
        $musicItem = MenuItem::query()->create(['parent_id' => $sekcije->id, 'sort_order' => 3, 'type' => 'page', 'page_id' => $music->id]);
        $englishItem = MenuItem::query()->create(['parent_id' => $sekcije->id, 'sort_order' => 4, 'type' => 'page', 'page_id' => $english->id]);

        $migration = require database_path('migrations/2026_12_04_100000_point_music_and_english_menu_items_to_categories.php');
        $migration->up();

        $musicItem->refresh();
        $this->assertSame('category', $musicItem->type->value);
        $this->assertSame($musicCategory->id, $musicItem->category_id);
        $this->assertSame(3, $musicItem->sort_order);
        // No "Engleski jezik" category in this database: that item is left alone.
        $this->assertSame('page', $englishItem->fresh()?->type->value);

        $this->get('/')->assertSee('href="/category/muzicka-kultura/"', false)->assertSee('href="/category/engleski-jezik/"', false);
        $this->get('/muzicka-kultura/')->assertOk();
    }
}
