<?php

use App\Support\SiteMenu;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * "Sekcije" menu: Muzička kultura and Engleski jezik now open their post
 * categories instead of the static pages. The pages stay (old links and
 * search engines keep working); only the menu items change.
 *
 * Categories are found by slug (IDs differ between copies of the database).
 * A menu item is left alone when its category doesn't exist.
 */
return new class extends Migration
{
    /** page slug => category slug */
    private const ITEMS = [
        'muzicka-kultura' => 'muzicka-kultura',
        'engleski-jezik' => 'engleski-jezik',
    ];

    public function up(): void
    {
        foreach (self::ITEMS as $pageSlug => $categorySlug) {
            $pageId = DB::table('pages')->where('slug', $pageSlug)->value('id');
            $categoryId = DB::table('categories')->where('slug', $categorySlug)->value('id');

            if ($pageId === null || $categoryId === null) {
                continue;
            }

            DB::table('menu_items')
                ->where('type', 'page')
                ->where('page_id', $pageId)
                ->update(['type' => 'category', 'page_id' => null, 'category_id' => $categoryId, 'updated_at' => now()]);
        }

        SiteMenu::flush();
    }

    public function down(): void
    {
        foreach (self::ITEMS as $pageSlug => $categorySlug) {
            $pageId = DB::table('pages')->where('slug', $pageSlug)->value('id');
            $categoryId = DB::table('categories')->where('slug', $categorySlug)->value('id');

            if ($pageId === null || $categoryId === null) {
                continue;
            }

            DB::table('menu_items')
                ->where('type', 'category')
                ->where('category_id', $categoryId)
                ->update(['type' => 'page', 'page_id' => $pageId, 'category_id' => null, 'updated_at' => now()]);
        }

        SiteMenu::flush();
    }
};
