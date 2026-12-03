<?php

namespace Tests\Feature\Site;

use App\Models\AlumniTestimonial;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Post;
use App\Support\ReservedSlugs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlumniPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_every_published_message_in_admin_order(): void
    {
        AlumniTestimonial::factory()->create(['name' => 'Druga Osoba', 'sort_order' => 2, 'quote' => 'Drugi citat.']);
        AlumniTestimonial::factory()->create(['name' => 'Prva Osoba', 'sort_order' => 1, 'quote' => 'Prvi citat.', 'generation' => 2001, 'profession' => 'Ljekar']);
        AlumniTestimonial::factory()->create(['name' => 'Skrivena Osoba', 'is_published' => false]);
        AlumniTestimonial::factory()->count(10)->create(['sort_order' => 5]);

        $this->get('/bivsi-ucenici/')
            ->assertOk()
            ->assertSee('<h1>Bivši učenici</h1>', false)
            ->assertSeeInOrder(['Prva Osoba', 'Generacija 2001.', 'Ljekar', 'Druga Osoba'])
            ->assertSee('Prvi citat.')
            ->assertDontSee('Skrivena Osoba')
            ->assertDontSee('is-clamped') // full text, not shortened
            ->assertSee('<link rel="canonical" href="'.rtrim((string) config('app.url'), '/').'/bivsi-ucenici/">', false);

        $this->assertSame(12, substr_count((string) $this->get('/bivsi-ucenici/')->getContent(), 'class="testi"'));
    }

    public function test_links_to_alumni_news_only_when_that_category_has_posts(): void
    {
        $this->get('/bivsi-ucenici/')->assertDontSee('Vijesti o bivšim učenicima');

        $category = Category::factory()->create(['slug' => 'bivsi-ucenici', 'name' => 'Bivši učenici']);
        Post::factory()->create()->categories()->attach($category);

        $this->get('/bivsi-ucenici/')->assertSee('href="/category/bivsi-ucenici/"', false);
    }

    public function test_linked_from_home_card_and_footer_and_listed_in_sitemap(): void
    {
        $this->get('/')
            ->assertSee('href="/bivsi-ucenici/" class="hero-card"', false)
            ->assertDontSee('href="/biblioteka/" class="hero-card"', false)
            ->assertSee('<li><a href="/bivsi-ucenici/">Bivši učenici</a></li>', false);

        $this->get('/sitemap.xml')->assertSee('/bivsi-ucenici/</loc>', false);
    }

    public function test_slug_is_reserved_for_this_page(): void
    {
        $this->assertTrue(ReservedSlugs::contains('bivsi-ucenici'));
    }

    public function test_menu_migration_adds_it_after_misija_i_vizija_once(): void
    {
        $misija = Page::factory()->create(['slug' => 'misija-i-vizija']);
        $oNama = MenuItem::query()->create(['sort_order' => 0, 'type' => 'custom', 'label' => 'O nama']);
        MenuItem::query()->create(['parent_id' => $oNama->id, 'sort_order' => 0, 'type' => 'page', 'page_id' => $misija->id]);
        $smjer = MenuItem::query()->create(['parent_id' => $oNama->id, 'sort_order' => 1, 'type' => 'custom', 'label' => 'Smjer', 'url' => '/category/x/']);

        $migration = require database_path('migrations/2026_12_04_120000_add_alumni_page_to_menu.php');
        $migration->up();
        $migration->up();

        $items = MenuItem::query()->where('parent_id', $oNama->id)->orderBy('sort_order')->get();
        $this->assertSame([null, '/bivsi-ucenici/', '/category/x/'], $items->pluck('url')->all());
        $this->assertSame('Bivši učenici', $items[1]->label);
        $this->assertSame(2, $smjer->fresh()?->sort_order);
    }
}
