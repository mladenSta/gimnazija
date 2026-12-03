<?php

use App\Support\SiteMenu;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * "O nama" submenu: "Bivši učenici" (/bivsi-ucenici/, all alumni messages)
 * right after "Misija i vizija", or at the end if that page isn't there.
 */
return new class extends Migration
{
    private const URL = '/bivsi-ucenici/';

    public function up(): void
    {
        if (DB::table('menu_items')->where('url', self::URL)->exists()) {
            return;
        }

        $parentId = DB::table('menu_items')->whereNull('parent_id')->where('label', 'O nama')->value('id');

        if ($parentId === null) {
            return;
        }

        $pageId = DB::table('pages')->where('slug', 'misija-i-vizija')->value('id');
        $after = $pageId !== null
            ? DB::table('menu_items')->where('parent_id', $parentId)->where('type', 'page')->where('page_id', $pageId)->value('sort_order')
            : null;

        if ($after !== null) {
            $sortOrder = (int) $after + 1;
            DB::table('menu_items')->where('parent_id', $parentId)->where('sort_order', '>=', $sortOrder)->increment('sort_order');
        } else {
            $sortOrder = (int) DB::table('menu_items')->where('parent_id', $parentId)->max('sort_order') + 1;
        }

        DB::table('menu_items')->insert([
            'parent_id' => $parentId,
            'sort_order' => $sortOrder,
            'type' => 'custom',
            'url' => self::URL,
            'label' => 'Bivši učenici',
            'page_id' => null,
            'category_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        SiteMenu::flush();
    }

    public function down(): void
    {
        DB::table('menu_items')->where('url', self::URL)->delete();

        SiteMenu::flush();
    }
};
