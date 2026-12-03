<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\AlumniTestimonial;
use App\Models\Category;
use App\Support\Seo;
use Illuminate\Http\Response;

/**
 * /bivsi-ucenici/ — all published alumni messages (admin: Bivši učenici),
 * in the admin order.
 */
class AlumniController extends Controller
{
    public const PATH = '/bivsi-ucenici/';

    public function __invoke(): Response
    {
        $testimonials = AlumniTestimonial::query()->published()->with('photo')->get();

        // News about alumni, when that category has published posts.
        $category = Category::query()
            ->where('slug', 'bivsi-ucenici')
            ->whereHas('posts', fn ($q) => $q->published())
            ->first();

        return response()->view('site.alumni', [
            'testimonials' => $testimonials,
            'category' => $category,
            'seo' => Seo::make(
                title: 'Bivši učenici',
                description: 'Poruke bivših učenika Gimnazije „Jovan Dučić" Doboj – šta im je škola značila i gdje su danas.',
                path: self::PATH,
                image: $testimonials->first(fn (AlumniTestimonial $t) => $t->photo !== null)?->photo?->url('large'),
            ),
        ]);
    }
}
