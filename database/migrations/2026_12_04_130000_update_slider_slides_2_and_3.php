<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Home slider, slides 2 and 3: one per smjer, each button opening its news
 * category. A slide is found by its old title; if that was already edited,
 * by its position (2nd / 3rd). Later edits: Galerije → Početna – slider.
 */
return new class extends Migration
{
    private const SLIDES = [
        [
            'old_title' => 'Na pravom ste mjestu. Dobrodošli!',
            'position' => 1,
            'title' => 'Društveno-jezički smjer',
            'subtitle' => 'Za učenike koji vole jezike, istoriju, geografiju, psihologiju, filozofiju...',
            'link_url' => '/category/drustveno-jezicki-smjer/',
        ],
        [
            'old_title' => 'Opšti, društveni i informatički.',
            'position' => 2,
            'title' => 'Računarsko-informatički smjer',
            'subtitle' => 'Za buduće programere, inženjere, matematičare...',
            'link_url' => '/category/racunarski-smjer/',
        ],
    ];

    public function up(): void
    {
        $galleryId = DB::table('galleries')->where('slug', 'home-slider')->value('id');

        if ($galleryId === null) {
            return;
        }

        $ordered = DB::table('gallery_items')->where('gallery_id', $galleryId)->orderBy('sort_order')->orderBy('id')->pluck('id')->all();

        foreach (self::SLIDES as $slide) {
            $id = DB::table('gallery_items')->where('gallery_id', $galleryId)->where('title', $slide['old_title'])->value('id')
                ?? ($ordered[$slide['position']] ?? null);

            if ($id === null) {
                continue;
            }

            DB::table('gallery_items')->where('id', $id)->update([
                'title' => $slide['title'],
                'subtitle' => $slide['subtitle'],
                'link_url' => $slide['link_url'],
                'link_label' => 'Saznajte više',
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Text change only; edit in the admin if needed.
    }
};
