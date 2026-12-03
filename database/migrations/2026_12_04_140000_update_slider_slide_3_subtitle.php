<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Home slider, "Računarsko-informatički smjer" slide: new sentence under the title.
 */
return new class extends Migration
{
    public function up(): void
    {
        $galleryId = DB::table('galleries')->where('slug', 'home-slider')->value('id');

        if ($galleryId === null) {
            return;
        }

        DB::table('gallery_items')
            ->where('gallery_id', $galleryId)
            ->where('title', 'Računarsko-informatički smjer')
            ->update([
                'subtitle' => 'Za učenike koji vole nove tehnologije, buduće programere, inženjere...',
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Text change only; edit in the admin if needed.
    }
};
