<?php

use App\Support\SiteMenu;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Main menu: three new sections (categories) at the end of "Sekcije", and
 * "Društveno-jezički smjer" just above "Računarski smjer".
 *
 * Categories are looked up by slug, not ID, so this works on any copy of the
 * database (the IDs differ between local and the live site). Items that are
 * already in the menu, or whose category doesn't exist, are skipped.
 */
return new class extends Migration
{
    private const SECTIONS = ['likovna-sekcija', 'novinarska-sekcija', 'recitatorsko-literarna-sekcija'];

    private const SMJER = 'drustveno-jezicki-smjer';

    private const SMJER_BEFORE = 'racunarski-smjer';

    public function up(): void
    {
        DB::transaction(function () {
            $this->addSections();
            $this->addSmjer();
        });

        SiteMenu::flush();
    }

    public function down(): void
    {
        $ids = DB::table('categories')->whereIn('slug', [...self::SECTIONS, self::SMJER])->pluck('id');
        DB::table('menu_items')->where('type', 'category')->whereIn('category_id', $ids)->delete();

        SiteMenu::flush();
    }

    private function addSections(): void
    {
        $parentId = DB::table('menu_items')->whereNull('parent_id')->where('label', 'Sekcije')->value('id');

        if ($parentId === null) {
            return;
        }

        foreach (self::SECTIONS as $slug) {
            $categoryId = $this->categoryId($slug);

            if ($categoryId === null || $this->inMenu($categoryId)) {
                continue;
            }

            $this->insert($parentId, (int) DB::table('menu_items')->where('parent_id', $parentId)->max('sort_order') + 1, $categoryId);
        }
    }

    private function addSmjer(): void
    {
        $categoryId = $this->categoryId(self::SMJER);
        $beforeId = $this->categoryId(self::SMJER_BEFORE);

        if ($categoryId === null || $beforeId === null || $this->inMenu($categoryId)) {
            return;
        }

        $before = DB::table('menu_items')->where('type', 'category')->where('category_id', $beforeId)->first();

        if ($before === null) {
            return;
        }

        // Make room: everything from "Računarski smjer" down moves one place.
        DB::table('menu_items')
            ->where('parent_id', $before->parent_id)
            ->where('sort_order', '>=', $before->sort_order)
            ->increment('sort_order');

        $this->insert($before->parent_id, (int) $before->sort_order, $categoryId);
    }

    private function categoryId(string $slug): ?int
    {
        $id = DB::table('categories')->where('slug', $slug)->value('id');

        return $id !== null ? (int) $id : null;
    }

    private function inMenu(int $categoryId): bool
    {
        return DB::table('menu_items')->where('type', 'category')->where('category_id', $categoryId)->exists();
    }

    private function insert(?int $parentId, int $sortOrder, int $categoryId): void
    {
        DB::table('menu_items')->insert([
            'parent_id' => $parentId,
            'sort_order' => $sortOrder,
            'type' => 'category',
            'category_id' => $categoryId,
            'url' => null,
            'label' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
