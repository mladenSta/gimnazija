<x-site.layout :seo="$seo">
    <header class="page-hero">
        <div class="container">
            <ol class="breadcrumbs">
                <li><a href="/">Početna</a></li>
                <li aria-current="page">Bivši učenici</li>
            </ol>
            <h1>Bivši učenici</h1>
            <p class="lead">Šta im je naša gimnazija značila i gdje su danas – poruke učenika koji su klupe ove škole zamijenili fakultetima, poslom i životom širom svijeta.</p>
        </div>
    </header>

    <section class="section alumni-page">
        <div class="container">
            @if ($testimonials->isEmpty())
                <p class="empty">Poruke bivših učenika uskoro će biti ovdje.</p>
            @else
                <div class="alumni-list">
                    @foreach ($testimonials as $t)
                        <figure class="testi">
                            <span class="q" aria-hidden="true">“</span>
                            <blockquote>{{ $t->quote }}</blockquote>
                            <figcaption class="who">
                                @if ($t->photo)
                                    <x-site.img :media="$t->photo" variant="thumb" sizes="50px" alt="" />
                                @endif
                                <div>
                                    <strong>{{ $t->name }}</strong>
                                    <span>
                                        @if ($t->generation)Generacija {{ $t->generation }}.@endif
                                        @if ($t->generation && $t->profession) · @endif
                                        {{ $t->profession }}
                                    </span>
                                </div>
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            @endif

            @if ($category)
                <p class="alumni-more">
                    <a href="{{ $category->path() }}" class="btn btn-primary">Vijesti o bivšim učenicima <svg><use href="#i-arrow"/></svg></a>
                </p>
            @endif
        </div>
    </section>
</x-site.layout>
