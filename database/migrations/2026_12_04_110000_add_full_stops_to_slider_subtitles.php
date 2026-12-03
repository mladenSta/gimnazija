<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Home slider: the sentence under the title ends with a full stop on every
 * slide (it already did on the third one). Only adds a missing "."; text is
 * edited in Galerije → Početna – slider.
 */
return new class extends Migration
{
    public function up(): void
    {
        $galleryId = DB::table('galleries')->where('slug', 'home-slider')->value('id');

        if ($galleryId === null) {
            return;
        }

        $items = DB::table('gallery_items')->where('gallery_id', $galleryId)->whereNotNull('subtitle')->get(['id', 'subtitle']);

        foreach ($items as $item) {
            $subtitle = rtrim((string) $item->subtitle);

            if ($subtitle !== '' && preg_match('/[.!?…:]$/u', $subtitle) !== 1) {
                DB::table('gallery_items')->where('id', $item->id)->update(['subtitle' => $subtitle.'.']);
            }
        }
    }

    public function down(): void
    {
        // Nothing to undo: the full stops are just punctuation.
    }
};
